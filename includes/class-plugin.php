<?php
if (!defined('ABSPATH')) { exit; }

class SRA_Plugin {
    public function run() {
        add_action('init', [$this, 'init']);
        add_action('admin_init', ['SRA_Admin', 'register_settings']);
        add_action('admin_menu', ['SRA_Admin', 'register_menu']);
        add_action('rest_api_init', ['SRA_REST', 'register_routes']);
        add_action('sra_reindex_cron', ['SRA_Scraper', 'cron_reindex']);
        add_action('init', ['SRA_Frontend', 'register_shortcode']);

        if (defined('WP_CLI') && WP_CLI) {
            SRA_CLI::register();
        }
    }

    public static function activate() {
        SRA_DB::create_tables();
        if (!wp_next_scheduled('sra_reindex_cron')) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'twicedaily', 'sra_reindex_cron');
        }
        add_option('sra_version', SRA_VERSION);
    }

    public static function deactivate() {
        $timestamp = wp_next_scheduled('sra_reindex_cron');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'sra_reindex_cron');
        }
    }

    public function init() {
        // Placeholder for future localization or init tasks
    }
}


