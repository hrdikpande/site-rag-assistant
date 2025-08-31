<?php
if (!defined('ABSPATH')) { exit; }

class SRA_Scraper {
    public static function cron_reindex() {
        self::index_all_content();
    }

    public static function index_all_content() {
        $args = [
            'post_type' => ['post', 'page'],
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids'
        ];
        $post_ids = get_posts($args);
        foreach ($post_ids as $post_id) {
            self::index_post($post_id);
        }
    }

    public static function index_post($post_id) {
        $post = get_post($post_id);
        if (!$post || $post->post_status !== 'publish') {
            return;
        }
        $title = get_the_title($post);
        $url = get_permalink($post);
        $content_html = apply_filters('the_content', $post->post_content);
        $text = sra_clean_text($title . "\n\n" . $content_html);
        $chunks = sra_chunk_text($text);
        if (empty($chunks)) {
            SRA_DB::delete_post_chunks($post_id);
            return;
        }
        $embeddings = SRA_Embeddings::embed_texts($chunks);
        if (!is_array($embeddings) || count($embeddings) !== count($chunks)) {
            return;
        }
        foreach ($chunks as $i => $chunk) {
            SRA_DB::upsert_chunk($post_id, $i, $title, $url, $chunk, $embeddings[$i]);
        }
    }
}


