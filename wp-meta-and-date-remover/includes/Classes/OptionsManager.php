<?php
namespace WPMDRMain\Classes;

/**
 * OptionsManager
 *
 * Single source of truth for reading, writing, back-filling, and sanitizing
 * plugin settings (`wpmdr_settings`).
 */
class OptionsManager
{
    private static $instance = null;

    public static function getInstance(): self
    {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Return factory-fresh default options without reading legacy option keys.
     * Used by Activator, resetSettings(), and MultisiteNetworkSettings.
     */
    public function getFreshDefaults(): array
    {
        return array(
            'removeByCSS'                              => true,
            'removeByPHP'                              => true,
            'removeByPHPLegacy'                        => false,
            'cssCode'                                  => '',
            'removeDate'                               => true,
            'removeAuthor'                             => true,
            'targetPostTypes'                          => array( 'post' ),
            'targetPostAge'                            => 0,
            'targetBasedOnPostAge'                     => false,
            'individualPostDefault'                    => true,
            'individualPostOption'                     => false,
            'removeFromHome'                           => true,
            'excludedCategories'                       => array(),
            'yoastSchemaRemoveDatePublished'           => false,
            'yoastSchemaRemoveDateModified'            => false,
            'rankMathSchemaRemoveArticleDatePublished' => false,
            'rankMathSchemaRemoveArticleDateModified'  => false,
            'rankMathSchemaRemoveOgDateUpdated'        => false,
            'rankMathSchemaRemoveYaOVSUploadDate'      => false,
            'showDebugLogs'                            => false,
            'adminActivationNotice'                    => true,
            'visualRemoverCSS'                         => '',
            'visualRemoverClassMap'                    => array(),
            'removeFromArchive'                        => true,
            'removeFromCategory'                       => true,
            'removeFromSearch'                         => true,
            'listingTargetTypesOnly'                   => true,
            'seopressSchemaRemoveDatePublished'        => false,
            'seopressSchemaRemoveDateModified'         => false,
            'aioseoSchemaRemoveDatePublished'          => false,
            'aioseoSchemaRemoveDateModified'           => false,
            'wooCommerceRemoveSchemaDate'              => false,
            'restApiRemoveDates'                       => false,
        );
    }

    /**
     * Build and return default options, migrating legacy individual option keys if present.
     */
    public function getDefaultOptions(): array
    {
        $fresh   = $this->getFreshDefaults();
        $default = $fresh;

        $default['removeByCSS']                              = get_option( 'wpmdr_disable_css', '0' ) === '0';
        $default['removeByPHP']                              = get_option( 'wpmdr_disable_php', '0' ) === '0';
        $default['cssCode']                                  = get_option( 'wpmdr_css', $fresh['cssCode'] );
        $default['removeDate']                               = get_option( 'wpmdr_remove_date', '1' ) === '1';
        $default['removeAuthor']                             = get_option( 'wpmdr_remove_author', '1' ) === '1';
        $default['targetPostTypes']                          = get_option( 'wpmdr_included_post_types', $fresh['targetPostTypes'] );
        $default['targetPostAge']                            = intval( get_option( 'wpmdr_post_age', 0 ) );
        $default['targetBasedOnPostAge']                     = get_option( 'wpmdr_post_age', '-1' ) !== '-1';
        $default['individualPostDefault']                    = (bool) get_option( 'wpmdr_individual_post_default', 1 );
        $default['individualPostOption']                     = get_option( 'wpmdr_individual_post', '0' ) !== '0';
        $default['excludedCategories']                       = get_option( 'wpmdr_excluded_categories', array() );
        $default['yoastSchemaRemoveDatePublished']           = get_option( 'wpmdr_yoast_datepublished', '0' ) !== '0';
        $default['yoastSchemaRemoveDateModified']            = get_option( 'wpmdr_yoast_dateupdated', '0' ) !== '0';
        $default['rankMathSchemaRemoveArticleDatePublished'] = get_option( 'wpmdr_rankmath_article_datepublished', '0' ) !== '0';
        $default['rankMathSchemaRemoveArticleDateModified']  = get_option( 'wpmdr_rankmath_article_dateupdated', '0' ) !== '0';
        $default['rankMathSchemaRemoveOgDateUpdated']        = get_option( 'wpmdr_rankmath_og_dateupdated', '0' ) !== '0';
        $default['rankMathSchemaRemoveYaOVSUploadDate']      = get_option( 'wpmdr_rankmath_ya_ovs_upload_date', '0' ) !== '0';
        $default['showDebugLogs']                            = get_option( 'wpmdr_debug_info', '0' ) !== '0';

        if ( ! is_array( $default['targetPostTypes'] ) || empty( $default['targetPostTypes'] ) ) {
            $default['targetPostTypes'] = array( 'post' );
        }
        if ( ! is_array( $default['excludedCategories'] ) ) {
            $default['excludedCategories'] = array();
        }

        return $default;
    }

    /**
     * Return the full options array, bootstrapping defaults on first run
     * and back-filling every missing key from getFreshDefaults().
     */
    public function getOptions(): array
    {
        $data = get_option( 'wpmdr_settings' );
        if ( ! is_array( $data ) || empty( $data ) ) {
            $data = $this->getDefaultOptions();
            update_option( 'wpmdr_settings', $data );
            return $data;
        }

        $merged = array_merge( $this->getFreshDefaults(), $data );
        if ( ! is_array( $merged['targetPostTypes'] ) || empty( $merged['targetPostTypes'] ) ) {
            $merged['targetPostTypes'] = array( 'post' );
        }
        if ( ! is_array( $merged['excludedCategories'] ) ) {
            $merged['excludedCategories'] = array();
        }
        if ( ! is_array( $merged['visualRemoverClassMap'] ) ) {
            $merged['visualRemoverClassMap'] = array();
        }
        return $merged;
    }

    /**
     * Bring settings saved before the listing switches worked in line with what those sites
     * actually did: dates were hidden in listings whatever the switches said.
     * With every switch off only targeted post types were affected; with any on, all types were.
     * Used by the one-time site migration and by imports of old exports.
     */
    public function migrateListingSwitches( array $settings ): array
    {
        $anyOn = false;
        foreach ( array( 'removeFromArchive', 'removeFromCategory', 'removeFromSearch' ) as $key ) {
            if ( isset( $settings[ $key ] ) && filter_var( $settings[ $key ], FILTER_VALIDATE_BOOLEAN ) ) {
                $anyOn = true;
            }
            $settings[ $key ] = true;
        }
        $settings['listingTargetTypesOnly'] = ! $anyOn;
        return $settings;
    }

    /**
     * Persist a sanitized settings array to the database.
     */
    public function saveOptions( array $data ): void
    {
        update_option( 'wpmdr_settings', $data );
    }

    /**
     * Coerce and sanitize an arbitrary settings payload against the canonical schema.
     *
     * @param array      $raw      Incoming untrusted settings array.
     * @param array|null $defaults Optional baseline defaults (defaults to getFreshDefaults()).
     * @return array Sanitized settings array matching canonical types.
     */
    public function sanitizeSettings( array $raw, ?array $defaults = null ): array
    {
        $base      = $defaults ?? $this->getFreshDefaults();
        $sanitized = array();

        foreach ( $base as $key => $defaultVal ) {
            if ( ! array_key_exists( $key, $raw ) ) {
                $sanitized[ $key ] = $defaultVal;
                continue;
            }

            $val = $raw[ $key ];
            if ( $key === 'cssCode' || $key === 'visualRemoverCSS' ) {
                $sanitized[ $key ] = sanitize_textarea_field( (string) $val );
            } elseif ( $key === 'visualRemoverClassMap' ) {
                $sanitized[ $key ] = $this->sanitizeClassMap( $val );
            } elseif ( $key === 'targetPostTypes' ) {
                $types = is_array( $val ) ? array_values( array_filter( array_map( 'sanitize_key', $val ) ) ) : array();
                $sanitized[ $key ] = ! empty( $types ) ? $types : array( 'post' );
            } elseif ( $key === 'excludedCategories' ) {
                $sanitized[ $key ] = is_array( $val ) ? array_values( array_map( 'intval', $val ) ) : array();
            } elseif ( is_bool( $defaultVal ) ) {
                $sanitized[ $key ] = filter_var( $val, FILTER_VALIDATE_BOOLEAN );
            } elseif ( is_int( $defaultVal ) ) {
                $sanitized[ $key ] = max( 0, intval( $val ) );
            } else {
                $sanitized[ $key ] = sanitize_text_field( (string) $val );
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize the visual-remover class map received from an AJAX request.
     * Keys = int post IDs (0 = home page).
     * Values = arrays of valid CSS class/selector strings.
     *
     * @param mixed $classMap Raw input.
     * @return array Sanitized map.
     */
    public function sanitizeClassMap( $classMap ): array
    {
        if ( ! is_array( $classMap ) ) {
            return array();
        }
        $sanitized = array();
        foreach ( $classMap as $postId => $classes ) {
            $postId = intval( $postId );
            if ( ! is_array( $classes ) ) {
                continue;
            }
            $sanitizedClasses = array();
            foreach ( $classes as $class ) {
                $class = trim( sanitize_text_field( (string) $class ) );
                if ( $class === '' ) {
                    continue;
                }
                // Match CSSRemover::sanitizeSelector(): allow compound selector chars only when prefixed with '.' or '['.
                if ( strpos( $class, '.' ) === 0 || strpos( $class, '[' ) === 0 ) {
                    $class = trim( (string) preg_replace( '/[^a-zA-Z0-9_\-\.\[\]="\'\s>+~:]/', '', $class ) );
                } else {
                    $class = (string) preg_replace( '/[^a-zA-Z0-9_\-]/', '', $class );
                }
                if ( $class !== '' ) {
                    $sanitizedClasses[] = $class;
                }
            }
            if ( ! empty( $sanitizedClasses ) ) {
                $sanitized[ $postId ] = array_values( array_unique( $sanitizedClasses ) );
            }
        }
        return $sanitized;
    }
}
