<?php
namespace WPMDRMain\Classes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Theme, Page Builder, SEO Plugin & Cache Auto-Detection
 *
 * Detects the active WordPress theme, page builders, SEO/schema plugins,
 * and caching plugins. Splits CSS selectors into date / author / container
 * groups so disabling "Remove Author" does not accidentally hide author
 * elements alongside dates.
 *
 * @since 3.0.0
 */
class ThemeDetector
{
    private const BLOCK_THEME_SELECTORS = array(
        'date'      => array('.wp-block-post-date'),
        'author'    => array('.wp-block-post-author', '.wp-block-post-author__name', '.wp-block-post-author-name'),
        'container' => array('.wp-block-post-terms'),
    );

    private static $instance = null;

    /** @var array<string, array{date: string[], author: string[], container: string[]}>|null */
    private static $bundledThemesCache = null;

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {}

    /**
     * Load bundled classic theme selector definitions from includes/data/theme-selectors.json.
     * Cached in memory for the duration of the request.
     *
     * @return array<string, array{date: string[], author: string[], container: string[]}>
     */
    private function getBundledThemeSelectors(): array
    {
        if (self::$bundledThemesCache !== null) {
            return self::$bundledThemesCache;
        }

        $path = dirname(__DIR__) . '/data/theme-selectors.json';
        if (!file_exists($path) || !is_readable($path)) {
            self::$bundledThemesCache = array();
            return self::$bundledThemesCache;
        }

        $raw = file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            self::$bundledThemesCache = array();
            return self::$bundledThemesCache;
        }

        $normalized = array();
        foreach ($decoded as $slug => $entry) {
            if (!is_string($slug) || !is_array($entry)) {
                continue;
            }
            $normalized[strtolower($slug)] = array(
                'date'      => $this->normalizeSelectorList($entry['date'] ?? array()),
                'author'    => $this->normalizeSelectorList($entry['author'] ?? array()),
                'container' => $this->normalizeSelectorList($entry['container'] ?? array()),
            );
        }

        self::$bundledThemesCache = $normalized;
        return self::$bundledThemesCache;
    }

    /**
     * Normalize a selector array to unique non-empty strings.
     *
     * @param mixed $list
     * @return string[]
     */
    private function normalizeSelectorList($list): array
    {
        if (!is_array($list)) {
            return array();
        }
        $clean = array();
        foreach ($list as $item) {
            if (!is_string($item)) {
                continue;
            }
            $trimmed = trim($item);
            if ($trimmed !== '') {
                $clean[] = $trimmed;
            }
        }
        return array_values(array_unique($clean));
    }

    /**
     * Get categorized CSS selectors for a theme slug.
     * Merges hand-curated overrides with the bundled top-200 classic themes JSON.
     *
     * @param string $slug Theme stylesheet slug (lowercase).
     * @return array{date: string[], author: string[], container: string[]}
     */
    public function getCategorizedSelectorsForTheme(string $slug): array
    {
        $slug = strtolower(trim($slug));
        if ($slug === '') {
            return array('date' => array(), 'author' => array(), 'container' => array());
        }

        $curated = array(
            'astra' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline'),
                'container' => array('.cat-links', '.entry-meta', '.entry-footer', '.ast-blog-single-element .post-meta', '.ast-header-entry-meta'),
            ),
            'generatepress' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline'),
                'container' => array('.entry-meta', '.entry-footer', '.inside-article .entry-meta', '.cat-links', '.comments-link'),
            ),
            'oceanwp' => array(
                'date'      => array('.blog-entry-date', '.meta-date'),
                'author'    => array('.blog-entry-author'),
                'container' => array('.blog-entry-comments', '.blog-entry-category', '.post-meta', '.entry-meta'),
            ),
            'twentytwentyfive'  => self::BLOCK_THEME_SELECTORS,
            'twentytwentyfour'  => self::BLOCK_THEME_SELECTORS,
            'twentytwentythree' => self::BLOCK_THEME_SELECTORS,
            'twentytwentytwo'   => self::BLOCK_THEME_SELECTORS,
            'twentytwentyone' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline'),
                'container' => array('.entry-footer', '.entry-meta', '.cat-links', '.tags-links'),
            ),
            'twentytwenty' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline'),
                'container' => array('.post-meta', '.post-meta-wrapper', '.entry-footer'),
            ),
            'twentynineteen' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline'),
                'container' => array('.entry-meta', '.entry-footer', '.cat-links'),
            ),
            'twentyseventeen' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline'),
                'container' => array('.entry-meta', '.entry-footer', '.cat-links', '.tags-links'),
            ),
            'kadence' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline', '.entry-author'),
                'container' => array('.entry-meta', '.entry-footer', '.post-meta'),
            ),
            'neve' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline'),
                'container' => array('.nv-meta-list', '.entry-meta', '.entry-footer'),
            ),
            'blocksy' => array(
                'date'      => array('[data-date]'),
                'author'    => array('[data-author]'),
                'container' => array('.entry-meta', '.post-meta', '.entry-footer'),
            ),
            'hello-elementor' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline'),
                'container' => array('.entry-meta', '.entry-footer', '.elementor-post-info', '.elementor-post__meta-data'),
            ),
            'storefront' => array(
                'date'      => array('.posted-on'),
                'author'    => array('.byline'),
                'container' => array('.entry-meta', '.entry-footer', '.cat-links', '.tags-links'),
            ),
        );

        $bundled = $this->getBundledThemeSelectors();
        $hasCurated = isset($curated[$slug]);
        $hasBundled = isset($bundled[$slug]);

        if (!$hasCurated && !$hasBundled) {
            return array('date' => array(), 'author' => array(), 'container' => array());
        }

        if ($hasCurated && !$hasBundled) {
            return $curated[$slug];
        }

        if (!$hasCurated && $hasBundled) {
            return $bundled[$slug];
        }

        return array(
            'date'      => array_values(array_unique(array_merge($curated[$slug]['date'], $bundled[$slug]['date']))),
            'author'    => array_values(array_unique(array_merge($curated[$slug]['author'], $bundled[$slug]['author']))),
            'container' => array_values(array_unique(array_merge($curated[$slug]['container'], $bundled[$slug]['container']))),
        );
    }

    /**
     * Get categorized CSS selectors for a page builder slug.
     *
     * @param string $slug Builder identifier.
     * @return array{date: string[], author: string[], container: string[]}
     */
    public function getCategorizedSelectorsForBuilder(string $slug): array
    {
        $map = array(
            'elementor' => array(
                'date'      => array('.elementor-post-info__item--type-date'),
                'author'    => array('.elementor-post-info__item--type-author'),
                'container' => array('.elementor-post-info', '.elementor-post__meta-data', '.elementor-widget-theme-post-info .elementor-icon-list-item'),
            ),
            'divi' => array(
                'date'      => array('.et_pb_member_post_date'),
                'author'    => array(),
                'container' => array('.et_pb_post_meta', '.et_pb_post_content .post-meta', '.et_pb_blog_extra .post-meta'),
            ),
            'beaver-builder' => array(
                'date'      => array('.fl-post-meta-date'),
                'author'    => array('.fl-post-meta-author'),
                'container' => array('.fl-post-meta', '.fl-module-post-grid .fl-post-grid-meta'),
            ),
        );

        if (isset($map[$slug])) {
            return $map[$slug];
        }
        return array('date' => array(), 'author' => array(), 'container' => array());
    }

    /**
     * Flat CSS selectors mapped to a given theme slug (backward-compatible).
     *
     * @param string $slug Theme stylesheet slug (lowercase).
     * @return array CSS selector strings.
     */
    private function getSelectorsForTheme($slug)
    {
        $cat = $this->getCategorizedSelectorsForTheme((string) $slug);
        return array_values(array_unique(array_merge($cat['date'], $cat['author'], $cat['container'])));
    }

    /**
     * Flat CSS selectors mapped to a given page builder slug (backward-compatible).
     *
     * @param string $slug Builder identifier.
     * @return array CSS selector strings.
     */
    private function getSelectorsForBuilder($slug)
    {
        $cat = $this->getCategorizedSelectorsForBuilder((string) $slug);
        return array_values(array_unique(array_merge($cat['date'], $cat['author'], $cat['container'])));
    }

    /**
     * Get the active theme stylesheet slug (lowercase).
     */
    public function getActiveThemeSlug()
    {
        $theme = wp_get_theme();
        return strtolower($theme->get_stylesheet());
    }

    /**
     * Get the parent theme slug if using a child theme.
     */
    public function getParentThemeSlug()
    {
        $theme = wp_get_theme();
        if ($theme->parent()) {
            return strtolower($theme->parent()->get_stylesheet());
        }
        return '';
    }

    /**
     * Detect active page builders and return their slugs.
     */
    public function getActiveBuilders()
    {
        $builders = array();

        if (WPDateRemover::isElementorActive()) {
            $builders[] = 'elementor';
        }

        $template = strtolower(wp_get_theme()->get_template());
        if ($template === 'divi'
            || PluginEnvironment::isAnyActive(array('divi-builder/divi-builder.php'))) {
            $builders[] = 'divi';
        }

        if (PluginEnvironment::isAnyActive(array(
            'beaver-builder-lite-version/fl-builder.php',
            'bb-plugin/fl-builder.php',
        ))) {
            $builders[] = 'beaver-builder';
        }

        return $builders;
    }

    /**
     * Detect active SEO / structured-data plugins supported by SeoIntegrations.
     *
     * @return array<int, array{slug: string, name: string}>
     */
    public function getActiveSeoPlugins(): array
    {
        $detected = array();

        if (PluginEnvironment::isAnyActive(array('wordpress-seo/wp-seo.php', 'wordpress-seo-premium/wp-seo-premium.php'))) {
            $detected[] = array('slug' => 'yoast', 'name' => 'Yoast SEO');
        }
        if (PluginEnvironment::isAnyActive(array('seo-by-rank-math/rank-math.php'))) {
            $detected[] = array('slug' => 'rankmath', 'name' => 'Rank Math');
        }
        if (PluginEnvironment::isAnyActive(array('wp-seopress/seopress.php', 'wp-seopress-pro/seopress-pro.php'))) {
            $detected[] = array('slug' => 'seopress', 'name' => 'SEOPress');
        }
        if (PluginEnvironment::isAnyActive(array('all-in-one-seo-pack/all_in_one_seo_pack.php', 'all-in-one-seo-pack-pro/all_in_one_seo_pack.php', 'aioseo/aioseo.php'))) {
            $detected[] = array('slug' => 'aioseo', 'name' => 'All in One SEO');
        }
        if (PluginEnvironment::isAnyActive(array('woocommerce/woocommerce.php'))) {
            $detected[] = array('slug' => 'woocommerce', 'name' => 'WooCommerce');
        }

        return $detected;
    }

    /**
     * Detect active page-caching plugins so we can remind users to purge cache after saving.
     *
     * @return array<int, array{slug: string, name: string}>
     */
    public function getActiveCachePlugins(): array
    {
        $map = array(
            'wp-rocket/wp-rocket.php'             => array('slug' => 'wp-rocket', 'name' => 'WP Rocket'),
            'litespeed-cache/litespeed-cache.php' => array('slug' => 'litespeed', 'name' => 'LiteSpeed Cache'),
            'w3-total-cache/w3-total-cache.php'   => array('slug' => 'w3tc', 'name' => 'W3 Total Cache'),
            'wp-super-cache/wp-cache.php'         => array('slug' => 'wp-super-cache', 'name' => 'WP Super Cache'),
            'wp-fastest-cache/wpFastestCache.php' => array('slug' => 'wp-fastest-cache', 'name' => 'WP Fastest Cache'),
            'sg-cachepress/sg-cachepress.php'     => array('slug' => 'siteground-optimizer', 'name' => 'Speed Optimizer'),
            'autoptimize/autoptimize.php'         => array('slug' => 'autoptimize', 'name' => 'Autoptimize'),
        );

        $detected = array();
        foreach ($map as $pluginFile => $meta) {
            if (PluginEnvironment::isAnyActive(array($pluginFile))) {
                $detected[] = $meta;
            }
        }
        return $detected;
    }

    /**
     * Get categorized theme selectors for the active theme (falls back to parent).
     *
     * @return array{date: string[], author: string[], container: string[]}
     */
    public function getCategorizedThemeSelectors(): array
    {
        $cat = $this->getCategorizedSelectorsForTheme($this->getActiveThemeSlug());
        if (empty($cat['date']) && empty($cat['author']) && empty($cat['container'])) {
            $parentSlug = $this->getParentThemeSlug();
            if ($parentSlug) {
                $cat = $this->getCategorizedSelectorsForTheme($parentSlug);
            }
        }
        // Fallback for any custom or third-party WordPress Block Theme (FSE).
        if (empty($cat['date']) && empty($cat['author']) && function_exists('wp_is_block_theme') && wp_is_block_theme()) {
            $cat = array(
                'date'      => self::BLOCK_THEME_SELECTORS['date'],
                'author'    => self::BLOCK_THEME_SELECTORS['author'],
                'container' => array(),
            );
        }
        return $cat;
    }

    /**
     * Get categorized builder selectors for all active page builders.
     *
     * @return array{date: string[], author: string[], container: string[]}
     */
    public function getCategorizedBuilderSelectors(): array
    {
        $merged = array('date' => array(), 'author' => array(), 'container' => array());
        foreach ($this->getActiveBuilders() as $builder) {
            $cat = $this->getCategorizedSelectorsForBuilder($builder);
            $merged['date']      = array_merge($merged['date'], $cat['date']);
            $merged['author']    = array_merge($merged['author'], $cat['author']);
            $merged['container'] = array_merge($merged['container'], $cat['container']);
        }
        return array(
            'date'      => array_values(array_unique($merged['date'])),
            'author'    => array_values(array_unique($merged['author'])),
            'container' => array_values(array_unique($merged['container'])),
        );
    }

    /**
     * Get theme-specific CSS selectors for the active theme.
     * Falls back to parent theme if child theme has no specific map.
     */
    public function getThemeSelectors()
    {
        $selectors = $this->getSelectorsForTheme($this->getActiveThemeSlug());

        if (empty($selectors)) {
            $parentSlug = $this->getParentThemeSlug();
            if ($parentSlug) {
                $selectors = $this->getSelectorsForTheme($parentSlug);
            }
        }

        return $selectors;
    }

    /**
     * Get CSS selectors for all active page builders.
     */
    public function getBuilderSelectors()
    {
        $selectors = array();
        foreach ($this->getActiveBuilders() as $builder) {
            $selectors = array_merge($selectors, $this->getSelectorsForBuilder($builder));
        }
        return array_values(array_unique($selectors));
    }

    /**
     * Get filtered auto-detected selectors honoring removeDate / removeAuthor.
     * Container selectors (.entry-meta, etc.) are only included when BOTH date
     * and author removal are enabled, so keeping either one never accidentally
     * hides the other inside a shared wrapper.
     *
     * @param bool $includeDate
     * @param bool $includeAuthor
     * @return string[]
     */
    public function getFilteredAutoSelectors(bool $includeDate = true, bool $includeAuthor = true): array
    {
        if (!$includeDate && !$includeAuthor) {
            return array();
        }

        $theme   = $this->getCategorizedThemeSelectors();
        $builder = $this->getCategorizedBuilderSelectors();

        $selectors = array();
        if ($includeDate) {
            $selectors = array_merge($selectors, $theme['date'], $builder['date']);
        }
        if ($includeAuthor) {
            $selectors = array_merge($selectors, $theme['author'], $builder['author']);
        }
        if ($includeDate && $includeAuthor) {
            $selectors = array_merge($selectors, $theme['container'], $builder['container']);
        }

        return array_values(array_unique($selectors));
    }

    /**
     * Generate auto-detected CSS string (defaults to both date and author).
     *
     * @param bool $includeDate
     * @param bool $includeAuthor
     * @param bool $keepExempt Skip elements inside .wpmdr-keep-date / .wpmdr-keep-author posts.
     * @return string
     */
    public function getAutoDetectedCSS(bool $includeDate = true, bool $includeAuthor = true, bool $keepExempt = false)
    {
        $allSelectors = $this->getFilteredAutoSelectors($includeDate, $includeAuthor);

        if (empty($allSelectors)) {
            return '';
        }

        $css = "/* Auto-detected by WP Meta and Date Remover */\n";
        foreach ($allSelectors as $selector) {
            $selector = trim($selector);
            if (!empty($selector)) {
                if ($keepExempt) {
                    $selector = $this->excludeKeptPosts($selector);
                }
                $css .= "{$selector}{display:none !important;}\n";
            }
        }

        return $css;
    }

    /**
     * Narrow a selector so it does not match inside posts that keep their date/author.
     * Container selectors (in neither the date nor author group) respect both.
     */
    private function excludeKeptPosts(string $selector): string
    {
        $theme    = $this->getCategorizedThemeSelectors();
        $builder  = $this->getCategorizedBuilderSelectors();
        $isDate   = in_array($selector, array_merge($theme['date'], $builder['date']), true);
        $isAuthor = in_array($selector, array_merge($theme['author'], $builder['author']), true);

        $not = '';
        if ($isDate || !$isAuthor) {
            $not .= ':not(.wpmdr-keep-date *)';
        }
        if ($isAuthor || !$isDate) {
            $not .= ':not(.wpmdr-keep-author *)';
        }

        // :not() must come before a trailing pseudo-element.
        if (preg_match('/(::[a-z-]+(\([^)]*\))?|:(before|after|first-line|first-letter))$/i', $selector, $match)) {
            return substr($selector, 0, -strlen($match[0])) . $not . $match[0];
        }
        return $selector . $not;
    }

    /**
     * Get detection info for dashboard/AJAX display.
     */
    public function getDetectionInfo()
    {
        $themeSelectors   = $this->getThemeSelectors();
        $builderSelectors = $this->getBuilderSelectors();
        return array(
            'activeTheme'           => $this->getActiveThemeSlug(),
            'parentTheme'           => $this->getParentThemeSlug(),
            'themeDetected'         => !empty($themeSelectors),
            'activeBuilders'        => $this->getActiveBuilders(),
            'builderDetected'       => !empty($builderSelectors),
            'themeSelectorsCount'   => count($themeSelectors),
            'builderSelectorsCount' => count($builderSelectors),
            'activeSeoPlugins'      => $this->getActiveSeoPlugins(),
            'activeCachePlugins'    => $this->getActiveCachePlugins(),
        );
    }
}
