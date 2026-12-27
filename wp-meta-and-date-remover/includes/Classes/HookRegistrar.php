<?php

namespace WPMDRMain\Classes;

/**
 * HookRegistrar
 *
 * Centralises all add_action / add_filter calls for the plugin.
 * Called once from WPMDRMain::boot().
 */
class HookRegistrar {
    /**
     * Register all front-end, admin, and REST API hooks.
     *
     * @param string $pluginBasename  Plugin basename from plugin_basename(__FILE__).
     */
    public function registerHooks( string $pluginBasename ) : void {
        $om = OptionsManager::getInstance();
        $options = $om->getOptions();
        // ── Block-editor sidebar & Elementor per-post controls ────────────────
        if ( !empty( $options['individualPostOption'] ) ) {
            if ( WPDateRemover::isElementorActive() ) {
                new ThirdParty\Elementor();
            }
            $gutenbergSidebar = new GutenbergSidebar();
            $gutenbergSidebar->init();
        }
        // ── Front-end CSS removal & Visual Picker rules (Free gets 1 rule) ────
        $cssRemover = CSSRemover::getInstance();
        $phpRemover = PHPRemover::getInstance();
        add_action( 'wp_head', function () use($phpRemover) {
            $phpRemover->removerFilter( 'css' );
        }, 10 );
        add_action( 'wp_head', [$cssRemover, 'applyVisualRemoverCode'], 11 );
        // ── Front-end PHP removal ─────────────────────────────────────────────
        if ( !empty( $options['removeByPHPLegacy'] ) ) {
            add_action( 'loop_start', function () use($phpRemover) {
                $phpRemover->resetFilter();
                $phpRemover->removerFilter( 'php' );
            }, 10 );
        } else {
            if ( !is_admin() ) {
                add_action( 'the_post', function () use($phpRemover) {
                    $phpRemover->resetFilter();
                    $phpRemover->removerFilter( 'php' );
                }, 10 );
            }
        }
        // ── Listing CSS exemptions (must precede block template rendering) ────
        if ( !is_admin() ) {
            add_action( 'wp', [$phpRemover, 'prepareListingExemptions'] );
        }
        // ── Block Theme (FSE) server-side removal (WP 5.8–6.9+ Block Bindings) ─
        if ( !is_admin() ) {
            add_filter(
                'render_block_core/post-date',
                [$phpRemover, 'filterRenderedBlock'],
                10,
                3
            );
            add_filter(
                'render_block_core/post-author',
                [$phpRemover, 'filterRenderedBlock'],
                10,
                3
            );
            add_filter(
                'render_block_core/post-author-name',
                [$phpRemover, 'filterRenderedBlock'],
                10,
                3
            );
        }
        // ── Plugin action links ───────────────────────────────────────────────
        $wpmdr = WPDateRemover::getInstance();
        add_filter( "plugin_action_links_{$pluginBasename}", [$wpmdr, 'additionalLinks'] );
        // MultisiteNetworkSettings::init() & maybeApplyNetworkSettings() are invoked
        // from WPMDRMain::boot() before registerHooks() so forced options apply early.
    }

    /**
     * Register all wp_ajax_* actions for the admin SPA.
     */
    public function registerAjax() : void {
        $ajax = AjaxController::getInstance();
        add_action( 'wp_ajax_wpmdr_load_options', [$ajax, 'loadOptions'] );
        add_action( 'wp_ajax_wpmdr_get_settings', [$ajax, 'getSettings'] );
        add_action( 'wp_ajax_wpmdr_update_settings', [$ajax, 'updateSettings'] );
        add_action( 'wp_ajax_wpmdr_dashboard_data', [$ajax, 'dashboardData'] );
        add_action( 'wp_ajax_wpmdr_export_settings', [$ajax, 'exportSettings'] );
        add_action( 'wp_ajax_wpmdr_import_settings', [$ajax, 'importSettings'] );
        add_action( 'wp_ajax_wpmdr_verify_post', [$ajax, 'verifyPost'] );
        add_action( 'wp_ajax_wpmdr_reset_settings', [$ajax, 'resetSettings'] );
        add_action( 'wp_ajax_wpmdr_get_post_url', [$ajax, 'getPostUrl'] );
        add_action( 'wp_ajax_wpmdr_search_content', [$ajax, 'searchContent'] );
        add_action( 'wp_ajax_wpmdr_install_sibling', [CrossPromo::class, 'ajaxInstallSibling'] );
        add_action( 'wp_ajax_wpmdr_activate_sibling', [CrossPromo::class, 'ajaxActivateSibling'] );
        add_action( 'wp_ajax_wpmdr_dismiss_promo', [CrossPromo::class, 'ajaxDismissPromo'] );
        // Backward-compatible aliases for older builds.
        add_action( 'wp_ajax_load_options', [$ajax, 'loadOptions'] );
        add_action( 'wp_ajax_get_settings', [$ajax, 'getSettings'] );
        add_action( 'wp_ajax_update_settings', [$ajax, 'updateSettings'] );
        add_action( 'wp_ajax_dashboard_data', [$ajax, 'dashboardData'] );
    }

}
