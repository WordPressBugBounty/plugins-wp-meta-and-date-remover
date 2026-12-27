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
 * On singular views all integrations keep dates for posts with a per-post 'show'
 * override, in an excluded category, or newer than the post-age rule.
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
    /**
     * Singular posts that are exempt from removal: 'show' override, excluded category or post age.
     */
    private function shouldKeepDates() : bool {
        global $post;
        if ( !$post instanceof \WP_Post ) {
            return false;
        }
        if ( function_exists( 'is_singular' ) && !is_singular() ) {
            return false;
        }
        if ( get_post_meta( $post->ID, 'wpmdr_override_mode', true ) === 'show' ) {
            return true;
        }
        $options = OptionsManager::getInstance()->getOptions();
        $php = PHPRemover::getInstance();
        return !$php->isForcedHide( $post, $options ) && $php->isExemptByAgeOrCategory( $post, $options );
    }

    /**
     * Replace a filtered value with $replacement unless the post keeps its dates.
     *
     * @param mixed $replacement
     */
    private function registerConditionalFilter( string $hook, bool $enabled, $replacement = false ) : void {
        if ( !$enabled ) {
            return;
        }
        add_filter( $hook, function ( $value ) use($replacement) {
            return ( $this->shouldKeepDates() ? $value : $replacement );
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
            if ( array_intersect( (array) $entity['@type'], $types ) ) {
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
