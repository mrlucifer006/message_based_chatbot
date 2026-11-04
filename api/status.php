<?php
/**
 * WhatsApp Bot Dashboard - API /api/status replica
 * Returns real-time system status as JSON.
 */
require_once __DIR__ . '/config.php';

$state = get_app_state();

// Calculate uptime
$start_time = isset($state['start_time']) ? (int)$state['start_time'] : time();
$uptime_seconds = max(0, time() - $start_time);

$hours = floor($uptime_seconds / 3600);
$minutes = floor(($uptime_seconds % 3600) / 60);
$seconds = $uptime_seconds % 60;
$uptime_str = "{$hours}h {$minutes}m {$seconds}s";

$active_users = isset($state['active_users']) && is_array($state['active_users']) 
    ? array_values($state['active_users']) 
    : [];

$is_connected = !empty($state['is_connected']);

$response = [
    'is_connected' => $is_connected,
    'uptime' => $uptime_str,
    'uptime_seconds' => $uptime_seconds,
    'active_users' => $active_users,
    'active_users_count' => count($active_users),
    'has_qr' => !$is_connected,
    'pair_status' => $state['pair_status'] ?? null,
    'models' => [
        'text' => $state['models']['text'] ?? OLLAMA_TEXT_MODEL,
        'vision' => $state['models']['vision'] ?? OLLAMA_VISION_MODEL,
        'audio' => $state['models']['audio'] ?? OLLAMA_AUDIO_MODEL
    ]
];

send_json_response($response);
