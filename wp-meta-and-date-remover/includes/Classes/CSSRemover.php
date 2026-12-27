<?php

namespace WPMDRMain\Classes;

/**
 * CSSRemover
 *
 * Handles all CSS-based date/meta removal:
 *  - Auto-applying categorized ThemeDetector selectors honoring removeDate / removeAuthor.
 *  - Outputting user-defined CSS on wp_head.
 *  - Suppressing CSS output on singular posts with an explicit "Always Show" override.
 *  - Outputting visual-remover rules (1 Free site-wide rule; unlimited + per-page in Pro).
 *  - Sanitizing raw CSS strings before output.
 */
class CSSRemover {
    public const FREE_VISUAL_RULE_LIMIT = 1;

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
     * Echo the main CSS block (auto-detected theme/builder CSS + user CSS).
     * Hooked to wp_head via PHPRemover::removerFilter('css').
     *
     * @param array|null $contentTypes Subset of ['date','author']; null uses global options.
     * @param bool       $keepExempt   Skip posts marked wpmdr-keep-date / wpmdr-keep-author.
     */
    public function removeWithCSS( ?array $contentTypes = null, bool $keepExempt = false ) : void {
        $options = OptionsManager::getInstance()->getOptions();
        if ( empty( $options['removeByCSS'] ) ) {
            return;
        }
        $includeDate = !empty( $options['removeDate'] );
        $includeAuthor = !empty( $options['removeAuthor'] );
        if ( is_array( $contentTypes ) ) {
            $includeDate = $includeDate && in_array( 'date', $contentTypes, true );
            $includeAuthor = $includeAuthor && in_array( 'author', $contentTypes, true );
        }
        if ( !$includeDate && !$includeAuthor ) {
            return;
        }
        // Auto-apply categorized theme & builder selectors (zero manual copy/paste needed).
        $autoCss = '';
        if ( class_exists( ThemeDetector::class ) ) {
            $autoCss = ThemeDetector::getInstance()->getAutoDetectedCSS( $includeDate, $includeAuthor, $keepExempt );
        }
        $userCss = ( isset( $options['cssCode'] ) ? (string) $options['cssCode'] : '' );
        $css = trim( $autoCss . "\n" . $this->sanitizeCSS( $userCss ) );
        if ( $css === '' ) {
            return;
        }
        echo "<style id=\"wpmdr-css\">/* CSS added by WP Meta and Date Remover */\n" . $css . "\n</style>";
    }

    /**
     * Echo visual-remover rules on wp_head.
     * - Free: enforces max 1 site-wide rule from visualRemoverCSS (ignores per-page classMap).
     * - Pro: outputs all visualRemoverCSS rules + per-page visualRemoverClassMap overrides.
     */
    public function applyVisualRemoverCode() : void {
        $options = OptionsManager::getInstance()->getOptions();
        $output = '';
        $globalCss = ( isset( $options['visualRemoverCSS'] ) ? (string) $options['visualRemoverCSS'] : '' );
        $handledProVisual = false;
        if ( !$handledProVisual ) {
            // Option B: 1 Free site-wide Visual Picker rule.
            $firstRule = $this->extractFirstCSSRule( $globalCss );
            if ( $firstRule !== '' ) {
                $output .= $this->sanitizeCSS( $firstRule );
            }
        }
        $output = trim( $output );
        if ( $output === '' ) {
            return;
        }
        echo "<style id=\"wpmdr-visual-remover\">/* Added by visual remover */\n" . $output . "\n</style>";
    }

    /**
     * Count individual CSS rule blocks inside a CSS string.
     */
    public function countCSSRules( string $css ) : int {
        $stripped = trim( (string) preg_replace( '/\\/\\*.*?\\*\\//s', '', $css ) );
        if ( $stripped === '' ) {
            return 0;
        }
        return preg_match_all( '/[^{}]+\\{[^{}]*\\}/', $stripped );
    }

    /**
     * Return only the first valid CSS rule block (used to enforce Free 1-rule limit).
     */
    public function extractFirstCSSRule( string $css ) : string {
        $stripped = trim( (string) preg_replace( '/\\/\\*.*?\\*\\//s', '', $css ) );
        if ( $stripped === '' ) {
            return '';
        }
        if ( preg_match( '/[^{}]+\\{[^{}]*\\}/', $stripped, $matches ) ) {
            return trim( $matches[0] );
        }
        return '';
    }

    /**
     * Sanitize a class/selector entry from visualRemoverClassMap.
     * Supports single class names ("posted-on") or compound class selectors (".posted-on.date").
     */
    public function sanitizeSelector( string $raw ) : string {
        $raw = trim( $raw );
        if ( $raw === '' ) {
            return '';
        }
        // Strip leading dots/spaces, keep safe CSS class/element characters.
        if ( strpos( $raw, '.' ) === 0 || strpos( $raw, '[' ) === 0 ) {
            $cleaned = preg_replace( '/[^a-zA-Z0-9_\\-\\.\\[\\]="\'\\s>+~:]/', '', $raw );
            return trim( (string) $cleaned );
        }
        $safeClass = preg_replace( '/[^a-zA-Z0-9_\\-]/', '', $raw );
        return ( $safeClass !== '' ? '.' . $safeClass : '' );
    }

    // ── Private helpers ───────────────────────────────────────────────────────
    /**
     * Sanitize a CSS string to prevent XSS vectors.
     *
     * Strips: expression(), url(javascript:), @import, behavior,
     * -moz-binding, </style> tag breakouts, and dangerous HTML tags.
     *
     * @param string $css Raw CSS string.
     * @return string Sanitized CSS.
     */
    public function sanitizeCSS( string $css ) : string {
        if ( empty( $css ) ) {
            return '';
        }
        $css = preg_replace( '/<\\s*\\/\\s*style\\s*>/i', '', $css );
        $css = preg_replace( '/<\\s*(script|link|iframe|object|embed|form|input|svg|img)[^>]*>/i', '', $css );
        $css = preg_replace( '/expression\\s*\\(/i', '/* blocked */(', $css );
        $css = preg_replace( '/url\\s*\\(\\s*["\']?\\s*(javascript|data\\s*:\\s*text\\/html)/i', 'url(/* blocked */', $css );
        $css = preg_replace( '/@import/i', '/* @import blocked */', $css );
        $css = preg_replace( '/behavior\\s*:/i', '/* behavior blocked */:', $css );
        $css = preg_replace( '/-moz-binding\\s*:/i', '/* moz-binding blocked */:', $css );
        return $css;
    }

}
