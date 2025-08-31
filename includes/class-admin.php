<?php
if (!defined('ABSPATH')) { exit; }

class SRA_Admin {
    public static function register_menu() {
        add_options_page(
            __('Site RAG Assistant', 'site-rag-assistant'),
            __('Site RAG Assistant', 'site-rag-assistant'),
            'manage_options',
            'sra-settings',
            [__CLASS__, 'render_settings_page']
        );
    }

    public static function register_settings() {
        register_setting('sra_settings_group', 'sra_settings');

        add_settings_section('sra_api_section', __('API Settings', 'site-rag-assistant'), function(){
            echo '<p>' . esc_html__('Configure your AI provider and models.', 'site-rag-assistant') . '</p>';
        }, 'sra-settings');

        add_settings_field('provider', __('Provider', 'site-rag-assistant'), function(){
            $provider = esc_attr(sra_get_option('provider', 'openai'));
            echo '<select name="sra_settings[provider]">';
            echo '<option value="openai"' . selected($provider, 'openai', false) . '>OpenAI</option>';
            echo '<option value="openrouter"' . selected($provider, 'openrouter', false) . '>OpenRouter</option>';
            echo '</select>';
        }, 'sra-settings', 'sra_api_section');

        add_settings_field('api_key', __('API Key', 'site-rag-assistant'), function(){
            $api_key = esc_attr(sra_get_option('api_key', ''));
            echo '<input type="password" name="sra_settings[api_key]" value="' . $api_key . '" style="width: 380px;" />';
        }, 'sra-settings', 'sra_api_section');

        add_settings_field('embedding_model', __('Embedding Model', 'site-rag-assistant'), function(){
            $model = esc_attr(sra_get_option('embedding_model', 'text-embedding-3-small'));
            echo '<input type="text" name="sra_settings[embedding_model]" value="' . $model . '" />';
        }, 'sra-settings', 'sra_api_section');

        add_settings_field('chat_model', __('Chat Model', 'site-rag-assistant'), function(){
            $model = esc_attr(sra_get_option('chat_model', 'gpt-4o-mini'));
            echo '<input type="text" name="sra_settings[chat_model]" value="' . $model . '" />';
        }, 'sra-settings', 'sra_api_section');

        add_settings_section('sra_index_section', __('Indexing', 'site-rag-assistant'), function(){
            echo '<p>' . esc_html__('Reindex your site content to refresh the knowledge base.', 'site-rag-assistant') . '</p>';
        }, 'sra-settings');

        add_settings_field('index_now', __('Reindex', 'site-rag-assistant'), function(){
            $url = wp_nonce_url(admin_url('admin-post.php?action=sra_index_now'), 'sra_index_now');
            echo '<a href="' . esc_url($url) . '" class="button button-primary">' . esc_html__('Index Now', 'site-rag-assistant') . '</a>';
        }, 'sra-settings', 'sra_index_section');

        add_action('admin_post_sra_index_now', [__CLASS__, 'handle_index_now']);
    }

    public static function handle_index_now() {
        if (!current_user_can('manage_options') || !check_admin_referer('sra_index_now')) {
            wp_die(__('Not allowed', 'site-rag-assistant'));
        }
        SRA_Scraper::index_all_content();
        wp_safe_redirect(admin_url('options-general.php?page=sra-settings&indexed=1'));
        exit;
    }

    public static function render_settings_page() {
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Site RAG Assistant', 'site-rag-assistant') . '</h1>';
        if (isset($_GET['indexed'])) {
            echo '<div class="updated notice"><p>' . esc_html__('Indexing started.', 'site-rag-assistant') . '</p></div>';
        }
        echo '<form method="post" action="options.php">';
        settings_fields('sra_settings_group');
        do_settings_sections('sra-settings');
        submit_button();
        echo '</form>';
        echo '</div>';
    }
}


