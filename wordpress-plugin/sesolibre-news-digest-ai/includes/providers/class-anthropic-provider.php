<?php
/**
 * Proveedor Anthropic (Claude)
 *
 * @package AI_Content_Generator
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Implementación del proveedor Anthropic
 */
class AICG_Anthropic_Provider extends AICG_AI_Provider_Base {

    /**
     * Versión de la API
     *
     * @var string
     */
    private $api_version = '2023-06-01';

    /**
     * Header anthropic-beta para la petición en curso (vacío = ninguno)
     *
     * @var string
     */
    private $beta_header = '';

    /**
     * Constructor
     */
    public function __construct() {
        $api_key = get_option('aicg_anthropic_api_key', '');
        parent::__construct($api_key);
        $this->api_base_url = 'https://api.anthropic.com/v1'; // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Provider chosen by the site owner, called with their own API key (documented under External services).
        // Los modelos con razonamiento tardan más en responder textos largos
        $this->timeout = 300;
    }

    /**
     * Obtener nombre del proveedor
     *
     * @return string
     */
    public function get_name() {
        return 'anthropic';
    }

    /**
     * Obtener headers personalizados para Anthropic
     *
     * @return array
     */
    protected function get_headers() {
        $headers = array(
            'Content-Type' => 'application/json',
            'x-api-key' => $this->api_key,
            'anthropic-version' => $this->api_version
        );
        if ($this->beta_header !== '') {
            $headers['anthropic-beta'] = $this->beta_header;
        }
        return $headers;
    }

    /**
     * Modelo por defecto cuando no hay uno de Anthropic configurado (o el
     * configurado ya fue retirado por Anthropic).
     */
    const DEFAULT_MODEL = 'claude-opus-5-5';

    /**
     * Modelos que aceptan el parámetro server-side "fallbacks" (si el
     * clasificador de seguridad rechaza la petición, Anthropic la reintenta
     * automáticamente con otro modelo en lugar de devolver un rechazo).
     *
     * @var string[]
     */
    private static $fallback_models = array('claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5');

    /**
     * Obtener modelos disponibles (catálogo curado; costos por 1K tokens)
     *
     * @return array
     */
    public function get_available_models() {
        return array(
            'claude-opus-5-5' => array(
                'name' => 'Claude Opus 5.5',
                'description' => 'El modelo más capaz para redacción de alta calidad',
                'max_tokens' => 1000000,
                'input_cost' => 0.004,
                'output_cost' => 0.02
            ),
            'claude-sonnet-5-5' => array(
                'name' => 'Claude Sonnet 5.5',
                'description' => 'Equilibrio entre calidad, velocidad y costo',
                'max_tokens' => 1000000,
                'input_cost' => 0.002,
                'output_cost' => 0.01
            ),
            'claude-haiku-5-5' => array(
                'name' => 'Claude Haiku 5.5',
                'description' => 'El más rápido y económico',
                'max_tokens' => 1000000,
                'input_cost' => 0.0001,
                'output_cost' => 0.0005
            ),
            'claude-opus-5' => array(
                'name' => 'Claude Opus 5',
                'description' => 'Generación anterior de Opus',
                'max_tokens' => 1000000,
                'input_cost' => 0.005,
                'output_cost' => 0.025
            ),
            'claude-sonnet-5' => array(
                'name' => 'Claude Sonnet 5',
                'description' => 'Generación anterior de Sonnet',
                'max_tokens' => 1000000,
                'input_cost' => 0.002,
                'output_cost' => 0.01
            ),
            'claude-haiku-4-5' => array(
                'name' => 'Claude Haiku 4.5',
                'description' => 'Generación anterior de Haiku',
                'max_tokens' => 200000,
                'input_cost' => 0.001,
                'output_cost' => 0.005
            )
        );
    }

    /**
     * ¿El modelo ya fue retirado por Anthropic? (Claude 3.x y los Claude 4
     * de mayo de 2025, retirados el 2026-06-15.)
     *
     * @param string $model
     * @return bool
     */
    public static function is_retired_model($model) {
        return strpos($model, 'claude-3') === 0
            || in_array($model, array('claude-sonnet-4-20250514', 'claude-opus-4-20250514'), true);
    }

    /**
     * Obtener modelos de imagen
     *
     * @return array
     */
    public function get_image_models() {
        // Anthropic no tiene generación de imágenes nativa
        return array();
    }

    /**
     * Generar texto
     *
     * @param string $prompt
     * @param array  $options
     * @return array|WP_Error
     */
    /**
     * Modelo de texto a usar (configurado si es de Anthropic, o fallback)
     *
     * @param string $pattern
     * @param string $fallback
     * @return string
     */
    public function get_default_text_model($pattern = 'claude', $fallback = self::DEFAULT_MODEL) {
        $model = parent::get_default_text_model($pattern, $fallback);
        // Un modelo retirado guardado en la configuración haría fallar todas
        // las generaciones; se usa el modelo por defecto en su lugar.
        return self::is_retired_model($model) ? $fallback : $model;
    }

    public function generate_text($prompt, $options = array()) {
        $defaults = array(
            'model' => $this->get_default_text_model(),
            'max_tokens' => 4000,
            'system_message' => 'Eres un escritor experto que genera contenido de alta calidad en español.'
        );

        $options = wp_parse_args($options, $defaults);

        // Los modelos Claude actuales razonan antes de responder y ese
        // razonamiento consume max_tokens; con presupuestos pequeños la
        // respuesta llega vacía. max_tokens es solo un tope (se cobra lo usado).
        $max_tokens = max(16000, (int) $options['max_tokens']);

        // Nota: no se envía "temperature": los modelos Claude actuales la
        // rechazan con error 400.
        $body = array(
            'model' => $options['model'],
            'max_tokens' => $max_tokens,
            'system' => $options['system_message'],
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            )
        );

        $this->beta_header = '';
        if (in_array($options['model'], self::$fallback_models, true)) {
            $this->beta_header = 'server-side-fallback-2026-07-01';
            $body['fallbacks'] = 'default';
        }

        $response = $this->make_request('/messages', $body);
        $this->beta_header = '';

        if (is_wp_error($response)) {
            return $response;
        }

        if (isset($response['stop_reason']) && $response['stop_reason'] === 'refusal') {
            return new WP_Error('refusal', __('Anthropic declined to generate this content (safety filter). Try rephrasing the topic.', 'sesolibre-news-digest-ai'));
        }

        if (!isset($response['content']) || !is_array($response['content'])) {
            return new WP_Error('invalid_response', __('Invalid response from Anthropic', 'sesolibre-news-digest-ai'));
        }

        // La respuesta puede incluir bloques "thinking" antes del texto
        $text = '';
        foreach ($response['content'] as $block) {
            if (isset($block['type'], $block['text']) && $block['type'] === 'text') {
                $text .= $block['text'];
            }
        }

        $usage = isset($response['usage']) ? array(
            'prompt_tokens' => $response['usage']['input_tokens'],
            'completion_tokens' => $response['usage']['output_tokens'],
            'total_tokens' => $response['usage']['input_tokens'] + $response['usage']['output_tokens']
        ) : array(
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0
        );

        $model_used = isset($response['model']) ? $response['model'] : $options['model'];

        return array(
            'content' => $text,
            'usage' => $usage,
            'model' => $model_used,
            'cost' => $this->estimate_cost(
                $usage['prompt_tokens'],
                $usage['completion_tokens'],
                $model_used
            )
        );
    }

    /**
     * Generar imagen (no soportado)
     *
     * @param string $prompt
     * @param array  $options
     * @return WP_Error
     */
    public function generate_image($prompt, $options = array()) {
        return new WP_Error(
            'not_supported',
            __('Anthropic does not support image generation. Use OpenAI DALL-E or another provider.', 'sesolibre-news-digest-ai')
        );
    }

    /**
     * Estimar costo
     *
     * @param int    $input_tokens
     * @param int    $output_tokens
     * @param string $model
     * @return float
     */
    public function estimate_cost($input_tokens, $output_tokens, $model) {
        $models = $this->get_available_models();

        if (!isset($models[$model])) {
            return 0;
        }

        $input_cost = ($input_tokens / 1000) * $models[$model]['input_cost'];
        $output_cost = ($output_tokens / 1000) * $models[$model]['output_cost'];

        return round($input_cost + $output_cost, 6);
    }
}
