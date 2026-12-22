<?php

namespace WPMDRMain\Classes;

/**
 * RestApiFilter
 *
 * Strips date fields from WordPress REST API responses for targeted post types.
 */
class RestApiFilter {
    public function removeRestApiDates( $response, $post, $request ) {
        return $response;
    }

}
