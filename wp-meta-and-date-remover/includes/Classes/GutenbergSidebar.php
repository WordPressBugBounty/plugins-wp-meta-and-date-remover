<?php
namespace WPMDRMain\Classes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registers the Gutenberg (Block Editor) sidebar panel
 * for 3-state per-post WP Meta and Date Remover controls.
 */
class GutenbergSidebar
{
    public function init()
    {
        add_action('init', array($this, 'registerMeta'));
        add_action('enqueue_block_editor_assets', array($this, 'enqueueAssets'));
    }

    public function registerMeta()
    {
        $options   = OptionsManager::getInstance()->getOptions();
        $postTypes = isset($options['targetPostTypes']) && is_array($options['targetPostTypes'])
            ? $options['targetPostTypes']
            : array('post');

        foreach ($postTypes as $postType) {
            register_post_meta($postType, 'wpmdr_override_mode', array(
                'show_in_rest'  => true,
                'single'        => true,
                'type'          => 'string',
                'default'       => 'inherit',
                'auth_callback' => function () {
                    return current_user_can('edit_posts');
                },
            ));

            register_post_meta($postType, 'wpmdr_menu', array(
                'show_in_rest'  => true,
                'single'        => true,
                'type'          => 'integer',
                'default'       => !empty($options['individualPostDefault']) ? 1 : 0,
                'auth_callback' => function () {
                    return current_user_can('edit_posts');
                },
            ));

            register_post_meta($postType, 'wpmdr_menu_extended', array(
                'show_in_rest'  => array(
                    'schema' => array(
                        'type'       => 'object',
                        'properties' => array(
                            'individualPostRemove'               => array('type' => 'integer'),
                            'individualPostRemoveDate'           => array('type' => 'integer'),
                            'individualPostRemoveAuthor'         => array('type' => 'integer'),
                            'individualPostYoastRemovePublished' => array('type' => 'integer'),
                            'individualPostYoastRemoveModified'  => array('type' => 'integer'),
                        ),
                    ),
                ),
                'single'        => true,
                'type'          => 'object',
                'default'       => IndividualPostManager::getInstance()->individualPostOptionDefaults(),
                'auth_callback' => function () {
                    return current_user_can('edit_posts');
                },
            ));
        }
    }

    public function enqueueAssets()
    {
        global $post;

        if (!$post) {
            return;
        }

        $options = OptionsManager::getInstance()->getOptions();
        if (empty($options['individualPostOption'])) {
            return;
        }

        $targetTypes = isset($options['targetPostTypes']) && is_array($options['targetPostTypes'])
            ? $options['targetPostTypes']
            : array('post');
        if (!in_array(get_post_type($post), $targetTypes, true)) {
            return;
        }

        $scriptPath = WPMDR_DIR . 'assets/js/gutenberg-sidebar.js';
        $scriptVer  = file_exists($scriptPath) ? (string) filemtime($scriptPath) : WPMDR_VERSION;

        wp_enqueue_script(
            'wpmdr-gutenberg-sidebar',
            WPMDR_URL . 'assets/js/gutenberg-sidebar.js',
            array('wp-plugins', 'wp-edit-post', 'wp-components', 'wp-data', 'wp-element', 'wp-i18n'),
            $scriptVer,
            true
        );

        $activeSeo = ThemeDetector::getInstance()->getActiveSeoPlugins();
        $pickerUrl = admin_url('options-general.php?page=wp-meta-and-date-remover.php#/visual-picker?post_id=' . intval($post->ID));

        wp_localize_script('wpmdr-gutenberg-sidebar', 'wpmdrGutenberg', array(
            'isPro'            => !wpmdr_fs()->is_not_paying(),
            'upgradeUrl'       => wpmdr_fs()->get_upgrade_url(),
            'defaults'         => IndividualPostManager::getInstance()->individualPostOptionDefaults(),
            'globalHideDate'   => !empty($options['removeDate']),
            'globalHideAuthor' => !empty($options['removeAuthor']),
            'activeSeoPlugins' => $activeSeo,
            'pickerUrl'        => $pickerUrl,
        ));
    }
}
