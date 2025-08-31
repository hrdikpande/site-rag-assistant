<?php
if (!defined('ABSPATH')) { exit; }

class SRA_Embeddings {
    public static function embed_texts(array $texts) {
        $texts = array_values(array_filter(array_map('strval', $texts)));
        $override = apply_filters('sra_generate_embeddings', null, $texts);
        if (is_array($override)) {
            return $override;
        }
        $provider = sra_get_option('provider', 'openai');
        $api_key = sra_get_option('api_key', '');
        $model = sra_get_option('embedding_model', 'text-embedding-3-small');
        if (empty($api_key)) {
            return array_fill(0, count($texts), []);
        }
        if ($provider === 'openrouter') {
            $url = 'https://openrouter.ai/api/v1/embeddings';
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $api_key
            ];
            $body = [ 'model' => $model, 'input' => $texts ];
        } else {
            $url = 'https://api.openai.com/v1/embeddings';
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $api_key
            ];
            $body = [ 'model' => $model, 'input' => $texts ];
        }
        $response = wp_remote_post($url, [
            'headers' => $headers,
            'body' => wp_json_encode($body),
            'timeout' => 60
        ]);
        if (is_wp_error($response)) {
            return array_fill(0, count($texts), []);
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        $vectors = [];
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $row) {
                if (isset($row['embedding']) && is_array($row['embedding'])) {
                    $vectors[] = array_map('floatval', $row['embedding']);
                }
            }
        }
        if (count($vectors) !== count($texts)) {
            $vectors = array_pad($vectors, count($texts), []);
        }
        return $vectors;
    }
}


