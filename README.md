# WordPress News & Article Generator

AI-powered content generation for WordPress: full articles and daily news digests, written by the AI provider of your choice and published directly to your site.

This repository contains two tools:

| Component | Path | Status |
|-----------|------|--------|
| **SesoLibre News Digest AI** — WordPress plugin | [`wordpress-plugin/sesolibre-news-digest-ai`](wordpress-plugin/sesolibre-news-digest-ai) | Active (v2.13.0) |
| Python publisher (CLI, XML-RPC) | [`publica.py`](publica.py), [`src/`](src) | Legacy |

---

## SesoLibre News Digest AI (WordPress plugin)

**Current version:** 2.12.0 · **Requires WordPress:** 5.8+ · **Tested up to:** 7.0 · **Requires PHP:** 7.4+ · **License:** GPLv2 or later

### Features

- **Multiple AI providers:** OpenAI, Anthropic (Claude), DeepSeek and OpenRouter (100+ models), with a model drop-down of each provider's recommended models (or any custom model ID).
- **Article generation:** AI-written titles, structured content, featured image (DALL·E) with optional watermark, automatic categories and tags.
- **News digests:** pulls headlines from Google News / RSS sources per topic, summarizes them, deduplicates URLs and adds references to the original sources.
- **Scheduling:** automatic article and news generation via WP-Cron (hourly, twice daily, daily, weekly).
- **Background jobs:** generation runs in the background with real progress reporting, so long generations never hit request timeouts.
- **Dashboard & history:** statistics, next scheduled runs with a "Run now" button, token and cost tracking (total and current month), success/error history with filters.
- **Notifications:** optional email alerts for scheduled runs (all runs or errors only).

- **Translations:** the interface is in English and ships with a Spanish translation (used for any `es_*` locale). A `.pot` template in [`languages/`](wordpress-plugin/sesolibre-news-digest-ai/languages) is provided for new translations.

### Installation

1. Build the release zip (or download it from the Releases page, if available):

   ```bash
   ./wordpress-plugin/build-release.sh
   ```

   This produces `wordpress-plugin/sesolibre-news-digest-ai-X.Y.Z.zip` and verifies that the version in the plugin header, the `AICG_VERSION` constant and the `Stable tag` in `readme.txt` all match.

2. In WordPress, go to **Plugins → Add New → Upload Plugin** and upload the zip (or copy the `sesolibre-news-digest-ai` folder into `wp-content/plugins/`).
3. Activate the plugin.
4. Go to **AI Content → Settings**, enter the API key for your provider and click **Test Connection**.
5. Configure your article topics and news topics/sources, then generate content from **AI Content → Generate Article** or **Generate News**.

### Scheduled generation

Scheduled runs rely on WP-Cron, which is triggered by site traffic. On low-traffic sites, consider disabling the built-in trigger and calling `wp-cron.php` from a real system cron job:

```php
// wp-config.php
define('DISABLE_WP_CRON', true);
```

```bash
*/5 * * * * curl -s https://your-site.com/wp-cron.php?doing_wp_cron > /dev/null
```

### Costs

The plugin is free, but AI API calls are billed by each provider. The dashboard tracks estimated token usage and cost per generation and per month.

### Privacy

Prompts and generated content are sent to the configured AI provider. API keys, settings, generation history and used news URLs are stored in your WordPress database. See the provider's privacy policy for details.

### Changelog

See [`readme.txt`](wordpress-plugin/sesolibre-news-digest-ai/readme.txt) for the full changelog.

---

## Python publisher (legacy)

A standalone command-line tool that generates content with OpenAI and publishes it to WordPress over XML-RPC. It predates the plugin and is kept for reference.

### Requirements

- Python 3.8+
- Dependencies:

  ```bash
  pip install -r requirements.txt
  ```

### Configuration

Copy the example configuration and fill in your OpenAI API key, sites and topics:

```bash
cp config/wordpress_config.example.json config/wordpress_config.json
```

`config/wordpress_config.json` is git-ignored because it contains credentials. Each entry under `sites` needs the XML-RPC URL, username and password (use an application password).

### Usage

Generate and publish an article (random topic from `article_topics` if `--tema` is omitted):

```bash
python publica.py --articulo --tema "Technology and Innovation" --sitio example_site
```

Generate and publish a news digest:

```bash
python publica.py --noticias --sitio example_site
```

| Option | Description |
|--------|-------------|
| `--articulo` | Generate and publish an article |
| `--noticias` | Generate and publish a news digest |
| `--tema` | Topic for the article (optional) |
| `--sitio` | Site key from the `sites` section of the config (default: `pruebas`) |

---

## Support this project

☕ If you find this project useful, you can support it: [buy me a coffee](https://buymeacoffee.com/ellaguno).

## License

The WordPress plugin is licensed under GPLv2 or later.
