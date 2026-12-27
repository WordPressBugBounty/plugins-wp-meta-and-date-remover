<?php

namespace WPMDRMain\Classes;

/**
 * RestApiFilter
 *
 * Strips date fields from WordPress REST API responses for targeted post types.
 */
class RestApiFilter {
    public function removeRestApiDates( $response, $post, $request ) {
        // The block editor needs dates; the edit context already requires edit permission.
        if ( $request instanceof \WP_REST_Request && $request->get_param( 'context' ) === 'edit' ) {
            return $response;
        }
        return $response;
    }

}
