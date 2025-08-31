<?php
if (!defined('ABSPATH')) { exit; }

class SRA_DB {
    public static function table_name() {
        global $wpdb;
        return $wpdb->prefix . 'sra_chunks';
    }

    public static function create_tables() {
        global $wpdb;
        $table = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql = "CREATE TABLE $table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            post_id BIGINT(20) UNSIGNED NOT NULL,
            chunk_index INT UNSIGNED NOT NULL,
            title TEXT NULL,
            url TEXT NULL,
            content LONGTEXT NOT NULL,
            embedding LONGTEXT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY post_chunk (post_id, chunk_index)
        ) $charset_collate;";
        dbDelta($sql);

        // Attempt to add FULLTEXT index if supported
        $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s', DB_NAME, $table));
        if ($engine) {
            $has_index = $wpdb->get_var("SHOW INDEX FROM $table WHERE Key_name = 'content_fulltext'");
            if (!$has_index) {
                @ $wpdb->query("ALTER TABLE $table ADD FULLTEXT content_fulltext (content)");
            }
        }
    }

    public static function upsert_chunk($post_id, $chunk_index, $title, $url, $content, $embedding_array) {
        global $wpdb;
        $table = self::table_name();
        $existing_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE post_id=%d AND chunk_index=%d", $post_id, $chunk_index));
        $data = [
            'post_id' => $post_id,
            'chunk_index' => $chunk_index,
            'title' => $title,
            'url' => $url,
            'content' => $content,
            'embedding' => json_encode(array_map('floatval', $embedding_array)),
            'updated_at' => current_time('mysql'),
        ];
        $formats = ['%d','%d','%s','%s','%s','%s','%s'];
        if ($existing_id) {
            $wpdb->update($table, $data, ['id' => $existing_id], $formats, ['%d']);
            return $existing_id;
        } else {
            $wpdb->insert($table, $data, $formats);
            return $wpdb->insert_id;
        }
    }

    public static function delete_post_chunks($post_id) {
        global $wpdb;
        $table = self::table_name();
        $wpdb->delete($table, ['post_id' => $post_id], ['%d']);
    }

    public static function candidate_chunks_by_fulltext($query, $limit = 200) {
        global $wpdb;
        $table = self::table_name();
        $query = sanitize_text_field($query);
        $limit = max(1, min(500, intval($limit)));
        $has_fulltext = $wpdb->get_var("SHOW INDEX FROM $table WHERE Key_name = 'content_fulltext'");
        if ($has_fulltext) {
            $sql = $wpdb->prepare("SELECT id, post_id, chunk_index, title, url, content, embedding FROM $table WHERE MATCH(content) AGAINST(%s IN NATURAL LANGUAGE MODE) LIMIT %d", $query, $limit);
            return $wpdb->get_results($sql);
        } else {
            $sql = $wpdb->prepare("SELECT id, post_id, chunk_index, title, url, content, embedding FROM $table ORDER BY updated_at DESC LIMIT %d", $limit);
            return $wpdb->get_results($sql);
        }
    }
}


