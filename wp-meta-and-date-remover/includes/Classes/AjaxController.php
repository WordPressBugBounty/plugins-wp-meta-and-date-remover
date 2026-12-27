<?php

namespace WPMDRMain\Classes;

/**
 * AjaxController
 *
 * Thin controller for wp_ajax_* actions. Delegates heavy lifting to:
 *  - LiveAuditor      (4-layer HTTP verification audit)
 *  - SettingsTransfer (JSON export/import)
 *  - RestApiFilter    (REST API response date stripping)
 *  - OptionsManager   (settings sanitization & persistence)
 *
 * NOTE: `if ( wpmdr_fs()->is__premium_only() )` blocks stay inline for
 * Freemius's Free-ZIP static preprocessor.
 */
class AjaxController {
    public const FREE_EDITABLE_KEYS = [
        'removeByCSS',
        'removeByPHP',
        'removeByPHPLegacy',
        'cssCode',
        'removeDate',
        'removeAuthor',
        'removeFromHome',
        'removeFromArchive',
        'removeFromCategory',
        'removeFromSearch',
        'listingTargetTypesOnly',
        'showDebugLogs'
    ];

    private static $instance = null;

    public static function getInstance() : self {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
    }

    // ── AJAX handlers ─────────────────────────────────────────────────────────
    public function getSettings() : void {
        $this->verifyRequest();
        $data = OptionsManager::getInstance()->getOptions();
        $data = $this->decorateSettingsResponse( $data );
        $data['latestPost'] = $this->getLatestPublishedPost();
        wp_send_json_success( $data );
        wp_die();
    }

    public function updateSettings() : void {
        $this->verifyRequest();
        $om = OptionsManager::getInstance();
        $cr = CSSRemover::getInstance();
        $post = ( isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : [] );
        $existing = $om->getOptions();
        // Sanitize all canonical fields using the single source of truth in OptionsManager.
        $sanitized = $om->sanitizeSettings( $post, $existing );
        $updates = [];
        foreach ( self::FREE_EDITABLE_KEYS as $key ) {
            $updates[$key] = $sanitized[$key];
        }
        $updates['adminActivationNotice'] = true;
        $handledPro = false;
        if ( !$handledPro ) {
            $updates['visualRemoverCSS'] = $cr->extractFirstCSSRule( (string) $sanitized['visualRemoverCSS'] );
            $updates['visualRemoverClassMap'] = [];
            if ( isset( $post['targetPostTypes'] ) && is_array( $post['targetPostTypes'] ) ) {
                $freeTypes = array_values( array_intersect( (array) $sanitized['targetPostTypes'], PHPRemover::FREE_POST_TYPES ) );
                $updates['targetPostTypes'] = ( !empty( $freeTypes ) ? $freeTypes : ['post'] );
            }
        }
        $data = array_merge( $existing, $updates );
        $om->saveOptions( $data );
        wp_send_json_success( $this->decorateSettingsResponse( $data ) );
        wp_die();
    }

    public function loadOptions() : void {
        $this->verifyRequest();
        $categories = get_categories( [
            'hide_empty' => false,
        ] );
        $postTypes = array_values( get_post_types( [
            'public' => true,
        ], 'object' ) );
        wp_send_json_success( [
            'categories' => $categories,
            'postTypes'  => $postTypes,
        ] );
        wp_die();
    }

    public function dashboardData() : void {
        $this->verifyRequest();
        $options = OptionsManager::getInstance()->getOptions();
        $data = [
            'targetedPostCount'     => 0,
            'excludedCategoryCount' => count( (array) $options['excludedCategories'] ),
        ];
        $targetTypes = ( isset( $options['targetPostTypes'] ) && is_array( $options['targetPostTypes'] ) ? $options['targetPostTypes'] : ['post'] );
        foreach ( $targetTypes as $type ) {
            $counts = wp_count_posts( $type );
            $data['targetedPostCount'] += ( isset( $counts->publish ) ? (int) $counts->publish : 0 );
        }
        $query = new \WP_Query([
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'date_query'     => [
                'before' => wp_date( 'Y-m-d', strtotime( '-3 years' ) ),
            ],
            'fields'         => 'ids',
            'posts_per_page' => -1,
        ]);
        $data['olderPostsCount'] = $query->post_count;
        $td = ThemeDetector::getInstance();
        $data['themeDetection'] = $td->getDetectionInfo();
        $data['activeSeoPlugins'] = $td->getActiveSeoPlugins();
        $data['activeCachePlugins'] = $td->getActiveCachePlugins();
        $data['latestPost'] = $this->getLatestPublishedPost();
        wp_send_json_success( $data );
        wp_die();
    }

    public function verifyPost() : void {
        $this->verifyRequest();
        $rawTarget = ( isset( $_POST['target'] ) ? sanitize_key( (string) $_POST['target'] ) : 'post' );
        $target = ( $rawTarget === 'home' ? 'home' : 'post' );
        $postId = ( isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0 );
        wp_send_json_success( $this->buildVerificationAudit( $target, $postId ) );
        wp_die();
    }

    public function buildVerificationAudit( string $target = 'post', int $postId = 0 ) : array {
        return ( new LiveAuditor() )->run( $target, $postId );
    }

    public function getPostUrl() : void {
        $this->verifyRequest();
        $postId = ( isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0 );
        if ( $postId <= 0 ) {
            wp_send_json_error( 'Invalid post ID' );
            wp_die();
        }
        $post = get_post( $postId );
        if ( !$post ) {
            wp_send_json_error( 'Post not found' );
            wp_die();
        }
        $permalink = get_permalink( $post );
        $path = (string) wp_parse_url( $permalink, PHP_URL_PATH );
        wp_send_json_success( [
            'id'    => (int) $post->ID,
            'title' => get_the_title( $post ),
            'url'   => $permalink,
            'path'  => ( $path !== '' ? $path : '/' ),
        ] );
        wp_die();
    }

    public function searchContent() : void {
        $this->verifyRequest();
        $query = ( isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['q'] ) ) : '' );
        wp_send_json_success( [
            'items' => $this->findContentItems( $query, 10 ),
        ] );
        wp_die();
    }

    public function findContentItems( string $query = '', int $limit = 10 ) : array {
        $query = trim( $query );
        $limit = max( 1, min( 25, $limit ) );
        $postTypeObjects = get_post_types( [
            'public' => true,
        ], 'objects' );
        unset($postTypeObjects['attachment']);
        $postTypes = array_keys( $postTypeObjects );
        if ( empty( $postTypes ) ) {
            $postTypes = ['post', 'page'];
        }
        $items = [];
        $seenId = [];
        $appendPost = function ( \WP_Post $p ) use(&$items, &$seenId, $postTypeObjects) : void {
            if ( isset( $seenId[$p->ID] ) || $p->post_status !== 'publish' ) {
                return;
            }
            $seenId[$p->ID] = true;
            $permalink = (string) get_permalink( $p );
            $parsed = (string) wp_parse_url( $permalink, PHP_URL_PATH );
            $typeObj = $postTypeObjects[$p->post_type] ?? null;
            $typeLabel = ( $typeObj && isset( $typeObj->labels->singular_name ) ? (string) $typeObj->labels->singular_name : ucfirst( $p->post_type ) );
            $items[] = [
                'id'        => (int) $p->ID,
                'title'     => get_the_title( $p ),
                'type'      => (string) $p->post_type,
                'typeLabel' => $typeLabel,
                'path'      => ( $parsed !== '' ? $parsed : '/' ),
                'url'       => $permalink,
            ];
        };
        if ( $query !== '' && (strpos( $query, '/' ) !== false || filter_var( $query, FILTER_VALIDATE_URL )) ) {
            $lookupUrl = ( filter_var( $query, FILTER_VALIDATE_URL ) ? $query : home_url( '/' . ltrim( $query, '/' ) ) );
            $matchedId = ( function_exists( 'url_to_postid' ) ? (int) url_to_postid( $lookupUrl ) : 0 );
            if ( $matchedId > 0 ) {
                $matchedPost = get_post( $matchedId );
                if ( $matchedPost instanceof \WP_Post ) {
                    $appendPost( $matchedPost );
                }
            }
        }
        $args = [
            'post_type'           => $postTypes,
            'post_status'         => 'publish',
            'posts_per_page'      => $limit,
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        ];
        if ( $query !== '' ) {
            $args['s'] = trim( $query, "/ \t\n\r\x00\v" );
        }
        $wpQuery = new \WP_Query($args);
        foreach ( $wpQuery->posts as $p ) {
            if ( $p instanceof \WP_Post ) {
                $appendPost( $p );
            }
            if ( count( $items ) >= $limit ) {
                break;
            }
        }
        return $items;
    }

    public function resetSettings() : void {
        $this->verifyRequest();
        $om = OptionsManager::getInstance();
        $defaults = $om->getFreshDefaults();
        $om->saveOptions( $defaults );
        wp_send_json_success( $this->decorateSettingsResponse( $defaults ) );
        wp_die();
    }

    public function exportSettings() : void {
        $this->verifyRequest();
        wp_send_json_success( ( new SettingsTransfer() )->export() );
        wp_die();
    }

    public function importSettings() : void {
        $this->verifyRequest();
        $json = ( isset( $_POST['settings_json'] ) ? wp_unslash( (string) $_POST['settings_json'] ) : '' );
        try {
            $result = ( new SettingsTransfer() )->import( $json );
            wp_send_json_success( $result );
        } catch ( \InvalidArgumentException $e ) {
            wp_send_json_error( $e->getMessage() );
        }
        wp_die();
    }

    /**
     * Backward-compatible delegate kept for existing hooks and tests.
     */
    public function removeRestApiDates( $response, $post, $request ) {
        return ( new RestApiFilter() )->removeRestApiDates( $response, $post, $request );
    }

    // ── Private helpers ───────────────────────────────────────────────────────
    private function decorateSettingsResponse( array $data ) : array {
        $td = ThemeDetector::getInstance();
        $cr = CSSRemover::getInstance();
        $data['themeDetection'] = $td->getDetectionInfo();
        $data['autoDetectedCSS'] = $td->getAutoDetectedCSS( !empty( $data['removeDate'] ), !empty( $data['removeAuthor'] ) );
        $data['activeSeoPlugins'] = $td->getActiveSeoPlugins();
        $data['activeCachePlugins'] = $td->getActiveCachePlugins();
        $data['freeVisualRuleLimit'] = CSSRemover::FREE_VISUAL_RULE_LIMIT;
        $data['allowedFreePostTypes'] = PHPRemover::FREE_POST_TYPES;
        $data['visualRuleCount'] = $cr->countCSSRules( ( isset( $data['visualRemoverCSS'] ) ? (string) $data['visualRemoverCSS'] : '' ) );
        return $data;
    }

    private function getLatestPublishedPost() : ?array {
        if ( !function_exists( 'get_posts' ) ) {
            return null;
        }
        $posts = get_posts( [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ] );
        if ( empty( $posts ) ) {
            return null;
        }
        $post = $posts[0];
        $permalink = get_permalink( $post );
        $path = (string) wp_parse_url( $permalink, PHP_URL_PATH );
        return [
            'id'    => (int) $post->ID,
            'title' => get_the_title( $post ),
            'url'   => $permalink,
            'path'  => ( $path !== '' ? $path : '/' ),
        ];
    }

    private function verifyRequest() : void {
        $nonce = ( isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['nonce'] ) ) : '' );
        if ( $nonce === '' || !wp_verify_nonce( $nonce, 'wpmdr_ajax_nonce' ) ) {
            wp_send_json_error( 'Invalid nonce' );
            wp_die();
        }
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
            wp_die();
        }
    }

}
