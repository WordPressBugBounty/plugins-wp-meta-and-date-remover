<?php

namespace WPMDRMain\Classes;

/**
 * LiveAuditor
 *
 * Performs the 4-layer logged-out HTTP audit for a published post or the homepage:
 *   1. Visible Theme Display (CSS hiding / auto-detected selectors)
 *   2. HTML Source (`<time>` tags outside comment timestamp blocks)
 *   3. Search Engine Schema (JSON-LD & OpenGraph dates)
 *   4. REST API date stripping status
 */
class LiveAuditor {
    public function run( string $target = 'post', int $postId = 0 ) : array {
        $target = ( $target === 'home' ? 'home' : 'post' );
        $isHome = $target === 'home';
        $options = OptionsManager::getInstance()->getOptions();
        $td = ThemeDetector::getInstance();
        // Keep inline Freemius check for Free-ZIP static preprocessing.
        $isPro = false;
        $activeSeo = $td->getActiveSeoPlugins();
        $autoSelectors = $td->getFilteredAutoSelectors( !empty( $options['removeDate'] ), !empty( $options['removeAuthor'] ) );
        $themeInfo = $td->getDetectionInfo();
        $themeLabel = ucfirst( str_replace( '-', ' ', ( $themeInfo['activeTheme'] ?: 'Active theme' ) ) );
        $isStaticFront = $isHome && get_option( 'show_on_front' ) === 'page';
        $post = null;
        $permalink = '';
        $path = '/';
        $title = 'Homepage';
        if ( $isHome ) {
            $permalink = home_url( '/' );
            $parsed = (string) wp_parse_url( $permalink, PHP_URL_PATH );
            $path = ( $parsed !== '' ? $parsed : '/' );
        } else {
            $post = $this->resolveTargetPost( $postId );
            if ( !$post ) {
                return $this->buildNoPostResult(
                    $options,
                    $themeLabel,
                    $autoSelectors,
                    $activeSeo,
                    $isPro
                );
            }
            $permalink = (string) get_permalink( $post );
            $parsed = (string) wp_parse_url( $permalink, PHP_URL_PATH );
            $path = ( $parsed !== '' ? $parsed : '/' );
            $title = get_the_title( $post );
        }
        $html = $this->fetchPageHtml( $permalink );
        $fetchSucceeded = $html !== '';
        $homeDisabled = $isHome && empty( $options['removeFromHome'] );
        $layer1 = $this->checkThemeLayer(
            $options,
            $themeLabel,
            $autoSelectors,
            $html,
            $fetchSucceeded,
            $homeDisabled
        );
        $layer2 = $this->checkHtmlLayer(
            $options,
            $html,
            $fetchSucceeded,
            $homeDisabled,
            $isStaticFront,
            $isHome
        );
        $layer3 = $this->checkSchemaLayer(
            $html,
            $fetchSucceeded,
            $isHome,
            $activeSeo,
            $isPro
        );
        $layer4 = $this->checkRestLayer( $options, $isPro );
        return [
            'target'            => $target,
            'isStaticFrontPage' => $isStaticFront,
            'hasPost'           => true,
            'fetchSucceeded'    => $fetchSucceeded,
            'verifiedAt'        => wp_date( 'H:i:s' ),
            'post'              => [
                'id'    => ( $isHome ? 0 : (int) $post->ID ),
                'title' => $title,
                'url'   => $permalink,
                'path'  => $path,
            ],
            'layers'            => [
                'themeDisplay' => $layer1,
                'htmlSource'   => $layer2,
                'seoSchema'    => $layer3,
                'restApi'      => $layer4,
            ],
            'overallStatus'     => ( !$fetchSucceeded ? 'unverified' : (( $layer1['status'] === 'pass' && $layer2['status'] === 'pass' ? 'verified' : 'attention' )) ),
        ];
    }

    private function unverifiedLayer( string $title ) : array {
        return [
            'status' => 'warn',
            'title'  => $title,
            'detail' => 'This site could not load its own page, so open the page in a private window to check.',
            'badge'  => 'Unverified',
        ];
    }

    private function resolveTargetPost( int $postId ) : ?\WP_Post {
        if ( $postId > 0 ) {
            $post = get_post( $postId );
            return ( $post instanceof \WP_Post ? $post : null );
        }
        $posts = get_posts( [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ] );
        return ( !empty( $posts ) && $posts[0] instanceof \WP_Post ? $posts[0] : null );
    }

    private function fetchPageHtml( string $url ) : string {
        // Use wp_remote_get (not wp_safe_remote_get) so loopback requests on local/Docker envs succeed.
        $response = wp_remote_get( $url, [
            'timeout'     => 8,
            'redirection' => 3,
            'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
            'cookies'     => [],
            'headers'     => [
                'User-Agent' => 'WPMDR-LiveAudit/2.4',
            ],
        ] );
        if ( is_wp_error( $response ) || (int) wp_remote_retrieve_response_code( $response ) !== 200 ) {
            return '';
        }
        return (string) wp_remote_retrieve_body( $response );
    }

    private function buildNoPostResult(
        array $options,
        string $themeLabel,
        array $autoSelectors,
        array $activeSeo,
        bool $isPro
    ) : array {
        return [
            'target'        => 'post',
            'hasPost'       => false,
            'verifiedAt'    => wp_date( 'H:i:s' ),
            'post'          => null,
            'layers'        => [
                'themeDisplay' => [
                    'status' => ( !empty( $options['removeByCSS'] ) ? 'pass' : 'warn' ),
                    'title'  => "Visible Theme Display ({$themeLabel})",
                    'detail' => ( !empty( $options['removeByCSS'] ) ? count( $autoSelectors ) . ' theme/builder selectors ready (publish a post to run live HTML check).' : 'CSS hiding is currently disabled.' ),
                    'badge'  => ( !empty( $options['removeByCSS'] ) ? 'Ready' : 'Off' ),
                ],
                'htmlSource'   => [
                    'status' => ( !empty( $options['removeByPHP'] ) ? 'pass' : 'warn' ),
                    'title'  => 'HTML Source (<time> tags)',
                    'detail' => ( !empty( $options['removeByPHP'] ) ? 'Server-side PHP filter is active.' : 'PHP filter is currently disabled.' ),
                    'badge'  => ( !empty( $options['removeByPHP'] ) ? 'Active' : 'Off' ),
                ],
                'seoSchema'    => [
                    'status' => ( !empty( $activeSeo ) && !$isPro ? 'warn' : 'info' ),
                    'title'  => ( !empty( $activeSeo ) ? 'Search Engine Schema (' . $activeSeo[0]['name'] . ' detected)' : 'Search Engine Schema' ),
                    'detail' => ( !empty( $activeSeo ) && !$isPro ? $activeSeo[0]['name'] . ' typically outputs datePublished in JSON-LD for Google.' : 'No published posts found to inspect JSON-LD.' ),
                    'badge'  => ( !empty( $activeSeo ) && !$isPro ? 'Pro' : 'Idle' ),
                    'isPro'  => !$isPro,
                ],
                'restApi'      => $this->checkRestLayer( $options, $isPro ),
            ],
            'overallStatus' => 'partial',
        ];
    }

    private function checkThemeLayer(
        array $options,
        string $themeLabel,
        array $autoSelectors,
        string $html,
        bool $fetchSucceeded,
        bool $homeDisabled
    ) : array {
        if ( $homeDisabled ) {
            return [
                'status' => 'warn',
                'title'  => "Visible Theme Display ({$themeLabel})",
                'detail' => 'Homepage removal is turned off in Settings → Where to Apply.',
                'badge'  => 'Off on Home',
            ];
        }
        if ( !empty( $options['removeByCSS'] ) && !$fetchSucceeded ) {
            return $this->unverifiedLayer( "Visible Theme Display ({$themeLabel})" );
        }
        $hasStyleBlock = strpos( $html, 'id="wpmdr-css"' ) !== false;
        if ( !empty( $options['removeByCSS'] ) && $hasStyleBlock ) {
            $selectorCount = count( $autoSelectors );
            return [
                'status' => 'pass',
                'title'  => "Visible Theme Display ({$themeLabel})",
                'detail' => ( $selectorCount > 0 ? "Hidden automatically ({$selectorCount} theme/builder selectors applied)" : 'CSS hiding active with your custom CSS rules.' ),
                'badge'  => 'Hidden ✓',
            ];
        }
        return [
            'status' => 'warn',
            'title'  => "Visible Theme Display ({$themeLabel})",
            'detail' => ( empty( $options['removeByCSS'] ) ? 'CSS hiding is disabled — hardcoded theme dates may still appear.' : 'Plugin CSS block not detected on page (check page cache or theme wp_head hook).' ),
            'badge'  => ( empty( $options['removeByCSS'] ) ? 'Off' : 'Check Cache' ),
        ];
    }

    private function checkHtmlLayer(
        array $options,
        string $html,
        bool $fetchSucceeded,
        bool $homeDisabled,
        bool $isStaticFront,
        bool $isHome
    ) : array {
        if ( empty( $options['removeDate'] ) ) {
            return [
                'status' => 'info',
                'title'  => 'HTML Source (<time> tags)',
                'detail' => 'Post Dates removal is turned off in Settings — <time> tags are kept.',
                'badge'  => 'Dates Kept',
            ];
        }
        if ( $homeDisabled ) {
            return [
                'status' => 'warn',
                'title'  => 'HTML Source (<time> tags)',
                'detail' => 'Turn on Homepage in Settings to strip <time> tags from homepage post loops.',
                'badge'  => 'Off on Home',
            ];
        }
        if ( !empty( $options['removeByPHP'] ) && !$fetchSucceeded ) {
            return $this->unverifiedLayer( 'HTML Source (<time> tags)' );
        }
        $hasAnyTimeTag = $fetchSucceeded && (bool) preg_match( '/<time\\b[^>]*>/i', $html );
        $htmlNoComments = ( $fetchSucceeded ? (string) preg_replace( '/<(?:div|span|footer)\\b[^>]*class=["\'][^"\']*\\b(?:wp-block-comment-date|comment-metadata|comment-meta)\\b[^"\']*["\'][^>]*>.*?<\\/(?:div|span|footer)>/is', '', $html ) : '' );
        $hasTimeTag = $fetchSucceeded && (bool) preg_match( '/<time\\b[^>]*>/i', $htmlNoComments );
        $hasOnlyCommentTime = !$hasTimeTag && $hasAnyTimeTag;
        $phpEnabled = !empty( $options['removeByPHP'] );
        if ( $phpEnabled && !$hasTimeTag ) {
            return [
                'status' => 'pass',
                'title'  => 'HTML Source (<time> tags)',
                'detail' => ( $isStaticFront ? 'Static front page — no <time> tags found (verify Latest Post for articles).' : (( $hasOnlyCommentTime ? 'Removed from post HTML via PHP & block filters (comment timestamps kept).' : 'Removed server-side via PHP & block filters' )) ),
                'badge'  => ( $isStaticFront ? 'Static Page' : 'Removed ✓' ),
            ];
        }
        if ( $phpEnabled && $hasTimeTag ) {
            return [
                'status' => 'warn',
                'title'  => 'HTML Source (<time> tags)',
                'detail' => ( $isHome ? 'Found a <time> tag on the homepage — hidden via CSS, or try Legacy Loop Hook in Settings.' : 'Found a <time> tag in theme HTML — hidden via CSS, or try Legacy Loop Hook in Settings.' ),
                'badge'  => 'CSS Only',
            ];
        }
        return [
            'status' => 'warn',
            'title'  => 'HTML Source (<time> tags)',
            'detail' => 'PHP filter is turned off — dates remain in page HTML.',
            'badge'  => 'Off',
        ];
    }

    private function checkSchemaLayer(
        string $html,
        bool $fetchSucceeded,
        bool $isHome,
        array $activeSeo,
        bool $isPro
    ) : array {
        $leakedDate = null;
        $leakedField = null;
        if ( $fetchSucceeded ) {
            if ( preg_match( '/"datePublished"\\s*:\\s*"([^"]+)"/i', $html, $m ) ) {
                $leakedField = 'datePublished';
                $leakedDate = substr( $m[1], 0, 10 );
            } elseif ( preg_match( '/"dateModified"\\s*:\\s*"([^"]+)"/i', $html, $m ) ) {
                $leakedField = 'dateModified';
                $leakedDate = substr( $m[1], 0, 10 );
            } elseif ( preg_match( '/property=["\']article:published_time["\'][^>]*content=["\']([^"\']+)["\']/i', $html, $m ) ) {
                $leakedField = 'article:published_time';
                $leakedDate = substr( $m[1], 0, 10 );
            }
        }
        $seoName = ( !empty( $activeSeo ) ? $activeSeo[0]['name'] : '' );
        if ( $leakedDate !== null ) {
            return [
                'status'      => 'warn',
                'title'       => ( $seoName ? "Search Engine Schema ({$seoName} detected)" : 'Search Engine Schema (JSON-LD)' ),
                'detail'      => "Google still sees {$leakedField}: {$leakedDate} in " . (( $leakedField === 'article:published_time' ? 'OpenGraph meta' : 'JSON-LD' )),
                'badge'       => ( $isPro ? 'Enable in Settings' : 'Fix in Pro →' ),
                'isPro'       => !$isPro,
                'leakedField' => $leakedField,
                'leakedDate'  => $leakedDate,
            ];
        }
        if ( $fetchSucceeded && $isHome ) {
            return [
                'status' => 'info',
                'title'  => ( $seoName ? "Search Engine Schema ({$seoName})" : 'Search Engine Schema (JSON-LD)' ),
                'detail' => 'Not applicable on the homepage unless your theme outputs article JSON-LD dates.',
                'badge'  => 'Not applicable',
                'isPro'  => false,
            ];
        }
        if ( $fetchSucceeded ) {
            return [
                'status' => 'pass',
                'title'  => ( $seoName ? "Search Engine Schema ({$seoName})" : 'Search Engine Schema (JSON-LD)' ),
                'detail' => 'No datePublished or dateModified tags detected in page source.',
                'badge'  => 'Clean ✓',
                'isPro'  => false,
            ];
        }
        return [
            'status' => ( !empty( $activeSeo ) && !$isPro ? 'warn' : 'info' ),
            'title'  => ( $seoName ? "Search Engine Schema ({$seoName} detected)" : 'Search Engine Schema (JSON-LD)' ),
            'detail' => ( !empty( $activeSeo ) && !$isPro ? "Could not fetch live HTML locally; {$seoName} outputs JSON-LD dates unless stripped in Pro." : 'Could not fetch live page HTML from this server (check loopback HTTP).' ),
            'badge'  => ( !empty( $activeSeo ) && !$isPro ? 'Fix in Pro →' : 'Unverified' ),
            'isPro'  => !$isPro,
        ];
    }

    private function checkRestLayer( array $options, bool $isPro ) : array {
        $restExposed = !(!empty( $options['restApiRemoveDates'] ) && $isPro);
        return [
            'status' => ( $restExposed ? 'info' : 'pass' ),
            'title'  => 'REST API (/wp-json/wp/v2/)',
            'detail' => ( $restExposed ? 'Date fields exposed in public JSON' : 'date, date_gmt, modified & modified_gmt stripped from API responses.' ),
            'badge'  => ( $restExposed ? ( $isPro ? 'Off' : 'Pro' ) : 'Stripped ✓' ),
            'isPro'  => !$isPro,
        ];
    }

}
