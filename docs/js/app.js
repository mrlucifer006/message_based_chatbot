/**
 * WhatsApp Bot Dashboard - Frontend Replica Application Logic
 * Supports:
 *  1. Live Backend Mode (Flask / Gunicorn at http://localhost:5000 or custom)
 *  2. PHP Backend Mode (Apache / Nginx via api/*.php)
 *  3. Static / GitHub Pages Mode (Seamless interactive mock simulation with live ticker)
 */

// ─── Configuration & State ───────────────────────────────────────────────────

const AUTHENTIC_QR_BASE64 = "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAArIAAAKyAQAAAAABAgAtAAAD30lEQVR42u3dMZKcMBCF4ddmqhwyN/BR4GYu32w4yt4Awq1iqh1ICDVgO9rA4lfEzjBfoGC7GkkPc33FmL7pawYuLi4uLi4uLi4uLi4uLu5/61ocD0ma7Km3WbrIY9nuyF9Vn+QxMr+4uLi4Lbpyd3eXBi9jVrddxHG8Rxr2m4PzYn5xcXFxm3WX0CCYmf3wVXJ/qU/V4CWdOo6qPXkwv7i4uLjNuo9/3mEafLH8Rz93Lmlw6W3MLy4uLi71InccklxS7++HXNMovR+5cOSvmF9cXFzcu9WL/uLff7fWjYYkdS5pGhfrXKbhJV0WDuYXFxcXt1F32rc4PbfV7TmtTYxa7Htay/6wh2T2s14Kf1e7o5hfXFxc3Lb7i788WcrPoyxfSHJNJtWfML+4uLi4us9+2qplKFtk8/4o7c+s1u0na9WDHH7FflpcXFzcVutFqA79fsiiviGdrVgPhSOfv3ilesH5C1xcXNz260WpDnPoL0KZ0FYd+lMFob/AxcXF1R3yQEZVD50+t5Xrzl3Svt49H2rNa78nL3yPzC8uLi5u88+jzo+h1nARHlXlMtGf4kToL3BxcXFbXu+uuomS/lHFgEgK/cVx/aJKlKJe4OLi4t4gbzAUjrAkEdqHQyk5LY5TL3BxcXHbdEMT4f5plkpAnS6YDu7VASJmP7f17smee5VhfnFxcXHbXb+otjzFbbRhtUIh6jz9qt5DRX+Bi4uLqxvkmT+2tQl3L93EISHk/Aal7+7uv/YehPnFxcXFVdt5g3OO+FieOfQjZ30Mr+WZ08u3T7xEnZcowhJmy/zi4uLitlsvyj98i5FQKcY8FY4SJmh7dO1k/XwZZsv84uLi4rbu5hBa7YvaZZk7Z9geXtX6Niur5MwvLi4urm5w/qJ+Sfch/WMNm2avP+G8Hi4uLu5N8mm708G99dB6hEN5fn2Cj3qBi4uL2/p5vTp7NmyRjVGEoZT0h2aEeoGLi4t7i/6iRAgeIsr/mB+lvb9w8kBwcXFxb5U3ePWsyUNbMVykiISvqBe4uLi4anY/bTW6Nb90VduhvHQiY5Q6T5tvtwN7y7PeRuvMLy4uLu498gZD0uw52Pz6bXrnFBH6C1xcXFw1nAdi1QuPpBIMYocswepRVT6REVJEmF9cXFzce7mTWTqmN/jHXkre6fJHeJVSKBzMLy4uLq6azo+6GjlRqqR/bBfjYvlC6lzSNPYz84uLi4t7j7zBsD82rW7XX4V0wVxKBl+eW0qhkR+Fi4uLqxvlgeh07OL8Wj2/PNbN+W5cXFzcdl3zL2En5hcXFxcXFxcXFxcXFxcXF3cbvwEb8u4sQyCGLQAAAABJRU5ErkJggg==";

const AppState = {
    // Current runtime config
    apiBase: localStorage.getItem('chatbot_api_base') || '', // empty = auto-detect
    adminPassword: localStorage.getItem('chatbot_admin_password') || 'change-me',
    activeBackend: 'detecting', // 'flask' | 'php' | 'mock'
    
    // System metrics
    isConnected: false,
    startTime: Date.now() - (3 * 3600 + 42 * 60 + 15) * 1000, // Default 3h 42m simulated
    activeUsers: ['919876543210@s.whatsapp.net'],
    qrCode: AUTHENTIC_QR_BASE64,
    pairStatus: null,
    models: {
        text: 'gemma4',
        vision: 'llava',
        audio: 'qwen2-audio'
    },
    
    lastConnectedState: null,
    pollTimer: null,
    uptimeTicker: null
};

// ─── DOM References ──────────────────────────────────────────────────────────

const DOM = {
    statusDot: document.getElementById('status-dot'),
    statusLabel: document.getElementById('status-label'),
    statusBgIcon: document.getElementById('status-bg-icon'),
    statUptime: document.getElementById('stat-uptime'),
    statUsersCount: document.getElementById('stat-users-count'),
    modelTags: document.getElementById('model-tags'),
    usersContent: document.getElementById('users-content'),
    qrContent: document.getElementById('qr-content'),
    footerUptime: document.getElementById('footer-uptime'),
    footerUsers: document.getElementById('footer-users'),
    runtimeBadge: document.getElementById('runtime-badge'),
    backendModeBadge: document.getElementById('backend-mode-badge'),
    
    // Modals
    deleteModal: document.getElementById('delete-modal'),
    deletePasswordInput: document.getElementById('delete-password'),
    btnConfirmDelete: document.getElementById('btn-confirm-delete'),
    
    settingsModal: document.getElementById('settings-modal'),
    customApiInput: document.getElementById('custom-api-input'),
    customAdminPassInput: document.getElementById('custom-admin-password'),
    
    chatModal: document.getElementById('chat-modal'),
    chatMessages: document.getElementById('chat-messages'),
    chatInput: document.getElementById('chat-input')
};

// ─── API Layer ───────────────────────────────────────────────────────────────

/**
 * Resolves API URL based on active mode
 */
function resolveUrl(endpoint) {
    if (AppState.apiBase) {
        return `${AppState.apiBase.replace(/\/+$/, '')}${endpoint}`;
    }
    return endpoint;
}

/**
 * Auto-detects whether a live Flask or PHP backend is reachable.
 * Falls back to Mock mode for static hosting (e.g., GitHub Pages).
 */
async function detectBackend() {
    if (AppState.apiBase) {
        AppState.activeBackend = 'custom';
        updateBackendBadge('CUSTOM API');
        return;
    }

    // Try relative Flask endpoint first
    try {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 1200);
        const res = await fetch('/api/status', { signal: controller.signal });
        clearTimeout(timeout);
        if (res.ok) {
            AppState.activeBackend = 'flask';
            updateBackendBadge('FLASK BACKEND');
            return;
        }
    } catch (_) {}

    // Try PHP endpoint
    try {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 1200);
        const res = await fetch('api/status.php', { signal: controller.signal });
        clearTimeout(timeout);
        if (res.ok) {
            AppState.activeBackend = 'php';
            updateBackendBadge('PHP BACKEND');
            return;
        }
    } catch (_) {}

    // Fallback: GitHub Pages / Static Client Simulation Mode
    AppState.activeBackend = 'mock';
    updateBackendBadge('STATIC / GITHUB PAGES (DEMO)');
}

function updateBackendBadge(text) {
    if (DOM.backendModeBadge) {
        DOM.backendModeBadge.textContent = text;
    }
}

/**
 * Fetch Status from live server or mock state
 */
async function fetchStatus() {
    if (AppState.activeBackend === 'mock') {
        const seconds = Math.floor((Date.now() - AppState.startTime) / 1000);
        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = seconds % 60;
        const mockData = {
            is_connected: AppState.isConnected,
            uptime: `${h}h ${m}m ${s}s`,
            uptime_seconds: seconds,
            active_users: AppState.activeUsers,
            active_users_count: AppState.activeUsers.length,
            has_qr: !AppState.isConnected,
            pair_status: AppState.pairStatus,
            models: AppState.models
        };
        updateStatusUI(mockData);
        updateUsersUI(mockData);
        return mockData;
    }

    try {
        const endpoint = AppState.activeBackend === 'php' ? 'api/status.php' : '/api/status';
        const res = await fetch(resolveUrl(endpoint));
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        
        AppState.isConnected = data.is_connected;
        AppState.activeUsers = data.active_users || [];
        if (data.models) AppState.models = data.models;

        updateStatusUI(data);
        updateUsersUI(data);
        return data;
    } catch (e) {
        console.warn('Backend fetch failed, falling back to mock mode:', e.message);
        AppState.activeBackend = 'mock';
        updateBackendBadge('MOCK FALLBACK');
        return fetchStatus();
    }
}

/**
 * Fetch QR code data
 */
async function fetchQR() {
    if (AppState.activeBackend === 'mock') {
        const mockQR = {
            qr: AppState.isConnected ? null : AppState.qrCode,
            codes_count: AppState.isConnected ? 0 : 1
        };
        updateQRUI(mockQR, AppState.isConnected);
        return;
    }

    try {
        const endpoint = AppState.activeBackend === 'php' ? 'api/qr.php' : '/api/qr';
        const res = await fetch(resolveUrl(endpoint));
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        updateQRUI(data, AppState.isConnected);
    } catch (e) {
        console.warn('QR fetch failed, using fallback QR:', e.message);
        updateQRUI({ qr: AppState.isConnected ? null : AUTHENTIC_QR_BASE64 }, AppState.isConnected);
    }
}

// ─── UI Renderers ────────────────────────────────────────────────────────────

function updateStatusUI(data) {
    if (data.is_connected) {
        DOM.statusDot.className = 'h-2.5 w-2.5 rounded-full bg-primary animate-pulse';
        DOM.statusLabel.className = 'text-primary font-bold uppercase text-sm tracking-wider';
        DOM.statusLabel.textContent = 'Connected';
        DOM.statusBgIcon.textContent = 'sensors';
    } else {
        DOM.statusDot.className = 'h-2.5 w-2.5 rounded-full bg-danger animate-pulse';
        DOM.statusLabel.className = 'text-danger font-bold uppercase text-sm tracking-wider';
        DOM.statusLabel.textContent = 'Disconnected';
        DOM.statusBgIcon.textContent = 'sensors_off';
    }

    DOM.statUptime.textContent = data.uptime;
    DOM.statUsersCount.textContent = data.active_users_count;
    DOM.footerUptime.textContent = 'UPTIME: ' + data.uptime;
    DOM.footerUsers.textContent = 'USERS: ' + data.active_users_count;

    // Model tags
    if (data.models) {
        DOM.modelTags.innerHTML = `
            <span class="px-2.5 py-1 rounded bg-primary/10 border border-primary/40 text-primary text-[10px] font-bold font-mono tracking-wider shadow-sm">
                ${data.models.text.toUpperCase()} (TEXT)
            </span>
            <span class="px-2.5 py-1 rounded bg-primary/10 border border-primary/40 text-primary text-[10px] font-bold font-mono tracking-wider shadow-sm">
                ${data.models.vision.toUpperCase()} (VISION)
            </span>
            <span class="px-2.5 py-1 rounded bg-primary/5 border border-primary/20 text-primary/60 text-[10px] font-bold font-mono tracking-wider">
                ${data.models.audio.toUpperCase()} (AUDIO)
            </span>
        `;
    }
}

function updateQRUI(data, isConnected) {
    if (isConnected) {
        if (AppState.lastConnectedState === true) return;
        AppState.lastConnectedState = true;
        DOM.qrContent.innerHTML = `
            <div class="mb-6 flex justify-center">
                <div class="relative">
                    <span class="material-symbols-outlined text-primary text-7xl animate-pulse">check_circle</span>
                    <div class="absolute inset-0 bg-primary/20 blur-xl rounded-full"></div>
                </div>
            </div>
            <h2 class="text-3xl font-bold text-primary mb-2 tracking-tight">WhatsApp Connected</h2>
            <p class="text-slate-400 max-w-md mx-auto mb-8 text-sm leading-relaxed">
                Neonize multi-device session is actively paired and streaming. The Ollama message relay is online.
            </p>
            <div class="px-6 py-3 rounded-full bg-primary/10 border border-primary/40 inline-flex items-center gap-3 shadow-lg">
                <span class="h-2.5 w-2.5 rounded-full bg-primary animate-ping"></span>
                <span class="text-primary font-bold text-xs uppercase tracking-widest font-mono">Session Active · Ready</span>
            </div>
        `;
        return;
    }

    AppState.lastConnectedState = false;

    if (data.qr) {
        DOM.qrContent.innerHTML = `
            <div class="mb-6">
                <h2 class="text-3xl font-bold text-primary mb-2 tracking-tight">WhatsApp Login</h2>
                <p class="text-slate-400 max-w-md mx-auto text-sm">
                    Scan the QR code below with your WhatsApp mobile app to authorize the neonize multi-device bot session.
                </p>
            </div>
            <div class="relative group inline-block mx-auto mb-4">
                <div class="absolute -inset-2 bg-primary/20 rounded-2xl blur-lg opacity-40 group-hover:opacity-75 transition duration-500"></div>
                <div class="relative p-4 bg-white rounded-xl shadow-2xl flex items-center justify-center aspect-square border-2 border-primary/30">
                    <img src="${data.qr}" alt="WhatsApp Login QR Code" class="w-64 h-64 object-contain max-w-[100%] max-h-[100%]" style="image-rendering: pixelated;">
                </div>
            </div>
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6 w-full max-w-2xl">
                <div class="flex flex-col items-center gap-2 p-3 rounded-lg bg-card-dark/60 border border-primary/10">
                    <div class="w-8 h-8 rounded-full bg-primary/15 flex items-center justify-center text-primary font-bold border border-primary/40 text-sm">1</div>
                    <p class="text-xs text-slate-300 font-medium">Open WhatsApp on your phone</p>
                </div>
                <div class="flex flex-col items-center gap-2 p-3 rounded-lg bg-card-dark/60 border border-primary/10">
                    <div class="w-8 h-8 rounded-full bg-primary/15 flex items-center justify-center text-primary font-bold border border-primary/40 text-sm">2</div>
                    <p class="text-xs text-slate-300 font-medium">Go to Linked Devices</p>
                </div>
                <div class="flex flex-col items-center gap-2 p-3 rounded-lg bg-card-dark/60 border border-primary/10">
                    <div class="w-8 h-8 rounded-full bg-primary/15 flex items-center justify-center text-primary font-bold border border-primary/40 text-sm">3</div>
                    <p class="text-xs text-slate-300 font-medium">Tap on Link a Device</p>
                </div>
            </div>
            <div class="mt-8 flex items-center gap-2 text-primary/60 text-[11px] font-mono tracking-widest uppercase animate-pulse">
                <span class="material-symbols-outlined text-sm">sync</span>
                Awaiting incoming connection...
            </div>
        `;
    } else {
        DOM.qrContent.innerHTML = `
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-primary mb-2">WhatsApp Login</h2>
                <p class="text-slate-400 max-w-md mx-auto">Initializing bot session...</p>
            </div>
            <div class="py-12">
                <span class="material-symbols-outlined text-primary/25 text-7xl animate-spin">qr_code_2</span>
            </div>
            <div class="flex items-center gap-2 text-primary/40 text-[10px] font-mono animate-pulse">
                <span class="material-symbols-outlined text-sm">sync</span>
                AWAITING QR CODE...
            </div>
        `;
    }
}

function updateUsersUI(data) {
    if (!data.active_users || data.active_users.length === 0) {
        DOM.usersContent.innerHTML = `
            <div class="flex flex-col items-center justify-center py-10 border border-dashed border-primary/20 rounded-lg">
                <span class="material-symbols-outlined text-primary/20 text-4xl mb-2">person_off</span>
                <p class="text-slate-500 text-xs italic">No active users found</p>
                <p class="text-slate-600 text-[10px] mt-1 font-mono">Send "destruction" to activate</p>
            </div>
        `;
        return;
    }

    const items = data.active_users.map(user => `
        <div class="flex items-center justify-between px-4 py-3 rounded border border-primary/20 bg-primary/5 hover:border-primary/40 transition-colors group">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-primary text-lg">person</span>
                <span class="font-mono text-xs text-slate-200 tracking-wide">${user}</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-primary animate-pulse" title="Active"></span>
                <button onclick="removeUser('${user}')" class="opacity-0 group-hover:opacity-100 text-danger hover:text-white p-1 transition-opacity text-xs" title="Revoke Session">
                    <span class="material-symbols-outlined text-sm">close</span>
                </button>
            </div>
        </div>
    `).join('');

    DOM.usersContent.innerHTML = `<div class="space-y-2 max-h-60 overflow-y-auto pr-1">${items}</div>`;
}

// ─── Delete Modal & Danger Zone ──────────────────────────────────────────────

function openDeleteModal() {
    DOM.deleteModal.classList.add('active');
    DOM.deletePasswordInput.value = '';
    DOM.deletePasswordInput.focus();
}

function closeDeleteModal() {
    DOM.deleteModal.classList.remove('active');
}

async function confirmDelete() {
    const password = DOM.deletePasswordInput.value.trim();
    if (!password) {
        showToast('Enter the admin password.', 'error');
        return;
    }

    DOM.btnConfirmDelete.textContent = 'DELETING...';
    DOM.btnConfirmDelete.disabled = true;

    if (AppState.activeBackend === 'mock') {
        // Mock verification
        setTimeout(() => {
            if (password !== AppState.adminPassword) {
                showToast('Invalid admin password.', 'error');
                DOM.btnConfirmDelete.textContent = 'DELETE DATABASE';
                DOM.btnConfirmDelete.disabled = false;
                return;
            }

            AppState.isConnected = false;
            AppState.activeUsers = [];
            AppState.startTime = Date.now();
            AppState.lastConnectedState = null;

            showToast('Database deleted. Reconnecting... Scan the new QR code.', 'success');
            closeDeleteModal();
            DOM.btnConfirmDelete.textContent = 'DELETE DATABASE';
            DOM.btnConfirmDelete.disabled = false;
            refreshAll();
        }, 500);
        return;
    }

    try {
        const endpoint = AppState.activeBackend === 'php' ? 'api/delete-db.php' : '/api/delete-db';
        const res = await fetch(resolveUrl(endpoint), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ password })
        });
        const data = await res.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            closeDeleteModal();
            AppState.lastConnectedState = null;
            refreshAll();
        } else {
            showToast(data.error || 'Deletion failed.', 'error');
        }
    } catch (e) {
        showToast('Network error during deletion.', 'error');
    } finally {
        DOM.btnConfirmDelete.textContent = 'DELETE DATABASE';
        DOM.btnConfirmDelete.disabled = false;
    }
}

// ─── Demo Controls (Interactive GitHub Pages Experience) ──────────────────────

function toggleMockConnection() {
    AppState.isConnected = !AppState.isConnected;
    AppState.lastConnectedState = null;
    showToast(
        AppState.isConnected ? 'WhatsApp bot connected!' : 'WhatsApp session disconnected. QR code displayed.',
        AppState.isConnected ? 'success' : 'info'
    );
    refreshAll();
}

function addDemoUser() {
    const randomNum = Math.floor(1000000000 + Math.random() * 9000000000);
    const newJid = `91${randomNum}@s.whatsapp.net`;
    if (!AppState.activeUsers.includes(newJid)) {
        AppState.activeUsers.push(newJid);
        showToast(`Added active user: ${newJid}`, 'success');
        refreshAll();
    }
}

function removeUser(userJid) {
    AppState.activeUsers = AppState.activeUsers.filter(u => u !== userJid);
    showToast(`Removed user: ${userJid}`, 'info');
    refreshAll();
}

// ─── Settings Modal ──────────────────────────────────────────────────────────

function openSettingsModal() {
    DOM.customApiInput.value = AppState.apiBase;
    DOM.customAdminPassInput.value = AppState.adminPassword;
    DOM.settingsModal.classList.add('active');
}

function closeSettingsModal() {
    DOM.settingsModal.classList.remove('active');
}

function saveSettings() {
    const newApi = DOM.customApiInput.value.trim();
    const newPass = DOM.customAdminPassInput.value.trim();

    AppState.apiBase = newApi;
    AppState.adminPassword = newPass || 'change-me';

    localStorage.setItem('chatbot_api_base', newApi);
    localStorage.setItem('chatbot_admin_password', AppState.adminPassword);

    closeSettingsModal();
    showToast('Settings saved. Re-detecting backend...', 'info');
    detectBackend().then(() => refreshAll());
}

// ─── WhatsApp Chat Simulator Modal ───────────────────────────────────────────

function openChatModal() {
    DOM.chatModal.classList.add('active');
    DOM.chatInput.focus();
}

function closeChatModal() {
    DOM.chatModal.classList.remove('active');
}

function sendPreset(text) {
    DOM.chatInput.value = text;
    handleSendMessage();
}

function appendChatMessage(text, sender = 'user') {
    const isUser = sender === 'user';
    const timeStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

    // Format WhatsApp markdown (*bold* -> <strong>)
    let formattedText = text
        .replace(/\*(.*?)\*/g, '<strong>$1</strong>')
        .replace(/_(.*?)_/g, '<em>$1</em>')
        .replace(/~(.*?)~/g, '<del>$1</del>')
        .replace(/\n/g, '<br>');

    const bubbleHtml = `
        <div class="flex ${isUser ? 'justify-end' : 'justify-start'} mb-3">
            <div class="${isUser ? 'bubble-user' : 'bubble-bot'} max-w-[85%] rounded-lg px-3.5 py-2 text-xs shadow-md">
                <div class="leading-relaxed">${formattedText}</div>
                <div class="text-[9px] text-right mt-1 opacity-60 flex items-center justify-end gap-1 font-mono">
                    <span>${timeStr}</span>
                    ${isUser ? '<span class="material-symbols-outlined text-[12px] text-sky-400">done_all</span>' : ''}
                </div>
            </div>
        </div>
    `;

    DOM.chatMessages.insertAdjacentHTML('beforeend', bubbleHtml);
    DOM.chatMessages.scrollTop = DOM.chatMessages.scrollHeight;
}

function handleSendMessage() {
    const text = DOM.chatInput.value.trim();
    if (!text) return;

    appendChatMessage(text, 'user');
    DOM.chatInput.value = '';

    const cmd = text.toLowerCase();
    const currentUser = '919876543210@s.whatsapp.net';

    // Show simulated typing indicator
    const typingId = 'typing-' + Date.now();
    const typingHtml = `
        <div id="${typingId}" class="flex justify-start mb-3">
            <div class="bubble-bot rounded-lg px-4 py-2 text-xs opacity-75 flex items-center gap-2">
                <span class="inline-block w-1.5 h-1.5 rounded-full bg-primary animate-bounce"></span>
                <span class="inline-block w-1.5 h-1.5 rounded-full bg-primary animate-bounce [animation-delay:0.2s]"></span>
                <span class="inline-block w-1.5 h-1.5 rounded-full bg-primary animate-bounce [animation-delay:0.4s]"></span>
            </div>
        </div>
    `;
    DOM.chatMessages.insertAdjacentHTML('beforeend', typingHtml);
    DOM.chatMessages.scrollTop = DOM.chatMessages.scrollHeight;

    setTimeout(() => {
        const typingEl = document.getElementById(typingId);
        if (typingEl) typingEl.remove();

        if (cmd === 'destruction') {
            if (!AppState.activeUsers.includes(currentUser)) {
                AppState.activeUsers.push(currentUser);
                refreshAll();
            }
            appendChatMessage('Bot Activated. Stand by for relay.', 'bot');
            showToast('Bot activated for current user!', 'success');
        } else if (cmd === 'bellion') {
            AppState.activeUsers = AppState.activeUsers.filter(u => u !== currentUser);
            refreshAll();
            appendChatMessage('Bot Deactivated. Relay stopped.', 'bot');
            showToast('Bot deactivated.', 'info');
        } else if (!AppState.activeUsers.includes(currentUser)) {
            appendChatMessage('*(Bot is inactive)* Send `destruction` to wake up the bot.', 'bot');
        } else {
            // Simulated AI response
            const replies = [
                "Hello! I am your local AI assistant running via Ollama (*gemma4*). Everything is processed on-device with zero cloud reliance.",
                "Here is the breakdown:\n- Model: *gemma4*\n- Vision: *llava*\n- Audio: *qwen2-audio*\n- Latency: ~140ms on local GPU",
                "Got your message! The WhatsApp Multi-Device WebSocket bridge is functioning normally.",
                "*Key Information:*\n1. Messages stream directly to Ollama loopback\n2. Responses are automatically formatted for WhatsApp (*bold*, lists, headers)\n3. Session tokens persist securely in `neonize.db`."
            ];
            const chosen = replies[Math.floor(Math.random() * replies.length)];
            appendChatMessage(chosen, 'bot');
        }
    }, 700);
}

// ─── Toast System ────────────────────────────────────────────────────────────

function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const el = document.createElement('div');
    el.className = `toast ${type}`;
    
    let icon = 'check_circle';
    if (type === 'error') icon = 'error';
    if (type === 'info') icon = 'info';

    el.innerHTML = `
        <span class="material-symbols-outlined text-base">${icon}</span>
        <span>${message}</span>
    `;

    container.appendChild(el);

    setTimeout(() => {
        el.style.animation = 'slideOut 0.3s forwards';
        setTimeout(() => el.remove(), 300);
    }, 3500);
}

// ─── Lifecycle & Auto-Refresh ────────────────────────────────────────────────

function refreshAll() {
    fetchStatus();
    fetchQR();
}

function initEventListeners() {
    // Enter key shortcuts
    if (DOM.deletePasswordInput) {
        DOM.deletePasswordInput.addEventListener('keydown', e => {
            if (e.key === 'Enter') confirmDelete();
        });
    }

    if (DOM.chatInput) {
        DOM.chatInput.addEventListener('keydown', e => {
            if (e.key === 'Enter') handleSendMessage();
        });
    }

    // Modal background click dismiss
    [DOM.deleteModal, DOM.settingsModal, DOM.chatModal].forEach(modal => {
        if (modal) {
            modal.addEventListener('click', e => {
                if (e.target === e.currentTarget) {
                    modal.classList.remove('active');
                }
            });
        }
    });

    // Live ticking uptime in mock mode
    setInterval(() => {
        if (AppState.activeBackend === 'mock') {
            const seconds = Math.floor((Date.now() - AppState.startTime) / 1000);
            const h = Math.floor(seconds / 3600);
            const m = Math.floor((seconds % 3600) / 60);
            const s = seconds % 60;
            const str = `${h}h ${m}m ${s}s`;
            if (DOM.statUptime) DOM.statUptime.textContent = str;
            if (DOM.footerUptime) DOM.footerUptime.textContent = 'UPTIME: ' + str;
        }
    }, 1000);
}

// Bootstrap
document.addEventListener('DOMContentLoaded', async () => {
    initEventListeners();
    await detectBackend();
    refreshAll();
    AppState.pollTimer = setInterval(refreshAll, 5000);
});
