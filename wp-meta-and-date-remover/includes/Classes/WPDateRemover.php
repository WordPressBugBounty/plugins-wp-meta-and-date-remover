<?php
namespace WPMDRMain\Classes;

/**
 * WPDateRemover
 *
 * Slim singleton kept as the public entry-point for legacy call-sites.
 * All business logic lives in the dedicated classes:
 *   OptionsManager, CSSRemover, PHPRemover, IndividualPostManager,
 *   SeoIntegrations, AjaxController, HookRegistrar.
 */
class WPDateRemover
{
    private static $instance = null;

    public static function getInstance(): self
    {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function isElementorActive(): bool
    {
        return PluginEnvironment::isAnyActive( [
            'elementor/elementor.php',
            'elementor-pro/elementor-pro.php',
        ] );
    }

    public function __construct() {}

    public function additionalLinks( array $links ): array
    {
        $url          = esc_url( admin_url( 'options-general.php?page=wp-meta-and-date-remover.php' ) );
        $setting_link = '<a href="' . $url . '">Settings</a>';
        array_unshift( $links, $setting_link );
        return $links;
    }
}
