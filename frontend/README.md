# WhatsApp Llama3 Chatbot — Frontend Replica

A high-fidelity web frontend replica of the **WhatsApp Llama3 Chatbot Developer Dashboard**, built with HTML5, CSS3, JavaScript (ES6+), and PHP.

---

## Architecture & Technology Stack

| Layer | Technologies | Description |
|---|---|---|
| **Structure** | HTML5 / PHP 8.x | Semantics, responsive grid, dynamic state hydration |
| **Styling** | Custom CSS3 + Tailwind CSS | Cyberpunk dark aesthetic, neon glowing borders, animated scanlines |
| **Interactivity** | Vanilla JS (ES6+) | Auto-detect backend, live uptime ticker, QR viewer, session controls |
| **PHP API** | Native PHP (`api/*.php`) | Server-side endpoints for `/status`, `/qr`, `/delete-db`, and `/chat` |
| **Hosting Target** | **GitHub Pages (`github.io`)** | Zero-configuration static deployment ready |

---

## Hosting on GitHub Pages (`github.io`)

GitHub Pages hosts **static websites** (`.html`, `.css`, `.js`, images). While GitHub Pages does not run server-side PHP engines, this replica is engineered with a **hybrid client architecture**:
1. When deployed to GitHub Pages, it automatically detects the static environment and boots into **Interactive Client Simulation Mode**.
2. All components (QR scanner, active sessions, connection toggle, live uptime ticker, danger zone wipe, and an interactive WhatsApp Chat Simulator) work 100% in the browser.
3. If you want your GitHub Pages frontend to control your live running Python/Flask bot or remote server, click the **Settings icon (⚙)** in the top bar and enter your backend URL (e.g., `http://localhost:5000` or your Cloudflare/ngrok tunnel).

### Step-by-Step Deployment to GitHub Pages

#### Option A: Deploy from the `/docs` folder on `main` branch (Recommended)
This repository includes a prepared `docs/` folder ready for GitHub Pages:
1. Commit and push the changes to GitHub:
   ```bash
   git add .
   git commit -m "Add GitHub Pages frontend replica in /docs"
   git push origin main
   ```
2. In your GitHub repository, navigate to **Settings** → **Pages** (in the left sidebar).
3. Under **Build and deployment**:
   - **Source**: Select `Deploy from a branch`
   - **Branch**: Select `main`
   - **Folder**: Select `/docs`
4. Click **Save**.
5. After 1–2 minutes, your dashboard will be live at:
   ```
   https://<your-username>.github.io/<repository-name>/
   ```

#### Option B: Deploy `frontend/` as a Dedicated Repository or `gh-pages` Branch
1. Create a `gh-pages` branch or push the contents of `frontend/` to a separate frontend repository.
2. In GitHub repository **Settings** → **Pages**, select branch `gh-pages` and root folder `/`.
3. Click **Save**.

---

## Running with PHP (Apache, Nginx, or PHP CLI)

To run the complete PHP server-rendered frontend with native PHP API endpoints:

```bash
cd frontend
php -S localhost:8000
```

Open `http://localhost:8000` in your browser.

### PHP API Endpoints
- `GET /api/status.php` — Returns JSON connection status, uptime, active sessions, and model configurations.
- `GET /api/qr.php` — Returns base64-encoded WhatsApp pairing QR code.
- `POST /api/delete-db.php` — Password-protected database purge simulation (`ADMIN_PASSWORD`).
- `POST /api/chat.php` — WhatsApp message and activation command simulator (`destruction` / `bellion`).

---

## Connecting to the Python Flask Backend

If you have the primary `main.py` bot running (`http://localhost:5000`):
1. Open the dashboard (`index.html` or on GitHub Pages).
2. Click the **Settings (⚙)** button in the top navigation bar.
3. Set **API Base URL** to `http://localhost:5000`.
4. Click **Save Changes**. The dashboard will now communicate directly with your live Python bot!

---

## Key Features

- **Cyberpunk Dark Aesthetic**: Matching `#0df20d` neon green, `#050a05` dark card styling, and grid layout.
- **WhatsApp Pairing Screen**: Authentic QR code display with glowing frame and step-by-step instructions.
- **WhatsApp Chat Simulator**: Test bot commands right in the browser:
  - Send `destruction` to activate the bot relay.
  - Send `bellion` to deactivate the bot relay.
  - Send any message to receive AI responses formatted with WhatsApp syntax (`*bold*`, headers).
- **Session Management**: Add, inspect, and revoke active user JIDs.
- **Danger Zone**: Delete session database protected with the admin password (`change-me`).
