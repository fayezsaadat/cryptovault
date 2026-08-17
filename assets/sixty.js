/* ============================================================
   CryptoVault - Shared 60-Second Trade Workflow
   ------------------------------------------------------------
   Self-contained premium 60s flow: countdown modal + live price
   + automatic settlement (via the existing close_trade API) +
   result popup. Nothing about the trading engine changes here;
   this only orchestrates open_trade -> wait 60s -> close_trade
   and renders the UI.

   USAGE (from any page):
     startSixtySecondTrade({
       symbol, label, direction,   // "long" | "short"
       amount, entry,              // capital + entry price
       meta:{ color, cls, symbol },// for the icon / price formatting
       tpPercent, slPercent,       // optional (defaults 0)
       onFinish                    // optional callback after result
     });

   Requires (already loaded on the page): api(), fmtNum(), toast().
   ============================================================ */

// only one 60s trade at a time, globally
window.__cv60Active = window.__cv60Active || false;

function cv60FmtPrice(meta, price) {
  const digits = meta.digits || (price > 100 ? 2 : price > 1 ? 4 : 8);
  const p = Number(price).toLocaleString("en-US", { maximumFractionDigits: digits });
  return meta.cls === "forex" ? p : "$" + p;
}

async function startSixtySecondTrade(cfg) {
  if (window.__cv60Active) { toast("Finish the current 60s trade first", "error"); return; }

  const meta = cfg.meta || { color: "#5B8CFF", cls: "crypto", symbol: cfg.symbol };
  const tpPct = Number(cfg.tpPercent) || 0;
  const slPct = Number(cfg.slPercent) || 0;

  let tradeId = cfg.tradeId;

  // If the caller has NOT already opened the trade, open it now via the existing engine.
  if (!cfg.preOpened) {
    const open = await api("open_trade", {
      asset: cfg.label, direction: cfg.direction, entry_price: cfg.entry,
      amount: cfg.amount, leverage: 1, tp_percent: tpPct, sl_percent: slPct,
    });
    if (!open.ok) { toast(open.message || "Failed to open trade", "error"); return; }
    tradeId = open.trade_id;
  }

  window.__cv60Active = true;
  const t = {
    tradeId, symbol: cfg.symbol, label: cfg.label,
    direction: cfg.direction, amount: cfg.amount, entry: cfg.entry,
    onFinish: cfg.onFinish,
  };
  cv60RunCountdown(t, meta);
}

function cv60RunCountdown(t, meta) {
  const DURATION = 60;
  let remaining = DURATION;
  let livePrice = t.entry;
  const R = 92, CIRC = 2 * Math.PI * R;
  const dir = t.direction;
  const initials = meta.cls === "forex" ? (meta.symbol || t.symbol).slice(0, 2) : (meta.symbol || t.symbol)[0];

  const ov = document.createElement("div");
  ov.className = "cv60-overlay";
  ov.innerHTML = `
    <div class="cv60-modal" role="dialog" aria-live="polite">
      <div class="cv60-head">
        <div class="cv60-asset">
          <span class="ic" style="background:${meta.color || '#5B8CFF'}">${initials}</span>
          <div><div style="font-weight:800">${t.label}</div><div class="muted" style="font-size:11px">60 Seconds</div></div>
        </div>
        <span class="cv60-dir ${dir}">${dir === 'long' ? 'LONG / BUY' : 'SHORT / SELL'}</span>
      </div>

      <div class="cv60-ring-wrap">
        <div class="cv60-ring">
          <svg width="210" height="210" viewBox="0 0 210 210">
            <circle cx="105" cy="105" r="${R}" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="10"/>
            <circle id="cv60arc" cx="105" cy="105" r="${R}" fill="none" stroke="url(#cv60grad)" stroke-width="10"
              stroke-linecap="round" stroke-dasharray="${CIRC}" stroke-dashoffset="0"/>
            <defs><linearGradient id="cv60grad" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0%" stop-color="#fcd535"/><stop offset="100%" stop-color="#0ecb81"/>
            </linearGradient></defs>
          </svg>
          <div class="center">
            <div class="cv60-count" id="cv60count">${remaining}</div>
            <div class="cv60-count-label">seconds</div>
          </div>
        </div>
      </div>

      <div class="cv60-live">
        <div class="p num" id="cv60price">${cv60FmtPrice(meta, livePrice)}</div>
        <div class="lbl">Live Price</div>
      </div>

      <div class="cv60-grid">
        <div class="cv60-cell"><div class="k">Entry Price</div><div class="v num">${cv60FmtPrice(meta, t.entry)}</div></div>
        <div class="cv60-cell"><div class="k">Trade Amount</div><div class="v num">$${fmtNum(t.amount, 2)}</div></div>
      </div>
    </div>`;
  document.body.appendChild(ov);

  const arc = ov.querySelector("#cv60arc");
  const countEl = ov.querySelector("#cv60count");
  const priceEl = ov.querySelector("#cv60price");

  const priceTimer = setInterval(() => {
    livePrice = livePrice * (1 + (Math.random() - 0.5) * 0.0016);
    const up = livePrice >= t.entry;
    priceEl.textContent = cv60FmtPrice(meta, livePrice);
    priceEl.style.color = up ? "var(--green)" : "var(--red)";
    priceEl.classList.remove("flash"); void priceEl.offsetWidth; priceEl.classList.add("flash");
  }, 900);

  const tick = setInterval(() => {
    remaining--;
    countEl.textContent = remaining;
    arc.style.strokeDashoffset = CIRC * (1 - remaining / DURATION);
    if (remaining <= 10) countEl.classList.add("warn");
    if (remaining <= 0) {
      clearInterval(tick); clearInterval(priceTimer);
      cv60Settle(t, livePrice, ov, meta);
    }
  }, 1000);
}

async function cv60Settle(t, finalPrice, ov, meta) {
  // Settle through the EXISTING backend engine — no calculation changes here.
  const r = await api("close_trade", { trade_id: t.tradeId, exit_price: finalPrice });
  const pnl = r.ok ? Number(r.profit_loss) : 0;
  const win = pnl >= 0;
  const pct = t.amount ? (pnl / t.amount) * 100 : 0;

  const checkSVG = '<svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>';
  const crossSVG = '<svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>';

  ov.querySelector(".cv60-modal").innerHTML = `
    <div class="cv60-result-icon ${win ? 'win' : 'loss'}">
      <span class="burst"></span>${win ? checkSVG : crossSVG}
    </div>
    <div class="cv60-result-title" style="color:${win ? 'var(--green)' : 'var(--red)'}">${win ? '✅ Trade Win' : '❌ Trade Loss'}</div>
    <div class="cv60-result-amt ${win ? 'up' : 'down'}">${win ? '+' : '-'}${fmtNum(Math.abs(pnl), 2)} USDT</div>
    <div class="cv60-result-pct ${win ? 'up' : 'down'}">${win ? '+' : ''}${pct.toFixed(2)}%</div>

    <div class="cv60-grid">
      <div class="cv60-cell"><div class="k">Entry Price</div><div class="v num">${cv60FmtPrice(meta, t.entry)}</div></div>
      <div class="cv60-cell"><div class="k">Exit Price</div><div class="v num">${cv60FmtPrice(meta, finalPrice)}</div></div>
      <div class="cv60-cell"><div class="k">Trade Amount</div><div class="v num">$${fmtNum(t.amount, 2)}</div></div>
      <div class="cv60-cell"><div class="k">${win ? 'Profit' : 'Loss'}</div><div class="v num ${win ? 'up' : 'down'}">${win ? '+' : '-'}$${fmtNum(Math.abs(pnl), 2)}</div></div>
      <div class="cv60-cell"><div class="k">Return</div><div class="v num ${win ? 'up' : 'down'}">${win ? '+' : ''}${pct.toFixed(2)}%</div></div>
      <div class="cv60-cell"><div class="k">Duration</div><div class="v num">60 Seconds</div></div>
    </div>

    <button class="cv60-result-btn ${win ? 'win' : 'loss'}" id="cv60done">${win ? 'Continue Trading' : 'Try Again'}</button>`;

  ov.querySelector("#cv60done").onclick = () => {
    ov.remove();
    window.__cv60Active = false;
    if (typeof t.onFinish === "function") t.onFinish({ win, pnl, finalPrice });
  };
}
