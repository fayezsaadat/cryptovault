/* ============================================================
   CryptoVault (Educational Demo) - Shared API + helpers
   Every page loads this. It talks to backend/index.php and
   stores the login token (the user id) in localStorage ONLY
   as a session key - all real data lives in MySQL.
   ============================================================ */

const API_BASE = "./backend/index.php";

/** Core call: sends JSON, attaches the auth token, returns parsed JSON. */
async function api(action, payload = {}, method = "POST") {
  const token = localStorage.getItem("cv_token") || "";
  const opts = {
    method,
    headers: {
      "Content-Type": "application/json",
      ...(token ? { Authorization: "Bearer " + token } : {}),
    },
  };
  // Send token in the body too (fallback for hosts that strip the Authorization header).
  if (method === "POST") opts.body = JSON.stringify({ ...payload, token });
  // And as a query param (works even when the header is stripped).
  const q = token ? `&token=${encodeURIComponent(token)}` : "";

  try {
    const res = await fetch(`${API_BASE}?action=${encodeURIComponent(action)}${q}`, opts);
    const text = await res.text();
    let data;
    try {
      data = JSON.parse(text);
    } catch {
      // Backend returned non-JSON (usually a PHP fatal / wrong path).
      return { ok: false, message: "Server error. Check that backend is uploaded correctly.", raw: text };
    }
    return data;
  } catch (e) {
    return { ok: false, message: "Network error. Is the site online?" };
  }
}

/* ---------- session helpers ---------- */
function setSession(token, user) {
  localStorage.setItem("cv_token", token);
  if (user) localStorage.setItem("cv_user", JSON.stringify(user));
}
function getUser() {
  try { return JSON.parse(localStorage.getItem("cv_user") || "null"); }
  catch { return null; }
}
function isLoggedIn() { return !!localStorage.getItem("cv_token"); }
function logout() {
  localStorage.removeItem("cv_token");
  localStorage.removeItem("cv_user");
  window.location.href = "login.html";
}
/** Redirect to login if not authenticated. Call at top of protected pages. */
function requireAuth() {
  if (!isLoggedIn()) { window.location.href = "login.html"; return false; }
  return true;
}

/* ---------- formatting ---------- */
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

/* ---------- tiny toast ---------- */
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

/* ---------- live market (CoinGecko with graceful fallback) ---------- */
/* cat: which category tabs a coin belongs to. "new" = recently listed. */
const MARKET_COINS = [
  { id: "bitcoin",      symbol: "BTC",   name: "Bitcoin",      base: 67420,  color: "#F7931A", cat: ["popular"] },
  { id: "ethereum",     symbol: "ETH",   name: "Ethereum",     base: 3510,   color: "#627EEA", cat: ["popular"] },
  { id: "tether",       symbol: "USDT",  name: "Tether",       base: 1,      color: "#26A17B", cat: ["stable"] },
  { id: "binancecoin",  symbol: "BNB",   name: "BNB",          base: 588,    color: "#F3BA2F", cat: ["popular"] },
  { id: "solana",       symbol: "SOL",   name: "Solana",       base: 146.2,  color: "#9945FF", cat: ["popular"] },
  { id: "ripple",       symbol: "XRP",   name: "XRP",          base: 0.524,  color: "#25A768", cat: ["popular"] },
  { id: "usd-coin",     symbol: "USDC",  name: "USD Coin",     base: 1,      color: "#2775CA", cat: ["stable"] },
  { id: "cardano",      symbol: "ADA",   name: "Cardano",      base: 0.389,  color: "#0033AD", cat: [] },
  { id: "dogecoin",     symbol: "DOGE",  name: "Dogecoin",     base: 0.123,  color: "#C2A633", cat: ["meme"] },
  { id: "avalanche-2",  symbol: "AVAX",  name: "Avalanche",    base: 27.4,   color: "#E84142", cat: [] },
  { id: "tron",         symbol: "TRX",   name: "TRON",         base: 0.128,  color: "#EF0027", cat: [] },
  { id: "chainlink",    symbol: "LINK",  name: "Chainlink",    base: 13.2,   color: "#2A5ADA", cat: ["defi"] },
  { id: "polkadot",     symbol: "DOT",   name: "Polkadot",     base: 4.15,   color: "#E6007A", cat: [] },
  { id: "matic-network",symbol: "MATIC", name: "Polygon",      base: 0.398,  color: "#8247E5", cat: [] },
  { id: "shiba-inu",    symbol: "SHIB",  name: "Shiba Inu",    base: 0.0000172, color: "#FFA409", cat: ["meme"] },
  { id: "litecoin",     symbol: "LTC",   name: "Litecoin",     base: 72.5,   color: "#BFBBBB", cat: [] },
  { id: "uniswap",      symbol: "UNI",   name: "Uniswap",      base: 7.8,    color: "#FF007A", cat: ["defi"] },
  { id: "aave",         symbol: "AAVE",  name: "Aave",         base: 148.0,  color: "#B6509E", cat: ["defi"] },
  { id: "cosmos",       symbol: "ATOM",  name: "Cosmos",       base: 4.62,   color: "#2E3148", cat: [] },
  { id: "aptos",        symbol: "APT",   name: "Aptos",        base: 6.35,   color: "#00D4AA", cat: ["new"] },
  { id: "sui",          symbol: "SUI",   name: "Sui",          base: 1.42,   color: "#4DA2FF", cat: ["new"] },
  { id: "arbitrum",     symbol: "ARB",   name: "Arbitrum",     base: 0.62,   color: "#28A0F0", cat: ["new"] },
  { id: "optimism",     symbol: "OP",    name: "Optimism",     base: 1.18,   color: "#FF0420", cat: ["new"] },
  { id: "pepe",         symbol: "PEPE",  name: "Pepe",         base: 0.0000098, color: "#4CA64C", cat: ["meme","new"] },
];

const MARKET_CATEGORIES = [
  { id: "all",     label: "All" },
  { id: "popular", label: "Popular" },
  { id: "gainers", label: "Gainers" },
  { id: "losers",  label: "Losers" },
  { id: "new",     label: "New" },
  { id: "defi",    label: "DeFi" },
  { id: "meme",    label: "Meme" },
  { id: "stable",  label: "Stable" },
];

async function fetchMarket() {
  try {
    const ids = MARKET_COINS.map((c) => c.id).join(",");
    const res = await fetch(`https://api.coingecko.com/api/v3/simple/price?ids=${ids}&vs_currencies=usd&include_24hr_change=true&include_24hr_vol=true`);
    if (!res.ok) throw new Error("bad");
    const data = await res.json();
    return MARKET_COINS.map((c) => ({
      ...c,
      price: data[c.id]?.usd ?? c.base,
      change: data[c.id]?.usd_24h_change ?? 0,
      vol: data[c.id]?.usd_24h_vol ?? 0,
    }));
  } catch {
    // Offline / rate-limited: return simulated demo prices so the UI still works.
    return MARKET_COINS.map((c) => ({
      ...c,
      price: c.base * (1 + (Math.random() - 0.5) * 0.03),
      change: (Math.random() - 0.5) * 8,
      vol: c.base * 1e6 * (1 + Math.random() * 40),
      simulated: true,
    }));
  }
}

/** Filter a market list by a category id (see MARKET_CATEGORIES). */
function filterMarketByCategory(list, catId) {
  if (catId === "all") return list;
  if (catId === "gainers") return [...list].filter((c) => c.change > 0).sort((a, b) => b.change - a.change);
  if (catId === "losers")  return [...list].filter((c) => c.change < 0).sort((a, b) => a.change - b.change);
  return list.filter((c) => (c.cat || []).includes(catId));
}
