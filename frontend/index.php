<?php
/**
 * WhatsApp Bot Dashboard - PHP Entry Point
 * Renders the developer dashboard with server-side state hydration.
 */
require_once __DIR__ . '/api/config.php';

$initial_state = get_app_state();
$start_time = isset($initial_state['start_time']) ? (int)$initial_state['start_time'] : time();
$uptime_seconds = max(0, time() - $start_time);
$hours = floor($uptime_seconds / 3600);
$minutes = floor(($uptime_seconds % 3600) / 60);
$seconds = $uptime_seconds % 60;
$initial_uptime = "{$hours}h {$minutes}m {$seconds}s";

$is_connected = !empty($initial_state['is_connected']);
$active_users = $initial_state['active_users'] ?? [];
$models = $initial_state['models'] ?? [
    'text' => OLLAMA_TEXT_MODEL,
    'vision' => OLLAMA_VISION_MODEL,
    'audio' => OLLAMA_AUDIO_MODEL
];
?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Bot — Developer Dashboard (PHP Edition)</title>
    <meta name="description" content="Developer dashboard replica for the WhatsApp Llama3 Chatbot. Monitor active users, system status, and manage neonize sessions.">
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <!-- Tailwind CDN -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#0df20d",
                        "background-light": "#f5f8f5",
                        "background-dark": "#050a05",
                        "card-dark": "#0a140a",
                        "danger": "#ff003c"
                    },
                    fontFamily: {
                        "display": ["Space Grotesk", "sans-serif"]
                    },
                    borderRadius: {
                        "DEFAULT": "0.125rem",
                        "lg": "0.25rem",
                        "xl": "0.5rem",
                        "full": "0.75rem"
                    },
                },
            },
        }
    </script>

    <!-- Custom Replica Stylesheet -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-background-dark font-display text-slate-100 min-h-screen cyber-grid scanlines flex flex-col justify-between">

    <!-- ─── Interactive Demo / Environment Top Bar ─── -->
    <div class="demo-banner py-2 px-4 text-xs font-mono border-b border-primary/20 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-primary/20 text-primary border border-primary/40" id="backend-mode-badge">
                PHP RUNTIME ACTIVE
            </span>
            <span class="text-slate-400 hidden sm:inline">WhatsApp Llama3 Chatbot Frontend Replica (PHP)</span>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <button onclick="toggleMockConnection()" class="px-2.5 py-1 rounded bg-card-dark border border-primary/40 text-primary hover:bg-primary/20 transition text-[11px] font-semibold flex items-center gap-1 cursor-pointer" title="Toggle between Connected and Disconnected states">
                <span class="material-symbols-outlined text-sm">swap_horiz</span>
                <span>Toggle Status</span>
            </button>
            <button onclick="addDemoUser()" class="px-2.5 py-1 rounded bg-card-dark border border-primary/40 text-primary hover:bg-primary/20 transition text-[11px] font-semibold flex items-center gap-1 cursor-pointer" title="Add a simulated active WhatsApp session">
                <span class="material-symbols-outlined text-sm">person_add</span>
                <span class="hidden md:inline">Add Session</span>
            </button>
            <button onclick="openChatModal()" class="px-2.5 py-1 rounded bg-primary text-black hover:bg-primary/90 font-bold transition text-[11px] flex items-center gap-1 cursor-pointer shadow-sm" title="Test bot activation & prompt simulator">
                <span class="material-symbols-outlined text-sm">forum</span>
                <span>WhatsApp Simulator</span>
            </button>
            <button onclick="openSettingsModal()" class="px-2 py-1 rounded bg-card-dark border border-slate-700 text-slate-300 hover:text-primary hover:border-primary/40 transition text-[11px] cursor-pointer" title="Configure Live Backend URL">
                <span class="material-symbols-outlined text-sm">settings</span>
            </button>
        </div>
    </div>

    <!-- ─── Main Content Container ─── -->
    <div class="max-w-[1240px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1">

        <!-- Header -->
        <header class="flex items-center justify-between border-b border-primary/20 pb-6 mb-8">
            <div class="flex items-center gap-3">
                <div class="bg-primary/10 p-2.5 rounded-lg neon-border">
                    <span class="material-symbols-outlined text-primary text-3xl">bolt</span>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-primary">WhatsApp Bot Dashboard</h1>
                    <p class="text-xs font-mono text-primary/60 tracking-widest uppercase">PHP Engine · Developer Control</p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-primary/60 text-[10px] font-mono tracking-wider">
                <span class="material-symbols-outlined text-sm animate-spin">sync</span>
                <span class="animate-pulse">AUTO-REFRESH (5s)</span>
            </div>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            <!-- ─── Sidebar ─── -->
            <div class="lg:col-span-4 space-y-6">

                <!-- Connection Status -->
                <section id="status-card" class="bg-card-dark neon-border p-6 rounded-lg relative overflow-hidden shadow-lg">
                    <div class="absolute top-0 right-0 p-2 opacity-10">
                        <span id="status-bg-icon" class="material-symbols-outlined text-6xl"><?= $is_connected ? 'sensors' : 'sensors_off' ?></span>
                    </div>
                    <h2 class="text-xs font-bold text-primary/70 mb-4 uppercase tracking-widest font-mono">Connection Status</h2>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 text-sm">Status</span>
                            <div class="flex items-center gap-2">
                                <span id="status-dot" class="h-2.5 w-2.5 rounded-full <?= $is_connected ? 'bg-primary' : 'bg-danger' ?> animate-pulse"></span>
                                <span id="status-label" class="<?= $is_connected ? 'text-primary' : 'text-danger' ?> font-bold uppercase text-sm tracking-wider">
                                    <?= $is_connected ? 'Connected' : 'Disconnected' ?>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 text-sm">Uptime</span>
                            <span id="stat-uptime" class="text-slate-100 font-mono text-sm"><?= htmlspecialchars($initial_uptime) ?></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 text-sm">Active Users</span>
                            <span id="stat-users-count" class="text-slate-100 font-mono text-sm"><?= count($active_users) ?></span>
                        </div>
                    </div>
                    <div class="mt-6 pt-5 border-t border-primary/15">
                        <p class="text-[11px] font-bold text-primary/70 mb-3 uppercase tracking-wider font-mono">Active Inference Models</p>
                        <div id="model-tags" class="flex flex-wrap gap-2">
                            <span class="px-2.5 py-1 rounded bg-primary/10 border border-primary/40 text-primary text-[10px] font-bold font-mono tracking-wider shadow-sm">
                                <?= strtoupper(htmlspecialchars($models['text'])) ?> (TEXT)
                            </span>
                            <span class="px-2.5 py-1 rounded bg-primary/10 border border-primary/40 text-primary text-[10px] font-bold font-mono tracking-wider shadow-sm">
                                <?= strtoupper(htmlspecialchars($models['vision'])) ?> (VISION)
                            </span>
                            <span class="px-2.5 py-1 rounded bg-primary/5 border border-primary/20 text-primary/60 text-[10px] font-bold font-mono tracking-wider">
                                <?= strtoupper(htmlspecialchars($models['audio'])) ?> (AUDIO)
                            </span>
                        </div>
                    </div>
                </section>

                <!-- Active Users / Sessions -->
                <section class="bg-card-dark neon-border p-6 rounded-lg shadow-lg">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xs font-bold text-primary/70 uppercase tracking-widest font-mono">Active Sessions</h2>
                        <span class="text-[10px] font-mono text-primary/40">OPT-IN RELAY</span>
                    </div>
                    <div id="users-content">
                        <?php if (empty($active_users)): ?>
                            <div class="flex flex-col items-center justify-center py-10 border border-dashed border-primary/20 rounded-lg">
                                <span class="material-symbols-outlined text-primary/20 text-4xl mb-2">person_off</span>
                                <p class="text-slate-500 text-xs italic">No active users found</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                                <?php foreach ($active_users as $user): ?>
                                    <div class="flex items-center justify-between px-4 py-3 rounded border border-primary/20 bg-primary/5 hover:border-primary/40 transition-colors group">
                                        <div class="flex items-center gap-3">
                                            <span class="material-symbols-outlined text-primary text-lg">person</span>
                                            <span class="font-mono text-xs text-slate-200 tracking-wide"><?= htmlspecialchars($user) ?></span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full bg-primary animate-pulse"></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Danger Zone -->
                <section class="border border-danger/40 bg-danger/5 p-6 rounded-lg shadow-lg">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="material-symbols-outlined text-danger text-xl">warning</span>
                        <h2 class="text-xs font-bold text-danger uppercase tracking-widest font-mono">Danger Zone</h2>
                    </div>
                    <p class="text-xs text-slate-400 mb-4 leading-relaxed">
                        Deleting the session database will force-logout all devices and erase cached credentials.
                        This action <strong class="text-danger">cannot be undone</strong>.
                    </p>
                    <button id="btn-delete-db" onclick="openDeleteModal()"
                        class="w-full py-2.5 rounded border border-danger text-danger hover:bg-danger hover:text-white transition-all text-xs font-bold uppercase tracking-wider cursor-pointer shadow-sm">
                        Delete Session Database
                    </button>
                </section>
            </div>

            <!-- ─── Main Content: QR Code / Connected View ─── -->
            <div class="lg:col-span-8 space-y-6">
                <section id="qr-card" class="bg-card-dark neon-border p-8 rounded-lg flex flex-col items-center h-full min-h-[520px] justify-center text-center shadow-lg relative">
                    <div id="qr-content" class="w-full max-w-lg">
                        <div class="mb-8">
                            <h2 class="text-2xl font-bold text-primary mb-2">WhatsApp Login</h2>
                            <p class="text-slate-400 max-w-md mx-auto text-sm">Loading bot session...</p>
                        </div>
                        <div class="py-12">
                            <span class="material-symbols-outlined text-primary/25 text-6xl animate-pulse">qr_code_2</span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <!-- ─── Footer ─── -->
    <footer class="mt-8 py-6 border-t border-primary/10 max-w-[1240px] w-full mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-3 text-[10px] text-primary/50 font-mono tracking-widest uppercase">
        <div id="runtime-badge">STACK: PHP 8.x · APACHE/NGINX · NEONIZE REPLICA</div>
        <div id="footer-stats" class="flex gap-4">
            <span id="footer-uptime">UPTIME: <?= htmlspecialchars($initial_uptime) ?></span>
            <span id="footer-users">USERS: <?= count($active_users) ?></span>
        </div>
        <div>WHATSAPP BOT SYSTEMS</div>
    </footer>

    <!-- ─── Delete Confirmation Modal ─── -->
    <div class="modal-overlay" id="delete-modal">
        <div class="modal-content bg-card-dark neon-border rounded-lg p-8 w-[90%] max-w-md shadow-2xl">
            <div class="flex items-center gap-2 mb-2">
                <span class="material-symbols-outlined text-danger text-2xl">delete_forever</span>
                <h3 class="text-lg font-bold text-danger">Confirm Database Deletion</h3>
            </div>
            <p class="text-xs text-slate-400 mb-6 leading-relaxed">
                This will permanently delete the WhatsApp session credentials. You will need to scan a new QR code to reconnect. Enter the admin password to confirm.
            </p>
            <input type="password" id="delete-password" placeholder="Enter admin password" autocomplete="off"
                class="w-full px-4 py-3 bg-background-dark border border-primary/30 rounded text-slate-100 font-mono text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/50 mb-6 placeholder:text-slate-600">
            <div class="flex gap-3 justify-end">
                <button onclick="closeDeleteModal()"
                    class="px-5 py-2 rounded border border-primary/30 text-primary/70 hover:text-primary hover:border-primary transition-colors text-xs font-bold uppercase cursor-pointer">
                    Cancel
                </button>
                <button id="btn-confirm-delete" onclick="confirmDelete()"
                    class="px-5 py-2 rounded bg-danger text-white hover:opacity-90 transition-opacity text-xs font-bold uppercase cursor-pointer shadow-lg">
                    Delete Database
                </button>
            </div>
        </div>
    </div>

    <!-- ─── Settings Modal (Backend & API Config) ─── -->
    <div class="modal-overlay" id="settings-modal">
        <div class="modal-content bg-card-dark neon-border rounded-lg p-8 w-[90%] max-w-lg shadow-2xl">
            <div class="flex items-center gap-2 mb-2">
                <span class="material-symbols-outlined text-primary text-2xl">tune</span>
                <h3 class="text-lg font-bold text-primary">Dashboard & API Settings</h3>
            </div>
            <p class="text-xs text-slate-400 mb-6 leading-relaxed">
                Configure your API endpoint to link this replica to your live Flask instance, a PHP server, or run in standalone demo mode.
            </p>
            <div class="space-y-4 mb-6">
                <div>
                    <label class="block text-xs font-mono text-primary/80 mb-1.5 uppercase">API Base URL</label>
                    <input type="text" id="custom-api-input" placeholder="Leave blank for auto-detect or enter e.g. http://localhost:5000"
                        class="w-full px-3.5 py-2.5 bg-background-dark border border-primary/30 rounded text-slate-100 font-mono text-xs focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/50">
                </div>
                <div>
                    <label class="block text-xs font-mono text-primary/80 mb-1.5 uppercase">Admin Password</label>
                    <input type="text" id="custom-admin-password" placeholder="Default: change-me"
                        class="w-full px-3.5 py-2.5 bg-background-dark border border-primary/30 rounded text-slate-100 font-mono text-xs focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/50">
                </div>
            </div>
            <div class="flex gap-3 justify-end">
                <button onclick="closeSettingsModal()"
                    class="px-5 py-2 rounded border border-primary/30 text-primary/70 hover:text-primary hover:border-primary transition-colors text-xs font-bold uppercase cursor-pointer">
                    Cancel
                </button>
                <button onclick="saveSettings()"
                    class="px-5 py-2 rounded bg-primary text-black hover:opacity-90 transition-opacity text-xs font-bold uppercase cursor-pointer shadow-lg">
                    Save Changes
                </button>
            </div>
        </div>
    </div>

    <!-- ─── Interactive WhatsApp Simulator Modal ─── -->
    <div class="modal-overlay" id="chat-modal">
        <div class="modal-content bg-[#111b21] border border-primary/30 rounded-xl w-[95%] max-w-lg shadow-2xl flex flex-col h-[600px] overflow-hidden">
            <div class="bg-[#202c33] px-4 py-3 flex items-center justify-between border-b border-[#2a3942]">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-primary/20 border border-primary/40 flex items-center justify-center text-primary font-bold">
                        <span class="material-symbols-outlined text-xl">smart_toy</span>
                    </div>
                    <div>
                        <div class="text-sm font-semibold text-slate-100">WhatsApp Llama3 Bot</div>
                        <div class="text-[11px] text-primary flex items-center gap-1 font-mono">
                            <span class="w-1.5 h-1.5 rounded-full bg-primary animate-pulse"></span>
                            <span>PHP Relay Simulated</span>
                        </div>
                    </div>
                </div>
                <button onclick="closeChatModal()" class="text-slate-400 hover:text-white p-1 rounded transition cursor-pointer">
                    <span class="material-symbols-outlined text-xl">close</span>
                </button>
            </div>

            <div id="chat-messages" class="chat-window flex-1 p-4 overflow-y-auto space-y-3">
                <div class="text-center my-2">
                    <span class="bg-[#182229] text-slate-400 text-[10px] px-3 py-1 rounded-full uppercase tracking-wider font-mono border border-slate-700/50">
                        Chat Simulator · Opt-in Required
                    </span>
                </div>
                <div class="flex justify-start mb-3">
                    <div class="bubble-bot max-w-[85%] rounded-lg px-3.5 py-2 text-xs shadow-md">
                        <div class="leading-relaxed">
                            Welcome! Send <code class="text-primary font-mono font-bold">destruction</code> to activate the bot relay, or <code class="text-danger font-mono font-bold">bellion</code> to stop it.
                        </div>
                        <div class="text-[9px] text-right mt-1 opacity-60 font-mono">12:00 PM</div>
                    </div>
                </div>
            </div>

            <div class="bg-[#1f2c34] px-4 py-2 border-t border-[#2a3942] flex gap-2 overflow-x-auto text-[11px] whitespace-nowrap">
                <button onclick="sendPreset('destruction')" class="px-2.5 py-1 rounded-full bg-primary/20 text-primary border border-primary/40 hover:bg-primary/30 transition font-mono">
                    destruction (activate)
                </button>
                <button onclick="sendPreset('bellion')" class="px-2.5 py-1 rounded-full bg-danger/20 text-danger border border-danger/40 hover:bg-danger/30 transition font-mono">
                    bellion (stop)
                </button>
                <button onclick="sendPreset('Explain quantum computing in 2 lines')" class="px-2.5 py-1 rounded-full bg-[#2a3942] text-slate-200 hover:bg-[#374955] transition">
                    "Explain quantum computing"
                </button>
            </div>

            <div class="bg-[#202c33] px-3 py-2.5 flex items-center gap-2 border-t border-[#2a3942]">
                <input type="text" id="chat-input" placeholder="Type a message or command..." autocomplete="off"
                    class="flex-1 bg-[#2a3942] text-slate-100 placeholder:text-slate-400 text-xs px-4 py-2.5 rounded-lg focus:outline-none focus:ring-1 focus:ring-primary/50 border border-transparent">
                <button onclick="handleSendMessage()" class="bg-primary text-black p-2.5 rounded-lg hover:opacity-90 transition cursor-pointer flex items-center justify-center">
                    <span class="material-symbols-outlined text-base font-bold">send</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ─── Toast Container ─── -->
    <div id="toast-container" class="toast-container"></div>

    <!-- ─── Application JavaScript ─── -->
    <script src="js/app.js"></script>
</body>
</html>
