<?php

namespace WPMDRMain\Classes;

/**
 * IndividualPostManager
 *
 * Helper managing per-post override defaults, extended meta bootstrap,
 * Elementor page-settings sync, and programmatic per-post API helpers.
 * (Legacy Classic Editor meta box was removed in favor of GutenbergSidebar.)
 */
class IndividualPostManager {
    private static $instance = null;

    public static function getInstance() : self {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
    }

    // ── Public API ────────────────────────────────────────────────────────────
    /**
     * Return the default extended individual-post option array.
     * Honours the global individualPostDefault setting.
     */
    public function individualPostOptionDefaults() : array {
        $options = OptionsManager::getInstance()->getOptions();
        $defaultValue = ( $options['individualPostDefault'] ? 1 : 0 );
        return [
            'individualPostRemove'               => $defaultValue,
            'individualPostRemoveDate'           => 1,
            'individualPostRemoveAuthor'         => 1,
            'individualPostYoastRemovePublished' => $defaultValue,
            'individualPostYoastRemoveModified'  => $defaultValue,
        ];
    }

    /**
     * Retrieve and—if missing—bootstrap the extended individual options for a post.
     *
     * @param int $postId
     * @return array [wpmdr_menu value, wpmdr_menu_extended array]
     */
    public function getAndPopulateExtendedIndvOptions( int $postId ) : array {
        $value = get_post_meta( $postId, 'wpmdr_menu', true );
        $value_extended = get_post_meta( $postId, 'wpmdr_menu_extended', true );
        if ( empty( $value_extended ) && !empty( $value ) && $value != 0 ) {
            $defaults = $this->individualPostOptionDefaults();
            add_post_meta(
                $postId,
                'wpmdr_menu_extended',
                $defaults,
                true
            );
            $value_extended = $defaults;
        }
        return [$value, $value_extended];
    }

    /**
     * Sync the WPMDR individual options into Elementor page settings meta.
     *
     * @param int   $postid
     * @param array $data Extended options array.
     */
    public function updateElementorOptionToPost( int $postid, array $data, string $mode = 'inherit' ) : void {
    }

    /**
     * Programmatically enable the individual option for a post (API helper).
     *
     * @param int $postId
     */
    public function addIndividualPostOption( int $postId ) : void {
        add_post_meta(
            $postId,
            'wpmdr_menu',
            1,
            true
        );
    }

}
