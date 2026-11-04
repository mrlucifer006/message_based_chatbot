<?php
/**
 * WhatsApp Bot Dashboard - PHP Backend Configuration
 * Replicates the Python Flask backend logic for PHP server environments.
 */

// Enable error reporting in development; disable in production if preferred
error_reporting(E_ALL);
ini_set('display_errors', '0');

// Cross-Origin Resource Sharing (CORS) headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Configuration Constants
define('ADMIN_PASSWORD', getenv('ADMIN_PASSWORD') ?: 'change-me');
define('OLLAMA_TEXT_MODEL', getenv('OLLAMA_TEXT_MODEL') ?: 'gemma4');
define('OLLAMA_VISION_MODEL', getenv('OLLAMA_VISION_MODEL') ?: 'llava');
define('OLLAMA_AUDIO_MODEL', getenv('OLLAMA_AUDIO_MODEL') ?: 'qwen2-audio');

define('STATE_FILE_PATH', __DIR__ . '/data/state.json');

/**
 * Reads application state from JSON file.
 * Initializes default state if file does not exist.
 */
function get_app_state() {
    if (!file_exists(STATE_FILE_PATH)) {
        $default_state = [
            'is_connected' => false,
            'start_time' => time(),
            'active_users' => ['919876543210@s.whatsapp.net'],
            'pair_status' => null,
            'models' => [
                'text' => OLLAMA_TEXT_MODEL,
                'vision' => OLLAMA_VISION_MODEL,
                'audio' => OLLAMA_AUDIO_MODEL
            ]
        ];
        save_app_state($default_state);
        return $default_state;
    }

    $json_content = file_get_contents(STATE_FILE_PATH);
    $data = json_decode($json_content, true);

    if (!is_array($data)) {
        $data = [
            'is_connected' => false,
            'start_time' => time(),
            'active_users' => [],
            'pair_status' => null,
            'models' => [
                'text' => OLLAMA_TEXT_MODEL,
                'vision' => OLLAMA_VISION_MODEL,
                'audio' => OLLAMA_AUDIO_MODEL
            ]
        ];
    }

    return $data;
}

/**
 * Saves application state to JSON file.
 */
function save_app_state($state) {
    $dir = dirname(STATE_FILE_PATH);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return file_put_contents(STATE_FILE_PATH, json_encode($state, JSON_PRETTY_PRINT));
}

/**
 * Sends a structured JSON HTTP response.
 */
function send_json_response($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit();
}
