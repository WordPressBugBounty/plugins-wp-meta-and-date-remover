<?php

namespace WPMDRMain\Classes;

/**
 * SettingsTransfer
 *
 * Handles JSON export and import of plugin settings and (Pro) per-post overrides.
 */
class SettingsTransfer {
    public function export() : array {
        $individualPostSettings = [];
        return [
            'settings'               => OptionsManager::getInstance()->getOptions(),
            'individualPostSettings' => $individualPostSettings,
        ];
    }

    /**
     * @throws \InvalidArgumentException When the JSON payload is invalid.
     */
    public function import( string $json ) : array {
        $imported = json_decode( $json, true );
        if ( json_last_error() !== JSON_ERROR_NONE || !is_array( $imported ) ) {
            throw new \InvalidArgumentException('Invalid JSON: ' . json_last_error_msg());
        }
        $rawSettings = ( isset( $imported['settings'] ) && is_array( $imported['settings'] ) ? $imported['settings'] : $imported );
        $rawPosts = ( isset( $imported['individualPostSettings'] ) && is_array( $imported['individualPostSettings'] ) ? $imported['individualPostSettings'] : [] );
        $om = OptionsManager::getInstance();
        $cr = CSSRemover::getInstance();
        $defaults = $om->getFreshDefaults();
        // A payload without this key predates the listing switch migration.
        if ( !array_key_exists( 'listingTargetTypesOnly', $rawSettings ) ) {
            $rawSettings = $om->migrateListingSwitches( $rawSettings );
        }
        $sanitized = $om->sanitizeSettings( $rawSettings, $defaults );
        $handledProImport = false;
        if ( !$handledProImport ) {
            // Restrict Free / unlicensed imports to Free-tier settings so Pro-only
            // toggles (REST API, SEO schema, CPTs, post age, exclusions, per-post) cannot leak in.
            $freeSanitized = $defaults;
            foreach ( AjaxController::FREE_EDITABLE_KEYS as $key ) {
                $freeSanitized[$key] = $sanitized[$key];
            }
            $freeSanitized['visualRemoverCSS'] = $cr->extractFirstCSSRule( (string) $sanitized['visualRemoverCSS'] );
            $freeSanitized['visualRemoverClassMap'] = [];
            $freeTypes = array_values( array_intersect( (array) $sanitized['targetPostTypes'], PHPRemover::FREE_POST_TYPES ) );
            $freeSanitized['targetPostTypes'] = ( !empty( $freeTypes ) ? $freeTypes : ['post'] );
            $sanitized = $freeSanitized;
        }
        $sanitized['adminActivationNotice'] = true;
        $om->saveOptions( $sanitized );
        $importedPostCount = 0;
        return [
            'settings'          => $sanitized,
            'importedPostCount' => $importedPostCount,
        ];
    }

}
