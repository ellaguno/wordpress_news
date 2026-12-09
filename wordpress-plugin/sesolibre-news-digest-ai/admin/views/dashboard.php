<?php
/**
 * Vista del Dashboard principal
 *
 * @package AI_Content_Generator
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Estas variables son locales al método que incluye esta plantilla, no globales.

// Obtener estadísticas
global $wpdb;
$table_history = $wpdb->prefix . 'aicg_history';

$stats = array(
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Tabla propia del plugin; nombre desde $wpdb->prefix, sin input de usuario sin preparar.
    'total_articles' => $wpdb->get_var("SELECT COUNT(*) FROM $table_history WHERE type = 'article' AND status = 'success'"),
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Tabla propia del plugin; nombre desde $wpdb->prefix, sin input de usuario sin preparar.
    'total_news' => $wpdb->get_var("SELECT COUNT(*) FROM $table_history WHERE type = 'news' AND status = 'success'"),
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Tabla propia del plugin; nombre desde $wpdb->prefix, sin input de usuario sin preparar.
    'total_tokens' => $wpdb->get_var("SELECT SUM(tokens_used) FROM $table_history"),
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Tabla propia del plugin; nombre desde $wpdb->prefix, sin input de usuario sin preparar.
    'total_cost' => $wpdb->get_var("SELECT SUM(cost) FROM $table_history"),
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Tabla propia del plugin; nombre desde $wpdb->prefix, sin input de usuario sin preparar.
    'last_7_days' => $wpdb->get_var("SELECT COUNT(*) FROM $table_history WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"),
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Tabla propia del plugin; nombre desde $wpdb->prefix, sin input de usuario sin preparar.
    'month_cost' => $wpdb->get_var("SELECT SUM(cost) FROM $table_history WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')")
);

// Próximas ejecuciones programadas
$scheduled_events = class_exists('AICG_Cron_Scheduler') ? AICG_Cron_Scheduler::get_scheduled_events() : array();

// Verificar configuración
$provider = get_option('aicg_ai_provider', 'openai');
$api_key_option = 'aicg_' . $provider . '_api_key';
$is_configured = !empty(get_option($api_key_option, ''));
?>

<div class="wrap aicg-dashboard">
    <h1>
        <span class="dashicons dashicons-edit-page"></span>
        <?php esc_html_e('SesoLibre News Digest AI', 'sesolibre-news-digest-ai'); ?>
    </h1>

    <?php if (!$is_configured) : ?>
    <div class="notice notice-warning">
        <p>
            <strong><?php esc_html_e('Configuration required:', 'sesolibre-news-digest-ai'); ?></strong>
            <?php
            printf(
                /* translators: %1$s: nombre del proveedor de IA. %2$s: etiqueta de apertura del enlace. %3$s: etiqueta de cierre del enlace. */
                esc_html__('Please configure your %1$s API key on the %2$sSettings%3$s page.', 'sesolibre-news-digest-ai'),
                esc_html(AICG_AI_Provider_Factory::get_provider_label($provider)),
                '<a href="' . esc_url(admin_url('admin.php?page=aicg-settings')) . '">',
                '</a>'
            ); ?>
        </p>
    </div>
    <?php endif; ?>

    <?php
    // Errores recientes de las tareas programadas
    $cron_errors = get_option('aicg_cron_errors', array());
    if (!empty($cron_errors)) :
    ?>
    <div class="notice notice-error">
        <p>
            <strong><?php esc_html_e('Recent errors from scheduled generation:', 'sesolibre-news-digest-ai'); ?></strong>
        </p>
        <ul style="list-style: disc; margin-left: 20px;">
            <?php foreach (array_reverse(array_slice($cron_errors, -5)) as $error) : ?>
                <li>
                    <code><?php echo esc_html($error['time']); ?></code>
                    [<?php echo esc_html($error['type'] === 'article' ? __('Article', 'sesolibre-news-digest-ai') : __('News', 'sesolibre-news-digest-ai')); ?>]
                    <?php echo esc_html($error['message']); ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <p>
            <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=aicg_clear_cron_errors'), 'aicg_clear_cron_errors')); ?>" class="button">
                <?php esc_html_e('Clear errors', 'sesolibre-news-digest-ai'); ?>
            </a>
        </p>
    </div>
    <?php endif; ?>

    <?php
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Parámetros de solo lectura tras la redirección de "Ejecutar ahora"; no cambian estado.
    $aicg_ran_job = isset($_GET['aicg_job']) ? sanitize_key(wp_unslash($_GET['aicg_job'])) : '';
    $aicg_ran_error = isset($_GET['aicg_ran_error']) ? sanitize_key(wp_unslash($_GET['aicg_ran_error'])) : '';
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    ?>
    <?php if ($aicg_ran_job) : ?>
    <div class="notice notice-info aicg-run-now-progress" data-job-id="<?php echo esc_attr($aicg_ran_job); ?>">
        <p class="aicg-run-now-message">
            <span class="spinner is-active" style="float:none;margin:0 6px 0 0;"></span>
            <span class="aicg-run-now-text"><?php esc_html_e('Generation queued. It is running in the background...', 'sesolibre-news-digest-ai'); ?></span>
        </p>
        <div class="aicg-progress-bar"><div class="aicg-progress-fill" style="width:2%;"></div></div>
    </div>
    <?php endif; ?>

    <?php if ($aicg_ran_error === 'no_topics') : ?>
    <div class="notice notice-error is-dismissible">
        <p>
            <?php
            printf(
                /* translators: 1: etiqueta de apertura del enlace, 2: etiqueta de cierre del enlace */
                esc_html__('No article topics are configured. %1$sAdd topics%2$s before running the generation.', 'sesolibre-news-digest-ai'),
                '<a href="' . esc_url(admin_url('admin.php?page=aicg-settings#article-settings')) . '">',
                '</a>'
            );
            ?>
        </p>
    </div>
    <?php endif; ?>

    <!-- Tarjetas de estadísticas -->
    <div class="aicg-stats-grid">
        <div class="aicg-stat-card">
            <div class="aicg-stat-icon">
                <span class="dashicons dashicons-media-document"></span>
            </div>
            <div class="aicg-stat-content">
                <span class="aicg-stat-number"><?php echo intval($stats['total_articles']); ?></span>
                <span class="aicg-stat-label"><?php esc_html_e('Articles Generated', 'sesolibre-news-digest-ai'); ?></span>
            </div>
        </div>

        <div class="aicg-stat-card">
            <div class="aicg-stat-icon">
                <span class="dashicons dashicons-rss"></span>
            </div>
            <div class="aicg-stat-content">
                <span class="aicg-stat-number"><?php echo intval($stats['total_news']); ?></span>
                <span class="aicg-stat-label"><?php esc_html_e('News Digests', 'sesolibre-news-digest-ai'); ?></span>
            </div>
        </div>

        <div class="aicg-stat-card">
            <div class="aicg-stat-icon">
                <span class="dashicons dashicons-chart-bar"></span>
            </div>
            <div class="aicg-stat-content">
                <span class="aicg-stat-number"><?php echo esc_html(number_format_i18n(intval($stats['total_tokens']))); ?></span>
                <span class="aicg-stat-label"><?php esc_html_e('Tokens Used', 'sesolibre-news-digest-ai'); ?></span>
            </div>
        </div>

        <div class="aicg-stat-card">
            <div class="aicg-stat-icon">
                <span class="dashicons dashicons-money-alt"></span>
            </div>
            <div class="aicg-stat-content">
                <span class="aicg-stat-number">$<?php echo esc_html(number_format_i18n(floatval($stats['total_cost']), 2)); ?></span>
                <span class="aicg-stat-label"><?php esc_html_e('Total Cost', 'sesolibre-news-digest-ai'); ?></span>
            </div>
        </div>

        <div class="aicg-stat-card">
            <div class="aicg-stat-icon">
                <span class="dashicons dashicons-calendar-alt"></span>
            </div>
            <div class="aicg-stat-content">
                <span class="aicg-stat-number">$<?php echo esc_html(number_format_i18n(floatval($stats['month_cost']), 2)); ?></span>
                <span class="aicg-stat-label"><?php esc_html_e('This Month\'s Cost', 'sesolibre-news-digest-ai'); ?></span>
            </div>
        </div>
    </div>

    <!-- Programación y ejecución manual -->
    <div class="aicg-scheduled-runs">
        <h2><?php esc_html_e('Automatic Generation', 'sesolibre-news-digest-ai'); ?></h2>
        <table class="aicg-status-table">
            <tr>
                <td><?php esc_html_e('Next article', 'sesolibre-news-digest-ai'); ?></td>
                <td>
                    <?php if (isset($scheduled_events['article'])) : ?>
                        <strong><?php echo esc_html($scheduled_events['article']['date']); ?></strong>
                        (<?php echo esc_html(AICG_Cron_Scheduler::get_frequency_label($scheduled_events['article']['frequency'])); ?>)
                    <?php else : ?>
                        <span class="aicg-status-inactive"><?php esc_html_e('Not scheduled', 'sesolibre-news-digest-ai'); ?></span>
                    <?php endif; ?>
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=aicg_run_now&type=article'), 'aicg_run_now')); ?>" class="button button-small aicg-run-now" style="margin-left:10px;">
                        <span class="dashicons dashicons-controls-play" style="vertical-align:middle;"></span>
                        <?php esc_html_e('Run now', 'sesolibre-news-digest-ai'); ?>
                    </a>
                </td>
            </tr>
            <tr>
                <td><?php esc_html_e('Next news digest', 'sesolibre-news-digest-ai'); ?></td>
                <td>
                    <?php if (isset($scheduled_events['news'])) : ?>
                        <strong><?php echo esc_html($scheduled_events['news']['date']); ?></strong>
                        (<?php echo esc_html(AICG_Cron_Scheduler::get_frequency_label($scheduled_events['news']['frequency'])); ?>)
                    <?php else : ?>
                        <span class="aicg-status-inactive"><?php esc_html_e('Not scheduled', 'sesolibre-news-digest-ai'); ?></span>
                    <?php endif; ?>
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=aicg_run_now&type=news'), 'aicg_run_now')); ?>" class="button button-small aicg-run-now" style="margin-left:10px;">
                        <span class="dashicons dashicons-controls-play" style="vertical-align:middle;"></span>
                        <?php esc_html_e('Run now', 'sesolibre-news-digest-ai'); ?>
                    </a>
                </td>
            </tr>
        </table>
    </div>

    <!-- Acciones rápidas -->
    <div class="aicg-quick-actions">
        <h2><?php esc_html_e('Quick Actions', 'sesolibre-news-digest-ai'); ?></h2>

        <div class="aicg-actions-grid">
            <a href="<?php echo esc_url(admin_url('admin.php?page=aicg-generate-article')); ?>" class="aicg-action-card">
                <span class="dashicons dashicons-welcome-write-blog"></span>
                <h3><?php esc_html_e('Generate Article', 'sesolibre-news-digest-ai'); ?></h3>
                <p><?php esc_html_e('Create a complete article with title, content and image.', 'sesolibre-news-digest-ai'); ?></p>
            </a>

            <a href="<?php echo esc_url(admin_url('admin.php?page=aicg-generate-news')); ?>" class="aicg-action-card">
                <span class="dashicons dashicons-rss"></span>
                <h3><?php esc_html_e('Generate News', 'sesolibre-news-digest-ai'); ?></h3>
                <p><?php esc_html_e('Create a digest of today\'s news from RSS sources.', 'sesolibre-news-digest-ai'); ?></p>
            </a>

            <a href="<?php echo esc_url(admin_url('admin.php?page=aicg-settings')); ?>" class="aicg-action-card">
                <span class="dashicons dashicons-admin-generic"></span>
                <h3><?php esc_html_e('Settings', 'sesolibre-news-digest-ai'); ?></h3>
                <p><?php esc_html_e('Configure AI providers, models and preferences.', 'sesolibre-news-digest-ai'); ?></p>
            </a>

            <a href="<?php echo esc_url(admin_url('admin.php?page=aicg-history')); ?>" class="aicg-action-card">
                <span class="dashicons dashicons-backup"></span>
                <h3><?php esc_html_e('History', 'sesolibre-news-digest-ai'); ?></h3>
                <p><?php esc_html_e('View the history of generated content.', 'sesolibre-news-digest-ai'); ?></p>
            </a>
        </div>
    </div>

    <!-- Estado del sistema -->
    <div class="aicg-system-status">
        <h2><?php esc_html_e('System Status', 'sesolibre-news-digest-ai'); ?></h2>

        <table class="aicg-status-table">
            <tr>
                <td><?php esc_html_e('Active Provider', 'sesolibre-news-digest-ai'); ?></td>
                <td>
                    <strong><?php echo esc_html(AICG_AI_Provider_Factory::get_provider_label($provider)); ?></strong>
                    <?php if ($is_configured) : ?>
                        <span class="aicg-status-ok dashicons dashicons-yes-alt"></span>
                    <?php else : ?>
                        <span class="aicg-status-error dashicons dashicons-warning"></span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td><?php esc_html_e('Text Model', 'sesolibre-news-digest-ai'); ?></td>
                <td><code><?php echo esc_html(get_option('aicg_default_model', 'gpt-4o')); ?></code></td>
            </tr>
            <tr>
                <td><?php esc_html_e('Image Model', 'sesolibre-news-digest-ai'); ?></td>
                <td><code><?php echo esc_html(get_option('aicg_image_model', 'dall-e-3')); ?></code></td>
            </tr>
            <tr>
                <td><?php esc_html_e('Scheduled Articles', 'sesolibre-news-digest-ai'); ?></td>
                <td>
                    <?php if (get_option('aicg_schedule_articles', false)) : ?>
                        <span class="aicg-status-ok"><?php esc_html_e('Active', 'sesolibre-news-digest-ai'); ?></span>
                        (<?php echo esc_html(AICG_Cron_Scheduler::get_frequency_label(get_option('aicg_schedule_articles_frequency', 'daily'))); ?>)
                    <?php else : ?>
                        <span class="aicg-status-inactive"><?php esc_html_e('Inactive', 'sesolibre-news-digest-ai'); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td><?php esc_html_e('Scheduled News', 'sesolibre-news-digest-ai'); ?></td>
                <td>
                    <?php if (get_option('aicg_schedule_news', false)) : ?>
                        <span class="aicg-status-ok"><?php esc_html_e('Active', 'sesolibre-news-digest-ai'); ?></span>
                        (<?php echo esc_html(AICG_Cron_Scheduler::get_frequency_label(get_option('aicg_schedule_news_frequency', 'twicedaily'))); ?>)
                    <?php else : ?>
                        <span class="aicg-status-inactive"><?php esc_html_e('Inactive', 'sesolibre-news-digest-ai'); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td><?php esc_html_e('Last 7 days', 'sesolibre-news-digest-ai'); ?></td>
                <td>
                    <?php
                    printf(
                        /* translators: %d: número de publicaciones generadas. */
                        esc_html__('%d posts generated', 'sesolibre-news-digest-ai'),
                        intval($stats['last_7_days'])
                    ); ?>
                </td>
            </tr>
        </table>
    </div>

    <!-- Últimas generaciones -->
    <?php
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Tabla propia del plugin; nombre desde $wpdb->prefix, sin input de usuario sin preparar.
    $recent = $wpdb->get_results( "SELECT * FROM $table_history ORDER BY created_at DESC LIMIT 5" );
    ?>

    <?php if (!empty($recent)) : ?>
    <div class="aicg-recent-activity">
        <h2><?php esc_html_e('Recent Activity', 'sesolibre-news-digest-ai'); ?></h2>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Date', 'sesolibre-news-digest-ai'); ?></th>
                    <th><?php esc_html_e('Type', 'sesolibre-news-digest-ai'); ?></th>
                    <th><?php esc_html_e('Status', 'sesolibre-news-digest-ai'); ?></th>
                    <th><?php esc_html_e('Topic', 'sesolibre-news-digest-ai'); ?></th>
                    <th><?php esc_html_e('Provider', 'sesolibre-news-digest-ai'); ?></th>
                    <th><?php esc_html_e('Tokens', 'sesolibre-news-digest-ai'); ?></th>
                    <th><?php esc_html_e('Cost', 'sesolibre-news-digest-ai'); ?></th>
                    <th><?php esc_html_e('Post', 'sesolibre-news-digest-ai'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $item) : ?>
                <tr>
                    <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item->created_at))); ?></td>
                    <td>
                        <?php if ($item->type === 'article') : ?>
                            <span class="dashicons dashicons-media-document"></span>
                            <?php esc_html_e('Article', 'sesolibre-news-digest-ai'); ?>
                        <?php else : ?>
                            <span class="dashicons dashicons-rss"></span>
                            <?php esc_html_e('News', 'sesolibre-news-digest-ai'); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (isset($item->status) && $item->status === 'error') : ?>
                            <span class="aicg-status-error" title="<?php echo esc_attr(isset($item->error_message) ? $item->error_message : ''); ?>">
                                <span class="dashicons dashicons-warning"></span>
                                <?php esc_html_e('Error', 'sesolibre-news-digest-ai'); ?>
                            </span>
                        <?php else : ?>
                            <span class="aicg-status-ok">
                                <span class="dashicons dashicons-yes-alt"></span>
                                <?php esc_html_e('Success', 'sesolibre-news-digest-ai'); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html(wp_trim_words($item->topic, 5)); ?></td>
                    <td><?php echo esc_html(AICG_AI_Provider_Factory::get_provider_label($item->provider)); ?></td>
                    <td><?php echo esc_html(number_format_i18n($item->tokens_used)); ?></td>
                    <td>$<?php echo esc_html(number_format_i18n($item->cost, 4)); ?></td>
                    <td>
                        <?php if ($item->post_id && get_post($item->post_id)) : ?>
                            <a href="<?php echo esc_url(get_edit_post_link($item->post_id)); ?>" target="_blank">
                                <?php echo esc_html(wp_trim_words(get_the_title($item->post_id), 8) ?: '#' . intval($item->post_id)); ?>
                            </a>
                        <?php elseif ($item->post_id) : ?>
                            <span class="aicg-no-post"><?php esc_html_e('(post deleted)', 'sesolibre-news-digest-ai'); ?></span>
                        <?php else : ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p>
            <a href="<?php echo esc_url(admin_url('admin.php?page=aicg-history')); ?>" class="button">
                <?php esc_html_e('View Full History', 'sesolibre-news-digest-ai'); ?>
            </a>
        </p>
    </div>
    <?php endif; ?>
</div>
