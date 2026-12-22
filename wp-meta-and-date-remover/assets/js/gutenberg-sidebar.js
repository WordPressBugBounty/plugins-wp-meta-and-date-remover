(function (wp) {
  if (!wp || !wp.plugins || !wp.editPost || !wp.element || !wp.components || !wp.data) {
    return;
  }

  const { createElement: el, Fragment } = wp.element;
  const { registerPlugin } = wp.plugins;
  const { PluginDocumentSettingPanel } = wp.editPost;
  const { ToggleControl, CheckboxControl, Button, ButtonGroup, Notice } = wp.components;
  const { useSelect, useDispatch } = wp.data;

  const cfg = window.wpmdrGutenberg || {
    isPro: false,
    upgradeUrl: '#',
    defaults: {
      individualPostRemove: 1,
      individualPostRemoveDate: 1,
      individualPostRemoveAuthor: 1,
      individualPostYoastRemovePublished: 0,
      individualPostYoastRemoveModified: 0,
    },
    globalHideDate: true,
    globalHideAuthor: true,
    activeSeoPlugins: [],
    pickerUrl: '#',
  };

  const hasYoast = Array.isArray(cfg.activeSeoPlugins)
    && cfg.activeSeoPlugins.some((p) => p.slug === 'yoast');

  function getStatusLabel(mode) {
    if (mode === 'hide') return 'Hidden on This Post';
    if (mode === 'show') return 'Shown on This Post';
    if (cfg.globalHideDate && cfg.globalHideAuthor) return 'Hidden by Global Rule';
    if (cfg.globalHideDate) return 'Date Hidden (Global)';
    if (cfg.globalHideAuthor) return 'Author Hidden (Global)';
    return 'Visible (Global Rule)';
  }

  function MetaDateRemoverPanel() {
    const meta = useSelect((select) => select('core/editor').getEditedPostAttribute('meta') || {}, []);
    const { editPost } = useDispatch('core/editor');

    const mode = ['inherit', 'hide', 'show'].includes(meta.wpmdr_override_mode)
      ? meta.wpmdr_override_mode
      : 'inherit';

    const ext = Object.assign({}, cfg.defaults, meta.wpmdr_menu_extended || {});

    function updateMode(nextMode) {
      const nextExt = Object.assign({}, ext, {
        individualPostRemove: nextMode === 'hide' ? 1 : 0,
      });
      editPost({
        meta: Object.assign({}, meta, {
          wpmdr_override_mode: nextMode,
          wpmdr_menu: nextMode === 'hide' ? 1 : 0,
          wpmdr_menu_extended: nextExt,
        }),
      });
    }

    function updateExt(key, val) {
      const nextExt = Object.assign({}, ext, { [key]: val ? 1 : 0 });
      editPost({
        meta: Object.assign({}, meta, {
          wpmdr_menu_extended: nextExt,
        }),
      });
    }

    return el(
      PluginDocumentSettingPanel,
      {
        name: 'wpmdr-sidebar-panel',
        title: 'Meta & Date Remover',
        className: 'wpmdr-sidebar-panel',
      },
      el(
        'div',
        { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' } },
        el('span', { style: { fontSize: '12px', color: '#64748b' } }, 'Current status'),
        el(
          'span',
          {
            style: {
              fontSize: '11px',
              fontWeight: 600,
              background: '#f1f5f9',
              color: '#334155',
              padding: '3px 8px',
              borderRadius: '999px',
            },
          },
          getStatusLabel(mode)
        )
      ),
      !cfg.isPro &&
        el(
          Notice,
          { status: 'info', isDismissible: false },
          el('span', null, 'Per-post overrides require Pro. '),
          el('a', { href: cfg.upgradeUrl, target: '_blank', rel: 'noopener' }, 'Upgrade')
        ),
      el(
        ButtonGroup,
        { style: { display: 'flex', width: '100%', marginBottom: '8px' } },
        [
          { id: 'inherit', label: 'Inherit' },
          { id: 'hide', label: 'Always Hide' },
          { id: 'show', label: 'Always Show' },
        ].map((item) =>
          el(
            Button,
            {
              key: item.id,
              variant: mode === item.id ? 'primary' : 'secondary',
              disabled: !cfg.isPro,
              onClick: () => updateMode(item.id),
              style: { flex: 1, justifyContent: 'center', fontSize: '12px' },
            },
            item.label
          )
        )
      ),
      el(
        'p',
        { style: { fontSize: '12px', color: '#64748b', marginTop: 0, marginBottom: '14px' } },
        mode === 'inherit'
          ? 'Uses your global settings.'
          : mode === 'hide'
            ? 'Forces hiding on this post, overriding global age/category rules.'
            : 'Keeps date and author visible on this post.'
      ),
      mode === 'hide' &&
        el(
          Fragment,
          null,
          el('hr', { style: { border: 0, borderTop: '1px solid #e2e8f0', margin: '12px 0' } }),
          el('div', { style: { fontSize: '12px', fontWeight: 600, marginBottom: '8px' } }, 'Element Overrides (This Post)'),
          el(ToggleControl, {
            label: 'Hide Date',
            checked: Number(ext.individualPostRemoveDate) === 1,
            disabled: !cfg.isPro,
            onChange: (v) => updateExt('individualPostRemoveDate', v),
          }),
          el(ToggleControl, {
            label: 'Hide Author',
            checked: Number(ext.individualPostRemoveAuthor) === 1,
            disabled: !cfg.isPro,
            onChange: (v) => updateExt('individualPostRemoveAuthor', v),
          }),
          hasYoast &&
            el(
              Fragment,
              null,
              el('hr', { style: { border: 0, borderTop: '1px solid #e2e8f0', margin: '12px 0' } }),
              el(
                'div',
                { style: { fontSize: '12px', fontWeight: 600, marginBottom: '6px' } },
                'Search Engine Schema — Yoast SEO (Active)'
              ),
              el(CheckboxControl, {
                label: 'Hide Published Date',
                checked: Number(ext.individualPostYoastRemovePublished) === 1,
                disabled: !cfg.isPro,
                onChange: (v) => updateExt('individualPostYoastRemovePublished', v),
              }),
              el(CheckboxControl, {
                label: 'Hide Modified Date',
                checked: Number(ext.individualPostYoastRemoveModified) === 1,
                disabled: !cfg.isPro,
                onChange: (v) => updateExt('individualPostYoastRemoveModified', v),
              })
            )
        ),
      el(
        'div',
        { style: { marginTop: '14px', paddingTop: '10px', borderTop: '1px solid #e2e8f0' } },
        el(
          'a',
          {
            href: cfg.pickerUrl,
            style: { fontSize: '12px', fontWeight: 600, color: '#2563eb', textDecoration: 'none' },
          },
          'Open Visual Picker on this post ↗'
        )
      )
    );
  }

  registerPlugin('wpmdr-meta-date-remover', {
    render: MetaDateRemoverPanel,
    icon: 'calendar-alt',
  });
})(window.wp);
