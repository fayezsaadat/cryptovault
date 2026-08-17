/* ============================================================
   CryptoVault - Admin API client (separate /admin/ area)
   Talks to the SAME shared backend + database as the main site,
   just from one folder up (../backend/index.php).
   Uses its own token key so admin and user sessions don't clash.
   ============================================================ */

const API_BASE = "../backend/index.php";
const TOKEN_KEY = "cv_admin_token";
const USER_KEY  = "cv_admin_user";
// Admin uses sessionStorage: the login is remembered only while the tab is
// open. Closing the tab (or opening the admin link fresh) requires signing in
// again — so the panel always asks for username + password on a new visit.
const store = window.sessionStorage;

async function api(action, payload = {}, method = "POST") {
  const token = store.getItem(TOKEN_KEY) || "";
  const opts = {
    method,
    headers: {
      "Content-Type": "application/json",
      ...(token ? { Authorization: "Bearer " + token } : {}),
    },
  };
  // Send the token in the body too (fallback for hosts that strip the header).
  if (method === "POST") opts.body = JSON.stringify({ ...payload, token });
  // And as a query param (works even for GET / stripped headers).
  const q = token ? `&token=${encodeURIComponent(token)}` : "";
  try {
    const res = await fetch(`${API_BASE}?action=${encodeURIComponent(action)}${q}`, opts);
    const text = await res.text();
    try { return JSON.parse(text); }
    catch { return { ok: false, message: "Server error. Check backend path.", raw: text }; }
  } catch {
    return { ok: false, message: "Network error." };
  }
}

/* session */
function setAdminSession(token, user) {
  store.setItem(TOKEN_KEY, token);
  if (user) store.setItem(USER_KEY, JSON.stringify(user));
}
function getAdminUser() {
  try { return JSON.parse(store.getItem(USER_KEY) || "null"); } catch { return null; }
}
function isAdminLoggedIn() { return !!store.getItem(TOKEN_KEY); }
function adminLogout() {
  store.removeItem(TOKEN_KEY);
  store.removeItem(USER_KEY);
  window.location.href = "index.html";
}

/* formatting (mirrors main site helpers) */
const nf = new Intl.NumberFormat("en-US", { maximumFractionDigits: 2 });
function money(n) { return "$" + nf.format(Number(n || 0)); }
function fmtNum(n, d = 2) { return Number(n || 0).toLocaleString("en-US", { maximumFractionDigits: d }); }
function timeAgo(dateStr) {
  const d = new Date((dateStr || "").replace(" ", "T"));
  if (isNaN(d)) return dateStr || "";
  const s = Math.floor((Date.now() - d.getTime()) / 1000);
  if (s < 60) return "just now";
  if (s < 3600) return Math.floor(s / 60) + "m ago";
  if (s < 86400) return Math.floor(s / 3600) + "h ago";
  return Math.floor(s / 86400) + "d ago";
}

/* tiny toast */
function toast(msg, type = "info") {
  let box = document.getElementById("cv-toast");
  if (!box) {
    box = document.createElement("div");
    box.id = "cv-toast";
    box.style.cssText = "position:fixed;bottom:24px;left:50%;transform:translateX(-50%);z-index:9999;display:flex;flex-direction:column;gap:8px;align-items:center;";
    document.body.appendChild(box);
  }
  const el = document.createElement("div");
  const bg = type === "error" ? "#f6465d" : type === "success" ? "#0ecb81" : "#2b3139";
  const fg = type === "success" ? "#08130d" : "#fff";
  el.style.cssText = `background:${bg};color:${fg};padding:11px 18px;border-radius:12px;font-size:14px;font-weight:600;box-shadow:0 10px 30px rgba(0,0,0,.4);max-width:90vw;`;
  el.textContent = msg;
  box.appendChild(el);
  setTimeout(() => el.remove(), 3200);
}
