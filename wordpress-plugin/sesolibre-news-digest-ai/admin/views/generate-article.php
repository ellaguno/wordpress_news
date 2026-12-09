<?php
/**
 * Vista para generar artículos
 *
 * @package AI_Content_Generator
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Estas variables son locales al método que incluye esta plantilla, no globales.

$topics = get_option('aicg_article_topics', array());
$categories = get_categories(array('hide_empty' => false));
?>

<div class="wrap aicg-generate-article">
    <h1>
        <span class="dashicons dashicons-welcome-write-blog"></span>
        <?php esc_html_e('Generate Article', 'sesolibre-news-digest-ai'); ?>
    </h1>

    <?php if (empty($topics)) : ?>
    <div class="notice notice-warning">
        <p>
            <?php
            printf(
                /* translators: 1: etiqueta de apertura del enlace, 2: etiqueta de cierre del enlace */
                esc_html__('No article topics are configured. You can enter a custom topic or %1$sconfigure the topic list%2$s.', 'sesolibre-news-digest-ai'),
                '<a href="' . esc_url(admin_url('admin.php?page=aicg-settings#article-settings')) . '">',
                '</a>'
            );
            ?>
        </p>
    </div>
    <?php endif; ?>

    <div class="aicg-generate-container">
        <form id="aicg-article-form" class="aicg-generate-form">
            <?php wp_nonce_field('aicg_admin_nonce', 'aicg_nonce'); ?>

            <div class="aicg-form-section">
                <h2><?php esc_html_e('Article Settings', 'sesolibre-news-digest-ai'); ?></h2>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="aicg_topic_type"><?php esc_html_e('Topic Type', 'sesolibre-news-digest-ai'); ?></label>
                        </th>
                        <td>
                            <select name="topic_type" id="aicg_topic_type">
                                <option value="preset" <?php disabled(empty($topics)); ?>><?php esc_html_e('Preset topic', 'sesolibre-news-digest-ai'); ?></option>
                                <option value="random" <?php disabled(empty($topics)); ?>><?php esc_html_e('Random from the list', 'sesolibre-news-digest-ai'); ?></option>
                                <option value="custom" <?php selected(empty($topics)); ?>><?php esc_html_e('Custom topic', 'sesolibre-news-digest-ai'); ?></option>
                            </select>
                        </td>
                    </tr>

                    <tr id="aicg_preset_row">
                        <th scope="row">
                            <label for="aicg_preset_topic"><?php esc_html_e('Select Topic', 'sesolibre-news-digest-ai'); ?></label>
                        </th>
                        <td>
                            <select name="preset_topic" id="aicg_preset_topic" class="regular-text">
                                <?php foreach ($topics as $topic) : ?>
                                    <option value="<?php echo esc_attr($topic); ?>"><?php echo esc_html($topic); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>

                    <tr id="aicg_custom_row" style="display: none;">
                        <th scope="row">
                            <label for="aicg_custom_topic"><?php esc_html_e('Custom Topic', 'sesolibre-news-digest-ai'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   name="custom_topic"
                                   id="aicg_custom_topic"
                                   class="regular-text"
                                   placeholder="<?php esc_attr_e('E.g.: Artificial Intelligence in medicine', 'sesolibre-news-digest-ai'); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_category"><?php esc_html_e('Category', 'sesolibre-news-digest-ai'); ?></label>
                        </th>
                        <td>
                            <select name="category" id="aicg_category">
                                <option value=""><?php esc_html_e('-- Use the topic as category --', 'sesolibre-news-digest-ai'); ?></option>
                                <?php foreach ($categories as $cat) : ?>
                                    <option value="<?php echo esc_attr($cat->term_id); ?>"><?php echo esc_html($cat->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <?php esc_html_e('If you don\'t choose one, a category named after the topic will be used (or created).', 'sesolibre-news-digest-ai'); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_post_status"><?php esc_html_e('Post Status', 'sesolibre-news-digest-ai'); ?></label>
                        </th>
                        <td>
                            <select name="post_status" id="aicg_post_status">
                                <option value="draft"><?php esc_html_e('Draft', 'sesolibre-news-digest-ai'); ?></option>
                                <option value="publish"><?php esc_html_e('Published', 'sesolibre-news-digest-ai'); ?></option>
                                <option value="pending"><?php esc_html_e('Pending review', 'sesolibre-news-digest-ai'); ?></option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_generate_image"><?php esc_html_e('Generate Image', 'sesolibre-news-digest-ai'); ?></label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="generate_image" id="aicg_generate_image" value="1" checked>
                                <?php esc_html_e('Generate featured image with AI', 'sesolibre-news-digest-ai'); ?>
                            </label>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_article_author"><?php esc_html_e('Author', 'sesolibre-news-digest-ai'); ?></label>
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
                            <select name="post_author" id="aicg_article_author">
                                <option value="0" <?php selected($default_author, 0); ?>><?php esc_html_e('-- Current user --', 'sesolibre-news-digest-ai'); ?></option>
                                <?php foreach ($authors as $author) : ?>
                                    <option value="<?php echo esc_attr($author->ID); ?>" <?php selected($default_author, $author->ID); ?>>
                                        <?php echo esc_html($author->display_name); ?> (<?php echo esc_html($author->user_login); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <?php esc_html_e('Select the author for this article.', 'sesolibre-news-digest-ai'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="aicg-form-section">
                <h2><?php esc_html_e('Advanced Options', 'sesolibre-news-digest-ai'); ?></h2>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="aicg_min_words"><?php esc_html_e('Words', 'sesolibre-news-digest-ai'); ?></label>
                        </th>
                        <td>
                            <input type="number"
                                   name="min_words"
                                   id="aicg_min_words"
                                   value="<?php echo esc_attr(get_option('aicg_article_min_words', 1500)); ?>"
                                   min="100"
                                   class="small-text">
                            -
                            <input type="number"
                                   name="max_words"
                                   id="aicg_max_words"
                                   value="<?php echo esc_attr(get_option('aicg_article_max_words', 2000)); ?>"
                                   min="100"
                                   class="small-text">
                            <?php esc_html_e('words', 'sesolibre-news-digest-ai'); ?>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_sections"><?php esc_html_e('Sections', 'sesolibre-news-digest-ai'); ?></label>
                        </th>
                        <td>
                            <input type="number"
                                   name="sections"
                                   id="aicg_sections"
                                   value="<?php echo esc_attr(get_option('aicg_article_sections', 4)); ?>"
                                   min="1"
                                   max="10"
                                   class="small-text">
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="aicg_temperature"><?php esc_html_e('Creativity', 'sesolibre-news-digest-ai'); ?></label>
                        </th>
                        <td>
                            <input type="range"
                                   name="temperature"
                                   id="aicg_temperature"
                                   min="0"
                                   max="1"
                                   step="0.1"
                                   value="0.7">
                            <span id="aicg_temperature_value">0.7</span>
                            <p class="description">
                                <?php esc_html_e('0 = More precise and consistent, 1 = More creative and varied', 'sesolibre-news-digest-ai'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="aicg-form-actions">
                <button type="submit" class="button button-primary button-hero" id="aicg_generate_btn">
                    <span class="dashicons dashicons-admin-post"></span>
                    <?php esc_html_e('Generate Article', 'sesolibre-news-digest-ai'); ?>
                </button>
            </div>
        </form>

        <!-- Área de progreso -->
        <div id="aicg-progress-area" style="display: none;">
            <div class="aicg-progress-card">
                <h3><?php esc_html_e('Generating Article...', 'sesolibre-news-digest-ai'); ?></h3>

                <div class="aicg-progress-steps">
                    <div class="aicg-step" id="step-title">
                        <span class="aicg-step-icon"><span class="dashicons dashicons-text"></span></span>
                        <span class="aicg-step-text"><?php esc_html_e('Generating title...', 'sesolibre-news-digest-ai'); ?></span>
                    </div>
                    <div class="aicg-step" id="step-content">
                        <span class="aicg-step-icon"><span class="dashicons dashicons-edit"></span></span>
                        <span class="aicg-step-text"><?php esc_html_e('Writing content...', 'sesolibre-news-digest-ai'); ?></span>
                    </div>
                    <div class="aicg-step" id="step-image">
                        <span class="aicg-step-icon"><span class="dashicons dashicons-format-image"></span></span>
                        <span class="aicg-step-text"><?php esc_html_e('Generating image...', 'sesolibre-news-digest-ai'); ?></span>
                    </div>
                    <div class="aicg-step" id="step-publish">
                        <span class="aicg-step-icon"><span class="dashicons dashicons-upload"></span></span>
                        <span class="aicg-step-text"><?php esc_html_e('Publishing to WordPress...', 'sesolibre-news-digest-ai'); ?></span>
                    </div>
                </div>

                <div class="aicg-progress-bar">
                    <div class="aicg-progress-fill" id="aicg-progress-fill"></div>
                </div>

                <p class="aicg-progress-status" id="aicg-status-text">
                    <?php esc_html_e('Starting...', 'sesolibre-news-digest-ai'); ?>
                </p>
            </div>
        </div>

        <!-- Resultado -->
        <div id="aicg-result-area" style="display: none;">
            <div class="aicg-result-card aicg-result-success">
                <span class="dashicons dashicons-yes-alt"></span>
                <h3><?php esc_html_e('Article Generated Successfully', 'sesolibre-news-digest-ai'); ?></h3>
                <p id="aicg-result-message"></p>
                <div class="aicg-result-actions">
                    <a href="#" id="aicg-view-post" class="button button-primary" target="_blank">
                        <?php esc_html_e('View Article', 'sesolibre-news-digest-ai'); ?>
                    </a>
                    <a href="#" id="aicg-edit-post" class="button" target="_blank">
                        <?php esc_html_e('Edit', 'sesolibre-news-digest-ai'); ?>
                    </a>
                    <button type="button" class="button" id="aicg-generate-another">
                        <?php esc_html_e('Generate Another', 'sesolibre-news-digest-ai'); ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Error -->
        <div id="aicg-error-area" style="display: none;">
            <div class="aicg-result-card aicg-result-error">
                <span class="dashicons dashicons-warning"></span>
                <h3><?php esc_html_e('Error Generating Article', 'sesolibre-news-digest-ai'); ?></h3>
                <p id="aicg-error-message"></p>
                <div class="aicg-result-actions">
                    <button type="button" class="button button-primary" id="aicg-try-again">
                        <?php esc_html_e('Try Again', 'sesolibre-news-digest-ai'); ?>
                    </button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=aicg-history')); ?>" class="button">
                            <?php esc_html_e('View History', 'sesolibre-news-digest-ai'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
