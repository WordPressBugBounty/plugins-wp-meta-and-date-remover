(function () {
  if (window.__wpmdrInspectorLoaded) return;
  window.__wpmdrInspectorLoaded = true;

  const wpData = window.wpdata || { object_id: 0, site_url: '' };
  const IGNORED_CLASS_PATTERNS = [
    /^post-\d+$/,
    /^page-id-\d+$/,
    /^status-/,
    /^format-/,
    /^type-/,
    /^category-/,
    /^tag-/,
    /^wpmdr-/,
    /^hentry$/,
    /^has-post-thumbnail$/,
    /^sticky$/,
    /^logged-in$/,
  ];

  let enabled = false;
  let hoveredEl = null;

  // Inject outline + tooltip styles once (and hide duplicate WP admin bar inside picker iframe).
  const isPickerIframe = window.self !== window.top && window.location.search.indexOf('wpmdr_picker=1') !== -1;
  const baseStyle = document.createElement('style');
  baseStyle.textContent = `
    ${isPickerIframe ? '#wpadminbar { display: none !important; } html { margin-top: 0 !important; }' : ''}
    .wpmdr-picker-hover {
      outline: 2px dashed #2563eb !important;
      outline-offset: 2px !important;
      cursor: crosshair !important;
    }
    #wpmdr-picker-tooltip {
      position: fixed;
      z-index: 2147483647;
      background: #0f172a;
      color: #f8fafc;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      font-size: 12px;
      line-height: 1;
      padding: 6px 10px;
      border-radius: 6px;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.28);
      pointer-events: none;
      white-space: nowrap;
      display: none;
    }
  `;
  document.head.appendChild(baseStyle);

  const previewStyle = document.createElement('style');
  previewStyle.id = 'wpmdr-picker-preview-style';
  document.head.appendChild(previewStyle);

  const tooltip = document.createElement('div');
  tooltip.id = 'wpmdr-picker-tooltip';
  document.addEventListener('DOMContentLoaded', () => {
    document.body.appendChild(tooltip);
  });
  if (document.body) {
    document.body.appendChild(tooltip);
  }

  function cleanClasses(el) {
    if (!el || !el.classList) return [];
    return Array.from(el.classList).filter((cls) => {
      if (!cls || cls.length > 60) return false;
      return !IGNORED_CLASS_PATTERNS.some((re) => re.test(cls));
    });
  }

  function buildSelector(el) {
    const classes = cleanClasses(el);
    if (classes.length > 0) {
      return '.' + classes.slice(0, 2).join('.');
    }
    if (el.id && !/^post-\d+$/.test(el.id)) {
      return '#' + el.id;
    }
    const tag = el.nodeName.toLowerCase();
    if (tag === 'time') return 'time';
    return tag;
  }

  function clearHover() {
    if (hoveredEl) {
      hoveredEl.classList.remove('wpmdr-picker-hover');
      hoveredEl = null;
    }
    tooltip.style.display = 'none';
  }

  function positionTooltip(el, selector) {
    const rect = el.getBoundingClientRect();
    tooltip.textContent = `${selector} — Click to hide`;
    tooltip.style.display = 'block';
    const tipRect = tooltip.getBoundingClientRect();
    const top = Math.max(8, rect.top - tipRect.height - 8);
    const left = Math.min(window.innerWidth - tipRect.width - 8, Math.max(8, rect.left));
    tooltip.style.top = `${top}px`;
    tooltip.style.left = `${left}px`;
  }

  function onMouseOver(ev) {
    if (!enabled) return;
    const el = ev.target;
    if (!el || el === document.body || el === document.documentElement || el.id === 'wpmdr-picker-tooltip') {
      return;
    }
    if (hoveredEl && hoveredEl !== el) {
      hoveredEl.classList.remove('wpmdr-picker-hover');
    }
    hoveredEl = el;
    hoveredEl.classList.add('wpmdr-picker-hover');
    positionTooltip(el, buildSelector(el));
  }

  function onMouseOut(ev) {
    if (!enabled) return;
    if (ev.target === hoveredEl) {
      clearHover();
    }
  }

  function onClick(ev) {
    const el = ev.target;
    if (!enabled) {
      const link = el && el.closest ? el.closest('a[href]') : null;
      if (link && link.origin === window.location.origin) {
        ev.preventDefault();
        const nextUrl = new URL(link.href);
        nextUrl.searchParams.set('wpmdr_picker', '1');
        window.parent.postMessage({ type: 'wpmdrLinkClicked', target: nextUrl.toString() }, window.location.origin);
        window.location.href = nextUrl.toString();
      }
      return;
    }
    if (!el || el === document.body || el === document.documentElement) return;
    ev.preventDefault();
    ev.stopPropagation();
    const selector = buildSelector(el);
    clearHover();
    window.parent.postMessage(
      {
        type: 'wpmdrElementPicked',
        selector,
        objectId: wpData.object_id || 0,
      },
      window.location.origin
    );
  }

  function setEnabled(next) {
    enabled = Boolean(next);
    if (!enabled) {
      clearHover();
    }
  }

  document.addEventListener('mouseover', onMouseOver, true);
  document.addEventListener('mouseout', onMouseOut, true);
  document.addEventListener('click', onClick, true);

  window.addEventListener('message', (event) => {
    if (event.origin !== window.location.origin) return;
    const data = event && event.data;
    if (!data || typeof data !== 'object') return;
    if (data.type === 'wpmdrSetPickerEnabled') {
      setEnabled(data.enabled);
    } else if (data.type === 'wpmdrApplyPreviewCSS') {
      previewStyle.textContent = String(data.css || '');
    }
  });

  // Notify parent Studio that iframe is ready.
  window.parent.postMessage(
    {
      type: 'wpmdrPickerReady',
      objectId: wpData.object_id || 0,
    },
    window.location.origin
  );
})();
