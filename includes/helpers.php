<?php
if (!defined('ABSPATH')) { exit; }

function sra_get_option($key, $default = '') {
    $options = get_option('sra_settings', []);
    return isset($options[$key]) ? $options[$key] : $default;
}

function sra_update_option($key, $value) {
    $options = get_option('sra_settings', []);
    $options[$key] = $value;
    update_option('sra_settings', $options);
}

function sra_clean_text($html) {
    $text = wp_strip_all_tags($html, true);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/', ' ', $text);
    return trim($text);
}

function sra_chunk_text($text, $chunk_size = 800, $overlap = 120) {
    $chunks = [];
    $length = strlen($text);
    $start = 0;
    while ($start < $length) {
        $end = min($start + $chunk_size, $length);
        $chunk = substr($text, $start, $end - $start);
        $chunks[] = trim($chunk);
        if ($end >= $length) {
            break;
        }
        $start = max(0, $end - $overlap);
    }
    return array_values(array_filter($chunks));
}

function sra_cosine_similarity(array $a, array $b) {
    $dot = 0.0; $normA = 0.0; $normB = 0.0;
    $n = min(count($a), count($b));
    for ($i = 0; $i < $n; $i++) {
        $dot += $a[$i] * $b[$i];
        $normA += $a[$i] * $a[$i];
        $normB += $b[$i] * $b[$i];
    }
    if ($normA == 0.0 || $normB == 0.0) { return 0.0; }
    return $dot / (sqrt($normA) * sqrt($normB));
}

function sra_parse_embedding($serialized) {
    if (is_array($serialized)) { return $serialized; }
    $decoded = json_decode($serialized, true);
    if (is_array($decoded)) { return $decoded; }
    $parts = array_values(array_filter(array_map('trim', explode(',', (string)$serialized))));
    return array_map('floatval', $parts);
}


