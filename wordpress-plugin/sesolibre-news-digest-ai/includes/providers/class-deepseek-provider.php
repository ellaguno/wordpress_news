<?php
/**
 * Proveedor DeepSeek
 *
 * @package AI_Content_Generator
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Implementación del proveedor DeepSeek
 */
class AICG_DeepSeek_Provider extends AICG_AI_Provider_Base {

    /**
     * Constructor
     */
    public function __construct() {
        $api_key = get_option('aicg_deepseek_api_key', '');
        parent::__construct($api_key);
        $this->api_base_url = 'https://api.deepseek.com/v1'; // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Provider chosen by the site owner, called with their own API key (documented under External services).
    }

    /**
     * Obtener nombre del proveedor
     *
     * @return string
     */
    public function get_name() {
        return 'deepseek';
    }

    /**
     * Obtener modelos disponibles
     *
     * @return array
     */
    public function get_available_models() {
        return array(
            'deepseek-chat' => array(
                'name' => 'DeepSeek Chat',
                'description' => 'Modelo conversacional de propósito general',
                'max_tokens' => 64000,
                'input_cost' => 0.00014,  // $0.14 por 1M tokens
                'output_cost' => 0.00028  // $0.28 por 1M tokens
            ),
            'deepseek-coder' => array(
                'name' => 'DeepSeek Coder',
                'description' => 'Especializado en código y programación',
                'max_tokens' => 64000,
                'input_cost' => 0.00014,
                'output_cost' => 0.00028
            ),
            'deepseek-reasoner' => array(
                'name' => 'DeepSeek Reasoner (R1)',
                'description' => 'Modelo de razonamiento avanzado',
                'max_tokens' => 64000,
                'input_cost' => 0.00055,
                'output_cost' => 0.00219
            )
        );
    }

    /**
     * Obtener modelos de imagen
     *
     * @return array
     */
    public function get_image_models() {
        // DeepSeek no tiene generación de imágenes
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
     * Modelo de texto a usar (configurado si es de DeepSeek, o fallback)
     *
     * @param string $pattern
     * @param string $fallback
     * @return string
     */
    public function get_default_text_model($pattern = 'deepseek', $fallback = 'deepseek-chat') {
        return parent::get_default_text_model($pattern, $fallback);
    }

    public function generate_text($prompt, $options = array()) {
        $defaults = array(
            'model' => $this->get_default_text_model(),
            'temperature' => 0.7,
            'max_tokens' => 4000,
            'presence_penalty' => 0,
            'frequency_penalty' => 0,
            'system_message' => 'Eres un escritor experto que genera contenido de alta calidad en español.'
        );

        $options = wp_parse_args($options, $defaults);

        $body = array(
            'model' => $options['model'],
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => $options['system_message']
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'temperature' => (float) $options['temperature'],
            'max_tokens' => (int) $options['max_tokens'],
            'presence_penalty' => (float) $options['presence_penalty'],
            'frequency_penalty' => (float) $options['frequency_penalty'],
            'stream' => false
        );

        $response = $this->make_request('/chat/completions', $body);

        if (is_wp_error($response)) {
            return $response;
        }

        if (!isset($response['choices'][0]['message']['content'])) {
            return new WP_Error('invalid_response', __('Invalid response from DeepSeek', 'sesolibre-news-digest-ai'));
        }

        $message = $response['choices'][0]['message'];

        // Los modelos razonadores (R1, v4) gastan max_tokens en reasoning_content;
        // si el presupuesto se agota, content llega vacío sin error de API
        if (trim((string) $message['content']) === '') {
            $finish_reason = isset($response['choices'][0]['finish_reason']) ? $response['choices'][0]['finish_reason'] : 'desconocido';
            $has_reasoning = !empty($message['reasoning_content']);
            AICG_Logger::debug('[AICG DeepSeek] Respuesta sin contenido. finish_reason=' . $finish_reason . ', reasoning_content=' . ($has_reasoning ? 'presente' : 'ausente'));
            return new WP_Error(
                'empty_completion',
                sprintf(
                    /* translators: %s: finish_reason devuelto por la API */
                    __('DeepSeek returned no content (finish_reason: %s). Reasoning models can exhaust max_tokens before answering; raise the limit or use a non-reasoning model.', 'sesolibre-news-digest-ai'),
                    $finish_reason
                )
            );
        }

        $usage = isset($response['usage']) ? $response['usage'] : array(
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0
        );

        return array(
            'content' => $message['content'],
            'usage' => $usage,
            'model' => $options['model'],
            'cost' => $this->estimate_cost(
                $usage['prompt_tokens'],
                $usage['completion_tokens'],
                $options['model']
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
            __('DeepSeek does not support image generation. Use OpenAI DALL-E or another provider.', 'sesolibre-news-digest-ai')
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
