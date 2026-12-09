=== SesoLibre News Digest AI ===
Contributors: ellaguno
Tags: news, ai, rss, news digest, automation
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.13.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn news feeds into AI-written, sourced news digests for your site, ready as Gutenberg blocks. Works with OpenAI, Anthropic, DeepSeek or OpenRouter.

== Description ==

SesoLibre News Digest AI builds daily (or hourly, or weekly) news digests for your site. It reads the news feeds you choose (Google News searches for your topics, or any RSS feed), removes duplicates and stories you already covered, and asks the AI provider of your choice to write a summary per topic, with numbered references linking to every original source. The result is saved as a post made of native Gutenberg blocks.

It also generates standalone articles on the topics you configure. Everything can run on a schedule in the background, and every post is created as a draft unless you choose to publish automatically.

You bring your own API key: the plugin works with OpenAI, Anthropic (Claude), DeepSeek and OpenRouter, and you can switch providers and models at any time. The interface is in English with a complete Spanish translation.

= Main Features =

* **Multiple AI providers:**
  * OpenAI (GPT-4o, GPT-3.5, DALL-E 3)
  * Anthropic (Claude Opus 5.5, Sonnet 5.5, Haiku 5.5)
  * DeepSeek (DeepSeek Chat, DeepSeek Coder, DeepSeek R1)
  * OpenRouter (access to 100+ models)

* **Article generation:**
  * AI-generated, attention-grabbing titles
  * Structured HTML content
  * Images generated with DALL-E 3
  * Customizable watermark
  * Automatic category and tag assignment

* **News aggregator:**
  * Fetches news from Google News
  * AI-generated summaries
  * Automatic URL deduplication
  * References to original sources

* **Automatic scheduling:**
  * Scheduled article generation
  * Scheduled news generation
  * Configurable frequencies (hourly, daily, weekly)
  * Background processing with real progress (no request timeouts)

* **Admin panel:**
  * Dashboard with statistics and next scheduled runs
  * Generation history with success/error status
  * Token and cost tracking (including current-month cost)
  * Intuitive interface

== Installation ==

1. Upload the `sesolibre-news-digest-ai` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to 'News Digest AI' → 'Settings' to configure your API key.
4. Configure the article and news topics to fit your needs.

== External services ==

This plugin connects to third-party services to do its work. Nothing is sent to any of them until you configure the plugin, and only from your server, when you (or a schedule you set up) generate an article or a news digest, or when you test a provider. The plugin author does not receive any of this data.

= AI providers (the one you select) =
The selected provider receives your topic, the prompt templates from the settings, and the titles, descriptions and links of the news items being summarized, together with your API key. It returns the generated text. When an image provider is enabled, the image prompt (built from the digest headlines or the article topic) is sent to OpenAI or OpenRouter, which return the generated image.

* OpenAI (api.openai.com). Terms: https://openai.com/policies/terms-of-use Privacy: https://openai.com/policies/privacy-policy
* Anthropic (api.anthropic.com). Terms: https://www.anthropic.com/legal/commercial-terms Privacy: https://www.anthropic.com/legal/privacy
* DeepSeek (api.deepseek.com). Terms: https://cdn.deepseek.com/policies/en-US/deepseek-open-platform-terms-of-service.html Privacy: https://cdn.deepseek.com/policies/en-US/deepseek-privacy-policy.html
* OpenRouter (openrouter.ai). Terms: https://openrouter.ai/terms Privacy: https://openrouter.ai/privacy

= Google News =
Used as the default news source. The plugin requests Google News RSS feeds (news.google.com) for the topics you configure; the request contains only the topic search terms and language/region parameters. To link to the original stories, Google News redirect links are resolved through news.google.com. No personal data is sent.
Terms: https://policies.google.com/terms Privacy: https://policies.google.com/privacy

= News websites and RSS feeds you add =
The plugin downloads the RSS feeds you add in the settings. If you enable the optional per-topic image gallery (disabled by default), it also opens the original story pages to read their preview image (og:image) and saves a resized copy to your media library. These requests go to each publisher's website and contain no personal data. Images belong to their publishers: enable the gallery only if you have the right to reuse them.

== Frequently Asked Questions ==

= How much does it cost to use this plugin? =

The plugin is free, but the AI APIs have costs. Costs vary by provider:

* OpenAI GPT-4o: ~$0.005/1K input tokens, ~$0.015/1K output tokens
* Anthropic Claude: from ~$0.0001/1K input tokens (Haiku 5.5) to ~$0.004/1K input, ~$0.02/1K output (Opus 5.5)
* DeepSeek: ~$0.00014/1K tokens (very economical)

= Can I use multiple providers? =

Yes, you can configure all providers and switch between them as needed.

= Are articles published automatically? =

By default, articles are created as drafts. You can configure automatic publishing.

= Does it work with any WordPress theme? =

Yes, the plugin generates standard HTML compatible with any theme.

= Does scheduled generation require anything special? =

It relies on WP-Cron, which is enabled by default. Generation runs in the background and reports real progress; failures are recorded in the history and can be emailed to the admin.

== Screenshots ==

1. Main dashboard with statistics
2. Article generator
3. News generator
4. Settings page
5. Generation history

== Changelog ==

= 2.13.0 =
* Renamed to SesoLibre News Digest AI (text domain and plugin folder: sesolibre-news-digest-ai). Settings and history are kept.
* The per-topic image gallery, which copies preview images from the original news sites, is now disabled by default and explains that the images belong to their publishers.
* Readme: documented every external service the plugin contacts.

= 2.12.0 =
* News settings: the digest title (with a {date} placeholder) and the headlines summary heading are now editable
* Fix: on Spanish locales other than es_ES (es_MX, es_AR, ...) the bundled translation was loaded under the wrong locale and the interface and digest headings stayed in English
* Anthropic: current Claude models (Opus 5.5, Sonnet 5.5, Haiku 5.5, Opus 5, Sonnet 5, Haiku 4.5); the default is now Claude Opus 5.5. Retired models saved in the settings (Claude 3.x, claude-sonnet-4-20250514) are replaced automatically
* Anthropic: requests no longer send temperature (rejected by current models), read the text after thinking blocks, report safety refusals clearly and enable server-side model fallback on supported models
* Model settings: the text model is now a drop-down with the recommended models of the selected provider, plus "Other" to type any model ID (replaces the "Load models" button)

= 2.11.0 =
* Internationalization: the interface source language is now English, with a bundled Spanish translation (languages/). Any Spanish locale (es_MX, es_AR, ...) falls back to es_ES; a .pot template is included for new translations
* Note: headings inserted into news digests ("Daily Summary", source tooltips, the digest title) follow the site language
* Dashboard: "Run now" asks for confirmation and shows live progress, with links to the generated post or to the History on error
* Leaving the Generate Article/News page no longer loses track of a running job: returning to the page resumes the progress view
* Recent activity on the Dashboard shows the success/error status and the post title (or "post deleted")
* Generate Article: warning and custom-topic default when no topics are configured, clearer category option, custom-topic validation
* Generate News: at least one topic must be selected (an empty selection used to silently include all topics)
* Confirmation before generating content with status "Published"
* Error screens include a "View History" button
* Numbers and costs are formatted according to the site locale
* Remaining hardcoded Spanish strings in the admin JavaScript are now translatable

= 2.10.6 =
* Settings: saving now returns to the tab you were on instead of always jumping back to the first tab
* Dashboard: schedule frequencies are shown as readable labels ("Diario", "Dos veces al día"...) instead of internal keys (daily, twicedaily)
* Provider names are displayed with their proper spelling (OpenAI, DeepSeek, OpenRouter) on the Dashboard and History
* The word-range validation message on the article form is now translatable

= 2.10.5 =
* Fixed: articles published as "(sin título)" with the title as the first heading of the content — the title call used max_tokens 100, which reasoning models exhaust before answering; now 1000 with a 4000 retry (shared retry helper moved to the provider base class)
* If the title still comes back empty, it is extracted from the first h1/h2 of the generated content (and that heading is removed); a duplicated leading heading equal to the title is also removed; last resort: the topic is used as title
* News: source-reference rows now have vertical margin so they no longer stick to the section image

= 2.10.4 =
* Fixed: reasoning models (DeepSeek R1/v4, etc.) could spend the whole max_tokens budget on internal reasoning and return an empty summary with no error — empty completions are now detected (with finish_reason logged) and retried once with a larger token budget
* General summary max_tokens raised from 1000 to 2000 (retry: 6000); topic summaries retry with 4000
* DeepSeek and OpenRouter providers now return a descriptive error instead of silently empty content

= 2.10.3 =
* Fixed: source reference icons rendered as empty boxes — KSES strips the data: protocol on save (wp_allowed_protocols is cached before the plugin can allow it), so SVG data-URI numbers were replaced with plain-text numbers styled inline
* Fixed: the general summary ("Resumen del Día") is now generated after processing topics, using both source headlines and the news actually included in the article, instead of silently skipping when RSS sources returned no headlines
* The general summary status (processed / no headlines / error) is now shown as the first row of the per-section report
* Sources saved by older versions without the 'activo' key are treated as active instead of being skipped
* Fixed: the generated-image placeholder was only inserted when the general summary succeeded
* Badge reference style: background changed from rgba() to a hex tint, since KSES also discards rgba() in inline styles

= 2.10.2 =
* WordPress Coding Standards / Plugin Check compliance: output escaping, wp_unslash on inputs, $wpdb->prepare and justified phpcs:ignore for custom-table queries
* Discouraged functions replaced with WordPress equivalents (wp_strip_all_tags, wp_parse_url, wp_delete_file, gmdate)
* i18n: translators comments and numbered placeholders
* The title_normalized column moved to the versioned schema (dbDelta, DB v3); removed runtime ALTER TABLE statements
* Removed discouraged load_plugin_textdomain() call (WordPress auto-loads translations since 4.6)
* readme translated to English

= 2.10.0 =
* Background generation: the page no longer blocks; the job is queued and runs via cron, avoiding timeouts on long generations
* Real progress bar (via job-status polling) instead of a simulated one
* Actionable dashboard: next scheduled runs, "Run now" button and current-month cost
* Model selector with autocomplete and a "Load models" button that queries the provider catalog
* Min/max word validation and unsaved-changes warning on the Settings page
* Fixed the "Test Connection" button label after testing; JS strings internationalized and escaped

= 2.9.0 =
* Security: KSES filters (data: URIs) scoped to the plugin content instead of weakening wp_kses site-wide
* Security: API keys are no longer printed in full in the HTML (write-only masked pattern)
* Scheduled-generation errors visible on the Dashboard, with a button to clear them
* Email notifications for scheduled generation (with an "errors only" mode)
* History also records failures (status column and error message) and can filter by them
* Debug logging gated behind WP_DEBUG; response dumps truncated
* Removed ~900 lines of dead code (Wikimedia regions/maps, unregistered REST, duplicated Settings API)
* Centralized option defaults (fixes divergences between activation and settings)

= 2.8.8 =
* The author selector is respected when generating articles and news
* The configured text model is honored by all 4 providers; history records the real model
* Fixed a potential fatal error when creating categories from cron
* wp_insert_post failures are no longer silent
* Lock against overlapping cron runs (avoids duplicate posts and spend)
* Anti-SSRF: destination validation and wp_safe_remote_get for feeds, og:image and image downloads

= 1.0.0 =
* Initial release
* Support for OpenAI, Anthropic, DeepSeek and OpenRouter
* Article generation with images
* RSS news aggregator
* Automatic scheduling with WP-Cron
* Complete admin panel

== Upgrade Notice ==

= 2.12.0 =
Fixes Anthropic generation with retired Claude models, adds editable digest titles and fixes the Spanish translation on es_MX and other Spanish locales.

= 2.11.0 =
The admin interface is now in English by default, with a bundled Spanish translation that loads automatically on Spanish-language sites.

= 2.10.2 =
WordPress Plugin Check compliance and English readme. The history table migrates automatically.

= 2.10.0 =
Generation now runs in the background with real progress. Requires WP-Cron to be working on the site (enabled by default). Dashboard with "Run now" and monthly cost.

= 2.9.0 =
Security improvements (scoped KSES, masked API keys) and visibility of automatic-generation errors. The history table migrates automatically.

== Privacy Policy ==

This plugin sends data to external AI APIs (OpenAI, Anthropic, DeepSeek, OpenRouter) depending on the configured provider. Prompts and generated content are processed by those services; see "External services" above for what is sent and each provider's terms.

The plugin stores locally:

* Settings and API keys (in the WordPress options table; protect access to your database)
* Generation history
* Used news URLs

The interface is in English and includes a Spanish translation, used automatically for any Spanish locale.
