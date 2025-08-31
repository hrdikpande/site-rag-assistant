<?php
if (!defined('ABSPATH')) { exit; }

class SRA_CLI {
    public static function register() {
        WP_CLI::add_command('sra index', [__CLASS__, 'cmd_index']);
    }

    public static function cmd_index($args, $assoc_args) {
        $post_id = isset($assoc_args['post']) ? intval($assoc_args['post']) : 0;
        if ($post_id) {
            SRA_Scraper::index_post($post_id);
            WP_CLI::success("Indexed post $post_id");
        } else {
            SRA_Scraper::index_all_content();
            WP_CLI::success('Indexed all content');
        }
    }
}


