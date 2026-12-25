<?php
/**
 * Gemini Interactions API helper for Averpeak Admin.
 * Uses the stable v1 Interactions API (POST /v1/interactions) with gemini-4-hydrogen
 * and structured JSON Schema response_format.
 */

function gemini_api_key(): string {
    $env = trim((string)(getenv('GEMINI_API_KEY') ?: ''));
    if ($env !== '') return $env;
    return trim((string)cfg('gemini_api_key'));
}

function gemini_key_source(): string {
    if (trim((string)(getenv('GEMINI_API_KEY') ?: '')) !== '') return 'env';
    if (trim((string)cfg('gemini_api_key')) !== '') return 'db';
    return 'none';
}

function gemini_extract_text(array $resp): string {
    if (!empty($resp['steps']) && is_array($resp['steps'])) {
        $chunks = [];
        foreach (array_reverse($resp['steps']) as $step) {
            if (($step['type'] ?? '') !== 'model_output') continue;
            $parts = $step['content'] ?? [];
            if (is_array($parts)) {
                foreach ($parts as $part) {
                    if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                        $chunks[] = (string)$part['text'];
                    }
                }
            }
            if ($chunks) return implode("\n", $chunks);
        }
    }
    if (!empty($resp['outputs']) && is_array($resp['outputs'])) {
        foreach (array_reverse($resp['outputs']) as $out) {
            if (($out['type'] ?? '') === 'text' && isset($out['text'])) {
                return (string)$out['text'];
            }
        }
    }
    return '';
}

function gemini_interact_json(string $system, string $prompt, array $schema, string &$err = '', string $model = 'gemini-4-hydrogen'): ?array {
    $key = gemini_api_key();
    if ($key === '') {
        $err = 'Gemini API key is not configured. Add it under Security & AI in the admin sidebar.';
        return null;
    }
    if (!function_exists('curl_init')) {
        $err = 'PHP cURL extension is required to call the Gemini API.';
        return null;
    }

    $payload = [
        'model' => $model,
        'system_instruction' => $system,
        'input' => $prompt,
        'store' => false,
        'response_format' => [
            'type' => 'text',
            'mime_type' => 'application/json',
            'schema' => $schema,
        ],
    ];

    $ch = curl_init('https://generativelanguage.googleapis.com/v1/interactions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $key,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    $raw = curl_exec($ch);
    $curlErr = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        $err = 'Network error contacting Gemini API: ' . $curlErr;
        return null;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        $err = 'Unexpected response from Gemini API (HTTP ' . $code . ').';
        return null;
    }
    if ($code >= 400 || !empty($decoded['error'])) {
        $apiMsg = $decoded['error']['message'] ?? ('HTTP ' . $code);
        $err = 'Gemini API error: ' . $apiMsg;
        return null;
    }

    $text = trim(gemini_extract_text($decoded));
    if ($text === '') {
        $err = 'Gemini returned an empty response.';
        return null;
    }
    $json = json_decode($text, true);
    if (!is_array($json)) {
        $err = 'Could not parse structured JSON returned by Gemini.';
        return null;
    }
    return $json;
}

function gemini_optimize_post(array $in, string &$err = ''): ?array {
    $title = trim((string)($in['title'] ?? ''));
    $body = trim(preg_replace('~\s+~', ' ', strip_tags((string)($in['body'] ?? ''))));
    $keyword = trim((string)($in['keyword'] ?? ''));
    $hasImage = !empty($in['has_image']);

    if ($title === '' && $body === '') {
        $err = 'Add a post title or some draft content before running Gemini.';
        return null;
    }

    $bodyExcerpt = function_exists('mb_substr') ? mb_substr($body, 0, 5000) : substr($body, 0, 5000);
    $system = 'You are a senior SEO, AEO (Answer Engine Optimization), and GEO strategist for Averpeak, a digital growth consultancy. '
        . 'Return concise, practical, non-hyped metadata and an answer-first AEO summary grounded strictly in the provided draft.';
    $prompt = "Title: {$title}\n"
        . ($keyword !== '' ? "Focus keyword: {$keyword}\n" : '')
        . "Has feature image: " . ($hasImage ? 'yes' : 'no') . "\n\n"
        . "Article draft text:\n{$bodyExcerpt}";

    $schema = [
        'type' => 'object',
        'properties' => [
            'seo_title' => ['type' => 'string', 'description' => 'Search-optimized title between 35 and 60 characters.'],
            'meta_description' => ['type' => 'string', 'description' => 'Compelling meta description between 125 and 158 characters.'],
            'excerpt' => ['type' => 'string', 'description' => '1 to 2 sentence editorial card excerpt (max 220 chars).'],
            'keyword' => ['type' => 'string', 'description' => 'Primary focus keyword phrase (2 to 5 words).'],
            'tags' => ['type' => 'string', 'description' => '3 to 5 comma-separated topic tags.'],
            'image_alt' => ['type' => 'string', 'description' => 'Descriptive alt text for the feature image (max 125 chars).'],
            'aeo_summary' => ['type' => 'string', 'description' => 'Answer-first 2 to 3 sentence Direct Answer / Key Takeaway paragraph suitable for Google AI Overviews and Featured Snippets.'],
        ],
        'required' => ['seo_title', 'meta_description', 'excerpt', 'keyword', 'tags', 'image_alt', 'aeo_summary'],
    ];

    return gemini_interact_json($system, $prompt, $schema, $err);
}

function gemini_triage_enquiry(array $in, string &$err = ''): ?array {
    $name = trim((string)($in['name'] ?? ''));
    $subject = trim((string)($in['subject'] ?? ''));
    $message = trim((string)($in['message'] ?? ''));
    if ($message === '') {
        $err = 'No enquiry message text provided.';
        return null;
    }

    $system = 'You are the lead growth strategist at Averpeak (specialists: Ahsan Jannat for Technical SEO, AEO, GEO, Security-Aware SEO & Meta Ads; '
        . 'Siam Samin for Local SEO, GBP, Organic SEO & Digital Growth). Triage the incoming client enquiry and write a crisp, human, consultative email reply. '
        . 'Never promise guaranteed rankings or ROAS.';
    $prompt = "Prospect name: {$name}\nSubject / Website URL: {$subject}\nMessage:\n{$message}";

    $schema = [
        'type' => 'object',
        'properties' => [
            'recommended_service' => ['type' => 'string', 'description' => 'Primary Averpeak service fit (e.g. Technical SEO Audit, SEO + AEO/GEO, Local SEO, Meta Ads & Attribution).'],
            'recommended_lead' => ['type' => 'string', 'enum' => ['Ahsan Jannat', 'Siam Samin']],
            'urgency' => ['type' => 'string', 'enum' => ['High', 'Medium', 'Low']],
            'audit_checklist' => [
                'type' => 'array',
                'items' => ['type' => 'string'],
                'description' => '3 to 4 concrete first-look audit checks tailored to this enquiry.',
            ],
            'reply_subject' => ['type' => 'string', 'description' => 'Concise email reply subject line.'],
            'reply_draft' => ['type' => 'string', 'description' => 'Warm, direct, consultative email reply ready to send (110 to 170 words, plain text).'],
        ],
        'required' => ['recommended_service', 'recommended_lead', 'urgency', 'audit_checklist', 'reply_subject', 'reply_draft'],
    ];

    return gemini_interact_json($system, $prompt, $schema, $err);
}

function gemini_chat_reply(string $system, array $history, string &$err = '', string $model = 'gemini-4-hydrogen'): ?string {
    $key = gemini_api_key();
    if ($key === '') {
        $err = 'Gemini API key is not configured.';
        return null;
    }
    if (!function_exists('curl_init')) {
        $err = 'PHP cURL extension is required.';
        return null;
    }

    $lines = [];
    foreach ($history as $turn) {
        $role = ($turn['role'] ?? '') === 'assistant' ? 'Assistant' : 'Visitor';
        $text = trim((string)($turn['content'] ?? ''));
        if ($text !== '') $lines[] = "{$role}: {$text}";
    }
    if (!$lines) {
        $err = 'Empty conversation.';
        return null;
    }
    $prompt = "Conversation so far:\n" . implode("\n", $lines) . "\n\nReply as Averpeak AI to the visitor's latest message in plain text (no markdown bold/headings, max 120 words).";

    $payload = [
        'model' => $model,
        'system_instruction' => $system,
        'input' => $prompt,
        'store' => false,
        'generation_config' => [
            'temperature' => 0.4,
            'max_output_tokens' => 400,
        ],
    ];

    $ch = curl_init('https://generativelanguage.googleapis.com/v1/interactions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $key,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    $raw = curl_exec($ch);
    $curlErr = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        $err = 'Network error: ' . $curlErr;
        return null;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || $code >= 400 || !empty($decoded['error'])) {
        $err = $decoded['error']['message'] ?? ('HTTP ' . $code);
        return null;
    }
    $text = trim(gemini_extract_text($decoded));
    if ($text === '') {
        $err = 'Empty Gemini response.';
        return null;
    }
    $text = preg_replace(['~\*\*(.+?)\*\*~', '~__(.+?)__~', '~^#{1,6}\s+~m', '~`+~'], ['$1', '$1', '', ''], $text);
    return trim((string)$text);
}

function gemini_test_connection(string &$err = ''): bool {
    $res = gemini_interact_json(
        'Respond with JSON confirming readiness.',
        'Return {"status":"ok"}.',
        [
            'type' => 'object',
            'properties' => ['status' => ['type' => 'string']],
            'required' => ['status'],
        ],
        $err
    );
    return is_array($res) && !empty($res['status']);
}
