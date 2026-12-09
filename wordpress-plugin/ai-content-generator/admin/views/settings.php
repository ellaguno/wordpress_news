<?php
/**
 * Vista de configuración del plugin
 *
 * @package AI_Content_Generator
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Estas variables son locales al método que incluye esta plantilla, no globales.
?>

<div class="wrap aicg-settings-wrap">
    <h1>
        <span class="dashicons dashicons-admin-generic"></span>
        <?php esc_html_e('AI Content Generator - Settings', 'ai-content-generator'); ?>
    </h1>

    <?php settings_errors(); ?>

    <form method="post" action="options.php">
        <?php
        settings_fields('aicg-settings');
        ?>

        <div class="aicg-settings-container">
            <!-- Tabs de navegación -->
            <nav class="aicg-settings-nav">
                <a href="#provider-settings" class="aicg-nav-tab active">
                    <span class="dashicons dashicons-cloud"></span>
                    <?php esc_html_e('Providers', 'ai-content-generator'); ?>
                </a>
                <a href="#model-settings" class="aicg-nav-tab">
                    <span class="dashicons dashicons-admin-tools"></span>
                    <?php esc_html_e('Models', 'ai-content-generator'); ?>
                </a>
                <a href="#article-settings" class="aicg-nav-tab">
                    <span class="dashicons dashicons-media-document"></span>
                    <?php esc_html_e('Articles', 'ai-content-generator'); ?>
                </a>
                <a href="#news-settings" class="aicg-nav-tab">
                    <span class="dashicons dashicons-rss"></span>
                    <?php esc_html_e('News', 'ai-content-generator'); ?>
                </a>
                <a href="#image-settings" class="aicg-nav-tab">
                    <span class="dashicons dashicons-format-image"></span>
                    <?php esc_html_e('Images', 'ai-content-generator'); ?>
                </a>
                <a href="#schedule-settings" class="aicg-nav-tab">
                    <span class="dashicons dashicons-clock"></span>
                    <?php esc_html_e('Scheduling', 'ai-content-generator'); ?>
                </a>
            </nav>

            <div class="aicg-settings-content">
                <!-- Sección: Proveedores -->
                <div id="provider-settings" class="aicg-settings-section active">
                    <h2><?php esc_html_e('AI Provider Settings', 'ai-content-generator'); ?></h2>
                    <p class="description">
                        <?php esc_html_e('Configure the API keys for the providers you want to use. You can configure multiple providers and switch between them.', 'ai-content-generator'); ?>
                    </p>

                    <table class="form-table">
                        <?php
                        $api_keys_config = array(
                            'openai' => array(
                                'name' => 'OpenAI',
                                'url' => 'https://platform.openai.com/api-keys',
                                'description' => 'GPT-4o, GPT-3.5, DALL-E 3'
                            ),
                            'anthropic' => array(
                                'name' => 'Anthropic',
                                'url' => 'https://console.anthropic.com/settings/keys',
                                'description' => 'Claude Sonnet, Claude Opus, Claude Haiku'
                            ),
                            'deepseek' => array(
                                'name' => 'DeepSeek',
                                'url' => 'https://platform.deepseek.com/api_keys',
                                'description' => 'DeepSeek Chat, DeepSeek Coder, DeepSeek R1'
                            ),
                            'openrouter' => array(
                                'name' => 'OpenRouter',
                                'url' => 'https://openrouter.ai/keys',
                                'description' => 'Acceso a múltiples modelos (GPT, Claude, Llama, Gemini, etc.)'
                            )
                        );

                        foreach ($api_keys_config as $key => $config) :
                            $option_name = 'aicg_' . $key . '_api_key';
                            // Nunca imprimir la clave completa en el HTML: solo la máscara
                            $display_value = AICG_Admin_Settings::get_masked_api_key($option_name);
                        ?>
                        <tr class="aicg-api-key-row" data-provider="<?php echo esc_attr($key); ?>">
                            <th scope="row">
                                <label for="<?php echo esc_attr($option_name); ?>">
                                    <?php echo esc_html($config['name']); ?> API Key
                                </label>
                            </th>
                            <td>
                                <div class="aicg-api-key-wrapper">
                                    <input type="password"
                                           name="<?php echo esc_attr($option_name); ?>"
                                           id="<?php echo esc_attr($option_name); ?>"
                                           value="<?php echo esc_attr($display_value); ?>"
                                           class="regular-text aicg-api-key-input"
                                           autocomplete="off">
                                    <button type="button" class="button aicg-toggle-visibility" data-target="<?php echo esc_attr($option_name); ?>">
                                        <span class="dashicons dashicons-visibility"></span>
                                    </button>
                                    <button type="button" class="button button-secondary aicg-test-connection" data-provider="<?php echo esc_attr($key); ?>">
                                        <?php esc_html_e('Test Connection', 'ai-content-generator'); ?>
                                    </button>
                                </div>
                                <span class="aicg-test-result" id="test-result-<?php echo esc_attr($key); ?>"></span>
                                <?php if ($display_value) : ?>
                                <p class="description">
                                    <?php esc_html_e('For security, only the last 4 characters are shown. Paste a new key to replace it, or leave the field empty to remove it.', 'ai-content-generator'); ?>
                                </p>
                                <?php endif; ?>
                                <p class="description">
                                    <?php echo esc_html($config['description']); ?> -
                                    <a href="<?php echo esc_url($config['url']); ?>" target="_blank">
                                        <?php esc_html_e('Get API Key', 'ai-content-generator'); ?>
                                        <span class="dashicons dashicons-external"></span>
                                    </a>
                                </p>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

                <!-- Sección: Modelos -->
                <div id="model-settings" class="aicg-settings-section">
                    <h2><?php esc_html_e('Model Settings', 'ai-content-generator'); ?></h2>
                    <p class="description">
                        <?php esc_html_e('Select the providers and models to use for text and images.', 'ai-content-generator'); ?>
                    </p>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="aicg_text_provider"><?php esc_html_e('Text Provider', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $text_providers = AICG_AI_Provider_Factory::get_available_providers();
                                $current_text_provider = get_option('aicg_ai_provider', 'openai');
                                ?>
                                <select name="aicg_ai_provider" id="aicg_text_provider" class="aicg-text-provider-select">
                                    <?php foreach ($text_providers as $key => $provider) : ?>
                                        <option value="<?php echo esc_attr($key); ?>"
                                                <?php selected($current_text_provider, $key); ?>
                                                data-models="<?php echo esc_attr($key); ?>">
                                            <?php echo esc_html($provider['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('The provider used to generate text (articles and news).', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_default_model"><?php esc_html_e('Text Model', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                // Catálogo de modelos por proveedor para el combo
                                $aicg_model_catalog = array();
                                foreach (array_keys($text_providers) as $aicg_pkey) {
                                    $aicg_prov = AICG_AI_Provider_Factory::create($aicg_pkey);
                                    if (is_wp_error($aicg_prov)) {
                                        continue;
                                    }
                                    $aicg_model_catalog[$aicg_pkey] = array();
                                    foreach ($aicg_prov->get_available_models() as $aicg_mid => $aicg_meta) {
                                        $aicg_model_catalog[$aicg_pkey][] = array(
                                            'id'   => $aicg_mid,
                                            'name' => isset($aicg_meta['name']) ? $aicg_meta['name'] : $aicg_mid,
                                        );
                                    }
                                }
                                ?>
                                <select id="aicg_default_model_select"
                                        data-catalog="<?php echo esc_attr(wp_json_encode($aicg_model_catalog)); ?>"
                                        data-custom-label="<?php esc_attr_e('Other (enter model ID)...', 'ai-content-generator'); ?>">
                                </select>
                                <input type="text"
                                       name="aicg_default_model"
                                       id="aicg_default_model"
                                       value="<?php echo esc_attr(get_option('aicg_default_model', 'gpt-4o')); ?>"
                                       placeholder="<?php esc_attr_e('Model ID', 'ai-content-generator'); ?>"
                                       class="regular-text">
                                <p class="description">
                                    <?php esc_html_e('Choose one of the recommended models for the selected provider, or "Other" to enter any model ID the provider offers.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_image_provider"><?php esc_html_e('Image Provider', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $image_provider = get_option('aicg_image_provider', 'openai'); ?>
                                <select name="aicg_image_provider" id="aicg_image_provider">
                                    <option value="openai" <?php selected($image_provider, 'openai'); ?>>OpenAI (DALL-E)</option>
                                    <option value="openrouter" <?php selected($image_provider, 'openrouter'); ?>>OpenRouter</option>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_image_model"><?php esc_html_e('Image Model', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <input type="text"
                                       name="aicg_image_model"
                                       id="aicg_image_model"
                                       value="<?php echo esc_attr(get_option('aicg_image_model', 'dall-e-3')); ?>"
                                       class="regular-text">
                                <p class="description">
                                    <?php esc_html_e('Available models: dall-e-3, dall-e-2', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Sección: Artículos -->
                <div id="article-settings" class="aicg-settings-section">
                    <h2><?php esc_html_e('Article Settings', 'ai-content-generator'); ?></h2>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="aicg_article_min_words"><?php esc_html_e('Minimum words', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <input type="number"
                                       name="aicg_article_min_words"
                                       id="aicg_article_min_words"
                                       value="<?php echo esc_attr(get_option('aicg_article_min_words', 1500)); ?>"
                                       min="100"
                                       max="10000"
                                       class="small-text">
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_article_max_words"><?php esc_html_e('Maximum words', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <input type="number"
                                       name="aicg_article_max_words"
                                       id="aicg_article_max_words"
                                       value="<?php echo esc_attr(get_option('aicg_article_max_words', 2000)); ?>"
                                       min="100"
                                       max="10000"
                                       class="small-text">
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_article_sections"><?php esc_html_e('Number of sections', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <input type="number"
                                       name="aicg_article_sections"
                                       id="aicg_article_sections"
                                       value="<?php echo esc_attr(get_option('aicg_article_sections', 4)); ?>"
                                       min="1"
                                       max="10"
                                       class="small-text">
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_article_topics"><?php esc_html_e('Article Topics', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $topics = get_option('aicg_article_topics', array());
                                $topics_text = is_array($topics) ? implode("\n", $topics) : '';
                                ?>
                                <textarea name="aicg_article_topics"
                                          id="aicg_article_topics"
                                          rows="10"
                                          cols="50"
                                          class="large-text"><?php echo esc_textarea($topics_text); ?></textarea>
                                <p class="description">
                                    <?php esc_html_e('One topic per line. These topics are used when a random article is generated.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Sección: Noticias -->
                <div id="news-settings" class="aicg-settings-section">
                    <h2><?php esc_html_e('News Settings', 'ai-content-generator'); ?></h2>
                    <p class="description">
                        <?php esc_html_e('Configure the topics for the RSS news aggregator.', 'ai-content-generator'); ?>
                    </p>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="aicg_news_digest_title"><?php esc_html_e('Digest title', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <input type="text"
                                       name="aicg_news_digest_title"
                                       id="aicg_news_digest_title"
                                       value="<?php echo esc_attr(get_option('aicg_news_digest_title', '')); ?>"
                                       placeholder="<?php echo esc_attr(AICG_News_Aggregator::get_digest_title('{date}')); ?>"
                                       class="regular-text">
                                <p class="description">
                                    <?php esc_html_e('Title of the generated news post. Use {date} to insert the date. Leave empty to use the default.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_summary_heading"><?php esc_html_e('Headlines summary heading', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <input type="text"
                                       name="aicg_news_summary_heading"
                                       id="aicg_news_summary_heading"
                                       value="<?php echo esc_attr(get_option('aicg_news_summary_heading', '')); ?>"
                                       placeholder="<?php echo esc_attr(AICG_News_Aggregator::get_summary_heading()); ?>"
                                       class="regular-text">
                                <p class="description">
                                    <?php esc_html_e('Heading of the top headlines section at the start of the digest. Leave empty to use the default.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label><?php esc_html_e('News Topics', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <p class="description" style="margin-bottom: 10px;">
                                    <span class="dashicons dashicons-move" style="color: #999;"></span>
                                    <?php esc_html_e('Drag to reorder the topics. The order is reflected in the generated digest.', 'ai-content-generator'); ?>
                                </p>
                                <div id="aicg-news-topics-container" class="aicg-sortable-container">
                                    <?php
                                    $news_topics = get_option('aicg_news_topics', array());
                                    if (!empty($news_topics)) :
                                        foreach ($news_topics as $index => $topic) :
                                    ?>
                                        <div class="aicg-news-topic-row aicg-sortable-item">
                                            <span class="aicg-drag-handle dashicons dashicons-menu" title="<?php esc_attr_e('Drag to reorder', 'ai-content-generator'); ?>"></span>
                                            <input type="text"
                                                   name="aicg_news_topics[<?php echo esc_attr($index); ?>][nombre]"
                                                   value="<?php echo esc_attr($topic['nombre']); ?>"
                                                   placeholder="<?php esc_attr_e('Topic name', 'ai-content-generator'); ?>"
                                                   class="regular-text aicg-topic-nombre">
                                            <input type="url"
                                                   name="aicg_news_topics[<?php echo esc_attr($index); ?>][imagen]"
                                                   value="<?php echo esc_attr(isset($topic['imagen']) ? $topic['imagen'] : ''); ?>"
                                                   placeholder="<?php esc_attr_e('Image URL (optional)', 'ai-content-generator'); ?>"
                                                   class="regular-text aicg-topic-imagen">
                                            <button type="button" class="button aicg-remove-topic">
                                                <span class="dashicons dashicons-trash"></span>
                                            </button>
                                        </div>
                                    <?php
                                        endforeach;
                                    endif;
                                    ?>
                                </div>
                                <button type="button" class="button" id="aicg-add-news-topic">
                                    <span class="dashicons dashicons-plus"></span>
                                    <?php esc_html_e('Add Topic', 'ai-content-generator'); ?>
                                </button>
                                <p class="description">
                                    <?php esc_html_e('Each topic searches Google News and generates a summary.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label><?php esc_html_e('Main RSS Sources', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <p class="description" style="margin-bottom: 10px;">
                                    <?php esc_html_e('RSS sources used for the top headlines of the "Daily Summary". You can use Google News or other RSS sources.', 'ai-content-generator'); ?>
                                </p>
                                <div id="aicg-news-sources-container">
                                    <?php
                                    $default_sources = array(
                                        array(
                                            'nombre' => 'Google News - Mundo',
                                            'url' => 'https://news.google.com/news/rss/headlines/section/topic/WORLD?hl=es-419&gl=MX&ceid=MX:es-419',
                                            'activo' => true
                                        ),
                                        array(
                                            'nombre' => 'Google News - Nacional',
                                            'url' => 'https://news.google.com/news/rss/headlines/section/topic/NATION?hl=es-419&gl=MX&ceid=MX:es-419',
                                            'activo' => true
                                        ),
                                        array(
                                            'nombre' => 'Google News - Última Hora',
                                            'url' => 'https://news.google.com/news/rss/headlines/section/topic/BREAKING?hl=es-419&gl=MX&ceid=MX:es-419',
                                            'activo' => true
                                        )
                                    );
                                    $news_sources = get_option('aicg_news_sources', $default_sources);
                                    if (empty($news_sources)) {
                                        $news_sources = $default_sources;
                                    }
                                    foreach ($news_sources as $index => $source) :
                                    ?>
                                        <div class="aicg-news-source-row" style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px; padding: 10px; background: #f9f9f9; border-radius: 4px;">
                                            <label style="display: flex; align-items: center;">
                                                <input type="checkbox"
                                                       name="aicg_news_sources[<?php echo esc_attr($index); ?>][activo]"
                                                       value="1"
                                                       <?php checked(isset($source['activo']) ? $source['activo'] : true); ?>>
                                            </label>
                                            <input type="text"
                                                   name="aicg_news_sources[<?php echo esc_attr($index); ?>][nombre]"
                                                   value="<?php echo esc_attr($source['nombre']); ?>"
                                                   placeholder="<?php esc_attr_e('Source name', 'ai-content-generator'); ?>"
                                                   class="regular-text"
                                                   style="width: 200px;">
                                            <input type="url"
                                                   name="aicg_news_sources[<?php echo esc_attr($index); ?>][url]"
                                                   value="<?php echo esc_attr($source['url']); ?>"
                                                   placeholder="<?php esc_attr_e('RSS feed URL', 'ai-content-generator'); ?>"
                                                   class="regular-text"
                                                   style="flex: 1;">
                                            <button type="button" class="button aicg-remove-source">
                                                <span class="dashicons dashicons-trash"></span>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="button" id="aicg-add-news-source">
                                    <span class="dashicons dashicons-plus"></span>
                                    <?php esc_html_e('Add Source', 'ai-content-generator'); ?>
                                </button>
                                <p class="description" style="margin-top: 10px;">
                                    <strong><?php esc_html_e('Google News URL examples:', 'ai-content-generator'); ?></strong><br>
                                    <?php esc_html_e('Technology:', 'ai-content-generator'); ?> <code>https://news.google.com/news/rss/headlines/section/topic/TECHNOLOGY?hl=es-419&gl=MX&ceid=MX:es-419</code><br>
                                    <?php esc_html_e('Business:', 'ai-content-generator'); ?> <code>https://news.google.com/news/rss/headlines/section/topic/BUSINESS?hl=es-419&gl=MX&ceid=MX:es-419</code><br>
                                    <?php esc_html_e('Sports:', 'ai-content-generator'); ?> <code>https://news.google.com/news/rss/headlines/section/topic/SPORTS?hl=es-419&gl=MX&ceid=MX:es-419</code><br>
                                    <?php esc_html_e('Entertainment:', 'ai-content-generator'); ?> <code>https://news.google.com/news/rss/headlines/section/topic/ENTERTAINMENT?hl=es-419&gl=MX&ceid=MX:es-419</code><br>
                                    <?php esc_html_e('Science:', 'ai-content-generator'); ?> <code>https://news.google.com/news/rss/headlines/section/topic/SCIENCE?hl=es-419&gl=MX&ceid=MX:es-419</code><br>
                                    <?php esc_html_e('Health:', 'ai-content-generator'); ?> <code>https://news.google.com/news/rss/headlines/section/topic/HEALTH?hl=es-419&gl=MX&ceid=MX:es-419</code>
                                </p>
                                <p class="description" style="margin-top: 10px;">
                                    <strong><?php esc_html_e('RSS feeds from other sources (Crypto, Technology, etc.):', 'ai-content-generator'); ?></strong><br>
                                    <em><?php esc_html_e('⚠️ IMPORTANT: You must use RSS feed URLs, not regular web pages.', 'ai-content-generator'); ?></em><br><br>
                                    <?php esc_html_e('Cointelegraph (Crypto in Spanish):', 'ai-content-generator'); ?> <code>https://es.cointelegraph.com/rss</code><br>
                                    <?php esc_html_e('CoinDesk (Crypto in English):', 'ai-content-generator'); ?> <code>https://www.coindesk.com/arc/outboundfeeds/rss/</code><br>
                                    <?php esc_html_e('Decrypt (Crypto in English):', 'ai-content-generator'); ?> <code>https://decrypt.co/feed</code><br>
                                    <?php esc_html_e('Xataka Mexico:', 'ai-content-generator'); ?> <code>https://www.xataka.com.mx/feed</code><br>
                                    <?php esc_html_e('Wired (Science):', 'ai-content-generator'); ?> <code>https://www.wired.com/feed/category/science/latest/rss</code><br>
                                    <?php esc_html_e('Wired (Security):', 'ai-content-generator'); ?> <code>https://www.wired.com/feed/category/security/latest/rss</code><br>
                                    <?php esc_html_e('Ars Technica:', 'ai-content-generator'); ?> <code>https://feeds.arstechnica.com/arstechnica/index</code><br>
                                    <?php esc_html_e('The Verge:', 'ai-content-generator'); ?> <code>https://www.theverge.com/rss/index.xml</code>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_search_template"><?php esc_html_e('Search Template', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $default_template = 'https://news.google.com/rss/search?q={topic}&hl=es-419&gl=MX&ceid=MX:es-419';
                                $search_template = get_option('aicg_news_search_template', $default_template);
                                ?>
                                <input type="url"
                                       name="aicg_news_search_template"
                                       id="aicg_news_search_template"
                                       value="<?php echo esc_attr($search_template); ?>"
                                       class="large-text"
                                       placeholder="<?php echo esc_attr($default_template); ?>">
                                <p class="description">
                                    <?php esc_html_e('URL used to search news by topic. Use {topic} as the placeholder for the topic name.', 'ai-content-generator'); ?>
                                </p>
                                <button type="button" class="button button-small" id="aicg-reset-search-template" data-default="<?php echo esc_attr($default_template); ?>">
                                    <?php esc_html_e('Restore default', 'ai-content-generator'); ?>
                                </button>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_post_type"><?php esc_html_e('Post Type', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $news_post_type = get_option('aicg_news_post_type', 'post'); ?>
                                <select name="aicg_news_post_type" id="aicg_news_post_type">
                                    <option value="post" <?php selected($news_post_type, 'post'); ?>><?php esc_html_e('Post', 'ai-content-generator'); ?></option>
                                    <option value="page" <?php selected($news_post_type, 'page'); ?>><?php esc_html_e('Page', 'ai-content-generator'); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('Choose whether news digests are created as posts or as pages.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_content_format"><?php esc_html_e('Content Format', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $content_format = get_option('aicg_content_format', 'gutenberg'); ?>
                                <select name="aicg_content_format" id="aicg_content_format">
                                    <option value="gutenberg" <?php selected($content_format, 'gutenberg'); ?>><?php esc_html_e('Gutenberg blocks (recommended)', 'ai-content-generator'); ?></option>
                                    <option value="classic" <?php selected($content_format, 'classic'); ?>><?php esc_html_e('Classic HTML', 'ai-content-generator'); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('Gutenberg produces native content compatible with the block editor. Classic HTML is for older editors.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_featured_image"><?php esc_html_e('Featured Image', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $featured_id = get_option('aicg_news_featured_image', 0);
                                $featured_url = $featured_id ? wp_get_attachment_url($featured_id) : '';
                                ?>
                                <input type="hidden"
                                       name="aicg_news_featured_image"
                                       id="aicg_news_featured_image"
                                       value="<?php echo esc_attr($featured_id); ?>">
                                <button type="button" class="button" id="aicg-select-news-featured">
                                    <?php esc_html_e('Select Image', 'ai-content-generator'); ?>
                                </button>
                                <button type="button" class="button" id="aicg-remove-news-featured" <?php echo $featured_id ? '' : 'style="display:none;"'; ?>>
                                    <?php esc_html_e('Remove', 'ai-content-generator'); ?>
                                </button>
                                <div id="aicg-news-featured-preview" class="aicg-image-preview">
                                    <?php if ($featured_url) : ?>
                                        <img src="<?php echo esc_url($featured_url); ?>" alt="Featured">
                                    <?php endif; ?>
                                </div>
                                <p class="description">
                                    <?php esc_html_e('Fixed image used as the featured image of the news post. If none is selected, no featured image is assigned.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_generate_image"><?php esc_html_e('Generate Image', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="aicg_news_generate_image"
                                           id="aicg_news_generate_image"
                                           value="1"
                                           <?php checked(get_option('aicg_news_generate_image', false)); ?>>
                                    <?php esc_html_e('Generate an AI image for the news digest', 'ai-content-generator'); ?>
                                </label>
                                <p class="description">
                                    <?php esc_html_e('The image is generated with AI from the top headlines and inserted at the beginning of the content (below the title, before the text). Image generation API usage has an additional cost.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_carousel_enabled"><?php esc_html_e('Image Gallery', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="aicg_news_carousel_enabled"
                                           id="aicg_news_carousel_enabled"
                                           value="1"
                                           <?php checked(get_option('aicg_news_carousel_enabled', true)); ?>>
                                    <?php esc_html_e('Show a horizontal image gallery in each section/topic', 'ai-content-generator'); ?>
                                </label>
                                <p class="description">
                                    <?php esc_html_e('Each topic shows a horizontal gallery with the images of its news. Images are downloaded, resized and saved to the media library.', 'ai-content-generator'); ?>
                                </p>
                                <div style="margin-top: 10px; padding: 10px; background: #f9f9f9; border-radius: 4px;">
                                    <strong><?php esc_html_e('Gallery features:', 'ai-content-generator'); ?></strong>
                                    <ul style="margin: 5px 0 0 20px; list-style: disc;">
                                        <li><?php esc_html_e('Up to 5 images per topic', 'ai-content-generator'); ?></li>
                                        <li><?php esc_html_e('Images resized to 400x225px', 'ai-content-generator'); ?></li>
                                        <li><?php esc_html_e('Horizontal scrolling', 'ai-content-generator'); ?></li>
                                        <li><?php esc_html_e('WordPress compatible (no JavaScript)', 'ai-content-generator'); ?></li>
                                        <li><?php esc_html_e('Click an image to open the original story', 'ai-content-generator'); ?></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_reference_style"><?php esc_html_e('Reference Style', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $ref_style = get_option('aicg_reference_style', 'inline'); ?>
                                <select name="aicg_reference_style" id="aicg_reference_style">
                                    <option value="inline" <?php selected($ref_style, 'inline'); ?>><?php esc_html_e('Inline (simple superscript)', 'ai-content-generator'); ?></option>
                                    <option value="circle" <?php selected($ref_style, 'circle'); ?>><?php esc_html_e('Circles (number in a circle)', 'ai-content-generator'); ?></option>
                                    <option value="square" <?php selected($ref_style, 'square'); ?>><?php esc_html_e('Squares (number in a square)', 'ai-content-generator'); ?></option>
                                    <option value="badge" <?php selected($ref_style, 'badge'); ?>><?php esc_html_e('Badge (label style)', 'ai-content-generator'); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('How the reference numbers to news sources are displayed.', 'ai-content-generator'); ?>
                                </p>

                                <!-- Vista previa de estilos -->
                                <div class="aicg-reference-preview" style="margin-top: 15px; padding: 15px; background: #f9f9f9; border-radius: 4px;">
                                    <strong style="display: block; margin-bottom: 10px;"><?php esc_html_e('Preview:', 'ai-content-generator'); ?></strong>
                                    <div class="aicg-preview-inline" style="display: <?php echo $ref_style === 'inline' ? 'block' : 'none'; ?>;">
                                        <?php esc_html_e('Sample text', 'ai-content-generator'); ?> <sup><a href="#" style="color: #0073aa;"><strong>1</strong></a></sup> <sup><a href="#" style="color: #0073aa;"><strong>2</strong></a></sup> <sup><a href="#" style="color: #0073aa;"><strong>3</strong></a></sup>
                                    </div>
                                    <div class="aicg-preview-circle" style="display: <?php echo $ref_style === 'circle' ? 'block' : 'none'; ?>;">
                                        <?php esc_html_e('Sample text', 'ai-content-generator'); ?>
                                        <a href="#" style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; background: #0073aa; color: white; border-radius: 50%; font-size: 12px; text-decoration: none; margin: 0 2px;">1</a>
                                        <a href="#" style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; background: #0073aa; color: white; border-radius: 50%; font-size: 12px; text-decoration: none; margin: 0 2px;">2</a>
                                        <a href="#" style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; background: #0073aa; color: white; border-radius: 50%; font-size: 12px; text-decoration: none; margin: 0 2px;">3</a>
                                    </div>
                                    <div class="aicg-preview-square" style="display: <?php echo $ref_style === 'square' ? 'block' : 'none'; ?>;">
                                        <?php esc_html_e('Sample text', 'ai-content-generator'); ?>
                                        <a href="#" style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; background: #0073aa; color: white; border-radius: 3px; font-size: 12px; text-decoration: none; margin: 0 2px;">1</a>
                                        <a href="#" style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; background: #0073aa; color: white; border-radius: 3px; font-size: 12px; text-decoration: none; margin: 0 2px;">2</a>
                                        <a href="#" style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; background: #0073aa; color: white; border-radius: 3px; font-size: 12px; text-decoration: none; margin: 0 2px;">3</a>
                                    </div>
                                    <div class="aicg-preview-badge" style="display: <?php echo $ref_style === 'badge' ? 'block' : 'none'; ?>;">
                                        <?php esc_html_e('Sample text', 'ai-content-generator'); ?>
                                        <a href="#" style="display: inline-block; padding: 2px 8px; background: #e7f3ff; color: #0073aa; border-radius: 10px; font-size: 11px; text-decoration: none; margin: 0 2px;">1</a>
                                        <a href="#" style="display: inline-block; padding: 2px 8px; background: #e7f3ff; color: #0073aa; border-radius: 10px; font-size: 11px; text-decoration: none; margin: 0 2px;">2</a>
                                        <a href="#" style="display: inline-block; padding: 2px 8px; background: #e7f3ff; color: #0073aa; border-radius: 10px; font-size: 11px; text-decoration: none; margin: 0 2px;">3</a>
                                    </div>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_reference_color"><?php esc_html_e('Reference Color', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $ref_color = get_option('aicg_reference_color', '#0073aa'); ?>
                                <input type="color"
                                       name="aicg_reference_color"
                                       id="aicg_reference_color"
                                       value="<?php echo esc_attr($ref_color); ?>"
                                       style="width: 60px; height: 30px; padding: 0; border: 1px solid #ddd;">
                                <input type="text"
                                       id="aicg_reference_color_text"
                                       value="<?php echo esc_attr($ref_color); ?>"
                                       class="small-text"
                                       style="margin-left: 10px;">
                                <p class="description">
                                    <?php esc_html_e('Main color for the reference numbers.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_reference_size"><?php esc_html_e('Reference Size', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $ref_size = get_option('aicg_reference_size', 24); ?>
                                <input type="range"
                                       name="aicg_reference_size"
                                       id="aicg_reference_size"
                                       min="12"
                                       max="32"
                                       step="2"
                                       value="<?php echo esc_attr($ref_size); ?>"
                                       style="width: 150px; vertical-align: middle;">
                                <span id="aicg_reference_size_value" style="margin-left: 10px; font-weight: bold;"><?php echo esc_html($ref_size); ?>px</span>
                                <p class="description">
                                    <?php esc_html_e('Size of the reference numbers (12px - 32px). Default: 24px.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_reference_orientation"><?php esc_html_e('Reference Layout', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $ref_orientation = get_option('aicg_reference_orientation', 'horizontal'); ?>
                                <select name="aicg_reference_orientation" id="aicg_reference_orientation">
                                    <option value="horizontal" <?php selected($ref_orientation, 'horizontal'); ?>><?php esc_html_e('Horizontal (inline)', 'ai-content-generator'); ?></option>
                                    <option value="vertical" <?php selected($ref_orientation, 'vertical'); ?>><?php esc_html_e('Vertical (one below the other)', 'ai-content-generator'); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('How the reference numbers are laid out at the end of each section.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_update_existing"><?php esc_html_e('Update Existing', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="aicg_news_update_existing"
                                           id="aicg_news_update_existing"
                                           value="1"
                                           <?php checked(get_option('aicg_news_update_existing', false)); ?>>
                                    <?php esc_html_e('Update the same post/page instead of creating a new one', 'ai-content-generator'); ?>
                                </label>
                                <p class="description">
                                    <?php esc_html_e('When enabled, the news digest always updates the same post, keeping its permalink.', 'ai-content-generator'); ?>
                                </p>

                                <div id="aicg-existing-post-selector" style="margin-top: 15px; <?php echo get_option('aicg_news_update_existing', false) ? '' : 'display: none;'; ?>">
                                    <label for="aicg_news_target_post"><?php esc_html_e('Post/Page to update:', 'ai-content-generator'); ?></label>
                                    <?php
                                    $target_post_id = get_option('aicg_news_target_post', 0);
                                    $news_post_type = get_option('aicg_news_post_type', 'post');
                                    ?>
                                    <select name="aicg_news_target_post" id="aicg_news_target_post" style="min-width: 300px;">
                                        <option value="0"><?php esc_html_e('-- Create automatically on first run --', 'ai-content-generator'); ?></option>
                                        <?php
                                        $existing_posts = get_posts(array(
                                            'post_type' => array('post', 'page'),
                                            'posts_per_page' => 50,
                                            'orderby' => 'modified',
                                            'order' => 'DESC',
                                            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Consulta puntual en el admin para poblar un selector de posts.
                                            'meta_query' => array(
                                                array(
                                                    'key' => '_aicg_type',
                                                    'value' => 'news',
                                                    'compare' => '='
                                                )
                                            )
                                        ));

                                        if (empty($existing_posts)) {
                                            // Si no hay posts generados, mostrar todos
                                            $existing_posts = get_posts(array(
                                                'post_type' => array('post', 'page'),
                                                'posts_per_page' => 50,
                                                'orderby' => 'modified',
                                                'order' => 'DESC'
                                            ));
                                        }

                                        foreach ($existing_posts as $p) :
                                            $type_label = $p->post_type === 'page' ? __('Page', 'ai-content-generator') : __('Post', 'ai-content-generator');
                                        ?>
                                            <option value="<?php echo esc_attr($p->ID); ?>" <?php selected($target_post_id, $p->ID); ?>>
                                                <?php echo esc_html(sprintf('[%s] %s (ID: %d)', $type_label, $p->post_title, $p->ID)); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="description">
                                        <?php esc_html_e('Select the post to update, or leave it on automatic to create a new one the first time.', 'ai-content-generator'); ?>
                                    </p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_system_prompt"><?php esc_html_e('System Prompt', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $default_system = 'Eres un periodista experto que resume noticias de forma objetiva y precisa. Usas HTML puro, nunca Markdown.';
                                $system_prompt = get_option('aicg_news_system_prompt', $default_system);
                                ?>
                                <textarea name="aicg_news_system_prompt"
                                          id="aicg_news_system_prompt"
                                          rows="3"
                                          cols="60"
                                          class="large-text"><?php echo esc_textarea($system_prompt); ?></textarea>
                                <p class="description">
                                    <?php esc_html_e('Defines the AI\'s role and style. Examples: "You are a sarcastic journalist...", "You are a critical political analyst..."', 'ai-content-generator'); ?>
                                </p>
                                <button type="button" class="button button-small" id="aicg-reset-system-prompt" data-default="<?php echo esc_attr($default_system); ?>">
                                    <?php esc_html_e('Restore default', 'ai-content-generator'); ?>
                                </button>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_user_prompt"><?php esc_html_e('Additional Instructions', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $user_prompt = get_option('aicg_news_user_prompt', '');
                                ?>
                                <textarea name="aicg_news_user_prompt"
                                          id="aicg_news_user_prompt"
                                          rows="4"
                                          cols="60"
                                          class="large-text"
                                          placeholder="<?php esc_attr_e('E.g.: Use a sarcastic tone. Include ironic comments about the political situation...', 'ai-content-generator'); ?>"><?php echo esc_textarea($user_prompt); ?></textarea>
                                <p class="description">
                                    <?php esc_html_e('Additional instructions appended to the prompt. You can define the tone, style or specific focus.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Sección: Imágenes -->
                <div id="image-settings" class="aicg-settings-section">
                    <h2><?php esc_html_e('Image Settings', 'ai-content-generator'); ?></h2>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="aicg_image_size"><?php esc_html_e('Image Size', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $image_size = get_option('aicg_image_size', '1792x1024'); ?>
                                <select name="aicg_image_size" id="aicg_image_size">
                                    <option value="1792x1024" <?php selected($image_size, '1792x1024'); ?>>1792x1024 - <?php esc_html_e('Horizontal (landscape)', 'ai-content-generator'); ?></option>
                                    <option value="1024x1024" <?php selected($image_size, '1024x1024'); ?>>1024x1024 - <?php esc_html_e('Square', 'ai-content-generator'); ?></option>
                                    <option value="1024x1792" <?php selected($image_size, '1024x1792'); ?>>1024x1792 - <?php esc_html_e('Vertical (portrait)', 'ai-content-generator'); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('Orientation of the generated images. Horizontal is recommended for blog featured images.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_image_quality"><?php esc_html_e('Image Quality', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $image_quality = get_option('aicg_image_quality', 'standard'); ?>
                                <select name="aicg_image_quality" id="aicg_image_quality">
                                    <option value="standard" <?php selected($image_quality, 'standard'); ?>><?php esc_html_e('Standard', 'ai-content-generator'); ?></option>
                                    <option value="hd" <?php selected($image_quality, 'hd'); ?>><?php esc_html_e('HD (higher cost)', 'ai-content-generator'); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('HD produces more detailed images but costs twice as much.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_watermark_enabled"><?php esc_html_e('Watermark', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="aicg_watermark_enabled"
                                           id="aicg_watermark_enabled"
                                           value="1"
                                           <?php checked(get_option('aicg_watermark_enabled', false)); ?>>
                                    <?php esc_html_e('Apply a watermark to generated images', 'ai-content-generator'); ?>
                                </label>
                            </td>
                        </tr>

                        <tr id="aicg-watermark-image-row">
                            <th scope="row">
                                <label><?php esc_html_e('Watermark Image', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $watermark_id = get_option('aicg_watermark_image', 0);
                                $watermark_url = $watermark_id ? wp_get_attachment_url($watermark_id) : '';
                                ?>
                                <input type="hidden"
                                       name="aicg_watermark_image"
                                       id="aicg_watermark_image"
                                       value="<?php echo esc_attr($watermark_id); ?>">
                                <button type="button" class="button" id="aicg-select-watermark">
                                    <?php esc_html_e('Select Image', 'ai-content-generator'); ?>
                                </button>
                                <button type="button" class="button" id="aicg-remove-watermark" <?php echo $watermark_id ? '' : 'style="display:none;"'; ?>>
                                    <?php esc_html_e('Remove', 'ai-content-generator'); ?>
                                </button>
                                <div id="aicg-watermark-preview" class="aicg-image-preview">
                                    <?php if ($watermark_url) : ?>
                                        <img src="<?php echo esc_url($watermark_url); ?>" alt="Watermark">
                                    <?php endif; ?>
                                </div>
                                <p class="description">
                                    <?php esc_html_e('A PNG image with transparency is recommended.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_article_image_prompt"><?php esc_html_e('Article Prompt', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $default_article_prompt = 'Una imagen creativa, profesional y visualmente atractiva relacionada con "{topic}". Estilo: ilustración digital moderna o fotografía artística. Colores vibrantes pero profesionales. Sin texto ni logos.';
                                $article_image_prompt = get_option('aicg_article_image_prompt', $default_article_prompt);
                                ?>
                                <textarea name="aicg_article_image_prompt"
                                          id="aicg_article_image_prompt"
                                          rows="4"
                                          cols="60"
                                          class="large-text"><?php echo esc_textarea($article_image_prompt); ?></textarea>
                                <p class="description">
                                    <?php esc_html_e('Prompt used to generate article images. Use {topic} as the placeholder for the article topic.', 'ai-content-generator'); ?>
                                </p>
                                <button type="button" class="button button-small" id="aicg-reset-article-image-prompt" data-default="<?php echo esc_attr($default_article_prompt); ?>">
                                    <?php esc_html_e('Restore default', 'ai-content-generator'); ?>
                                </button>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_news_image_prompt"><?php esc_html_e('News Prompt', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $default_news_prompt = 'Create a professional news header image that represents these headlines from today: {headlines}. Style: Modern news media, clean design, abstract representation of news themes. Do NOT include any text or words in the image. Use a color palette suitable for a news website.';
                                $news_image_prompt = get_option('aicg_news_image_prompt', $default_news_prompt);
                                ?>
                                <textarea name="aicg_news_image_prompt"
                                          id="aicg_news_image_prompt"
                                          rows="4"
                                          cols="60"
                                          class="large-text"><?php echo esc_textarea($news_image_prompt); ?></textarea>
                                <p class="description">
                                    <?php esc_html_e('Prompt used to generate news images. Use {headlines} as the placeholder for the day\'s headlines.', 'ai-content-generator'); ?>
                                </p>
                                <button type="button" class="button button-small" id="aicg-reset-news-image-prompt" data-default="<?php echo esc_attr($default_news_prompt); ?>">
                                    <?php esc_html_e('Restore default', 'ai-content-generator'); ?>
                                </button>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Sección: Programación -->
                <div id="schedule-settings" class="aicg-settings-section">
                    <h2><?php esc_html_e('Automatic Scheduling', 'ai-content-generator'); ?></h2>
                    <p class="description">
                        <?php esc_html_e('Configure automatic content generation with WordPress Cron.', 'ai-content-generator'); ?>
                    </p>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label><?php esc_html_e('Automatic Articles', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="aicg_schedule_articles"
                                           id="aicg_schedule_articles"
                                           value="1"
                                           <?php checked(get_option('aicg_schedule_articles', false)); ?>>
                                    <?php esc_html_e('Generate articles automatically', 'ai-content-generator'); ?>
                                </label>
                                <br><br>
                                <?php $freq = get_option('aicg_schedule_articles_frequency', 'daily'); ?>
                                <select name="aicg_schedule_articles_frequency" id="aicg_schedule_articles_frequency">
                                    <option value="hourly" <?php selected($freq, 'hourly'); ?>><?php esc_html_e('Hourly', 'ai-content-generator'); ?></option>
                                    <option value="twicedaily" <?php selected($freq, 'twicedaily'); ?>><?php esc_html_e('Twice daily', 'ai-content-generator'); ?></option>
                                    <option value="daily" <?php selected($freq, 'daily'); ?>><?php esc_html_e('Daily', 'ai-content-generator'); ?></option>
                                    <option value="weekly" <?php selected($freq, 'weekly'); ?>><?php esc_html_e('Weekly', 'ai-content-generator'); ?></option>
                                </select>

                                <?php
                                $next_article = wp_next_scheduled('aicg_generate_scheduled_article');
                                if ($next_article) :
                                ?>
                                <p class="description">
                                    <?php
                                    printf(
                                        /* translators: %s: fecha y hora de la próxima ejecución programada */
                                        esc_html__('Next run: %s', 'ai-content-generator'),
                                        esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next_article))
                                    );
                                    ?>
                                </p>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label><?php esc_html_e('Automatic News', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="aicg_schedule_news"
                                           id="aicg_schedule_news"
                                           value="1"
                                           <?php checked(get_option('aicg_schedule_news', false)); ?>>
                                    <?php esc_html_e('Generate news digests automatically', 'ai-content-generator'); ?>
                                </label>
                                <br><br>
                                <?php $freq_news = get_option('aicg_schedule_news_frequency', 'twicedaily'); ?>
                                <select name="aicg_schedule_news_frequency" id="aicg_schedule_news_frequency">
                                    <option value="hourly" <?php selected($freq_news, 'hourly'); ?>><?php esc_html_e('Hourly', 'ai-content-generator'); ?></option>
                                    <option value="twicedaily" <?php selected($freq_news, 'twicedaily'); ?>><?php esc_html_e('Twice daily', 'ai-content-generator'); ?></option>
                                    <option value="daily" <?php selected($freq_news, 'daily'); ?>><?php esc_html_e('Daily', 'ai-content-generator'); ?></option>
                                </select>

                                <br><br>
                                <label for="aicg_schedule_news_time"><?php esc_html_e('Run time:', 'ai-content-generator'); ?></label>
                                <?php
                                $schedule_time = get_option('aicg_schedule_news_time', '08:00');
                                $wp_tz = wp_timezone();
                                ?>
                                <select name="aicg_schedule_news_time" id="aicg_schedule_news_time">
                                    <?php
                                    for ($h = 0; $h < 24; $h++) {
                                        $time_val = sprintf('%02d:00', $h);
                                        // Crear timestamp para hoy a esa hora en zona horaria de WP
                                        $today_at_hour = new DateTime('today', $wp_tz);
                                        $today_at_hour->setTime($h, 0, 0);
                                        $time_label = date_i18n('g:i A', $today_at_hour->getTimestamp());
                                        printf(
                                            '<option value="%s" %s>%s</option>',
                                            esc_attr($time_val),
                                            selected($schedule_time, $time_val, false),
                                            esc_html($time_label)
                                        );
                                    }
                                    ?>
                                </select>
                                <span class="description" style="margin-left: 10px;">
                                    <?php
                                    // Mostrar zona horaria actual
                                    printf(
                                        /* translators: %s: nombre de la zona horaria de WordPress */
                                        esc_html__('(Time zone: %s)', 'ai-content-generator'),
                                        esc_html($wp_tz->getName())
                                    );
                                    ?>
                                </span>
                                <p class="description" id="aicg-schedule-time-hint" style="<?php echo $freq_news === 'hourly' ? 'display:none;' : ''; ?>">
                                    <?php esc_html_e('For "Twice daily": it runs at this time and 12 hours later.', 'ai-content-generator'); ?>
                                </p>

                                <?php
                                $next_news = wp_next_scheduled('aicg_generate_scheduled_news');
                                if ($next_news) :
                                ?>
                                <p class="description" style="margin-top: 10px; font-weight: bold;">
                                    <?php
                                    printf(
                                        /* translators: %s: fecha y hora de la próxima ejecución programada */
                                        esc_html__('Next run: %s', 'ai-content-generator'),
                                        esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next_news))
                                    );
                                    ?>
                                </p>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_schedule_post_status"><?php esc_html_e('Publishing Status', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php $post_status = get_option('aicg_schedule_post_status', 'draft'); ?>
                                <select name="aicg_schedule_post_status" id="aicg_schedule_post_status">
                                    <option value="draft" <?php selected($post_status, 'draft'); ?>><?php esc_html_e('Draft (review before publishing)', 'ai-content-generator'); ?></option>
                                    <option value="publish" <?php selected($post_status, 'publish'); ?>><?php esc_html_e('Published (publish automatically)', 'ai-content-generator'); ?></option>
                                    <option value="pending" <?php selected($post_status, 'pending'); ?>><?php esc_html_e('Pending review', 'ai-content-generator'); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('Status used for scheduled articles and news.', 'ai-content-generator'); ?>
                                </p>
                                <?php if ($post_status === 'publish') : ?>
                                <p class="description" style="color: #d63638;">
                                    <span class="dashicons dashicons-warning"></span>
                                    <?php esc_html_e('Warning: content will be published without prior review.', 'ai-content-generator'); ?>
                                </p>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_notify_admin"><?php esc_html_e('Email Notifications', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           name="aicg_notify_admin"
                                           id="aicg_notify_admin"
                                           value="1"
                                           <?php checked(get_option('aicg_notify_admin', false)); ?>>
                                    <?php esc_html_e('Email the administrator when scheduled generation runs', 'ai-content-generator'); ?>
                                </label>
                                <br><br>
                                <label>
                                    <input type="checkbox"
                                           name="aicg_notify_on_error_only"
                                           id="aicg_notify_on_error_only"
                                           value="1"
                                           <?php checked(get_option('aicg_notify_on_error_only', false)); ?>>
                                    <?php esc_html_e('Notify only when there are errors', 'ai-content-generator'); ?>
                                </label>
                                <p class="description">
                                    <?php
                                    printf(
                                        /* translators: %s: dirección de correo de administración del sitio */
                                        esc_html__('Emails are sent to %s (the site\'s administration email).', 'ai-content-generator'),
                                        esc_html(get_option('admin_email'))
                                    );
                                    ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="aicg_default_author"><?php esc_html_e('Default Author', 'ai-content-generator'); ?></label>
                            </th>
                            <td>
                                <?php
                                $default_author = get_option('aicg_default_author', 0);
                                $authors = get_users(array(
                                    'capability' => array('edit_posts'),
                                    'orderby' => 'display_name',
                                    'order' => 'ASC'
                                ));
                                ?>
                                <select name="aicg_default_author" id="aicg_default_author">
                                    <option value="0" <?php selected($default_author, 0); ?>><?php esc_html_e('-- Current user --', 'ai-content-generator'); ?></option>
                                    <?php foreach ($authors as $author) : ?>
                                        <option value="<?php echo esc_attr($author->ID); ?>" <?php selected($default_author, $author->ID); ?>>
                                            <?php echo esc_html($author->display_name); ?> (<?php echo esc_html($author->user_login); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description">
                                    <?php esc_html_e('The author assigned to generated articles and news. If "Current user" is selected, the user who runs the generation is used.', 'ai-content-generator'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <?php submit_button(__('Save Changes', 'ai-content-generator')); ?>
    </form>
</div>
