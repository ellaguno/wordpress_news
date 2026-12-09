<?php
/**
 * Vista para generar resúmenes de noticias
 *
 * @package AI_Content_Generator
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Estas variables son locales al método que incluye esta plantilla, no globales.

$news_topics = get_option('aicg_news_topics', array());
?>

<div class="wrap aicg-generate-news">
    <h1>
        <span class="dashicons dashicons-rss"></span>
        <?php esc_html_e('Generate News Digest', 'ai-content-generator'); ?>
    </h1>

    <?php if (empty($news_topics)) : ?>
    <div class="notice notice-warning">
        <p>
            <?php
            printf(
                /* translators: 1: etiqueta de apertura del enlace, 2: etiqueta de cierre del enlace */
                esc_html__('No news topics are configured. %1$sConfigure topics%2$s to generate digests.', 'ai-content-generator'),
                '<a href="' . esc_url(admin_url('admin.php?page=aicg-settings#news-settings')) . '">',
                '</a>'
            );
            ?>
        </p>
    </div>
    <?php endif; ?>

    <div class="aicg-generate-container">
        <form id="aicg-news-form" class="aicg-generate-form">
            <?php wp_nonce_field('aicg_admin_nonce', 'aicg_nonce'); ?>

            <div class="aicg-form-section">
                <h2><?php esc_html_e('Digest Settings', 'ai-content-generator'); ?></h2>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label><?php esc_html_e('Topics to Include', 'ai-content-generator'); ?></label>
                        </th>
                        <td>
                            <fieldset>
                                <label>
                                    <input type="checkbox" id="aicg_select_all_topics" checked>
                                    <strong><?php esc_html_e('Select all', 'ai-content-generator'); ?></strong>
                                </label>
                                <br><br>
                                <?php foreach ($news_topics as $index => $topic) : ?>
                                    <label>
                                        <input type="checkbox"
                                               name="topics[]"
                                               value="<?php echo esc_attr($topic['nombre']); ?>"
                                               class="aicg-topic-checkbox"
                                               checked>
                                        <?php echo esc_html($topic['nombre']); ?>
                                    </label>
                                    <br>
                                <?php endforeach; ?>
                            </fieldset>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_include_headlines"><?php esc_html_e('General Summary', 'ai-content-generator'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="include_headlines" id="aicg_include_headlines" value="1" checked>
                                <?php esc_html_e('Include a summary of the top headlines', 'ai-content-generator'); ?>
                            </label>
                            <p class="description">
                                <?php esc_html_e('Adds a general summary of the day\'s most important news.', 'ai-content-generator'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_generate_image"><?php esc_html_e('Featured Image', 'ai-content-generator'); ?></label>
                        </th>
                        <td>
                            <?php $default_generate_image = get_option('aicg_news_generate_image', false); ?>
                            <label>
                                <input type="checkbox" name="generate_image" id="aicg_generate_image" value="1" <?php checked($default_generate_image); ?>>
                                <?php esc_html_e('Generate featured image with AI', 'ai-content-generator'); ?>
                            </label>
                            <p class="description">
                                <?php esc_html_e('An image will be generated with DALL-E based on the day\'s top headlines.', 'ai-content-generator'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_post_type"><?php esc_html_e('Post Type', 'ai-content-generator'); ?></label>
                        </th>
                        <td>
                            <?php $default_post_type = get_option('aicg_news_post_type', 'post'); ?>
                            <select name="post_type" id="aicg_post_type">
                                <option value="post" <?php selected($default_post_type, 'post'); ?>><?php esc_html_e('Post', 'ai-content-generator'); ?></option>
                                <option value="page" <?php selected($default_post_type, 'page'); ?>><?php esc_html_e('Page', 'ai-content-generator'); ?></option>
                            </select>
                            <p class="description">
                                <?php esc_html_e('Choose whether to create the digest as a post or as a page.', 'ai-content-generator'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_news_status"><?php esc_html_e('Status', 'ai-content-generator'); ?></label>
                        </th>
                        <td>
                            <select name="post_status" id="aicg_news_status">
                                <option value="draft"><?php esc_html_e('Draft', 'ai-content-generator'); ?></option>
                                <option value="publish"><?php esc_html_e('Published', 'ai-content-generator'); ?></option>
                                <option value="pending"><?php esc_html_e('Pending review', 'ai-content-generator'); ?></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_news_author"><?php esc_html_e('Author', 'ai-content-generator'); ?></label>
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
                            <select name="post_author" id="aicg_news_author">
                                <option value="0" <?php selected($default_author, 0); ?>><?php esc_html_e('-- Current user --', 'ai-content-generator'); ?></option>
                                <?php foreach ($authors as $author) : ?>
                                    <option value="<?php echo esc_attr($author->ID); ?>" <?php selected($default_author, $author->ID); ?>>
                                        <?php echo esc_html($author->display_name); ?> (<?php echo esc_html($author->user_login); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <?php esc_html_e('Select the author for this news digest.', 'ai-content-generator'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="aicg-form-section">
                <h2><?php esc_html_e('Sources Preview', 'ai-content-generator'); ?></h2>
                <p class="description">
                    <?php esc_html_e('The system will search Google News for each selected topic.', 'ai-content-generator'); ?>
                </p>

                <div class="aicg-sources-preview">
                    <ul>
                        <li>
                            <span class="dashicons dashicons-rss"></span>
                            <?php esc_html_e('Google News - Top Stories', 'ai-content-generator'); ?>
                        </li>
                        <li>
                            <span class="dashicons dashicons-rss"></span>
                            <?php esc_html_e('Google News - National News', 'ai-content-generator'); ?>
                        </li>
                        <li>
                            <span class="dashicons dashicons-rss"></span>
                            <?php esc_html_e('Google News - Breaking News', 'ai-content-generator'); ?>
                        </li>
                        <?php foreach ($news_topics as $topic) : ?>
                        <li>
                            <span class="dashicons dashicons-rss"></span>
                            <?php
                            printf(
                                /* translators: %s: nombre del tema de búsqueda */
                                esc_html__('Google News - Search: "%s"', 'ai-content-generator'),
                                esc_html($topic['nombre'])
                            );
                            ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="aicg-form-actions">
                <button type="submit" class="button button-primary button-hero" id="aicg_generate_news_btn">
                    <span class="dashicons dashicons-rss"></span>
                    <?php esc_html_e('Generate News Digest', 'ai-content-generator'); ?>
                </button>
            </div>
        </form>

        <!-- Área de progreso -->
        <div id="aicg-news-progress-area" style="display: none;">
            <div class="aicg-progress-card">
                <h3><?php esc_html_e('Generating News Digest...', 'ai-content-generator'); ?></h3>

                <div class="aicg-progress-steps">
                    <div class="aicg-step" id="news-step-headlines">
                        <span class="aicg-step-icon"><span class="dashicons dashicons-megaphone"></span></span>
                        <span class="aicg-step-text"><?php esc_html_e('Fetching top headlines...', 'ai-content-generator'); ?></span>
                    </div>
                    <div class="aicg-step" id="news-step-topics">
                        <span class="aicg-step-icon"><span class="dashicons dashicons-rss"></span></span>
                        <span class="aicg-step-text"><?php esc_html_e('Searching news by topic...', 'ai-content-generator'); ?></span>
                    </div>
                    <div class="aicg-step" id="news-step-summary">
                        <span class="aicg-step-icon"><span class="dashicons dashicons-edit"></span></span>
                        <span class="aicg-step-text"><?php esc_html_e('Generating summaries with AI...', 'ai-content-generator'); ?></span>
                    </div>
                    <div class="aicg-step" id="news-step-publish">
                        <span class="aicg-step-icon"><span class="dashicons dashicons-upload"></span></span>
                        <span class="aicg-step-text"><?php esc_html_e('Publishing to WordPress...', 'ai-content-generator'); ?></span>
                    </div>
                </div>

                <div class="aicg-progress-bar">
                    <div class="aicg-progress-fill" id="aicg-news-progress-fill"></div>
                </div>

                <p class="aicg-progress-status" id="aicg-news-status-text">
                    <?php esc_html_e('Starting...', 'ai-content-generator'); ?>
                </p>
            </div>
        </div>

        <!-- Resultado -->
        <div id="aicg-news-result-area" style="display: none;">
            <div class="aicg-result-card aicg-result-success">
                <span class="dashicons dashicons-yes-alt"></span>
                <h3><?php esc_html_e('News Digest Generated', 'ai-content-generator'); ?></h3>
                <p id="aicg-news-result-message"></p>
                <div class="aicg-result-stats" id="aicg-news-stats"></div>
                <div class="aicg-result-actions">
                    <a href="#" id="aicg-view-news-post" class="button button-primary" target="_blank">
                        <?php esc_html_e('View Digest', 'ai-content-generator'); ?>
                    </a>
                    <a href="#" id="aicg-edit-news-post" class="button" target="_blank">
                        <?php esc_html_e('Edit', 'ai-content-generator'); ?>
                    </a>
                    <button type="button" class="button" id="aicg-generate-another-news">
                        <?php esc_html_e('Generate Another', 'ai-content-generator'); ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Error -->
        <div id="aicg-news-error-area" style="display: none;">
            <div class="aicg-result-card aicg-result-error">
                <span class="dashicons dashicons-warning"></span>
                <h3><?php esc_html_e('Error Generating News', 'ai-content-generator'); ?></h3>
                <p id="aicg-news-error-message"></p>
                <div class="aicg-result-actions">
                    <button type="button" class="button button-primary" id="aicg-news-try-again">
                        <?php esc_html_e('Try Again', 'ai-content-generator'); ?>
                    </button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=aicg-history')); ?>" class="button">
                            <?php esc_html_e('View History', 'ai-content-generator'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
