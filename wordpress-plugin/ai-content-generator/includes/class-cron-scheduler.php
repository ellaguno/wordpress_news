<?php
/**
 * Programador de tareas Cron
 *
 * @package AI_Content_Generator
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para manejar la programación automática
 */
class AICG_Cron_Scheduler {

    /**
     * Flag para evitar reprogramación múltiple durante el mismo request
     *
     * @var bool
     */
    private static $news_reschedule_pending = false;
    private static $articles_reschedule_pending = false;

    /**
     * Constructor
     */
    public function __construct() {
        // Marcar para reprogramación cuando se actualizan las opciones
        add_action('update_option_aicg_schedule_articles', array($this, 'mark_articles_for_reschedule'), 10, 2);
        add_action('update_option_aicg_schedule_articles_frequency', array($this, 'mark_articles_for_reschedule'), 10, 2);
        add_action('update_option_aicg_schedule_news', array($this, 'mark_news_for_reschedule'), 10, 2);
        add_action('update_option_aicg_schedule_news_frequency', array($this, 'mark_news_for_reschedule'), 10, 2);
        add_action('update_option_aicg_schedule_news_time', array($this, 'mark_news_for_reschedule'), 10, 2);

        // Ejecutar reprogramación al final del request (después de que todas las opciones se hayan guardado)
        add_action('shutdown', array($this, 'execute_pending_reschedules'));
    }

    /**
     * Marcar noticias para reprogramación
     */
    public function mark_news_for_reschedule($old_value = null, $new_value = null) {
        self::$news_reschedule_pending = true;
        AICG_Logger::debug('[AICG] Reprogramación de noticias marcada como pendiente');
    }

    /**
     * Marcar artículos para reprogramación
     */
    public function mark_articles_for_reschedule($old_value = null, $new_value = null) {
        self::$articles_reschedule_pending = true;
        AICG_Logger::debug('[AICG] Reprogramación de artículos marcada como pendiente');
    }

    /**
     * Ejecutar reprogramaciones pendientes
     */
    public function execute_pending_reschedules() {
        if (self::$articles_reschedule_pending) {
            AICG_Logger::debug('[AICG] Ejecutando reprogramación de artículos...');
            $this->reschedule_articles();
            self::$articles_reschedule_pending = false;
        }

        if (self::$news_reschedule_pending) {
            AICG_Logger::debug('[AICG] Ejecutando reprogramación de noticias...');
            $this->reschedule_news();
            self::$news_reschedule_pending = false;
        }
    }

    /**
     * Añadir intervalos de cron personalizados
     *
     * @param array $schedules
     * @return array
     */
    public function add_cron_intervals($schedules) {
        // Intervalo semanal
        if (!isset($schedules['weekly'])) {
            $schedules['weekly'] = array(
                'interval' => 604800, // 7 días
                'display' => __('Una vez a la semana', 'ai-content-generator')
            );
        }

        // Intervalo cada 6 horas
        if (!isset($schedules['sixhourly'])) {
            $schedules['sixhourly'] = array(
                'interval' => 21600, // 6 horas
                'display' => __('Cada 6 horas', 'ai-content-generator')
            );
        }

        // Intervalo cada 8 horas
        if (!isset($schedules['eighthourly'])) {
            $schedules['eighthourly'] = array(
                'interval' => 28800, // 8 horas
                'display' => __('Cada 8 horas', 'ai-content-generator')
            );
        }

        return $schedules;
    }

    /**
     * Ejecutar generación de artículo programado
     */
    public function run_scheduled_article() {
        // Verificar que esté habilitado
        if (!get_option('aicg_schedule_articles', false)) {
            return;
        }

        // Evitar ejecuciones solapadas: una generación puede tardar varios minutos
        // y WP-Cron puede disparar el mismo evento dos veces (doble post, doble gasto en API)
        if (!$this->acquire_lock('article')) {
            $this->log_error('article', __('Ejecución omitida: hay otra generación de artículo en curso', 'ai-content-generator'));
            return;
        }

        try {
            // Verificar que haya proveedor configurado
            $provider = AICG_AI_Provider_Factory::get_text_provider();
            if (is_wp_error($provider) || !$provider->is_configured()) {
                $this->log_error('article', __('Proveedor de IA no configurado', 'ai-content-generator'));
                return;
            }

            // Obtener tema aleatorio
            $topics = get_option('aicg_article_topics', array());
            if (empty($topics)) {
                $this->log_error('article', __('No hay temas configurados', 'ai-content-generator'));
                return;
            }

            $topic = $topics[array_rand($topics)];

            // Obtener estado de publicación configurado
            $post_status = get_option('aicg_schedule_post_status', 'draft');

            // Generar artículo
            $generator = new AICG_Article_Generator();
            $result = $generator->generate(array(
                'topic' => $topic,
                'post_status' => $post_status,
                'generate_image' => true
            ));

            if (is_wp_error($result)) {
                $this->log_error('article', $result->get_error_message());
                return;
            }

            // Log de éxito
            $this->log_success('article', sprintf(
                /* translators: 1: título del artículo, 2: ID del post */
                __('Artículo generado: "%1$s" (Post ID: %2$d)', 'ai-content-generator'),
                $result['title'],
                $result['post_id']
            ));

            // Notificar al administrador (opcional)
            $this->maybe_notify_admin('article', $result);
        } finally {
            $this->release_lock('article');
        }
    }

    /**
     * Ejecutar generación de noticias programadas
     */
    public function run_scheduled_news() {
        // Verificar que esté habilitado
        if (!get_option('aicg_schedule_news', false)) {
            return;
        }

        // Evitar ejecuciones solapadas (ver run_scheduled_article)
        if (!$this->acquire_lock('news')) {
            $this->log_error('news', __('Ejecución omitida: hay otra generación de noticias en curso', 'ai-content-generator'));
            return;
        }

        try {
            // Verificar proveedor
            $provider = AICG_AI_Provider_Factory::get_text_provider();
            if (is_wp_error($provider) || !$provider->is_configured()) {
                $this->log_error('news', __('Proveedor de IA no configurado', 'ai-content-generator'));
                return;
            }

            // Verificar temas
            $topics = get_option('aicg_news_topics', array());
            if (empty($topics)) {
                $this->log_error('news', __('No hay temas de noticias configurados', 'ai-content-generator'));
                return;
            }

            // Obtener estado de publicación configurado
            $post_status = get_option('aicg_schedule_post_status', 'draft');

            // Generar resumen de noticias
            $aggregator = new AICG_News_Aggregator();
            $result = $aggregator->generate(array(
                'include_headlines' => true,
                'post_status' => $post_status
            ));

            if (is_wp_error($result)) {
                $this->log_error('news', $result->get_error_message());
                return;
            }

            // Log de éxito
            $this->log_success('news', sprintf(
                /* translators: 1: ID del post, 2: número de noticias */
                __('Resumen de noticias generado (Post ID: %1$d, Noticias: %2$d)', 'ai-content-generator'),
                $result['post_id'],
                $result['news_count']
            ));

            // Notificar al administrador
            $this->maybe_notify_admin('news', $result);
        } finally {
            $this->release_lock('news');
        }
    }

    /**
     * Adquirir lock de ejecución vía transient.
     *
     * El transient expira solo (15 min) para no quedar bloqueado
     * si una ejecución muere sin liberar el lock.
     *
     * @param string $type 'article' o 'news'
     * @return bool true si se adquirió el lock
     */
    private function acquire_lock($type) {
        $key = 'aicg_lock_' . $type;

        if (get_transient($key)) {
            return false;
        }

        set_transient($key, time(), 15 * MINUTE_IN_SECONDS);
        return true;
    }

    /**
     * Liberar lock de ejecución
     *
     * @param string $type 'article' o 'news'
     */
    private function release_lock($type) {
        delete_transient('aicg_lock_' . $type);
    }

    /**
     * Reprogramar artículos
     *
     * @param mixed $old_value
     * @param mixed $new_value
     */
    public function reschedule_articles($old_value = null, $new_value = null) {
        // Limpiar programación existente
        wp_clear_scheduled_hook('aicg_generate_scheduled_article');

        // Si está habilitado, programar nueva tarea
        if (get_option('aicg_schedule_articles', false)) {
            $frequency = get_option('aicg_schedule_articles_frequency', 'daily');
            wp_schedule_event(time() + 60, $frequency, 'aicg_generate_scheduled_article');
        }
    }

    /**
     * Reprogramar noticias
     *
     * @param mixed $old_value
     * @param mixed $new_value
     */
    public function reschedule_news($old_value = null, $new_value = null) {
        // Limpiar TODAS las programaciones existentes (por si hay duplicados)
        wp_clear_scheduled_hook('aicg_generate_scheduled_news');

        // Limpiar también cualquier evento huérfano
        $timestamp = wp_next_scheduled('aicg_generate_scheduled_news');
        while ($timestamp) {
            wp_unschedule_event($timestamp, 'aicg_generate_scheduled_news');
            $timestamp = wp_next_scheduled('aicg_generate_scheduled_news');
        }

        // Si está habilitado, programar nueva tarea
        if (get_option('aicg_schedule_news', false)) {
            $frequency = get_option('aicg_schedule_news_frequency', 'daily');
            $schedule_time = get_option('aicg_schedule_news_time', '08:00');

            // Calcular el timestamp para la próxima ejecución
            $next_run = $this->calculate_next_run_time($schedule_time, $frequency);

            // Programar el evento
            $scheduled = wp_schedule_event($next_run, $frequency, 'aicg_generate_scheduled_news');

            if ($scheduled === false) {
                AICG_Logger::debug('[AICG] ERROR: No se pudo programar el evento de noticias');
            } else {
                AICG_Logger::debug('[AICG] Noticias programadas para: ' . date_i18n('Y-m-d H:i:s', $next_run) . ' (frecuencia: ' . $frequency . ')');
            }
        } else {
            AICG_Logger::debug('[AICG] Programación de noticias deshabilitada');
        }
    }

    /**
     * Calcular el próximo timestamp de ejecución basado en la hora configurada
     *
     * WordPress Cron usa timestamps UTC. Necesitamos:
     * 1. Interpretar la hora configurada en la zona horaria de WordPress
     * 2. Devolver el timestamp UTC equivalente
     *
     * @param string $time Hora en formato HH:00
     * @param string $frequency Frecuencia (hourly, twicedaily, daily)
     * @return int Timestamp UTC
     */
    private function calculate_next_run_time($time, $frequency) {
        // Si es cada hora, ejecutar en la próxima hora
        if ($frequency === 'hourly') {
            $next = strtotime('+1 hour');
            return strtotime(gmdate('Y-m-d H:00:00', $next));
        }

        // Obtener la hora configurada
        $parts = explode(':', $time);
        $hour = isset($parts[0]) ? intval($parts[0]) : 8;

        // Obtener la zona horaria de WordPress
        $timezone = wp_timezone();

        // Crear datetime para "ahora" en la zona horaria de WordPress
        $now = new DateTime('now', $timezone);

        // Crear datetime para hoy a la hora configurada (en zona horaria de WordPress)
        $scheduled = new DateTime('today', $timezone);
        $scheduled->setTime($hour, 0, 0);

        // Si ya pasó la hora de hoy, programar para mañana
        if ($scheduled <= $now) {
            $scheduled->modify('+1 day');
        }

        // getTimestamp() siempre devuelve UTC, que es lo que WordPress necesita
        $timestamp = $scheduled->getTimestamp();

        // Log para debug
        AICG_Logger::debug('[AICG] === Cálculo de próxima ejecución ===');
        AICG_Logger::debug('[AICG] Hora configurada: ' . $time);
        AICG_Logger::debug('[AICG] Zona horaria WP: ' . $timezone->getName());
        AICG_Logger::debug('[AICG] Ahora (local): ' . $now->format('Y-m-d H:i:s'));
        AICG_Logger::debug('[AICG] Programado (local): ' . $scheduled->format('Y-m-d H:i:s'));
        AICG_Logger::debug('[AICG] Timestamp UTC: ' . $timestamp);
        AICG_Logger::debug('[AICG] Verificación con date_i18n: ' . date_i18n('Y-m-d H:i:s', $timestamp));

        return $timestamp;
    }

    /**
     * Registrar error
     *
     * @param string $type
     * @param string $message
     */
    private function log_error($type, $message) {
        // Los errores de tareas programadas se registran siempre, no solo en debug
        AICG_Logger::error(sprintf(
            '[AI Content Generator] Error en tarea programada (%s): %s',
            $type,
            $message
        ));

        // Guardar en opción para mostrar en admin
        $errors = get_option('aicg_cron_errors', array());
        $errors[] = array(
            'type' => $type,
            'message' => $message,
            'time' => current_time('mysql')
        );

        // Mantener solo los últimos 10 errores
        $errors = array_slice($errors, -10);
        update_option('aicg_cron_errors', $errors);

        // Notificar el fallo por email si está habilitado
        if (get_option('aicg_notify_admin', false)) {
            $subject = sprintf(
                /* translators: %s: nombre del sitio */
                __('[%s] Error en la generación automática de contenido', 'ai-content-generator'),
                get_bloginfo('name')
            );
            $body = sprintf(
                /* translators: 1: tipo de tarea, 2: mensaje de error, 3: fecha, 4: URL del dashboard */
                __("Falló una tarea programada del plugin AI Content Generator.\n\nTipo: %1\$s\nError: %2\$s\nFecha: %3\$s\n\nRevisa el dashboard del plugin: %4\$s", 'ai-content-generator'),
                $type === 'article' ? __('Artículo', 'ai-content-generator') : __('Noticias', 'ai-content-generator'),
                $message,
                current_time('mysql'),
                admin_url('admin.php?page=aicg-dashboard')
            );
            wp_mail(get_option('admin_email'), $subject, $body);
        }
    }

    /**
     * Registrar éxito
     *
     * @param string $type
     * @param string $message
     */
    private function log_success($type, $message) {
        AICG_Logger::debug(sprintf(
            '[AI Content Generator] Tarea programada exitosa (%s): %s',
            $type,
            $message
        ));
    }

    /**
     * Notificar al administrador (opcional)
     *
     * @param string $type
     * @param array  $result
     */
    private function maybe_notify_admin($type, $result) {
        // Verificar si las notificaciones están habilitadas
        if (!get_option('aicg_notify_admin', false)) {
            return;
        }

        // Si el usuario solo quiere enterarse de los fallos, no notificar éxitos
        if (get_option('aicg_notify_on_error_only', false)) {
            return;
        }

        $admin_email = get_option('admin_email');
        $site_name = get_bloginfo('name');

        if ($type === 'article') {
            $subject = sprintf(
                /* translators: %s: nombre del sitio */
                __('[%s] Nuevo artículo generado automáticamente', 'ai-content-generator'),
                $site_name
            );
            $message = sprintf(
                /* translators: 1: título, 2: tema, 3: tokens usados, 4: costo estimado, 5: URL de edición */
                __("Se ha generado un nuevo artículo automáticamente:\n\nTítulo: %1\$s\nTema: %2\$s\nTokens usados: %3\$d\nCosto estimado: \$%4\$s\n\nEditar: %5\$s", 'ai-content-generator'),
                $result['title'],
                $result['topic'],
                $result['tokens_used'],
                number_format($result['cost'], 4),
                admin_url('post.php?post=' . $result['post_id'] . '&action=edit')
            );
        } else {
            $subject = sprintf(
                /* translators: %s: nombre del sitio */
                __('[%s] Nuevo resumen de noticias generado', 'ai-content-generator'),
                $site_name
            );
            $message = sprintf(
                /* translators: 1: temas, 2: noticias procesadas, 3: tokens usados, 4: costo estimado, 5: URL de edición */
                __("Se ha generado un nuevo resumen de noticias:\n\nTemas: %1\$s\nNoticias procesadas: %2\$d\nTokens usados: %3\$d\nCosto estimado: \$%4\$s\n\nEditar: %5\$s", 'ai-content-generator'),
                implode(', ', $result['topics_processed']),
                $result['news_count'],
                $result['tokens_used'],
                number_format($result['cost'], 4),
                admin_url('post.php?post=' . $result['post_id'] . '&action=edit')
            );
        }

        wp_mail($admin_email, $subject, $message);
    }

    /**
     * Etiqueta legible de una frecuencia de WP-Cron
     *
     * @param string $frequency Clave de la frecuencia (hourly, twicedaily, daily, weekly)
     * @return string
     */
    public static function get_frequency_label($frequency) {
        $labels = array(
            'hourly'     => __('Cada hora', 'ai-content-generator'),
            'twicedaily' => __('Dos veces al día', 'ai-content-generator'),
            'daily'      => __('Diario', 'ai-content-generator'),
            'weekly'     => __('Semanal', 'ai-content-generator'),
        );
        if (isset($labels[$frequency])) {
            return $labels[$frequency];
        }
        $schedules = wp_get_schedules();
        return isset($schedules[$frequency]['display']) ? $schedules[$frequency]['display'] : (string) $frequency;
    }

    /**
     * Obtener próximas ejecuciones programadas
     *
     * @return array
     */
    public static function get_scheduled_events() {
        $events = array();

        $article_next = wp_next_scheduled('aicg_generate_scheduled_article');
        if ($article_next) {
            $events['article'] = array(
                'timestamp' => $article_next,
                'date' => date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $article_next),
                'frequency' => get_option('aicg_schedule_articles_frequency', 'daily')
            );
        }

        $news_next = wp_next_scheduled('aicg_generate_scheduled_news');
        if ($news_next) {
            $events['news'] = array(
                'timestamp' => $news_next,
                'date' => date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $news_next),
                'frequency' => get_option('aicg_schedule_news_frequency', 'twicedaily')
            );
        }

        return $events;
    }

    /**
     * Ejecutar tarea manualmente (para testing)
     *
     * @param string $type 'article' o 'news'
     * @return array|WP_Error
     */
    public static function run_now($type) {
        $scheduler = new self();

        if ($type === 'article') {
            return $scheduler->run_scheduled_article();
        } elseif ($type === 'news') {
            return $scheduler->run_scheduled_news();
        }

        return new WP_Error('invalid_type', __('Tipo de tarea no válido', 'ai-content-generator'));
    }
}
