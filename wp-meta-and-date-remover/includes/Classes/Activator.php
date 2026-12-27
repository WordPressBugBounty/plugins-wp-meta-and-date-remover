<?php

namespace WPMDRMain\Classes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin Activator
 * 
 * Handles plugin activation, default options setup,
 * and version migration from legacy option keys.
 *
 * @since 3.0.0
 */
class Activator
{
    /**
     * Prevent duplicate migration checks in the same request (e.g. init + admin_init).
     *
     * @var bool
     */
    private static $migrationChecked = false;

    /**
     * Run on plugin activation.
     * Sets default options if not already present and migrates legacy options.
     */
    public static function activate()
    {
        self::migrateListingSwitches();
        self::migrateLegacyOptions();
        self::setDefaults();
        update_option('wpmdr_plugin_version', WPMDR_VERSION);
    }

    /**
     * Check if migration is needed on admin_init (for users who update without reactivating).
     */
    public static function checkMigration()
    {
        if ( self::$migrationChecked ) {
            return;
        }

        self::$migrationChecked = true;

        self::migrateListingSwitches();

        $storedVersion = get_option('wpmdr_plugin_version', '0');
        if (version_compare($storedVersion, WPMDR_VERSION, '<')) {
            self::migrateLegacyOptions();
            update_option('wpmdr_plugin_version', WPMDR_VERSION);
        }
    }

    /**
     * One-time listing switch migration, independent of the plugin version.
     * Runs before legacy option migration, whose fresh defaults need no transform.
     */
    private static function migrateListingSwitches()
    {
        if (get_option('wpmdr_listing_switches_migrated')) {
            return;
        }

        $settings = get_option('wpmdr_settings');
        if (is_array($settings)) {
            update_option('wpmdr_settings', OptionsManager::getInstance()->migrateListingSwitches($settings));
        }
        update_option('wpmdr_listing_switches_migrated', 1);
    }

    /**
     * Set default options if wpmdr_settings doesn't exist yet.
     */
    private static function setDefaults()
    {
        if (get_option('wpmdr_settings') !== false) {
            return; // Already has settings, don't overwrite
        }

        update_option('wpmdr_settings', OptionsManager::getInstance()->getFreshDefaults());
    }

    /**
     * Migrate legacy individual option keys into the unified wpmdr_settings option.
     * Cleans up old option keys after migration.
     */
    private static function migrateLegacyOptions()
    {
        // Only migrate if old options exist and new unified option doesn't
        $legacyKeys = array(
            'wpmdr_disable_css',
            'wpmdr_disable_php',
            'wpmdr_css',
            'wpmdr_remove_date',
            'wpmdr_remove_author',
            'wpmdr_included_post_types',
            'wpmdr_post_age',
            'wpmdr_individual_post_default',
            'wpmdr_individual_post',
            'wpmdr_excluded_categories',
            'wpmdr_yoast_datepublished',
            'wpmdr_yoast_dateupdated',
            'wpmdr_rankmath_article_datepublished',
            'wpmdr_rankmath_article_dateupdated',
            'wpmdr_rankmath_og_dateupdated',
            'wpmdr_rankmath_ya_ovs_upload_date',
            'wpmdr_debug_info',
        );
        // NOTE: Intentionally keep 'wpmdr_custom_hide' untouched for legacy theme helper wpmdr_custom_hide().

        $hasLegacy = false;
        foreach ($legacyKeys as $key) {
            if (get_option($key) !== false) {
                $hasLegacy = true;
                break;
            }
        }

        if (!$hasLegacy) {
            return; // No legacy options to migrate
        }

        // Explicitly construct/refresh the unified option from legacy-aware defaults
        // before cleaning up old option keys.
        $defaults = OptionsManager::getInstance()->getDefaultOptions();
        $existing = get_option('wpmdr_settings', false);

        if (is_array($existing)) {
            $defaults = array_merge($defaults, $existing);
        }

        update_option('wpmdr_settings', $defaults);

        // Clean up old legacy keys after values are persisted in wpmdr_settings.
        foreach ($legacyKeys as $key) {
            delete_option($key);
        }
    }
}
