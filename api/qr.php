<?php
/**
 * WhatsApp Bot Dashboard - API /api/qr replica
 * Returns base64-encoded QR code PNG image or null if connected.
 */
require_once __DIR__ . '/config.php';

$state = get_app_state();

// If WhatsApp is already connected, no QR code is needed
if (!empty($state['is_connected'])) {
    send_json_response([
        'qr' => null,
        'message' => 'Bot session is active. No QR code needed.'
    ]);
}

// Check for authentic project QR code image
$qr_image_path = dirname(__DIR__) . '/assets/qr-code.png';

if (file_exists($qr_image_path)) {
    $raw_bytes = file_get_contents($qr_image_path);
    $b64_image = base64_encode($raw_bytes);
    
    send_json_response([
        'qr' => 'data:image/png;base64,' . $b64_image,
        'codes_count' => 1
    ]);
} else {
    // Fallback: Inline minimal SVG QR code representation if PNG is missing
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="200" height="200">'
         . '<rect width="200" height="200" fill="#ffffff"/>'
         . '<rect x="20" y="20" width="50" height="50" fill="#000000"/>'
         . '<rect x="30" y="30" width="30" height="30" fill="#ffffff"/>'
         . '<rect x="40" y="40" width="10" height="10" fill="#000000"/>'
         . '<rect x="130" y="20" width="50" height="50" fill="#000000"/>'
         . '<rect x="140" y="30" width="30" height="30" fill="#ffffff"/>'
         . '<rect x="150" y="40" width="10" height="10" fill="#000000"/>'
         . '<rect x="20" y="130" width="50" height="50" fill="#000000"/>'
         . '<rect x="30" y="140" width="30" height="30" fill="#ffffff"/>'
         . '<rect x="40" y="150" width="10" height="10" fill="#000000"/>'
         . '<rect x="90" y="90" width="20" height="20" fill="#000000"/>'
         . '<rect x="120" y="120" width="30" height="30" fill="#000000"/>'
         . '</svg>';
    $b64_svg = base64_encode($svg);

    send_json_response([
        'qr' => 'data:image/svg+xml;base64,' . $b64_svg,
        'codes_count' => 1
    ]);
}
