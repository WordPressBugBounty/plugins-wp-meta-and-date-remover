<?php

namespace WPMDRMain\Classes;

/**
 * SeoIntegrations
 *
 * Registers WordPress filters for third-party SEO & store schema integrations:
 *  - Yoast SEO (schema + OpenGraph)
 *  - Rank Math (schema JSON-LD + OpenGraph)
 *  - SEOPress (schema + OpenGraph)
 *  - All in One SEO / AIOSEO (schema + OpenGraph)
 *  - WooCommerce structured data
 *
 * All integrations honor per-post `wpmdr_override_mode === 'show'`.
 *
 * NOTE: `if ( wpmdr_fs()->is__premium_only() )` blocks stay inline for
 * Freemius's Free-ZIP static preprocessor.
 */
class SeoIntegrations {
    private const ARTICLE_SCHEMA_TYPES = [
        'Article',
        'NewsArticle',
        'BlogPosting',
        'TechArticle',
        'WebPage'
    ];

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
    public function yoastSeoFilter() : void {
    }

    public function yoastModifySchemaGraphPieces( array $data ) : array {
        return $data;
    }

    public function rankMathFilter() : void {
    }

    public function seopressFilter() : void {
    }

    public function aioseoFilter() : void {
    }

    public function woocommerceFilter() : void {
    }

    // ── Private helpers ───────────────────────────────────────────────────────
    private function shouldSkipForPostOverride() : bool {
        global $post;
        if ( !$post instanceof \WP_Post ) {
            return false;
        }
        if ( function_exists( 'is_singular' ) && !is_singular() ) {
            return false;
        }
        return get_post_meta( $post->ID, 'wpmdr_override_mode', true ) === 'show';
    }

    private function registerConditionalFalseFilter( string $hook, bool $enabled ) : void {
        if ( !$enabled ) {
            return;
        }
        add_filter( $hook, function ( $value ) {
            return ( $this->shouldSkipForPostOverride() ? $value : false );
        } );
    }

    private function stripSchemaEntityDates(
        array $entities,
        array $types,
        bool $removePublished,
        bool $removeModified
    ) : array {
        foreach ( $entities as $key => $entity ) {
            if ( !is_array( $entity ) || !isset( $entity['@type'] ) ) {
                continue;
            }
            if ( in_array( $entity['@type'], $types, true ) ) {
                if ( $removePublished ) {
                    unset($entities[$key]['datePublished']);
                }
                if ( $removeModified ) {
                    unset($entities[$key]['dateModified']);
                }
            }
        }
        return $entities;
    }

}
