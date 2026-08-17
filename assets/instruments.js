/* ============================================================
   CryptoVault - Instruments & Market Data
   ------------------------------------------------------------
   Adds hundreds of instruments across 5 asset classes:
   crypto, forex, commodities, stocks, indices.

   LIVE DATA:
   - Crypto uses CoinGecko (free, no key) for real spot prices.
   - Forex / commodities / stocks / indices have NO free keyless
     live feed, so they use a realistic simulation seeded from a
     reference price. To switch any class to a real provider,
     implement fetchLiveByClass(cls, instruments) below and the
     rest of the app keeps working unchanged.
   ============================================================ */

/* ---------- CRYPTO (mapped to CoinGecko ids for live data) ---------- */
const CRYPTO_INSTRUMENTS = [
  ["BTCUSDT","Bitcoin","bitcoin",67420,"#F7931A"],
  ["ETHUSDT","Ethereum","ethereum",3510,"#627EEA"],
  ["BNBUSDT","BNB","binancecoin",588,"#F3BA2F"],
  ["SOLUSDT","Solana","solana",146.2,"#9945FF"],
  ["XRPUSDT","XRP","ripple",0.524,"#25A768"],
  ["ADAUSDT","Cardano","cardano",0.389,"#0033AD"],
  ["DOGEUSDT","Dogecoin","dogecoin",0.123,"#C2A633"],
  ["TRXUSDT","TRON","tron",0.128,"#EF0027"],
  ["AVAXUSDT","Avalanche","avalanche-2",27.4,"#E84142"],
  ["DOTUSDT","Polkadot","polkadot",4.15,"#E6007A"],
  ["LINKUSDT","Chainlink","chainlink",13.2,"#2A5ADA"],
  ["LTCUSDT","Litecoin","litecoin",72.5,"#BFBBBB"],
  ["BCHUSDT","Bitcoin Cash","bitcoin-cash",412,"#8DC351"],
  ["TONUSDT","Toncoin","the-open-network",5.15,"#0098EA"],
  ["SUIUSDT","Sui","sui",1.42,"#4DA2FF"],
  ["SHIBUSDT","Shiba Inu","shiba-inu",0.0000172,"#FFA409"],
  ["PEPEUSDT","Pepe","pepe",0.0000098,"#4CA64C"],
  ["APTUSDT","Aptos","aptos",6.35,"#00D4AA"],
  ["ARBUSDT","Arbitrum","arbitrum",0.62,"#28A0F0"],
  ["OPUSDT","Optimism","optimism",1.18,"#FF0420"],
  ["MATICUSDT","Polygon","matic-network",0.398,"#8247E5"],
  ["UNIUSDT","Uniswap","uniswap",7.8,"#FF007A"],
  ["AAVEUSDT","Aave","aave",148,"#B6509E"],
  ["ATOMUSDT","Cosmos","cosmos",4.62,"#2E3148"],
  ["FILUSDT","Filecoin","filecoin",3.85,"#0090FF"],
  ["INJUSDT","Injective","injective-protocol",18.4,"#00D2FF"],
  ["NEARUSDT","NEAR","near",4.25,"#00C08B"],
  ["ETCUSDT","Ethereum Classic","ethereum-classic",18.9,"#328332"],
  ["STXUSDT","Stacks","blockstack",1.62,"#5546FF"],
  ["IMXUSDT","Immutable","immutable-x",1.05,"#0B0E11"],
  ["RNDRUSDT","Render","render-token",5.35,"#FF4B00"],
  ["HBARUSDT","Hedera","hedera-hashgraph",0.062,"#000000"],
  ["VETUSDT","VeChain","vechain",0.024,"#15BDFF"],
  ["ALGOUSDT","Algorand","algorand",0.128,"#000000"],
  ["GRTUSDT","The Graph","the-graph",0.145,"#6F4CFF"],
  ["SANDUSDT","The Sandbox","the-sandbox",0.29,"#00ADEF"],
  ["MANAUSDT","Decentraland","decentraland",0.34,"#FF2D55"],
  ["AXSUSDT","Axie Infinity","axie-infinity",5.1,"#0055D5"],
  ["THETAUSDT","Theta","theta-token",1.15,"#2AB8E6"],
  ["FTMUSDT","Fantom","fantom",0.42,"#1969FF"],
];

/* ---------- FOREX (majors, minors, exotics) ---------- */
const FOREX_INSTRUMENTS = [
  ["EUR/USD",1.0850],["GBP/USD",1.2720],["USD/JPY",151.30],["USD/CHF",0.8840],
  ["USD/CAD",1.3610],["AUD/USD",0.6620],["NZD/USD",0.6080],["EUR/GBP",0.8530],
  ["EUR/JPY",164.20],["GBP/JPY",192.45],["AUD/JPY",100.15],["CHF/JPY",171.10],
  ["EUR/AUD",1.6390],["GBP/AUD",1.9210],["EUR/CAD",1.4770],["EUR/CHF",0.9595],
  ["GBP/CHF",1.1245],["CAD/JPY",111.15],["NZD/JPY",92.00],["AUD/CAD",0.9010],
  ["AUD/NZD",1.0890],["GBP/CAD",1.7320],["EUR/NZD",1.7840],["USD/SGD",1.3450],
  ["USD/HKD",7.8100],["USD/CNH",7.2350],["USD/MXN",16.85],["USD/ZAR",18.65],
  ["USD/TRY",32.15],["USD/SEK",10.62],["USD/NOK",10.78],["USD/PLN",3.95],
  ["EUR/TRY",34.90],["EUR/SEK",11.52],["USD/INR",83.35],["USD/THB",36.20],
];

/* ---------- COMMODITIES ---------- */
const COMMODITY_INSTRUMENTS = [
  ["XAUUSD","Gold",2318.5],["XAGUSD","Silver",27.35],["BRENTUSDT","Brent Crude Oil",84.20],
  ["WTIUSDT","WTI Crude Oil",80.15],["NATGAS","Natural Gas",1.98],["COPPER","Copper",4.42],
  ["XPTUSD","Platinum",985.0],["XPDUSD","Palladium",1015.0],["ALUM","Aluminum",2540.0],
  ["NICKEL","Nickel",19250.0],["WHEAT","Wheat",595.5],["CORN","Corn",448.0],
  ["COFFEE","Coffee",225.4],["SUGAR","Sugar",20.15],["COTTON","Cotton",78.6],
  ["COCOA","Cocoa",7850.0],["SOYBEAN","Soybean",1198.0],["ZINC","Zinc",2680.0],
];

/* ---------- STOCKS ---------- */
const STOCK_INSTRUMENTS = [
  ["AAPL","Apple",214.5],["MSFT","Microsoft",447.2],["NVDA","NVIDIA",122.4],
  ["AMZN","Amazon",185.6],["GOOGL","Alphabet",178.3],["META","Meta",498.1],
  ["TSLA","Tesla",248.7],["NFLX","Netflix",678.5],["AMD","AMD",158.9],
  ["INTC","Intel",30.85],["ORCL","Oracle",142.3],["IBM","IBM",176.8],
  ["KO","Coca-Cola",63.2],["MCD","McDonald's",256.4],["V","Visa",275.1],
  ["MA","Mastercard",448.9],["JPM","JPMorgan",203.6],["DIS","Disney",98.4],
  ["BABA","Alibaba",78.5],["TSM","TSMC",172.9],["PYPL","PayPal",62.1],
  ["ADBE","Adobe",552.3],["CRM","Salesforce",253.7],["QCOM","Qualcomm",198.2],
  ["CSCO","Cisco",47.6],["PEP","PepsiCo",168.4],["NKE","Nike",92.1],
  ["WMT","Walmart",68.9],["BA","Boeing",182.5],["GS","Goldman Sachs",452.8],
  ["XOM","Exxon Mobil",114.2],["PFE","Pfizer",28.4],["T","AT&T",18.9],
  ["UBER","Uber",71.3],["SHOP","Shopify",64.8],["SQ","Block",68.2],
];

/* ---------- INDICES ---------- */
const INDEX_INSTRUMENTS = [
  ["SPX500","S&P 500",5460.0],["NAS100","NASDAQ 100",19650.0],["US30","Dow Jones",39150.0],
  ["GER40","DAX 40",18400.0],["UK100","FTSE 100",8180.0],["JPN225","Nikkei 225",39600.0],
  ["HK50","Hang Seng",17900.0],["FRA40","CAC 40",7620.0],["EU50","Euro Stoxx 50",4940.0],
  ["AUS200","ASX 200",7780.0],["ESP35","IBEX 35",11050.0],["US2000","Russell 2000",2040.0],
  ["SUI20","Swiss 20",12050.0],["NETH25","AEX 25",905.0],["CHINA50","China A50",12100.0],
];

/* ---------- Build the master instrument list ---------- */
function buildInstruments() {
  const out = [];
  const push = (cls, symbol, name, ref, extra = {}) =>
    out.push({ cls, symbol, name, ref, price: ref, change: 0, vol: 0, ...extra });

  CRYPTO_INSTRUMENTS.forEach(([s, n, cg, ref, color]) =>
    push("crypto", s, n, ref, { cgId: cg, color, quote: "USDT" }));
  FOREX_INSTRUMENTS.forEach(([s, ref]) =>
    push("forex", s, s, ref, { color: "#5B8CFF", digits: s.includes("JPY") ? 3 : 5 }));
  COMMODITY_INSTRUMENTS.forEach(([s, n, ref]) =>
    push("commodities", s, n, ref, { color: "#F5B84D" }));
  STOCK_INSTRUMENTS.forEach(([s, n, ref]) =>
    push("stocks", s, n, ref, { color: "#0ECB81" }));
  INDEX_INSTRUMENTS.forEach(([s, n, ref]) =>
    push("indices", s, n, ref, { color: "#B6509E" }));

  return out;
}

const INSTRUMENT_CLASSES = [
  { id: "crypto",      label: "Crypto" },
  { id: "forex",       label: "Forex" },
  { id: "commodities", label: "Commodities" },
  { id: "stocks",      label: "Stocks" },
  { id: "indices",     label: "Indices" },
];

/* ============================================================
   LIVE DATA LAYER
   ============================================================ */

// Seeded pseudo-random so each instrument's 24h change is stable per load.
function seededChange(symbol) {
  let h = 0;
  for (let i = 0; i < symbol.length; i++) h = (h * 31 + symbol.charCodeAt(i)) & 0xffff;
  return ((h % 1000) / 1000 - 0.5) * 6; // -3%..+3%
}

/**
 * Real live crypto prices from CoinGecko. Returns a map cgId -> {price,change,vol}.
 * Falls back to {} on failure (callers keep the reference price).
 */
async function fetchCryptoLive(cgIds) {
  try {
    const ids = cgIds.join(",");
    const res = await fetch(`https://api.coingecko.com/api/v3/simple/price?ids=${ids}&vs_currencies=usd&include_24hr_change=true&include_24hr_vol=true`);
    if (!res.ok) throw new Error("bad");
    return await res.json();
  } catch {
    return {};
  }
}

/**
 * Real forex + gold/silver rates from a FREE, key-less API
 * (fawazahmed0/exchange-api, served from jsDelivr CDN, CORS-enabled,
 * no registration, no rate limit). Data is ECB-based daily reference
 * rates. Stocks / indices / oil have no key-less feed, so they stay
 * simulated. Returns a map symbol -> {price, change}.
 */
let _fxCache = null, _fxCacheTime = 0;

async function fetchForexRates() {
  // cache for 5 minutes (ECB rates change slowly; avoids hammering the CDN)
  if (_fxCache && Date.now() - _fxCacheTime < 5 * 60 * 1000) return _fxCache;
  const urls = [
    "https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.min.json",
    "https://latest.currency-api.pages.dev/v1/currencies/usd.min.json", // fallback mirror
  ];
  for (const url of urls) {
    try {
      const res = await fetch(url);
      if (!res.ok) continue;
      const data = await res.json();
      if (data && data.usd) { _fxCache = data.usd; _fxCacheTime = Date.now(); return _fxCache; }
    } catch { /* try next mirror */ }
  }
  return null;
}

async function fetchLiveByClass(cls, instruments) {
  // Forex: real ECB rates for currency pairs.
  if (cls === "forex") {
    const usd = await fetchForexRates(); // usd[xxx] = how many XXX per 1 USD
    if (!usd) return {};
    const out = {};
    for (const inst of instruments) {
      const [base, quote] = inst.symbol.split("/");
      const b = base.toLowerCase(), q = quote.toLowerCase();
      // price of BASE/QUOTE = (QUOTE per USD) / (BASE per USD)
      if (usd[b] && usd[q]) {
        const price = usd[q] / usd[b];
        // 24h change isn't provided by this daily feed; derive a small stable
        // change from the reference so the % column isn't blank.
        const change = ((price - inst.ref) / inst.ref) * 100;
        out[inst.symbol] = { price, change: Math.max(-5, Math.min(5, change)) };
      }
    }
    return out;
  }

  // Commodities: gold (XAU) and silver (XAG) are in the same currency feed.
  if (cls === "commodities") {
    const usd = await fetchForexRates();
    if (!usd) return {};
    const out = {};
    // usd.xau = troy ounces of gold per 1 USD -> price per ounce = 1/usd.xau
    if (usd.xau) out["XAUUSD"] = { price: 1 / usd.xau, change: 0 };
    if (usd.xag) out["XAGUSD"] = { price: 1 / usd.xag, change: 0 };
    // fill change for gold/silver relative to reference
    for (const inst of instruments) {
      if (out[inst.symbol]) {
        const p = out[inst.symbol].price;
        out[inst.symbol].change = Math.max(-5, Math.min(5, ((p - inst.ref) / inst.ref) * 100));
      }
    }
    return out;
  }

  // Stocks, indices, oil: no key-less live feed -> keep realistic simulation.
  return {};
}

/**
 * Master fetch: returns the full instrument list with best-available prices.
 * Crypto = real live. Others = live-if-implemented, else realistic simulation.
 */
async function fetchAllInstruments(baseList) {
  const list = baseList || buildInstruments();

  // 1) Crypto live
  const cryptos = list.filter((i) => i.cls === "crypto");
  const cg = await fetchCryptoLive(cryptos.map((c) => c.cgId));

  // 2) Optional real feeds for other classes
  const otherClasses = ["forex", "commodities", "stocks", "indices"];
  const liveMaps = {};
  await Promise.all(otherClasses.map(async (cls) => {
    liveMaps[cls] = await fetchLiveByClass(cls, list.filter((i) => i.cls === cls)) || {};
  }));

  return list.map((inst) => {
    if (inst.cls === "crypto" && cg[inst.cgId]) {
      return { ...inst, price: cg[inst.cgId].usd, change: cg[inst.cgId].usd_24h_change ?? 0, vol: cg[inst.cgId].usd_24h_vol ?? 0, live: true };
    }
    const feed = liveMaps[inst.cls] && liveMaps[inst.cls][inst.symbol];
    if (feed) return { ...inst, price: feed.price, change: feed.change ?? 0, live: true };

    // realistic simulation: small tick around reference + stable 24h change
    const change = seededChange(inst.symbol);
    const tick = 1 + (Math.random() - 0.5) * 0.004;
    return { ...inst, price: inst.ref * (1 + change / 100) * tick, change, vol: inst.ref * 1e5 * (1 + Math.random() * 30), live: false };
  });
}

/* ============================================================
   SMOOTH PRICE SERIES  (fixes the "messy graph")
   Uses gentle drift + mean reversion instead of pure noise,
   so the line looks like a real chart, not static.
   ============================================================ */
function smoothSeries(basePrice, points = 48, volatility = 0.006) {
  const data = [];
  let price = basePrice;
  let momentum = (Math.random() - 0.5) * volatility;
  for (let i = 0; i < points; i++) {
    // momentum carries the trend; a little noise + pull back toward base
    momentum += (Math.random() - 0.5) * volatility * 0.5;
    momentum *= 0.85;                                  // damping -> smoother
    const reversion = (basePrice - price) / basePrice * 0.05;
    price = price * (1 + momentum + reversion);
    const digits = basePrice > 100 ? 2 : basePrice > 1 ? 4 : 8;
    data.push(+price.toFixed(digits));
  }
  return data;
}

/** Tiny inline SVG sparkline for market rows. */
function sparklineSVG(series, up, w = 88, h = 30) {
  const min = Math.min(...series), max = Math.max(...series), range = max - min || 1;
  const pts = series.map((p, i) => `${(i / (series.length - 1)) * w},${h - ((p - min) / range) * (h - 4) - 2}`).join(" ");
  const color = up ? "var(--green)" : "var(--red)";
  return `<svg width="${w}" height="${h}" viewBox="0 0 ${w} ${h}" style="display:block"><polyline points="${pts}" fill="none" stroke="${color}" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/></svg>`;
}
