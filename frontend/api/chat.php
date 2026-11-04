<?php
/**
 * WhatsApp Bot Dashboard - API /api/chat simulator
 * Simulates Ollama LLM + WhatsApp formatting logic for live demo interaction.
 */
require_once __DIR__ . '/config.php';

$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true) ?: $_POST;

$message = isset($data['message']) ? trim($data['message']) : '';
$sender = isset($data['sender']) ? trim($data['sender']) : '919876543210@s.whatsapp.net';
$cmd = strtolower($message);

$state = get_app_state();
if (!isset($state['active_users']) || !is_array($state['active_users'])) {
    $state['active_users'] = [];
}

// 1. Activation Command
if ($cmd === 'destruction') {
    if (!in_array($sender, $state['active_users'])) {
        $state['active_users'][] = $sender;
        save_app_state($state);
    }
    send_json_response([
        'reply' => 'Bot Activated. Stand by for relay.',
        'status' => 'activated',
        'active_users_count' => count($state['active_users'])
    ]);
}

// 2. Deactivation Command
if ($cmd === 'bellion') {
    $state['active_users'] = array_values(array_diff($state['active_users'], [$sender]));
    save_app_state($state);
    send_json_response([
        'reply' => 'Bot Deactivated. Relay stopped.',
        'status' => 'deactivated',
        'active_users_count' => count($state['active_users'])
    ]);
}

// 3. Inactive Check
if (!in_array($sender, $state['active_users'])) {
    send_json_response([
        'reply' => '*(Bot Inactive)* Send `destruction` to wake up the bot.',
        'status' => 'inactive'
    ]);
}

// 4. Simulated AI Generation formatted for WhatsApp
function format_whatsapp_reply($text) {
    // Bold **text** -> *text*
    $text = preg_replace('/\*\*(.*?)\*\*/', '*$1*', $text);
    // Headers ### Header -> *Header*
    $text = preg_replace('/^#+\s+(.*?)$/m', '*$1*', $text);
    return trim($text);
}

$simulated_replies = [
    "Hello! I am your local AI assistant running via Ollama (*gemma4*). How can I assist you today?",
    "Analyzing your request...\n\n*Key Insights:*\n- Processing complete via local neural weights\n- Zero cloud dependencies\n- Full air-gapped data privacy maintained.",
    "WhatsApp Multi-Device session is active through *neonize* Go bindings. All message streams are synced securely.",
    "Received your prompt! Everything is running smoothly on local hardware."
];

$selected_reply = $simulated_replies[array_rand($simulated_replies)];
$response_text = format_whatsapp_reply($selected_reply);

send_json_response([
    'reply' => $response_text,
    'status' => 'active',
    'model' => $state['models']['text'] ?? 'gemma4'
]);
