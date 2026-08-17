/* ============================================================
   CryptoVault - Lightweight Candlestick Chart Engine
   Pure canvas, no external library. Draws OHLC candles + volume,
   supports timeframes, live price ticks, and is fully responsive.
   ============================================================ */

class CandleChart {
  constructor(canvas, opts = {}) {
    this.canvas = canvas;
    this.ctx = canvas.getContext("2d");
    this.candles = [];
    this.opts = Object.assign({
      up: "#0ecb81", down: "#f6465d", grid: "#1b2029",
      text: "#848e9c", bg: "transparent", volH: 0.16, padR: 62, wickW: 1,
    }, opts);
    this.hover = null;
    this._bindResize();
    canvas.addEventListener("mousemove", (e) => this._onMove(e));
    canvas.addEventListener("mouseleave", () => { this.hover = null; this.draw(); });
  }

  _bindResize() {
    const ro = new ResizeObserver(() => this._resize());
    ro.observe(this.canvas.parentElement);
    this._resize();
  }
  _resize() {
    const dpr = window.devicePixelRatio || 1;
    const r = this.canvas.parentElement.getBoundingClientRect();
    this.w = Math.max(280, r.width);
    this.h = Math.max(260, this.opts.height || 380);
    this.canvas.width = this.w * dpr;
    this.canvas.height = this.h * dpr;
    this.canvas.style.width = this.w + "px";
    this.canvas.style.height = this.h + "px";
    this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    this.draw();
  }

  setData(candles) { this.candles = candles; this.draw(); }

  // update the last candle's close (live tick) or push a new candle
  tick(price) {
    if (!this.candles.length) return;
    const last = this.candles[this.candles.length - 1];
    last.c = price;
    if (price > last.h) last.h = price;
    if (price < last.l) last.l = price;
    last.v += Math.random() * 4;
    this.draw();
  }

  _onMove(e) {
    const rect = this.canvas.getBoundingClientRect();
    this.hover = { x: e.clientX - rect.left, y: e.clientY - rect.top };
    this.draw();
  }

  draw() {
    const { ctx, w, h, opts } = this;
    if (!ctx) return;
    ctx.clearRect(0, 0, w, h);
    if (!this.candles.length) return;

    const priceH = h * (1 - opts.volH) - 24;
    const volTop = priceH + 8;
    const volH = h - volTop - 16;
    const n = this.candles.length;
    const padR = opts.padR;
    const plotW = w - padR - 6;
    const cw = plotW / n;

    let hi = -Infinity, lo = Infinity, maxV = 0;
    for (const c of this.candles) { hi = Math.max(hi, c.h); lo = Math.min(lo, c.l); maxV = Math.max(maxV, c.v); }
    const pad = (hi - lo) * 0.08 || hi * 0.01;
    hi += pad; lo -= pad;
    const yOf = (p) => ((hi - p) / (hi - lo)) * priceH + 6;

    // grid + price axis
    ctx.font = "10px 'Vazirmatn',sans-serif";
    ctx.textAlign = "left";
    const rows = 5;
    for (let i = 0; i <= rows; i++) {
      const y = 6 + (priceH / rows) * i;
      const p = hi - ((hi - lo) / rows) * i;
      ctx.strokeStyle = opts.grid; ctx.lineWidth = 1;
      ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(plotW, y); ctx.stroke();
      ctx.fillStyle = opts.text;
      ctx.fillText(this._fmt(p), plotW + 6, y + 3);
    }

    // candles
    for (let i = 0; i < n; i++) {
      const c = this.candles[i];
      const x = i * cw + cw / 2;
      const up = c.c >= c.o;
      const col = up ? opts.up : opts.down;
      ctx.strokeStyle = col; ctx.fillStyle = col;
      // wick
      ctx.lineWidth = opts.wickW;
      ctx.beginPath(); ctx.moveTo(x, yOf(c.h)); ctx.lineTo(x, yOf(c.l)); ctx.stroke();
      // body
      const bw = Math.max(1.5, cw * 0.62);
      const yO = yOf(c.o), yC = yOf(c.c);
      const top = Math.min(yO, yC), bh = Math.max(1, Math.abs(yC - yO));
      ctx.fillRect(x - bw / 2, top, bw, bh);
      // volume
      const vh = maxV ? (c.v / maxV) * volH : 0;
      ctx.globalAlpha = 0.5;
      ctx.fillRect(x - bw / 2, volTop + (volH - vh), bw, vh);
      ctx.globalAlpha = 1;
    }

    // last price line
    const last = this.candles[n - 1];
    const ly = yOf(last.c);
    ctx.strokeStyle = last.c >= last.o ? opts.up : opts.down;
    ctx.setLineDash([3, 3]); ctx.lineWidth = 1;
    ctx.beginPath(); ctx.moveTo(0, ly); ctx.lineTo(plotW, ly); ctx.stroke();
    ctx.setLineDash([]);
    ctx.fillStyle = last.c >= last.o ? opts.up : opts.down;
    ctx.fillRect(plotW, ly - 8, padR, 16);
    ctx.fillStyle = "#0b0e11"; ctx.textAlign = "left";
    ctx.fillText(this._fmt(last.c), plotW + 4, ly + 3);
    ctx.textAlign = "left";

    // crosshair
    if (this.hover && this.hover.x < plotW) {
      const idx = Math.min(n - 1, Math.max(0, Math.floor(this.hover.x / cw)));
      const c = this.candles[idx];
      const x = idx * cw + cw / 2;
      ctx.strokeStyle = "#4b5563"; ctx.setLineDash([2, 2]); ctx.lineWidth = 1;
      ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, priceH + 6); ctx.stroke();
      ctx.beginPath(); ctx.moveTo(0, this.hover.y); ctx.lineTo(plotW, this.hover.y); ctx.stroke();
      ctx.setLineDash([]);
      // tooltip
      const info = `O ${this._fmt(c.o)}  H ${this._fmt(c.h)}  L ${this._fmt(c.l)}  C ${this._fmt(c.c)}`;
      ctx.font = "10px 'Vazirmatn',sans-serif";
      const tw = ctx.measureText(info).width + 16;
      ctx.fillStyle = "rgba(20,24,30,.95)";
      ctx.fillRect(4, 4, tw, 20);
      ctx.fillStyle = "#eaecef";
      ctx.fillText(info, 12, 18);
    }
  }

  _fmt(p) {
    if (p >= 1000) return p.toLocaleString("en-US", { maximumFractionDigits: 1 });
    if (p >= 1) return p.toFixed(2);
    if (p >= 0.01) return p.toFixed(4);
    return p.toFixed(6);
  }
}

/* Generate synthetic but realistic OHLC candles seeded from a base price.
   Uses smoothSeries-style momentum so candles trend naturally per timeframe. */
function genCandles(basePrice, count = 60, volatility = 0.012) {
  const candles = [];
  let price = basePrice * (1 + (Math.random() - 0.5) * 0.04);
  let momentum = (Math.random() - 0.5) * volatility;
  for (let i = 0; i < count; i++) {
    momentum += (Math.random() - 0.5) * volatility * 0.6;
    momentum *= 0.86;
    const reversion = (basePrice - price) / basePrice * 0.04;
    const o = price;
    const drift = momentum + reversion;
    const c = o * (1 + drift);
    const wiggle = Math.abs(drift) + volatility * (0.3 + Math.random() * 0.7);
    const h = Math.max(o, c) * (1 + wiggle * Math.random());
    const l = Math.min(o, c) * (1 - wiggle * Math.random());
    const v = 20 + Math.random() * 100;
    candles.push({ o, h, l, c, v });
    price = c;
  }
  return candles;
}

// candle count per timeframe (visual density)
const TIMEFRAME_CANDLES = { "1m": 60, "5m": 60, "15m": 56, "30m": 52, "1H": 48, "4H": 42, "1D": 40 };
const TIMEFRAME_VOL = { "1m": 0.006, "5m": 0.009, "15m": 0.012, "30m": 0.015, "1H": 0.02, "4H": 0.03, "1D": 0.045 };
