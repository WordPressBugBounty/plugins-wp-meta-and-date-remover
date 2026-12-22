<?php
namespace WPMDRMain\Classes\ThirdParty;

use WPMDRMain\Classes\ThemeDetector;

class Elementor
{
    public function __construct()
    {
        add_action('elementor/documents/register_controls', [$this, 'register_document_controls']);
        add_action('elementor/editor/after_save', [$this, 'interceptSave'], 10, 2);
    }

    public function register_document_controls($document)
    {
        if (!$document instanceof \Elementor\Core\DocumentTypes\PageBase || !$document::get_property('has_elements')) {
            return;
        }

        $isNotPaying = wpmdr_fs()->is_not_paying();
        $badge       = $isNotPaying ? ' <span style="background-color:#2563eb;padding:2px 6px;color:#fff;border-radius:4px;font-size:10px;">Pro</span>' : '';

        $document->start_controls_section(
            'wpmdr_section_settings',
            [
                'label' => sprintf(__('Meta & Date Remover%s', 'wp-meta-and-date-remover'), $badge),
                'tab'   => \Elementor\Controls_Manager::TAB_SETTINGS,
            ]
        );

        if ($isNotPaying) {
            $document->add_control(
                'wpmdr_upgrade_to_pro_info',
                [
                    'type' => \Elementor\Controls_Manager::RAW_HTML,
                    'raw'  => '<p style="color:#64748b;font-size:12px;">Per-page overrides require WP Meta and Date Remover Pro.</p>',
                ]
            );
        }

        $document->add_control(
            'wpmdr_override_mode',
            [
                'label'   => esc_html__('Visibility rule', 'wp-meta-and-date-remover'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'inherit' => esc_html__('Inherit Global Rule', 'wp-meta-and-date-remover'),
                    'hide'    => esc_html__('Always Hide on This Page', 'wp-meta-and-date-remover'),
                    'show'    => esc_html__('Always Show on This Page', 'wp-meta-and-date-remover'),
                ],
                'default' => 'inherit',
            ]
        );

        $document->add_control(
            'wpmdr_remove_date',
            [
                'label'        => esc_html__('Hide Date', 'wp-meta-and-date-remover'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'wp-meta-and-date-remover'),
                'label_off'    => __('No', 'wp-meta-and-date-remover'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['wpmdr_override_mode' => 'hide'],
            ]
        );

        $document->add_control(
            'wpmdr_remove_author',
            [
                'label'        => esc_html__('Hide Author', 'wp-meta-and-date-remover'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => __('Yes', 'wp-meta-and-date-remover'),
                'label_off'    => __('No', 'wp-meta-and-date-remover'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['wpmdr_override_mode' => 'hide'],
            ]
        );

        $activeSeo = ThemeDetector::getInstance()->getActiveSeoPlugins();
        $hasYoast  = false;
        foreach ($activeSeo as $seo) {
            if ($seo['slug'] === 'yoast') {
                $hasYoast = true;
                break;
            }
        }

        if ($hasYoast) {
            $document->add_control(
                'wpmdr_remove_yoast_datePublished',
                [
                    'label'        => esc_html__('Hide Yoast Published Date', 'wp-meta-and-date-remover'),
                    'type'         => \Elementor\Controls_Manager::SWITCHER,
                    'label_on'     => __('Yes', 'wp-meta-and-date-remover'),
                    'label_off'    => __('No', 'wp-meta-and-date-remover'),
                    'return_value' => 'yes',
                    'default'      => 'no',
                    'condition'    => ['wpmdr_override_mode' => 'hide'],
                ]
            );

            $document->add_control(
                'wpmdr_remove_yoast_dateModified',
                [
                    'label'        => esc_html__('Hide Yoast Modified Date', 'wp-meta-and-date-remover'),
                    'type'         => \Elementor\Controls_Manager::SWITCHER,
                    'label_on'     => __('Yes', 'wp-meta-and-date-remover'),
                    'label_off'    => __('No', 'wp-meta-and-date-remover'),
                    'return_value' => 'yes',
                    'default'      => 'no',
                    'condition'    => ['wpmdr_override_mode' => 'hide'],
                ]
            );
        }

        if ($isNotPaying) {
            $upgradeUrl = esc_url(wpmdr_fs()->get_upgrade_url());
            $document->add_control(
                'wpmdr_upgrade_to_pro',
                [
                    'type' => \Elementor\Controls_Manager::RAW_HTML,
                    'raw'  => '<div style="text-align:center;padding-top:8px;"><a style="display:inline-block;background-color:#2563eb;padding:6px 14px;color:#fff;border-radius:6px;text-decoration:none;font-size:12px;" href="' . $upgradeUrl . '" target="_blank">Upgrade to Pro</a></div>',
                ]
            );
        }

        $document->end_controls_section();
    }

    public function interceptSave($post_id, $editor_data)
    {
        $pageSettings = get_post_meta($post_id, '_elementor_page_settings', true);
        if (empty($pageSettings) || !is_array($pageSettings)) {
            return;
        }

        $mode = isset($pageSettings['wpmdr_override_mode']) ? $pageSettings['wpmdr_override_mode'] : '';
        if (!in_array($mode, ['inherit', 'hide', 'show'], true)) {
            $legacy = isset($pageSettings['wpmdr_remove_meta_and_date']) ? $pageSettings['wpmdr_remove_meta_and_date'] : '';
            $mode   = ($legacy === 'yes') ? 'hide' : 'inherit';
        }

        $blockEditorSettings = array(
            'individualPostRemove'               => ($mode === 'hide') ? 1 : 0,
            'individualPostRemoveDate'           => (isset($pageSettings['wpmdr_remove_date']) && $pageSettings['wpmdr_remove_date'] === 'yes') ? 1 : 0,
            'individualPostRemoveAuthor'         => (isset($pageSettings['wpmdr_remove_author']) && $pageSettings['wpmdr_remove_author'] === 'yes') ? 1 : 0,
            'individualPostYoastRemovePublished' => (isset($pageSettings['wpmdr_remove_yoast_datePublished']) && $pageSettings['wpmdr_remove_yoast_datePublished'] === 'yes') ? 1 : 0,
            'individualPostYoastRemoveModified'  => (isset($pageSettings['wpmdr_remove_yoast_dateModified']) && $pageSettings['wpmdr_remove_yoast_dateModified'] === 'yes') ? 1 : 0,
        );

        update_post_meta($post_id, 'wpmdr_override_mode', $mode);
        update_post_meta($post_id, 'wpmdr_menu_extended', $blockEditorSettings);
        update_post_meta($post_id, 'wpmdr_menu', $blockEditorSettings['individualPostRemove']);
    }
}
