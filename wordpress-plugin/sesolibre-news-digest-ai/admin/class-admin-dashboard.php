<?php
/**
 * Dashboard de administración
 *
 * @package AI_Content_Generator
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para manejar el dashboard y AJAX
 */
class AICG_Admin_Dashboard {

    /**
     * Cargar assets de administración
     *
     * @param string $hook Hook de la página actual
     */
    public function enqueue_assets($hook) {
        // Solo cargar en páginas del plugin
        if (strpos($hook, 'aicg') === false) {
            return;
        }

        // CSS
        wp_enqueue_style(
            'aicg-admin-styles',
            AICG_PLUGIN_URL . 'admin/css/admin-styles.css',
            array(),
            AICG_VERSION
        );

        // JavaScript
        wp_enqueue_script(
            'aicg-admin-scripts',
            AICG_PLUGIN_URL . 'admin/js/admin-scripts.js',
            array('jquery'),
            AICG_VERSION,
            true
        );

        // Localización
        wp_localize_script('aicg-admin-scripts', 'aicgAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('aicg_admin_nonce'),
            'historyUrl' => admin_url('admin.php?page=aicg-history'),
            'strings' => array(
                'generating' => __('Generating...', 'sesolibre-news-digest-ai'),
                'success' => __('Completed successfully', 'sesolibre-news-digest-ai'),
                'error' => __('Error', 'sesolibre-news-digest-ai'),
                'confirmDelete' => __('Are you sure?', 'sesolibre-news-digest-ai'),
                'testConnection' => __('Test Connection', 'sesolibre-news-digest-ai'),
                'testingConnection' => __('Testing connection...', 'sesolibre-news-digest-ai'),
                'connectionSuccess' => __('Connection successful', 'sesolibre-news-digest-ai'),
                'connectionError' => __('Connection error', 'sesolibre-news-digest-ai'),
                'queued' => __('Queued...', 'sesolibre-news-digest-ai'),
                'timeout' => __('Generation is taking longer than expected. It may still be running in the background; check the History in a few minutes.', 'sesolibre-news-digest-ai'),
                'unsavedChanges' => __('You have unsaved changes. Are you sure you want to leave?', 'sesolibre-news-digest-ai'),
                'dragToReorder' => __('Drag to reorder', 'sesolibre-news-digest-ai'),
                'topicName' => __('Topic name', 'sesolibre-news-digest-ai'),
                'imageUrlOptional' => __('Image URL (optional)', 'sesolibre-news-digest-ai'),
                'sourceName' => __('Source name', 'sesolibre-news-digest-ai'),
                'rssFeedUrl' => __('RSS feed URL', 'sesolibre-news-digest-ai'),
                'selectWatermark' => __('Select Watermark', 'sesolibre-news-digest-ai'),
                'confirmRunNow' => __('This will generate content now and consume AI API credits. Continue?', 'sesolibre-news-digest-ai'),
                'viewPost' => __('View post', 'sesolibre-news-digest-ai'),
                'editPost' => __('Edit', 'sesolibre-news-digest-ai'),
                'viewHistory' => __('View History', 'sesolibre-news-digest-ai'),
                'confirmPublish' => __('The content will be published immediately, without prior review. Continue?', 'sesolibre-news-digest-ai'),
                'topicRequired' => __('Enter a custom topic.', 'sesolibre-news-digest-ai'),
                'selectTopic' => __('Select at least one topic.', 'sesolibre-news-digest-ai'),
                'useThisImage' => __('Use this image', 'sesolibre-news-digest-ai'),
                'selectNewsImage' => __('Select Featured Image for News', 'sesolibre-news-digest-ai'),
                'totalNews' => __('Total news processed', 'sesolibre-news-digest-ai'),
                'tokens' => __('Tokens', 'sesolibre-news-digest-ai'),
                'cost' => __('Cost', 'sesolibre-news-digest-ai'),
                'sectionDetails' => __('Breakdown by section', 'sesolibre-news-digest-ai'),
                'colSection' => __('Section', 'sesolibre-news-digest-ai'),
                'colSources' => __('Sources', 'sesolibre-news-digest-ai'),
                'colImages' => __('Images', 'sesolibre-news-digest-ai'),
                'colStatus' => __('Status', 'sesolibre-news-digest-ai'),
                'statusProcessed' => __('Processed', 'sesolibre-news-digest-ai'),
                'statusNoNews' => __('No news', 'sesolibre-news-digest-ai'),
                'statusPending' => __('Pending', 'sesolibre-news-digest-ai'),
                'imageFromSources' => __('from sources', 'sesolibre-news-digest-ai'),
                'imageStatic' => __('static', 'sesolibre-news-digest-ai'),
                'imageGenerated' => __('generated', 'sesolibre-news-digest-ai'),
                'resuming' => __('Resuming the generation in progress...', 'sesolibre-news-digest-ai'),
                'invalidWordRange' => __('The maximum word count cannot be lower than the minimum.', 'sesolibre-news-digest-ai')
            )
        ));

        // Media uploader para watermark
        if (strpos($hook, 'settings') !== false) {
            wp_enqueue_media();
        }
    }

    /**
     * AJAX: Generar artículo
     */
    public function ajax_generate_article() {
        // Verificar nonce
        check_ajax_referer('aicg_admin_nonce', 'nonce');

        // Verificar permisos
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions', 'sesolibre-news-digest-ai'));
        }

        // Obtener parámetros
        $topic_type = sanitize_text_field(wp_unslash($_POST['topic_type'] ?? 'preset'));
        $topic = '';

        switch ($topic_type) {
            case 'preset':
                $topic = sanitize_text_field(wp_unslash($_POST['preset_topic'] ?? ''));
                break;
            case 'random':
                $topics = get_option('aicg_article_topics', array());
                $topic = !empty($topics) ? $topics[array_rand($topics)] : '';
                break;
            case 'custom':
                $topic = sanitize_text_field(wp_unslash($_POST['custom_topic'] ?? ''));
                break;
        }

        if (empty($topic)) {
            wp_send_json_error(__('No topic was specified', 'sesolibre-news-digest-ai'));
        }

        // Validar min/max de palabras
        $min_words = absint($_POST['min_words'] ?? 1500);
        $max_words = absint($_POST['max_words'] ?? 2000);
        if ($max_words < $min_words) {
            wp_send_json_error(__('The maximum word count cannot be lower than the minimum', 'sesolibre-news-digest-ai'));
        }

        // Parámetros de generación
        $args = array(
            'topic' => $topic,
            'category_id' => absint($_POST['category'] ?? 0),
            'post_status' => sanitize_text_field(wp_unslash($_POST['post_status'] ?? 'draft')),
            'generate_image' => !empty($_POST['generate_image']),
            'min_words' => $min_words,
            'max_words' => $max_words,
            'sections' => absint($_POST['sections'] ?? 4),
            'temperature' => floatval($_POST['temperature'] ?? 0.7),
            // Resolver el autor ahora: el trabajo corre en cron sin usuario actual,
            // así que "usuario actual" (0) debe fijarse al usuario que lo solicita
            'post_author' => absint($_POST['post_author'] ?? 0) ?: get_current_user_id()
        );

        // Encolar el trabajo y devolver el job_id (la generación corre en segundo plano)
        $job_id = AICG_Background_Jobs::enqueue('article', $args);
        wp_send_json_success(array('job_id' => $job_id));
    }

    /**
     * AJAX: Generar noticias
     */
    public function ajax_generate_news() {
        // Verificar nonce
        check_ajax_referer('aicg_admin_nonce', 'nonce');

        // Verificar permisos
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions', 'sesolibre-news-digest-ai'));
        }

        // Obtener parámetros
        $topics = isset($_POST['topics']) ? array_map('sanitize_text_field', wp_unslash($_POST['topics'])) : array();
        $include_headlines = !empty($_POST['include_headlines']);
        $post_status = sanitize_text_field(wp_unslash($_POST['post_status'] ?? 'draft'));
        $post_type = sanitize_text_field(wp_unslash($_POST['post_type'] ?? 'post'));
        $generate_image = !empty($_POST['generate_image']);

        // Encolar el trabajo y devolver el job_id (la generación corre en segundo plano)
        $job_id = AICG_Background_Jobs::enqueue('news', array(
            'topics' => $topics,
            'include_headlines' => $include_headlines,
            'post_status' => $post_status,
            'post_type' => $post_type,
            'generate_image' => $generate_image,
            // Ver nota en ajax_generate_article sobre el autor y el contexto cron
            'post_author' => absint($_POST['post_author'] ?? 0) ?: get_current_user_id()
        ));
        wp_send_json_success(array('job_id' => $job_id));
    }

    /**
     * AJAX: Consultar el estado de un trabajo en segundo plano (polling)
     */
    public function ajax_job_status() {
        check_ajax_referer('aicg_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions', 'sesolibre-news-digest-ai'));
        }

        $job_id = sanitize_text_field(wp_unslash($_POST['job_id'] ?? ''));
        $job = AICG_Background_Jobs::get($job_id);

        if (!$job) {
            // Aún no existe el transient o expiró: pedir al cliente que siga esperando
            wp_send_json_success(array('status' => 'queued', 'percent' => 0, 'message' => ''));
        }

        wp_send_json_success(array(
            'status'  => $job['status'],
            'percent' => isset($job['percent']) ? $job['percent'] : 0,
            'message' => isset($job['message']) ? $job['message'] : '',
            'result'  => isset($job['result']) ? $job['result'] : null,
            'error'   => isset($job['error']) ? $job['error'] : null,
        ));
    }

    /**
     * Ejecutar una generación programada manualmente ("Ejecutar ahora")
     */
    public function handle_run_now() {
        check_admin_referer('aicg_run_now');

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions', 'sesolibre-news-digest-ai'));
        }

        $type = isset($_GET['type']) && $_GET['type'] === 'news' ? 'news' : 'article';

        // Encolar como trabajo en segundo plano para no bloquear la respuesta
        if ($type === 'news') {
            $job_id = AICG_Background_Jobs::enqueue('news', array(
                'include_headlines' => true,
                'post_status' => get_option('aicg_schedule_post_status', 'draft'),
            ));
        } else {
            $topics = get_option('aicg_article_topics', array());
            $topic = !empty($topics) ? $topics[array_rand($topics)] : '';
            if ($topic === '') {
                $referer = wp_get_referer();
                $redirect = add_query_arg('aicg_ran_error', 'no_topics', $referer ? $referer : admin_url('admin.php?page=aicg-dashboard'));
                wp_safe_redirect($redirect);
                exit;
            }
            $job_id = AICG_Background_Jobs::enqueue('article', array(
                'topic' => $topic,
                'post_status' => get_option('aicg_schedule_post_status', 'draft'),
                'generate_image' => true,
            ));
        }

        $referer = wp_get_referer();
        $redirect = add_query_arg(
            array('aicg_ran' => $type, 'aicg_job' => $job_id),
            $referer ? remove_query_arg(array('aicg_ran', 'aicg_job', 'aicg_ran_error'), $referer) : admin_url('admin.php?page=aicg-dashboard')
        );
        wp_safe_redirect($redirect);
        exit;
    }

    /**
     * Limpiar el registro de errores de cron desde el dashboard
     */
    public function handle_clear_cron_errors() {
        check_admin_referer('aicg_clear_cron_errors');

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions', 'sesolibre-news-digest-ai'));
        }

        delete_option('aicg_cron_errors');

        $referer = wp_get_referer();
        wp_safe_redirect($referer ? $referer : admin_url('admin.php?page=aicg-dashboard'));
        exit;
    }
}
