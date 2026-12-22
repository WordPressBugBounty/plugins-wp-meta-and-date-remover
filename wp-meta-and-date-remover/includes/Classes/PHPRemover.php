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
        $isHome = is_home() || is_front_page();
        $isArchive = is_archive();
        $isTax = is_category() || is_tag() || is_tax();
        $isSearch = is_search();
        if ( $isHome ) {
            return ( !empty( $options['removeFromHome'] ) ? '' : $blockContent );
        }
        if ( $isTax ) {
            if ( !empty( $options['removeFromCategory'] ) ) {
                return '';
            }
            if ( !$isArchive || empty( $options['removeFromArchive'] ) ) {
                return $blockContent;
            }
        }
        if ( $isArchive ) {
            return ( !empty( $options['removeFromArchive'] ) ? '' : $blockContent );
        }
        if ( $isSearch ) {
            return ( !empty( $options['removeFromSearch'] ) ? '' : $blockContent );
        }
        $targetPost = $this->resolveBlockPost( $instance );
        if ( !$targetPost ) {
            return $blockContent;
        }
        $allowedTypes = $this->evaluatePostRules( $targetPost, $options, ['date', 'author'] );
        if ( $allowedTypes === null || !in_array( $kind, $allowedTypes, true ) ) {
            return $blockContent;
        }
        return '';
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
        $alreadyMatchedArchiveOrHome = false;
        if ( (is_home() || is_front_page()) && !empty( $options['removeFromHome'] ) ) {
            $this->applyRemover( $type, $contentTypes );
            $alreadyMatchedArchiveOrHome = true;
        }
        if ( is_archive() && !empty( $options['removeFromArchive'] ) ) {
            if ( !$alreadyMatchedArchiveOrHome || $type === 'php' ) {
                $this->applyRemover( $type, $contentTypes );
                $alreadyMatchedArchiveOrHome = true;
            }
        }
        if ( (is_category() || is_tag() || is_tax()) && !empty( $options['removeFromCategory'] ) ) {
            if ( !$alreadyMatchedArchiveOrHome || $type === 'php' ) {
                $this->applyRemover( $type, $contentTypes );
                $alreadyMatchedArchiveOrHome = true;
            }
        }
        if ( is_search() && !empty( $options['removeFromSearch'] ) ) {
            if ( !$alreadyMatchedArchiveOrHome || $type === 'php' ) {
                $this->applyRemover( $type, $contentTypes );
                $alreadyMatchedArchiveOrHome = true;
            }
        }
        if ( $alreadyMatchedArchiveOrHome && $type === 'css' ) {
            return;
        }
        global $post;
        if ( is_null( $post ) || !$post instanceof \WP_Post ) {
            $this->logDebug( 'Invalid post to remove meta and date' );
            return;
        }
        $filteredTypes = $this->evaluatePostRules( $post, $options, $contentTypes );
        if ( $filteredTypes === null ) {
            return;
        }
        $this->applyRemover( $type, $filteredTypes );
    }

    // ── Private helpers ───────────────────────────────────────────────────────
    /**
     * Evaluate per-post overrides, post-age rule, category exclusions, and target post types.
     *
     * @param \WP_Post $post
     * @param array    $options
     * @param string[] $contentTypes
     * @return string[]|null Filtered content types to remove, or null if this post should be skipped.
     */
    private function evaluatePostRules( \WP_Post $post, array $options, array $contentTypes ) : ?array {
        $forcedHide = false;
        if ( !$forcedHide ) {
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
