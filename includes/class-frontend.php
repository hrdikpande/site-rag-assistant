<?php
if (!defined('ABSPATH')) { exit; }

class SRA_Frontend {
    public static function register_shortcode() {
        add_shortcode('site_rag_chat', [__CLASS__, 'render_chat']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
    }

    public static function enqueue_assets() {
        wp_register_style('sra-style', SRA_PLUGIN_URL . 'assets/sra.css', [], SRA_VERSION);
        wp_register_script('sra-script', SRA_PLUGIN_URL . 'assets/sra.js', ['wp-api-fetch'], SRA_VERSION, true);
        wp_localize_script('sra-script', 'SRA_CFG', [
            'rest' => [
                'url' => esc_url_raw(rest_url('sra/v1/ask')),
                'nonce' => wp_create_nonce('wp_rest')
            ],
        ]);
    }

    public static function render_chat($atts = [], $content = '') {
        wp_enqueue_style('sra-style');
        wp_enqueue_script('sra-script');
        ob_start();
        ?>
        <div class="sra-widget">
            <div class="sra-messages" id="sra-messages"></div>
            <form class="sra-form" id="sra-form">
                <input type="text" id="sra-input" placeholder="Ask about this site..." />
                <button type="submit">Ask</button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}


