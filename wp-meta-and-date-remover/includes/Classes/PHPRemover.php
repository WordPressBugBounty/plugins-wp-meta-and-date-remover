<?php

namespace WPMDRMain\Classes;

/**
 * PHPRemover
 *
 * Handles PHP-filter and Block Theme (`render_block_*`) date/author removal,
 * sharing a single `evaluatePostRules()` path so Classic and FSE Block Themes
 * stay consistent.
 *
 * NOTE: `if ( wpmdr_fs()->is__premium_only() )` blocks are intentionally kept
 * inline (never assigned to a variable) so Freemius's Free-ZIP preprocessor
 * strips Pro branches cleanly.
 */
class PHPRemover {
    public const FREE_POST_TYPES = ['post', 'page'];

    private static $instance = null;

    /** @var array<int, string[]> Post ID => CSS classes marking listing posts that keep date/author. */
    private $keepClasses = [];

    public static function getInstance() : self {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
    }

    // ── Public API ────────────────────────────────────────────────────────────
    /**
     * Add WordPress filters that blank out date and author output.
     *
     * @param array $contentTypes Subset of ['date','author'] to apply.
     */
    public function removeWithPHP( array $contentTypes = ['date', 'author'] ) : void {
        $options = OptionsManager::getInstance()->getOptions();
        if ( !empty( $options['removeDate'] ) && in_array( 'date', $contentTypes, true ) ) {
            add_filter( 'the_date', '__return_false' );
            add_filter( 'the_time', '__return_false' );
            add_filter( 'the_modified_date', '__return_false' );
            add_filter( 'get_the_date', '__return_false' );
            add_filter( 'get_the_time', '__return_false' );
            add_filter( 'get_the_modified_date', '__return_false' );
            add_filter( 'the_modified_time', '__return_false' );
            add_filter( 'get_the_modified_time', '__return_false' );
        }
        if ( !empty( $options['removeAuthor'] ) && in_array( 'author', $contentTypes, true ) ) {
            add_filter( 'the_author', '__return_false' );
            add_filter( 'get_the_author', '__return_false' );
            add_filter( 'get_the_author_display_name', '__return_false' );
        }
    }

    /**
     * Filter rendered Gutenberg / FSE blocks (WP 5.8–6.9+ Block Bindings bypass the_date/the_author).
     *
     * @param string         $blockContent Rendered block HTML.
     * @param array          $block        Parsed block data.
     * @param \WP_Block|null $instance     Optional WP_Block instance with post context.
     * @return string
     */
    public function filterRenderedBlock( string $blockContent, array $block, $instance = null ) : string {
        if ( is_admin() || $blockContent === '' ) {
            return $blockContent;
        }
        $options = OptionsManager::getInstance()->getOptions();
        if ( empty( $options['removeByPHP'] ) ) {
            return $blockContent;
        }
        $blockName = ( isset( $block['blockName'] ) ? (string) $block['blockName'] : '' );
        if ( $blockName === 'core/post-date' ) {
            $kind = 'date';
            if ( empty( $options['removeDate'] ) ) {
                return $blockContent;
            }
        } elseif ( $blockName === 'core/post-author' || $blockName === 'core/post-author-name' ) {
            $kind = 'author';
            if ( empty( $options['removeAuthor'] ) ) {
                return $blockContent;
            }
        } else {
            return $blockContent;
        }
        $targetPost = $this->resolveBlockPost( $instance );
        if ( $targetPost ) {
            $allowedTypes = $this->resolveContentTypes( $targetPost, $options );
        } else {
            $allowedTypes = ( $this->getListingSwitch( $options ) ? ['date', 'author'] : [] );
        }
        return ( in_array( $kind, $allowedTypes, true ) ? '' : $blockContent );
    }

    /**
     * Remove any previously attached date/author filters.
     * Used by the per-post (the_post) hook to reset between posts.
     */
    public function resetFilter() : void {
        remove_filter( 'the_date', '__return_false' );
        remove_filter( 'the_time', '__return_false' );
        remove_filter( 'the_modified_date', '__return_false' );
        remove_filter( 'get_the_date', '__return_false' );
        remove_filter( 'get_the_time', '__return_false' );
        remove_filter( 'get_the_modified_date', '__return_false' );
        remove_filter( 'the_modified_time', '__return_false' );
        remove_filter( 'get_the_modified_time', '__return_false' );
        remove_filter( 'the_author', '__return_false' );
        remove_filter( 'get_the_author', '__return_false' );
        remove_filter( 'get_the_author_display_name', '__return_false' );
    }

    /**
     * Central routing method for wp_head ('css') and the_post/loop_start ('php').
     *
     * @param string $type 'css' or 'php'.
     */
    public function removerFilter( string $type ) : void {
        $contentTypes = ['date', 'author'];
        $options = OptionsManager::getInstance()->getOptions();
        $listing = $this->getListingSwitch( $options );
        // CSS is page-wide in listings: the switch decides, exempt posts are un-hidden by class.
        if ( $listing !== null && $type === 'css' ) {
            if ( $listing && !empty( $options['removeByCSS'] ) ) {
                $this->prepareListingExemptions();
                CSSRemover::getInstance()->removeWithCSS( $contentTypes, !empty( $this->keepClasses ) );
            }
            return;
        }
        // The legacy loop_start hook runs once per loop, so listings can only follow the switch.
        if ( $listing !== null && !empty( $options['removeByPHPLegacy'] ) ) {
            if ( $listing ) {
                $this->applyRemover( $type, $contentTypes );
            }
            return;
        }
        global $post;
        if ( is_null( $post ) || !$post instanceof \WP_Post ) {
            if ( $listing ) {
                $this->applyRemover( $type, $contentTypes );
                return;
            }
            $this->logDebug( 'Invalid post to remove meta and date' );
            return;
        }
        $this->applyRemover( $type, $this->resolveContentTypes( $post, $options ) );
    }

    /**
     * Mark the main-query posts that keep their date/author on a listing, so CSS can skip them.
     * Hooked to 'wp' because block themes render posts before wp_head.
     */
    public function prepareListingExemptions() : void {
        $this->keepClasses = [];
        $options = OptionsManager::getInstance()->getOptions();
        if ( !empty( $options['removeByCSS'] ) && $this->getListingSwitch( $options ) ) {
            global $wp_query;
            $posts = ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ? $wp_query->posts : [] );
            foreach ( $posts as $listed ) {
                if ( !$listed instanceof \WP_Post ) {
                    continue;
                }
                $removed = $this->resolveContentTypes( $listed, $options );
                foreach ( ['date', 'author'] as $kind ) {
                    if ( !in_array( $kind, $removed, true ) ) {
                        $this->keepClasses[$listed->ID][] = "wpmdr-keep-{$kind}";
                    }
                }
            }
        }
        if ( !empty( $this->keepClasses ) ) {
            add_filter(
                'post_class',
                [$this, 'addKeepClasses'],
                10,
                3
            );
        } else {
            remove_filter( 'post_class', [$this, 'addKeepClasses'], 10 );
        }
    }

    /**
     * post_class filter callback (also used by get_post_class in block themes).
     */
    public function addKeepClasses( $classes, $class = '', $postId = 0 ) : array {
        return array_merge( (array) $classes, $this->keepClasses[(int) $postId] ?? [] );
    }

    /**
     * Whether the per-post override forces removal (Pro only).
     */
    public function isForcedHide( \WP_Post $post, array $options ) : bool {
        return false;
    }

    /**
     * Whether the post keeps its dates because of the post-age rule or an excluded category (Pro only).
     */
    public function isExemptByAgeOrCategory( \WP_Post $post, array $options ) : bool {
        return false;
    }

    // ── Private helpers ───────────────────────────────────────────────────────
    /**
     * Listing switch for the current main query.
     *
     * @return bool|null Whether removal is switched on, or null when this is not a listing.
     */
    private function getListingSwitch( array $options ) : ?bool {
        if ( is_home() || is_front_page() ) {
            return !empty( $options['removeFromHome'] );
        }
        if ( is_category() || is_tag() || is_tax() ) {
            return !empty( $options['removeFromCategory'] ) || !empty( $options['removeFromArchive'] );
        }
        if ( is_archive() ) {
            return !empty( $options['removeFromArchive'] );
        }
        if ( is_search() ) {
            return !empty( $options['removeFromSearch'] );
        }
        return null;
    }

    /**
     * Content types to remove for a post in the current request.
     * Shared by the classic PHP path, the block path and the listing CSS exemptions.
     *
     * @return string[]
     */
    private function resolveContentTypes( \WP_Post $post, array $options ) : array {
        $listing = $this->getListingSwitch( $options );
        if ( $listing === false && !$this->isForcedHide( $post, $options ) ) {
            return [];
        }
        $checkPostType = true;
        if ( $listing ) {
            // The homepage (blog or static page) follows its switch whatever the post type.
            $checkPostType = !empty( $options['listingTargetTypesOnly'] ) && !is_front_page() && !is_home();
        }
        return $this->evaluatePostRules(
            $post,
            $options,
            ['date', 'author'],
            $checkPostType
        ) ?? [];
    }

    /**
     * Evaluate per-post overrides, post-age rule, category exclusions, and target post types.
     *
     * @param \WP_Post $post
     * @param array    $options
     * @param string[] $contentTypes
     * @param bool     $checkPostType Whether the target post-type rule applies.
     * @return string[]|null Filtered content types to remove, or null if this post should be skipped.
     */
    private function evaluatePostRules(
        \WP_Post $post,
        array $options,
        array $contentTypes,
        bool $checkPostType = true
    ) : ?array {
        $forcedHide = false;
        if ( !$forcedHide ) {
            if ( $this->isExemptByAgeOrCategory( $post, $options ) ) {
                return null;
            }
            if ( !$checkPostType ) {
                return array_values( $contentTypes );
            }
            // Target post-type check: Free allows 'post' & 'page'; Pro allows any configured CPT.
            $postType = get_post_type( $post );
            $targetTypes = ( isset( $options['targetPostTypes'] ) && is_array( $options['targetPostTypes'] ) ? $options['targetPostTypes'] : ['post'] );
            $handledByPro = false;
            if ( !$handledByPro ) {
                $freeAllowed = array_values( array_intersect( $targetTypes, self::FREE_POST_TYPES ) );
                if ( empty( $freeAllowed ) ) {
                    $freeAllowed = ['post'];
                }
                if ( !in_array( $postType, $freeAllowed, true ) ) {
                    $this->logDebug( 'Post type is not included in Free target post types.' );
                    return null;
                }
            }
        }
        return array_values( $contentTypes );
    }

    private function resolveBlockPost( $instance ) : ?\WP_Post {
        if ( is_object( $instance ) && isset( $instance->context['postId'] ) && (int) $instance->context['postId'] > 0 ) {
            $maybePost = get_post( (int) $instance->context['postId'] );
            if ( $maybePost instanceof \WP_Post ) {
                return $maybePost;
            }
        }
        global $post;
        return ( $post instanceof \WP_Post ? $post : null );
    }

    private function applyRemover( string $type, array $contentTypes = ['date', 'author'] ) : void {
        $options = OptionsManager::getInstance()->getOptions();
        if ( !empty( $options['removeByCSS'] ) && $type === 'css' ) {
            CSSRemover::getInstance()->removeWithCSS( $contentTypes );
        }
        if ( !empty( $options['removeByPHP'] ) && $type === 'php' ) {
            $this->removeWithPHP( $contentTypes );
        }
    }

    private function logDebug( string $msg ) : void {
        $options = OptionsManager::getInstance()->getOptions();
        if ( !empty( $options['showDebugLogs'] ) ) {
            error_log( '[WP Meta and Date Remover] ' . $msg );
        }
    }

}
