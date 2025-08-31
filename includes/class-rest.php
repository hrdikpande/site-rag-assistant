<?php
if (!defined('ABSPATH')) { exit; }

class SRA_REST {
    public static function register_routes() {
        register_rest_route('sra/v1', '/ask', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_ask'],
            'permission_callback' => '__return_true',
            'args' => [
                'query' => [ 'required' => true, 'type' => 'string' ],
            ],
        ]);
    }

    public static function handle_ask(WP_REST_Request $request) {
        $query = sanitize_text_field($request->get_param('query'));
        if (!$query) {
            return new WP_Error('sra_bad_request', __('Query is required', 'site-rag-assistant'), ['status' => 400]);
        }
        $provider = sra_get_option('provider', 'openai');
        $api_key = sra_get_option('api_key', '');
        $chat_model = sra_get_option('chat_model', 'gpt-4o-mini');
        if (empty($api_key)) {
            return new WP_Error('sra_missing_api_key', __('API key not configured', 'site-rag-assistant'), ['status' => 400]);
        }

        // Retrieve candidates via fulltext, then rerank via vector similarity
        $candidates = SRA_DB::candidate_chunks_by_fulltext($query, 200);
        $query_embed = SRA_Embeddings::embed_texts([$query]);
        $query_vec = is_array($query_embed) && isset($query_embed[0]) ? $query_embed[0] : [];
        $scored = [];
        foreach ($candidates as $row) {
            $vec = sra_parse_embedding($row->embedding);
            $score = !empty($query_vec) && !empty($vec) ? sra_cosine_similarity($query_vec, $vec) : 0.0;
            $scored[] = [
                'row' => $row,
                'score' => $score,
            ];
        }
        usort($scored, function($a, $b){ return $a['score'] < $b['score'] ? 1 : -1; });
        $topk = array_slice($scored, 0, 8);
        $context_blocks = [];
        foreach ($topk as $item) {
            $row = $item['row'];
            $context_blocks[] = ($row->title ? $row->title . "\n" : '') . $row->content . "\nSource: " . $row->url;
        }
        $context_text = implode("\n\n---\n\n", $context_blocks);

        $system_prompt = "You are a helpful assistant for this website. Answer strictly and only using the provided CONTEXT. If the answer is not in the CONTEXT, reply with: 'I couldn't find that on this site.' Do not invent information. Keep answers concise and cite sources inline with (Source).";
        $user_prompt = "Question: " . $query . "\n\nCONTEXT:\n" . $context_text;

        $resp = self::chat($provider, $api_key, $chat_model, $system_prompt, $user_prompt);
        if (is_wp_error($resp)) {
            return $resp;
        }
        return [
            'answer' => $resp['answer'],
            'sources' => array_values(array_unique(array_map(function($item){ return $item['row']->url; }, $topk))),
            'used' => count($topk),
        ];
    }

    private static function chat($provider, $api_key, $model, $system, $user) {
        if ($provider === 'openrouter') {
            $url = 'https://openrouter.ai/api/v1/chat/completions';
        } else {
            $url = 'https://api.openai.com/v1/chat/completions';
        }
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key,
        ];
        $body = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'temperature' => 0.2,
        ];
        $response = wp_remote_post($url, [
            'headers' => $headers,
            'body' => wp_json_encode($body),
            'timeout' => 60,
        ]);
        if (is_wp_error($response)) {
            return $response;
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        $answer = '';
        if (isset($data['choices'][0]['message']['content'])) {
            $answer = trim($data['choices'][0]['message']['content']);
        }
        return ['answer' => $answer];
    }
}


