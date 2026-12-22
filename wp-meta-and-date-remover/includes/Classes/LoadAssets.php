<?php
namespace WPMDRMain\Classes;

class LoadAssets
{
    public function enqueueAssets()
    {
        $jsPath  = WPMDR_DIR . 'assets/js/start.js';
        $cssPath = WPMDR_DIR . 'assets/css/start.css';
        $jsVer   = file_exists( $jsPath ) ? (string) filemtime( $jsPath ) : WPMDR_VERSION;
        $cssVer  = file_exists( $cssPath ) ? (string) filemtime( $cssPath ) : WPMDR_VERSION;

        wp_enqueue_script( 'WPMDR-script-boot', WPMDR_URL . 'assets/js/start.js', array(), $jsVer, true );
        add_filter( 'script_loader_tag', function ( $tag, $handle ) {
            if ( $handle === 'WPMDR-script-boot' ) {
                return str_replace( '<script ', '<script type="module" ', $tag );
            }
            return $tag;
        }, 10, 2 );
        wp_enqueue_style( 'WPMDR-global-styling', WPMDR_URL . 'assets/css/start.css', array(), $cssVer );
    }

    /**
     * @deprecated Legacy Yoast metabox DOM script replaced by native GutenbergSidebar panel.
     */
    public function dashboardScripts( $yoastDatePreviewRemove )
    {
        // Kept as a no-op shim for backward compatibility with external callers.
    }
}
