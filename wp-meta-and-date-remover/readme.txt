=== WP Meta and Date Remover ===
Contributors: prasadkirpekar
Tags: remove date, hide author, metadata, schema, byline
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Remove post dates, hide author names & strip JSON-LD schema dates. Trusted by 80,000+ sites. Block Themes (FSE), Elementor, Yoast & Rank Math.

== Description ==

**Trusted by 80,000+ WordPress sites with over 2.2 million downloads**, **WP Meta and Date Remover 3.0** gives you complete, surgical control over post dates, author bylines, and schema timestamps — with a built-in **4-Layer Live Verification Audit** that proves every change actually worked.

Stop pasting fragile CSS snippets or hacking theme templates. Whether you want cleaner business pages, timeless evergreen content, stronger author privacy, or selective control built for modern SEO and AI search, version 3.0 handles **classic themes**, **WordPress Block Themes (Full Site Editing / FSE)**, **page builders**, **SEO plugin schema**, and the **REST API** in seconds.

= Why 80,000+ Site Owners Choose WP Meta and Date Remover =

* **Keep evergreen content looking sharp** — remove outdated publish dates from guides, tutorials, documentation, and landing pages so older timestamps don't hurt click-through rates.
* **Clean up business, agency & portfolio sites** — eliminate `"Posted on 2021 by admin"` clutter from service pages, case studies, resource hubs, and WooCommerce stores.
* **Protect author privacy & unify brand voice** — hide individual author names, author links, and public REST API timestamps when publishing under your company brand.
* **Selective control for modern SEO & AI search** — don't settle for all-or-nothing. Keep dates and authorship on news or time-sensitive posts where freshness and E-E-A-T matter, while hiding them everywhere else.
* **Verify instead of guessing** — the **4-Layer Live Verification Audit** checks your live page like a visitor, inspects raw HTML `<time>` tags, scans JSON-LD / OpenGraph schema, and checks `/wp-json/wp/v2/`.
* **Zero bloat, 100% non-destructive** — rebuilt from the ground up with Vue 3, Pinia, and scoped Tailwind CSS (over **80% smaller** admin bundle in v3.0). Your posts and database dates are never deleted; deactivate anytime to restore everything immediately.

= Free Features — Everything Most Sites Need =

* **Independent Date & Author Toggles** — hide publish/modified dates and author bylines separately across **Posts**, **Pages**, **Homepage**, **Archives**, **Categories & Tags**, and **Search Results**.
* **Block Theme (FSE) & Classic Theme Support** — combines smart CSS hiding with server-side PHP and `render_block_*` filters (`core/post-date`, `core/post-author`, `core/post-author-name`), compatible with modern WordPress Block Bindings.
* **Automatic Theme & Page Builder Detection** — built-in date and author selectors for popular themes and builders out of the box.
* **4-Layer Live Verification Audit** — test your Latest Post, Homepage, or search any published post, page, or URL right inside WordPress admin.
* **1 Free Visual Picker Rule** — point and click any stubborn theme date, timestamp, or author element to hide it site-wide with zero coding.
* **Global Settings Export, Import & Reset** — back up or migrate your configuration in one click.
* **Advanced Controls** — optional legacy loop hook, custom CSS overrides, and debug logging tucked cleanly out of the way.

= Pro Features — Full Control, Schema Shield & Automation =

Take total control of every template, post type, and data layer — **upgrade directly inside WordPress under Settings → WP Meta and Date Remover → Upgrade to Pro**:

* **Search Engine & Social Schema Shield (JSON-LD & OpenGraph)** — automatically strip `datePublished`, `dateModified`, and OpenGraph article dates in **Yoast SEO**, **Rank Math**, **SEOPress**, **All in One SEO (AIOSEO)**, and **WooCommerce** structured data.
* **SEO-Safe Smart Rules & Exceptions** — target **Custom Post Types**, **exclude specific categories**, or **hide dates only on posts older than N days, months, or years** so fresh posts stay dated while older posts stay clean.
* **Per-Post & Per-Page 3-State Overrides** — set `Inherit Global | Always Hide | Always Show` directly inside the **WordPress Block Editor** sidebar and **Elementor** document settings.
* **Unlimited Visual Picker Studio** — point and click unlimited stubborn elements with per-rule **Everywhere** or **This page** scoping, undo/reset, and live preview.
* **REST API Privacy & Date Stripping** — remove `date`, `date_gmt`, `modified`, and `modified_gmt` from public `/wp-json/wp/v2/` endpoints.
* **Multisite Network Controls** — enforce network-managed date/author policies across WordPress Multisite while preserving site-specific settings, plus per-post override export/import.

= Compatible Themes, Page Builders & SEO Plugins =

* **Classic Themes (177 bundled, auto-detected from top WordPress.org themes):** Astra, GeneratePress, OceanWP, Kadence, Neve, Blocksy, Storefront, Hello Elementor, PopularFX, Sydney, Inspiro, Lightning, Go, OnePress, Royal Elementor Kit, Twenty Fifteen through Twenty Twenty-One, and 160+ additional popular classic themes — all loaded locally with zero external API calls.
* **WordPress Block Themes / FSE (auto-detected + server-side `render_block_*`):** Twenty Twenty-Two, Twenty Twenty-Three, Twenty Twenty-Four, Twenty Twenty-Five, plus custom and third-party Full Site Editing block themes.
* **Page Builders (auto-detected):** Elementor, Divi, and Beaver Builder.
* **SEO & Structured Data Integrations (Pro):** Yoast SEO (Free & Premium), Rank Math, SEOPress, All in One SEO (AIOSEO), and WooCommerce.

= More Free Zero-Bloat Plugins by the Same Author =

* **[Image Pilot](https://wordpress.org/plugins/imagepilot/) — Unused Media Cleanup:** Find unused and duplicate images in your Media Library. You can restore anything you quarantine until you delete it.
* **[SSLKit](https://wordpress.org/plugins/wp-free-ssl/) — Lightweight SSL Health, Force HTTPS & Security Headers:** Verify certificate expiry, fix mixed content, enable safe HTTP security headers, or generate free Let's Encrypt SSL with a 4-layer live audit.

== Installation ==

1. In WordPress admin, go to **Plugins → Add New Plugin** and search for **WP Meta and Date Remover** (or upload the ZIP via **Upload Plugin**).
2. Click **Install Now**, then **Activate**.
3. Open **Settings → WP Meta and Date Remover** to review the **4-Layer Live Verification Audit**, choose whether to hide dates, author names, or both, and pick where rules apply.
4. *(Optional)* If your theme still displays a custom timestamp, open the **Visual Picker** tab, click the element to hide it, and click **Save Rules**.

== Frequently Asked Questions ==

= How do I remove the date from WordPress posts and pages? =
Activate the plugin and visit **Settings → WP Meta and Date Remover**. Enable **Post Dates (Publish & Modified)**, select **Posts**, **Pages**, **Homepage**, or archive views under **Where to Apply**, and save. Run the **4-Layer Live Verification Audit** on the Overview screen to confirm the result.

= How do I hide the author name or byline in WordPress? =
Under **What to Hide** in **Settings → WP Meta and Date Remover**, toggle **Author Name & Byline** on independently of **Post Dates**. The plugin separates date and author selectors so hiding one won't accidentally hide the other.

= Does hiding post dates hurt SEO or AI search visibility? =
Used selectively, it helps your site stay polished without hurting rankings. Clean business pages, portfolios, documentation, and evergreen guides look sharper without outdated timestamps or `"by admin"` bylines. For news, changelogs, and time-sensitive articles where freshness and E-E-A-T matter for Google and AI Overviews, **use selective rules**: target only **Pages** or specific views in Free, or use **Pro** to exclude categories, hide dates only on posts older than N days, or set per-post `Always Show` overrides.

= Why does Google still show a date in search results after I hide it visually? =
Hiding dates with CSS only hides them from visitors. Themes and SEO plugins like **Yoast SEO**, **Rank Math**, **SEOPress**, and **All in One SEO (AIOSEO)** still output `datePublished`, `dateModified`, and OpenGraph article date tags in your HTML and JSON-LD schema. Check Layer 3 (Search Engine Schema) in the **Overview** audit; Pro strips those schema dates automatically. Search engines may take time to recrawl updated pages.

= Does this plugin work with WordPress Block Themes (Full Site Editing / FSE) and Twenty Twenty-Five? =
Yes. Version 3.0 includes server-side `render_block_*` filters for `core/post-date`, `core/post-author`, and `core/post-author-name` (compatible with WordPress Block Bindings), alongside automatic CSS fallback selectors for Twenty Twenty-Two, Twenty Twenty-Three, Twenty Twenty-Four, Twenty Twenty-Five, and custom block themes.

= Can I remove dates from the WordPress REST API (`/wp-json/wp/v2/`)? =
Yes, in Pro. Enable **REST API** under **Where to Apply** to strip `date`, `date_gmt`, `modified`, and `modified_gmt` fields from public `/wp-json/wp/v2/` responses.

= Dates or author names are still showing on my theme. How do I fix it? =
Open the **Visual Picker** tab, click the remaining date or author element inside the live preview, and click **Save Rules**. If you use a caching plugin (such as WP Rocket, LiteSpeed Cache, W3 Total Cache, or WP Super Cache) or a CDN, purge your page cache after saving.

= Is this plugin safe? Does it delete my posts or publish dates? =
Yes — removal is completely non-destructive. Your posts, real publish timestamps, and database records are never modified or deleted. Deactivating the plugin immediately restores dates and author names across your site.

= Where did the legacy Classic Editor meta box go in version 3.0? =
Version 3.0 replaces the duplicate legacy meta box with a native Block Editor sidebar panel (`Meta & Date Remover`) alongside the Elementor document settings panel, eliminating double controls inside the editor.

== Screenshots ==

1. Overview dashboard with the 4-Layer Live Verification Audit and searchable post, page, or URL target picker.
2. Unified Settings screen with independent date/author toggles, location controls, and context-aware SEO schema detection.
3. Visual Picker Studio with live site preview and per-rule Everywhere or This page scoping.

== Changelog ==

= 3.1.2 =
* Changed the plugin recommendation on the Overview screen: it now suggests only Image Pilot, only on sites with 200 or more images, and "No thanks" hides it for good.
* SSLKit is now listed only under More Plugins.

= 3.1.1 =
* Fixed the Homepage, Archives, Categories & Tags, and Search Results switches: turning one off now keeps dates and authors there. Existing sites keep hiding dates on archives, categories, and search. If you had Homepage turned off, dates will now show there.
* Fixed the Live Audit reporting "verified" when it could not load your page. It now says "Unverified".
* Fixed extra empty date tags in some themes.
* Pro: Fixed SEOPress date removal, and AIOSEO social date tags that were left in place. Added detection of AIOSEO Pro.
* Pro: "Always Show" posts, excluded categories, and post age rules now also apply on the homepage, archives, and search results.
* Pro: SEO schema removal now respects excluded categories and post age rules.
* Pro: REST API date removal no longer affects the block editor.
* Upgrade window now shows the price and the correct 7-day guarantee.

= 3.1.0 =
* Improved admin dashboard navigation and UI polish.
* Performance and compatibility refinements for WordPress admin.

= 3.0.0 =
* Major UI redesign built with Vue 3, Pinia, and scoped Tailwind CSS (removed Element Plus and bloated dependencies; admin bundle reduced by >80%).
* Added 4-Layer Live Verification Audit on Overview with searchable target picker (Latest Post, Homepage, or any published post/page/URL).
* Unlocked Pages targeting and 1 free site-wide Visual Picker rule in Free.
* Added server-side Block Theme (FSE) removal for `core/post-date`, `core/post-author`, and `core/post-author-name` (WP 6.9+ Block Bindings compatible).
* Added native Block Editor sidebar panel (`assets/js/gutenberg-sidebar.js`) with 3-state overrides (`Inherit`, `Always Hide`, `Always Show`) and removed duplicate legacy meta box.
* Unified per-post `Always Show` override support across Yoast SEO, Rank Math, SEOPress, AIOSEO, and WooCommerce.
* Bundled auto-detected selector definitions for 177 top WordPress.org classic themes (`includes/data/theme-selectors.json`, ~3 KB gzipped) with zero external network calls.
* Fixed Multisite forced settings to preserve site-specific options and added `can_use_premium_code()` license validation across Pro hooks (including REST API date stripping and JSON import).
* Upgraded bundled Freemius WordPress SDK from 2.13.1 to 2.13.5 (security update).
* Fixed post-age evaluation when `get_the_date` filters are active and cleared hardcoded default `cssCode` on fresh installs.
* Added automated unit tests, WordPress integration tests, and real-plugin third-party test matrix.

= 2.3.7 =
* Security updates.

= 2.3.6 =
* Added support for Rank Math SEO.
* Added Elementor support.

= 2.3.5 =
* Warning fix.

= 2.3.4 =
* Security updates.

= 2.3.3 =
* Multipage support fix for visual remover.

= 2.3.2 =
* Bug fix in visual remover.

= 2.3.1 =
* Improved security.

= 2.0.0 =
* Visual Remover added.
* Plugin redesign.

== Upgrade Notice ==

= 3.1.2 =
A simpler plugin recommendation on the Overview screen. No changes to date or author removal.

= 3.1.1 =
Fixes the Homepage, Archives, Categories, and Search switches, SEOPress and AIOSEO date removal, and false "verified" audit results. If you had Homepage turned off, dates will now show there.

= 3.0.0 =
Major redesign with a much lighter admin UI, 4-Layer Live Verification Audit, Block Theme (FSE) support, Freemius SDK 2.13.5 security update, Pages unlocked free, and 1 free Visual Picker rule. Existing settings and per-post overrides are preserved automatically.
