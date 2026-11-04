<?php
/**
 * WhatsApp Bot Dashboard - API /api/delete-db replica
 * Password-protected endpoint to simulate wiping session database and restarting client.
 */
require_once __DIR__ . '/config.php';

// Accept JSON payload or standard POST
$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true) ?: $_POST;

$password = isset($data['password']) ? trim($data['password']) : '';

if (empty($password) || $password !== ADMIN_PASSWORD) {
    send_json_response([
        'success' => false,
        'error' => 'Invalid admin password.'
    ], 403);
}

// Reset application state
$state = get_app_state();
$state['is_connected'] = false;
$state['active_users'] = [];
$state['pair_status'] = 'Reset after database wipe';
$state['start_time'] = time();

save_app_state($state);

send_json_response([
    'success' => true,
    'message' => 'Database deleted. Reconnecting... Scan the new QR code.'
]);
