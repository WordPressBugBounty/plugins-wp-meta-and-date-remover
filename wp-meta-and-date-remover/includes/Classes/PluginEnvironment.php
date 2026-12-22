<?php
namespace WPMDRMain\Classes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * PluginEnvironment
 *
 * Centralises single-site and multisite active-plugin lookup so
 * ThemeDetector, SeoIntegrations, and WPDateRemover share one
 * request-cached helper.
 */
class PluginEnvironment
{
    /** @var string[]|null */
    private static $cachedPlugins = null;

    /**
     * Return all active plugin basenames (site-level + network-activated on Multisite).
     *
     * @param bool $forceRefresh Bypass per-request cache (used by tests when options change).
     * @return string[]
     */
    public static function getActivePlugins( bool $forceRefresh = false ): array
    {
        if ( ! $forceRefresh && self::$cachedPlugins !== null ) {
            return self::$cachedPlugins;
        }

        $sitePlugins = get_option( 'active_plugins', array() );
        $active      = is_array( $sitePlugins ) ? $sitePlugins : array();

        if ( function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_site_option' ) ) {
            $networkPlugins = get_site_option( 'active_sitewide_plugins', array() );
            if ( is_array( $networkPlugins ) ) {
                $active = array_merge( $active, array_keys( $networkPlugins ) );
            }
        }

        $active = (array) apply_filters( 'active_plugins', array_values( array_unique( $active ) ) );
        self::$cachedPlugins = $active;

        return $active;
    }

    /**
     * Check whether any plugin basename from $candidates is active.
     *
     * @param string[] $candidates
     */
    public static function isAnyActive( array $candidates ): bool
    {
        $active = self::getActivePlugins();
        foreach ( $candidates as $basename ) {
            if ( in_array( $basename, $active, true ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Reset the per-request cache.
     */
    public static function resetCache(): void
    {
        self::$cachedPlugins = null;
    }
}
