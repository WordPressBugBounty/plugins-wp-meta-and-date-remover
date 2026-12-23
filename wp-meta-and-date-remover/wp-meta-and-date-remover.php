<?php

/**
 * Plugin Name: WP Meta and Date remover
 * Plugin URI: https://wordpress.org/plugins/wp-meta-and-date-remover/
 * Description: Remove post dates, hide author names, and strip schema timestamps across classic themes, Block Themes (FSE), page builders, SEO plugins, and the REST API.
 * Author: Prasad Kirpekar
 * Author URI: https://profiles.wordpress.org/prasadkirpekar/
 * Version: 3.1.0
 * Text Domain: wp-meta-and-date-remover
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
define( 'WPMDR_URL', plugin_dir_url( __FILE__ ) );
define( 'WPMDR_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPMDR_VERSION', '3.1.0' );
if ( function_exists( 'wpmdr_fs' ) ) {
    wpmdr_fs()->set_basename( false, __FILE__ );
} else {
    if ( !function_exists( 'wpmdr_fs' ) ) {
        // Create a helper function for easy SDK access.
        function wpmdr_fs() {
            global $wpmdr_fs;
            if ( !isset( $wpmdr_fs ) ) {
                // Include Freemius SDK.
                require_once dirname( __FILE__ ) . '/freemius/start.php';
                $wpmdr_fs = fs_dynamic_init( array(
                    'id'               => '6753',
                    'slug'             => 'wp-meta-and-date-remover',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_6bc68a469d4ab171bcc3dc4717f42',
                    'is_premium'       => false,
                    'premium_suffix'   => 'Pro',
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    'has_affiliation'  => 'selected',
                    'menu'             => array(
                        'slug'    => 'wp-meta-and-date-remover.php',
                        'support' => false,
                        'parent'  => array(
                            'slug' => 'options-general.php',
                        ),
                    ),
                    'is_live'          => true,
                    'is_org_compliant' => true,
                ) );
            }
            return $wpmdr_fs;
        }

        // Init Freemius.
        wpmdr_fs();
        // Signal that SDK was initiated.
        do_action( 'wpmdr_fs_loaded' );
    }
    class WPMDRMain {
        public function boot() {
            $this->loadClasses();
            \WPMDRMain\Classes\Activator::checkMigration();
            if ( is_multisite() ) {
                $netSettings = new \WPMDRMain\Classes\MultisiteNetworkSettings();
                $netSettings->init();
                // Apply forced network overrides before HookRegistrar reads wpmdr_settings.
                $netSettings->maybeApplyNetworkSettings();
            }
            $this->renderMenu();
            $hookRegistrar = new \WPMDRMain\Classes\HookRegistrar();
            $hookRegistrar->registerHooks( plugin_basename( __FILE__ ) );
            $hookRegistrar->registerAjax();
        }

        public function loadClasses() {
            require WPMDR_DIR . 'includes/autoload.php';
        }

        public function renderMenu() {
            add_action( 'admin_menu', function () {
                if ( !current_user_can( 'manage_options' ) ) {
                    return;
                }
                add_options_page(
                    'WP Meta and Date Remover',
                    'WP Meta and Date Remover',
                    'manage_options',
                    basename( __FILE__ ),
                    array($this, 'renderAdminPage')
                );
            } );
        }

        public function renderAdminPage() {
            $loadAssets = new \WPMDRMain\Classes\LoadAssets();
            $loadAssets->enqueueAssets();
            $ajax_nonce = wp_create_nonce( 'wpmdr_ajax_nonce' );
            $td = \WPMDRMain\Classes\ThemeDetector::getInstance();
            $WPMDR = apply_filters( 'WPMDR/admin_app_vars', array(
                'assets_url'             => WPMDR_URL . 'assets/',
                'ajaxurl'                => admin_url( 'admin-ajax.php' ),
                'is_pro'                 => !wpmdr_fs()->is_not_paying(),
                'upgrade_url'            => wpmdr_fs()->get_upgrade_url(),
                'account_url'            => wpmdr_fs()->get_account_url(),
                'plugin_version'         => WPMDR_VERSION,
                'site_url'               => site_url(),
                'is_free'                => $this->isFreePlugin(),
                'nonce'                  => $ajax_nonce,
                'free_visual_rule_limit' => \WPMDRMain\Classes\CSSRemover::FREE_VISUAL_RULE_LIMIT,
                'active_seo_plugins'     => $td->getActiveSeoPlugins(),
                'active_cache_plugins'   => $td->getActiveCachePlugins(),
                'cross_promo'            => \WPMDRMain\Classes\CrossPromo::getClientConfig(),
            ) );
            wp_localize_script( 'WPMDR-script-boot', 'WPMDRAdmin', $WPMDR );
            echo '<div id="wpmdr-app" class="wpmdr-admin-page"></div>';
        }

        public function isFreePlugin() {
            return true;
        }

    }

    function wpmdr_custom_hide() {
        if ( get_option( 'wpmdr_custom_hide', "1" ) == "1" ) {
            return false;
        }
        return true;
    }

    function wpmdr_enqueue_picker_script() {
        // Load inspector.js only inside Visual Picker preview mode for administrators.
        if ( !current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( !isset( $_GET['wpmdr_picker'] ) || $_GET['wpmdr_picker'] !== '1' ) {
            return;
        }
        $inspectorPath = WPMDR_DIR . 'assets/js/inspector.js';
        $inspectorVer = ( file_exists( $inspectorPath ) ? (string) filemtime( $inspectorPath ) : WPMDR_VERSION );
        wp_enqueue_script(
            'wpmdr-inspector',
            WPMDR_URL . 'assets/js/inspector.js',
            array(),
            $inspectorVer,
            true
        );
        wp_localize_script( 'wpmdr-inspector', 'wpdata', [
            'object_id' => get_queried_object_id(),
            'site_url'  => site_url(),
        ] );
    }

    add_action( 'wp_enqueue_scripts', 'wpmdr_enqueue_picker_script' );
    // Register activation hook
    register_activation_hook( __FILE__, array('\\WPMDRMain\\Classes\\Activator', 'activate') );
    ( new WPMDRMain() )->boot();
}