/* ============================================================
   CryptoVault - Shared dashboard layout (sidebar + topbar)
   Call renderLayout('pageId') at the top of each protected page.
   ============================================================ */

const NAV_ITEMS = [
  { id: "dashboard", label: "Dashboard", href: "dashboard.html", icon: "grid" },
  { id: "wallet",    label: "Wallet",    href: "wallet.html",    icon: "wallet" },
  { id: "deposit",   label: "Deposit",   href: "deposit.html",   icon: "download" },
  { id: "withdraw",  label: "Withdraw",  href: "withdraw.html",  icon: "upload" },
  { id: "trade",     label: "Trade",     href: "trade.html",     icon: "candle" },
  { id: "markets",   label: "Markets",   href: "markets.html",   icon: "chart" },
  { id: "convert",   label: "Convert",   href: "convert.html",   icon: "swap" },
  { id: "history",   label: "Transactions", href: "history.html", icon: "history" },
  { id: "trades",    label: "Trade History", href: "trades.html", icon: "list" },
  { id: "kyc",       label: "KYC",       href: "kyc.html",       icon: "shield" },
  { id: "referral",  label: "Referral",  href: "referral.html",  icon: "users" },
  { id: "support",   label: "Support",   href: "support.html",   icon: "help" },
  { id: "settings",  label: "Settings",  href: "settings.html",  icon: "cog" },
];

const ICONS = {
  grid:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>',
  wallet:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h18v12H3z"/><path d="M16 12h.01"/><path d="M3 7l3-3h12l3 3"/></svg>',
  download:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12"/><path d="M7 12l5 5 5-5"/><path d="M4 21h16"/></svg>',
  upload:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21V9"/><path d="M7 12l5-5 5 5"/><path d="M4 3h16"/></svg>',
  candle:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 4v4M6 16v4M6 8h0a0 0 0 010 0v8H6z"/><rect x="4.5" y="8" width="3" height="8"/><rect x="16.5" y="6" width="3" height="7"/><path d="M18 3v3M18 13v4"/></svg>',
  chart:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l3-3 3 3 5-6"/></svg>',
  swap:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 10l-4 4 4 4"/><path d="M3 14h13"/><path d="M17 14l4-4-4-4"/><path d="M21 10H8"/></svg>',
  history:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 109-9 9 9 0 00-9 9z"/><path d="M12 7v5l3 2"/><path d="M3 12H1"/></svg>',
  list:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>',
  shield:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/></svg>',
  users:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0112 0"/><path d="M16 6a3 3 0 010 6M21 20a6 6 0 00-4-5.6"/></svg>',
  help:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 015 0c0 2-2.5 2-2.5 4"/><path d="M12 17h.01"/></svg>',
  cog:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 11-2.83 2.83l-.06-.06a1.65 1.65 0 00-2.82 1.17V21a2 2 0 01-4 0v-.09A1.65 1.65 0 007 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 11-2.83-2.83l.06-.06A1.65 1.65 0 004.6 15H4a2 2 0 010-4h.09A1.65 1.65 0 006 7l-.33-.35a2 2 0 112.83-2.83l.06.06A1.65 1.65 0 0011 4.6h.09A1.65 1.65 0 0013 4V4a2 2 0 014 0v.09A1.65 1.65 0 0019 6l.35-.33a2 2 0 112.83 2.83l-.06.06A1.65 1.65 0 0021 11.91V12a2 2 0 010 4z"/></svg>',
  bell:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 01-3.4 0"/></svg>',
  logout:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>',
  menu:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>',
};

async function renderLayout(activeId) {
  if (!requireAuth()) return;
  const user = getUser() || { name: "User", email: "", uid: "" };

  const navHtml = NAV_ITEMS.map(
    (n) => `<a class="nav-link ${n.id === activeId ? "active" : ""}" href="${n.href}">${ICONS[n.icon] || ""}<span>${n.label}</span></a>`
  ).join("");

  const shell = document.createElement("div");
  shell.className = "app";
  shell.innerHTML = `
    <div class="overlay" id="cv-overlay" style="display:none"></div>
    <aside class="sidebar" id="cv-sidebar">
      <div class="brand"><div class="logo">CV</div><div><div style="font-weight:800">CryptoVault</div><div style="font-size:10px" class="muted">Trading Platform</div></div></div>
      <nav>${navHtml}</nav>
    </aside>
    <div class="main">
      <div class="topbar">
        <button class="hamburger" id="cv-ham">${ICONS.menu}</button>
        <div style="flex:1"></div>
        <div class="top-right">
          <button class="icon-btn" id="cv-bell">${ICONS.bell}<span class="badge-dot" id="cv-notif-count" style="display:none">0</span></button>
          <div style="position:relative">
            <button class="icon-btn" id="cv-user" style="width:auto;padding:0 10px;gap:8px">
              <span class="avatar">${(user.name || "U")[0].toUpperCase()}</span>
              <span style="font-size:13px;font-weight:600" class="cv-hide-sm">${user.name || "User"}</span>
            </button>
            <div class="dropdown" id="cv-user-menu" style="display:none">
              <div class="item head" style="flex-direction:column;align-items:flex-start;gap:3px">
                <b style="font-size:14px">${user.name || "User"}</b><span class="muted" style="font-size:11px">UID: ${user.uid || "-"}</span>
              </div>
              <div class="item" onclick="location.href='settings.html'">${ICONS.cog} Settings</div>
              <div class="item" onclick="location.href='kyc.html'">${ICONS.shield} KYC Verification</div>
              <div class="item" style="color:var(--red)" onclick="logout()">${ICONS.logout} Logout</div>
            </div>
          </div>
        </div>
      </div>
      <div class="content" id="cv-content">
        <div id="cv-page"></div>
      </div>
    </div>`;
  document.body.appendChild(shell);

  // interactions
  const sidebar = document.getElementById("cv-sidebar");
  const overlay = document.getElementById("cv-overlay");
  const openSb = () => { sidebar.classList.add("open"); overlay.style.display = "block"; };
  const closeSb = () => { sidebar.classList.remove("open"); overlay.style.display = "none"; };
  document.getElementById("cv-ham").onclick = openSb;
  overlay.onclick = closeSb;

  const userBtn = document.getElementById("cv-user");
  const userMenu = document.getElementById("cv-user-menu");
  userBtn.onclick = (e) => { e.stopPropagation(); userMenu.style.display = userMenu.style.display === "none" ? "block" : "none"; };
  document.getElementById("cv-bell").onclick = () => location.href = "dashboard.html#notifications";
  document.addEventListener("click", () => (userMenu.style.display = "none"));

  // notification count
  api("get_notifications").then((r) => {
    if (r.ok) {
      const unread = (r.notifications || []).filter((n) => Number(n.is_read) === 0).length;
      const el = document.getElementById("cv-notif-count");
      if (unread > 0) { el.textContent = unread; el.style.display = "flex"; }
    }
  });

  return document.getElementById("cv-page");
}
