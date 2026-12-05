/* ==========================================================================
   Kingdom Key retail POS — integrated screen
   ========================================================================== */
(function () {
  'use strict';

  var DATA = window.KK_DATA;
  var PRODUCTS = DATA.PRODUCTS || [];
  var CUSTOMERS = DATA.CUSTOMERS || [];
  var CATEGORIES = DATA.CATEGORIES || [];
  var DASHBOARD = DATA.DASHBOARD || {};
  var STORE = DATA.STORE || {};
  var VAT_RATE = Number(DATA.VAT_RATE || 0);
  var BUSINESS_ID = DATA.BUSINESS_ID || 'default';
  var CURRENCY_SYMBOL = STORE.currency_symbol || STORE.currency || 'MWK';
  var STORE_KEY = 'kk-pos-v2-' + BUSINESS_ID;

  if (!CUSTOMERS.length) {
    CUSTOMERS = [{ id: 'walkin', name: 'Walk-in customer', initials: 'W', phone: 'No phone number', location: 'Point of sale', type: 'walk-in', limit: 0, outstanding: 0 }];
  }
  if (!CATEGORIES.length) {
    CATEGORIES = [{ id: 'all', label: 'All products', short: 'All' }];
  }

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  }

  function money(value) {
    return CURRENCY_SYMBOL + ' ' + Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function money0(value) {
    return CURRENCY_SYMBOL + ' ' + Math.round(Number(value || 0)).toLocaleString('en-US');
  }
  function price0(value) {
    return CURRENCY_SYMBOL + ' ' + Math.round(Number(value || 0)).toLocaleString('en-US');
  }
  function compactMoney(value) {
    var n = Number(value || 0);
    if (n >= 1000000) return CURRENCY_SYMBOL + ' ' + (n / 1000000).toFixed(2).replace(/\.00$/, '') + 'm';
    if (n >= 1000) return CURRENCY_SYMBOL + ' ' + Math.round(n / 1000) + 'k';
    return CURRENCY_SYMBOL + ' ' + Math.round(n);
  }
  function num(value) { return Number(value || 0).toLocaleString('en-US'); }
  function parseMoney(value) {
    var n = Number(String(value || '').replace(/[^0-9.]/g, ''));
    return isFinite(n) ? n : 0;
  }
  function plural(qty, unit) { return qty + ' ' + (qty === 1 ? unit : unit + 's'); }

  function productById(id) { return PRODUCTS.find(function (p) { return String(p.id) === String(id); }); }
  function customerById(id) { return CUSTOMERS.find(function (c) { return String(c.id) === String(id); }) || CUSTOMERS[0]; }
  function categoryById(id) { return CATEGORIES.find(function (c) { return c.id === id; }) || CATEGORIES[0] || { id: 'all', label: 'All products', short: 'All' }; }

  function icon(name, cls) {
    return '<svg class="' + (cls || 'ic') + '" aria-hidden="true"><use href="#i-' + name + '"></use></svg>';
  }

  function avatarTone(id) {
    var order = ['', 'avatar--warm', 'avatar--cool', 'avatar--plum', 'avatar--teal'];
    var index = CUSTOMERS.findIndex(function (c) { return String(c.id) === String(id); });
    return order[(index < 0 ? 0 : index) % order.length];
  }
  function avatar(customer, size) {
    return '<span class="avatar ' + (size || '') + ' ' + avatarTone(customer.id) + '">' + esc(customer.initials) + '</span>';
  }

  var METHOD_LABEL = { cash: 'Cash', mobile: 'Mobile money', card: 'Card', credit: 'Credit account' };
  function methodLabel(method) { return METHOD_LABEL[method] || 'Cash'; }
  function methodPill(method) {
    var tone = method === 'credit' ? 'pill--credit' : method === 'mobile' ? 'pill--mobile' : method === 'card' ? 'pill--card' : 'pill--paid';
    return '<span class="pill ' + tone + '">' + methodLabel(method) + '</span>';
  }
  function stockPill(product) {
    var stock = stockOf(product.id);
    if (stock <= 0) return '<span class="pill pill--out">Out of stock</span>';
    if (stock <= product.lowAt) return '<span class="pill pill--low">Low stock</span>';
    return '<span class="pill pill--ok">In stock</span>';
  }

  function fmtDate(iso) {
    return new Date(iso).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
  }
  function fmtTime(iso) {
    return new Date(iso).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
  }
  function orderWhen(iso) {
    var d = new Date(iso);
    var now = new Date();
    var sameDay = d.toDateString() === now.toDateString();
    if (sameDay) return 'Today, ' + fmtTime(iso);
    var yesterday = new Date(now.getTime() - 86400000);
    if (d.toDateString() === yesterday.toDateString()) return 'Yesterday, ' + fmtTime(iso);
    return fmtDate(iso) + ', ' + fmtTime(iso);
  }
  function fmtDateTime(iso) {
    return new Date(iso).toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  }

  /* ---------- State ------------------------------------------------------ */

  function stockMap() {
    var map = {};
    PRODUCTS.forEach(function (p) { map[p.id] = p.stock; });
    return map;
  }

  function buildOrder(raw) {
    var items = (raw.items || []).map(function (item) {
      var p = productById(item.productId);
      if (!p && !item.name) return null;
      return {
        productId: p ? p.id : item.productId,
        name: item.name || p.name,
        qty: Number(item.qty),
        price: item.price != null ? Number(item.price) : p.price,
        unit: item.unit || p.unit,
        cat: item.cat || p.cat
      };
    }).filter(Boolean);
    var total = raw.total != null
      ? Number(raw.total)
      : items.reduce(function (sum, item) { return sum + item.price * item.qty; }, 0);
    return {
      id: raw.id,
      customerId: raw.customerId,
      customerName: raw.customerName || customerById(raw.customerId).name,
      date: raw.date,
      method: raw.method,
      status: raw.status || (raw.method === 'credit' ? 'Credit' : 'Paid'),
      reference: raw.reference || '',
      change: raw.change || 0,
      cashReceived: raw.cashReceived || 0,
      items: items,
      itemCount: items.reduce(function (sum, item) { return sum + item.qty; }, 0),
      total: total
    };
  }

  function defaultCustomerId() {
    var walkIn = CUSTOMERS.find(function (c) { return c.type === 'walk-in'; });
    return walkIn ? walkIn.id : CUSTOMERS[0].id;
  }

  function outstandingMap() {
    var map = {};
    CUSTOMERS.forEach(function (c) { map[c.id] = c.outstanding || 0; });
    return map;
  }

  function defaultState() {
    return {
      version: 1,
      cart: {},
      customerId: defaultCustomerId(),
      stock: stockMap(),
      outstanding: outstandingMap(),
      orders: (DATA.SEED_ORDERS || []).map(buildOrder),
      seq: 844
    };
  }

  function loadState() {
    var base = defaultState();
    try {
      var saved = JSON.parse(localStorage.getItem(STORE_KEY) || 'null');
      if (!saved || saved.version !== 1) return base;
      if (saved.cart && typeof saved.cart === 'object') base.cart = saved.cart;
      if (saved.customerId != null && CUSTOMERS.some(function (c) { return String(c.id) === String(saved.customerId); })) {
        base.customerId = saved.customerId;
      }
      if (saved.seq) base.seq = saved.seq;
    } catch (err) { /* fall back to server data */ }
    return base;
  }

  function saveState() {
    try { localStorage.setItem(STORE_KEY, JSON.stringify(state)); } catch (err) { /* local cart storage can fail */ }
  }

  var state = loadState();
  var appearance = window.KKTheme.read();
  var ui = {
    posQuery: '',
    posCat: 'all',
    invQuery: '',
    invTab: 'all',
    invSort: 'name',
    orderQuery: '',
    orderTab: 'all',
    customerQuery: '',
    customerTarget: null
  };

  function stockOf(id) { return Number(state.stock[id] || 0); }
  function isOut(product) { return stockOf(product.id) <= 0; }
  function isLow(product) { var s = stockOf(product.id); return s > 0 && s <= product.lowAt; }
  function lowProducts() { return PRODUCTS.filter(isLow); }
  function outProducts() { return PRODUCTS.filter(isOut); }

  function cartEntries() {
    return Object.keys(state.cart).map(function (id) {
      return { product: productById(id), qty: Number(state.cart[id]) };
    }).filter(function (entry) { return entry.product && entry.qty > 0 && stockOf(entry.product.id) > 0; });
  }
  function cartCount() {
    return cartEntries().reduce(function (sum, entry) { return sum + entry.qty; }, 0);
  }
  function cartSubtotal() {
    return cartEntries().reduce(function (sum, entry) { return sum + entry.product.price * entry.qty; }, 0);
  }
  function vatIncluded() { var total = cartSubtotal(); return total - total / (1 + VAT_RATE); }
  function cartCustomer() { return customerById(state.customerId); }

  function lowCount() { return lowProducts().length; }
  function outCount() { return outProducts().length; }
  function outstandingOf(customer) { return Number(state.outstanding[customer.id] || 0); }

  function creditCustomers() {
    return CUSTOMERS.filter(function (c) { return outstandingOf(c) > 0; });
  }

  /* ---------- Icons + shell --------------------------------------------- */

  function injectIcons() {
    var ns = 'http://www.w3.org/2000/svg';
    var sprite = document.createElementNS(ns, 'svg');
    sprite.setAttribute('class', 'icon-sprite');
    sprite.setAttribute('aria-hidden', 'true');
    sprite.setAttribute('focusable', 'false');
    Object.keys(window.KK_ICONS).forEach(function (name) {
      var symbol = document.createElementNS(ns, 'symbol');
      symbol.setAttribute('id', 'i-' + name);
      symbol.setAttribute('viewBox', '0 0 24 24');
      symbol.setAttribute('fill', 'none');
      symbol.innerHTML = window.KK_ICONS[name];
      sprite.appendChild(symbol);
    });
    document.body.insertBefore(sprite, document.body.firstChild);
  }

  var ROUTES = {
    overview: { title: 'Overview', doc: 'Overview' },
    pos: { title: 'New sale', doc: 'New sale' },
    inventory: { title: 'Inventory', doc: 'Inventory' },
    orders: { title: 'Orders', doc: 'Orders' },
    settings: { title: 'Settings', doc: 'Settings' }
  };

  function parseRoute() {
    var raw = location.hash.replace(/^#\/?/, '') || 'overview';
    var bits = raw.split('?');
    var segments = bits[0].split('/');
    return {
      name: segments[0] || 'overview',
      sub: segments[1] || '',
      params: new URLSearchParams(bits[1] || '')
    };
  }

  function currentRouteName() {
    var name = parseRoute().name;
    return ROUTES[name] ? name : 'overview';
  }

  function updateShell(route) {
    var meta = ROUTES[route] || ROUTES.overview;
    $('#page-title').textContent = meta.title;
    document.title = meta.doc + ' · ' + (STORE.name || 'POS');
    $$('[data-nav]').forEach(function (link) {
      var active = link.getAttribute('data-nav') === route;
      link.classList.toggle('is-active', active);
      if (active) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
    closeMenu();
    syncBadges();
  }

  function syncBadges() {
    var count = cartCount();
    ['nav-cart-count', 'bottom-cart-count'].forEach(function (id) {
      var el = document.getElementById(id);
      if (!el) return;
      el.textContent = count > 99 ? '99+' : String(count);
      el.hidden = count === 0;
    });
    var low = document.getElementById('nav-low-count');
    if (low) {
      low.textContent = String(lowCount());
      low.hidden = lowCount() === 0;
    }
  }

  function openMenu() {
    $('#sidebar').classList.add('is-open');
    var scrim = $('.sidebar-scrim');
    scrim.hidden = false;
    document.body.classList.add('menu-open');
    var btn = $('[data-action="open-menu"]');
    if (btn) btn.setAttribute('aria-expanded', 'true');
  }
  function closeMenu() {
    $('#sidebar').classList.remove('is-open');
    var scrim = $('.sidebar-scrim');
    if (scrim) scrim.hidden = true;
    document.body.classList.remove('menu-open');
    var btn = $('[data-action="open-menu"]');
    if (btn) btn.setAttribute('aria-expanded', 'false');
  }

  var toastTimer = null;
  function toast(message) {
    var el = $('#toast');
    if (!el) return;
    el.textContent = message;
    el.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('is-visible'); }, 2400);
  }

  function navigate(route) {
    if (('#' + route) === location.hash) {
      renderRoute();
      return;
    }
    location.hash = route.replace(/^#?\/?/, '/');
  }

  /* ---------- Chart helpers --------------------------------------------- */

  function sparkline(values) {
    var w = 82, h = 28, pad = 2;
    if (!values || !values.length) values = [0, 0];
    if (values.length === 1) values = [values[0], values[0]];
    var min = Math.min.apply(null, values);
    var max = Math.max.apply(null, values);
    var span = max - min || 1;
    var points = values.map(function (v, i) {
      var x = pad + i * ((w - pad * 2) / (values.length - 1));
      var y = h - pad - ((v - min) / span) * (h - pad * 2);
      return [x, y];
    });
    var line = points.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' ');
    var area = line + ' L ' + points[points.length - 1][0].toFixed(1) + ' ' + h + ' L ' + points[0][0].toFixed(1) + ' ' + h + ' Z';
    return '<svg class="spark" viewBox="0 0 ' + w + ' ' + h + '" aria-hidden="true"><path class="spark-area" d="' + area + '"/><path d="' + line + '"/></svg>';
  }

  function areaChart(values, labels) {
    var W = 720, H = 246, PL = 42, PR = 12, PT = 12, PB = 26;
    if (!values || !values.length) values = [0, 0, 0, 0, 0, 0, 0];
    if (!labels || !labels.length) labels = values.map(function () { return ''; });
    if (values.length === 1) {
      values = [values[0], values[0]];
      labels = [labels[0] || '', labels[0] || ''];
    }
    var max = Math.ceil(Math.max.apply(null, values.concat([1])) / 200000) * 200000 || 1;
    var innerW = W - PL - PR;
    var innerH = H - PT - PB;
    var points = values.map(function (v, i) {
      var x = PL + (innerW * i) / (values.length - 1);
      var y = PT + innerH - (v / max) * innerH;
      return [x, y];
    });
    var line = points.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' ');
    var area = line + ' L ' + points[points.length - 1][0].toFixed(1) + ' ' + (PT + innerH) + ' L ' + points[0][0].toFixed(1) + ' ' + (PT + innerH) + ' Z';
    var peak = values.indexOf(Math.max.apply(null, values));
    var grid = '';
    var ticks = [0, 0.25, 0.5, 0.75, 1];
    ticks.forEach(function (tick) {
      var y = PT + innerH - tick * innerH;
      var label = tick === 0 ? '0' : (max * tick >= 1000000 ? (max * tick / 1000000).toFixed(max * tick % 1000000 ? 1 : 0) + 'm' : Math.round(max * tick / 1000) + 'k');
      grid += '<line class="grid-line" x1="' + PL + '" y1="' + y + '" x2="' + (W - PR) + '" y2="' + y + '"/>' +
        '<text class="axis-label" x="' + (PL - 8) + '" y="' + (y + 3.5) + '" text-anchor="end">' + label + '</text>';
    });
    var pointsMarkup = points.map(function (p, i) {
      return '<circle class="point' + (i === peak ? ' point--peak' : '') + '" cx="' + p[0].toFixed(1) + '" cy="' + p[1].toFixed(1) + '" r="' + (i === peak ? 4 : 3) + '"/>';
    }).join('');
    var labelsMarkup = labels.map(function (label, i) {
      var x = PL + (innerW * i) / (labels.length - 1);
      return '<text class="axis-label" x="' + x.toFixed(1) + '" y="' + (H - 7) + '" text-anchor="middle">' + label + '</text>';
    }).join('');
    return '<svg class="chart-svg" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Collections by day for this week">' +
      '<defs><linearGradient id="chart-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="var(--brand)" stop-opacity=".22"/><stop offset="100%" stop-color="var(--brand)" stop-opacity="0"/></linearGradient></defs>' +
      grid +
      '<path class="area" d="' + area + '"/>' +
      '<path class="line" d="' + line + '"/>' +
      pointsMarkup + labelsMarkup +
      '</svg>';
  }

  /* ---------- Overview --------------------------------------------------- */

  function orderRows(orders) {
    return orders.map(function (order) {
      return '<tr>' +
        '<td><span class="cell-strong order-code">' + esc(order.id) + '</span><span class="order-date">' + esc(orderWhen(order.date)) + '</span></td>' +
        '<td><span class="cell-strong">' + esc(order.customerName) + '</span><span class="cell-sub">' + order.itemCount + ' item' + (order.itemCount === 1 ? '' : 's') + '</span></td>' +
        '<td class="num cell-strong">' + price0(order.total) + '</td>' +
        '<td>' + methodPill(order.method) + '</td>' +
        '<td class="actions"><button class="icon-btn" type="button" data-order="' + esc(order.id) + '" aria-label="View order ' + esc(order.id) + '">' + icon('chevron-right') + '</button></td>' +
      '</tr>';
    }).join('');
  }

  function orderCards(orders) {
    return orders.map(function (order) {
      var first = productById(order.items[0].productId) || {};
      var cat = categoryById(first.cat).id;
      return '<article class="list-card">' +
        '<div class="list-card-top">' +
          '<span class="mini-thumb cat-' + cat + '">' + icon(productIcon(first)) + '</span>' +
          '<div class="list-card-copy"><strong>' + esc(order.customerName) + '</strong><span>' + esc(order.id) + ' · ' + esc(orderWhen(order.date)) + '</span></div>' +
          methodPill(order.method) +
        '</div>' +
        '<div class="list-card-meta"><span class="muted">' + order.itemCount + ' item' + (order.itemCount === 1 ? '' : 's') + '</span><span class="money">' + price0(order.total) + '</span></div>' +
        '<div class="list-card-foot"><span class="muted">' + esc(order.reference || 'No reference') + '</span><button class="btn btn--secondary btn--sm" type="button" data-order="' + esc(order.id) + '" aria-label="View order ' + esc(order.id) + '">View order</button></div>' +
      '</article>';
    }).join('');
  }

  function categoryIcon(cat) {
    return cat === 'seed' ? 'sprout' : cat === 'crop' ? 'spray' : cat === 'hardware' ? 'tools' : 'bag';
  }

  /* Distinct silhouettes and pack labels keep products recognisable at the counter. */
  var PRODUCT_THUMBS = {
    p1: { icon: 'bag', label: '42.5N' },
    p2: { icon: 'bag', label: '32.5R' },
    p3: { icon: 'box', label: '28G' },
    p4: { icon: 'sprout', label: 'SC 403' },
    p5: { icon: 'sprout', label: 'SC 719' },
    p6: { icon: 'sprout', label: 'SC 627' },
    p7: { icon: 'leaf', label: 'Soya' },
    p8: { icon: 'box', label: 'NPK' },
    p9: { icon: 'bag', label: 'Urea' },
    p10: { icon: 'spray', label: '500 ml' },
    p11: { icon: 'spray', label: '1 L' },
    p12: { icon: 'spray', label: '16 L' },
    p13: { icon: 'cart', label: 'Steel' },
    p14: { icon: 'leaf', label: '10 L' },
    p15: { icon: 'tools', label: 'Hoe' }
  };

  function productIcon(product) {
    var thumb = product && PRODUCT_THUMBS[product.id];
    return thumb ? thumb.icon : categoryIcon(product ? product.cat : 'cement');
  }

  function productLabel(product) {
    var thumb = product && PRODUCT_THUMBS[product.id];
    return thumb ? thumb.label : categoryById(product ? product.cat : 'cement').short;
  }

  function delta(value) {
    if (value === null || value === undefined || !isFinite(value)) return null;
    return { text: (value >= 0 ? '+' : '') + Number(value).toFixed(1) + '%', up: value >= 0 };
  }

  function greeting() {
    var hour = new Date().getHours();
    return hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
  }

  function todayLabel() {
    return new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
  }

  function firstName(name) {
    return String(name || '').trim().split(/\s+/)[0] || 'there';
  }

  function viewOverview() {
    var lowList = lowProducts();
    var outList = outProducts();
    var low = lowList.length;
    var out = outList.length;
    var credit = creditCustomers();
    var creditTotal = credit.reduce(function (sum, c) { return sum + outstandingOf(c); }, 0);
    var recent = state.orders.slice(0, 5);
    var topProducts = DASHBOARD.topProducts || [];
    var chart = DASHBOARD.chart || { values: [], labels: [] };
    var topMax = Math.max.apply(null, topProducts.map(function (p) { return p.revenue; }).concat([1]));
    var collectedDelta = delta(DASHBOARD.collected_delta);
    var ordersDelta = delta(DASHBOARD.orders_delta);
    var averageDelta = delta(DASHBOARD.average_delta);

    var metrics = [
      { label: 'Collected this week', value: compactMoney(DASHBOARD.collected), delta: collectedDelta, sub: 'vs last week', lead: true, icon: 'banknote', spark: chart.values },
      { label: 'Orders fulfilled', value: num(DASHBOARD.orders), delta: ordersDelta, sub: 'this week', icon: 'receipt' },
      { label: 'Average basket', value: compactMoney(DASHBOARD.average), delta: averageDelta, sub: 'per order', icon: 'cart' },
      { label: 'Credit outstanding', value: compactMoney(creditTotal), delta: credit.length ? { text: credit.length + ' accounts', up: false } : null, sub: 'follow up', warn: true, icon: 'users' }
    ];

    var metricHtml = metrics.map(function (m) {
      var deltaHtml = '';
      if (m.delta) {
        deltaHtml = '<span class="delta' + (m.warn || !m.delta.up ? ' delta--warn' : '') + '">' + icon(m.warn ? 'alert' : (m.delta.up ? 'trend-up' : 'trend-down')) + m.delta.text + '</span>';
      }
      return '<article class="card metric' + (m.lead ? ' metric--lead' : '') + '">' +
        '<div class="metric-top"><span class="metric-icon">' + icon(m.icon) + '</span><span class="metric-label">' + m.label + '</span></div>' +
        '<div class="metric-value">' + m.value + '</div>' +
        '<div class="metric-foot">' + deltaHtml + '<span class="delta-sub">' + m.sub + '</span></div>' +
        (m.lead ? sparkline(m.spark) : '') +
      '</article>';
    }).join('');

    var top = topProducts.map(function (item) {
      var product = productById(item.id);
      if (!product) return '';
      return '<div class="top-row">' +
        '<span class="mini-thumb cat-' + product.cat + '">' + icon(productIcon(product)) + '</span>' +
        '<div class="top-main"><div class="top-line"><strong>' + esc(product.name) + '</strong><span>' + price0(item.revenue) + '</span></div>' +
        '<div class="top-sub"><span class="progress"><span style="width:' + Math.round((item.revenue / topMax) * 100) + '%"></span></span><small>' + item.units + ' sold</small></div></div>' +
      '</div>';
    }).join('');

    if (!top) {
      top = '<p class="sub" style="margin:8px 0">No product sales recorded this week yet.</p>';
    }

    var lowHint = lowList.slice(0, 2).map(function (p) { return p.name; }).join(', ');
    if (low > 2) lowHint += ' and ' + (low - 2) + ' more';
    var outHint = outList.length ? outList[0].name : 'Nothing out of stock';

    return '<div class="page">' +
      '<div class="page-head">' +
        '<div class="page-head-copy"><h2>' + greeting() + ', ' + esc(firstName(STORE.cashier)) + '</h2>' +
        '<p class="sub">' + todayLabel() + ' · Here is how ' + esc(STORE.branch || 'the store') + ' is trading this week.</p></div>' +
        '<div class="page-actions"><button class="btn btn--secondary" type="button" data-action="range">' + icon('calendar') + 'This week</button>' +
        '<button class="btn btn--primary" type="button" data-route="pos">' + icon('plus') + 'New sale</button></div>' +
      '</div>' +
      '<div class="metric-grid">' + metricHtml + '</div>' +
      '<div class="dash-grid">' +
        '<div class="dash-col">' +
          '<section class="card revenue-card"><div class="card-head"><div><h3>Collections this week</h3><p>Paid sales across all payment methods</p></div>' + (collectedDelta ? '<span class="revenue-range">' + icon(collectedDelta.up ? 'trend-up' : 'trend-down') + collectedDelta.text + '</span>' : '') + '</div>' +
            '<div class="card-body"><div class="revenue-value">' + money0(DASHBOARD.collected) + '</div>' +
            '<div class="revenue-meta"><span class="pill pill--paid">' + icon('check') + 'Paid sales</span><span>' + num(DASHBOARD.orders) + ' orders this week</span></div>' +
            '<div class="chart-wrap">' + areaChart(chart.values, chart.labels) + '</div>' +
            '<div class="chart-legend"><span><i class="legend-dot"></i>Daily collections</span></div></div></section>' +
          '<section class="card recent-card"><div class="card-head"><div><h3>Recent orders</h3><p>Completed at ' + esc(STORE.register || 'the register') + '</p></div><a class="btn btn--ghost btn--sm head-action" href="#/orders">View all ' + icon('chevron-right') + '</a></div>' +
            '<div class="card-body"><div class="table-wrap recent-table-wrap"><table class="data-table recent-table"><thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col" class="num">Total</th><th scope="col">Method</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>' + orderRows(recent) + '</tbody></table></div>' +
            '<div class="recent-cards">' + orderCards(recent) + '</div></div></section>' +
        '</div>' +
        '<div class="dash-col">' +
          '<section class="card"><div class="card-head"><div><h3>Needs attention</h3><p>Stock and credit follow-ups</p></div><span class="pill pill--low">' + (low + out) + '</span></div><div class="card-body" style="padding-top:4px"><div class="attention-list">' +
            '<button class="attention-item tone-amber" type="button" data-route="inventory" data-inv="low"><span class="attention-icon">' + icon('alert') + '</span><span class="attention-copy"><strong>' + low + ' product' + (low === 1 ? '' : 's') + ' running low</strong><span>' + esc(lowHint || 'All stock levels are healthy') + '</span></span>' + icon('chevron-right') + '</button>' +
            '<button class="attention-item tone-plum" type="button" data-route="orders" data-order-tab="credit"><span class="attention-icon">' + icon('users') + '</span><span class="attention-copy"><strong>' + credit.length + ' credit payment' + (credit.length === 1 ? '' : 's') + ' due</strong><span>' + money0(creditTotal) + ' to follow up</span></span>' + icon('chevron-right') + '</button>' +
            '<button class="attention-item tone-rose" type="button" data-route="inventory" data-inv="out"><span class="attention-icon">' + icon('box') + '</span><span class="attention-copy"><strong>' + out + ' product' + (out === 1 ? '' : 's') + ' out of stock</strong><span>' + esc(outHint) + '</span></span>' + icon('chevron-right') + '</button>' +
          '</div></div></section>' +
          '<section class="card"><div class="card-head"><div><h3>Top products</h3><p>By revenue this week</p></div><a class="btn btn--ghost btn--sm head-action" href="#/inventory">Inventory ' + icon('chevron-right') + '</a></div><div class="card-body"><div class="top-list">' + top + '</div></div></section>' +
          '<section class="card"><div class="card-head"><div><h3>Quick actions</h3></div></div><div class="card-body"><div class="quick-strip">' +
            '<button class="quick-btn tone-brand" type="button" data-route="pos"><span class="quick-icon">' + icon('cart') + '</span><strong>Start a sale</strong><span>Open the till</span></button>' +
            '<button class="quick-btn tone-blue" type="button" data-action="export"><span class="quick-icon">' + icon('download') + '</span><strong>Export stock</strong><span>CSV snapshot</span></button>' +
            '<button class="quick-btn tone-plum" type="button" data-route="settings"><span class="quick-icon">' + icon('settings') + '</span><strong>Appearance</strong><span>Theme &amp; mode</span></button>' +
          '</div></div></section>' +
        '</div>' +
      '</div>' +
    '</div>';
  }

  var VIEWS = {
    overview: viewOverview
  };

  /* ---------- POS catalogue --------------------------------------------- */

  function filteredCatalogue() {
    var query = ui.posQuery.trim().toLowerCase();
    return PRODUCTS.filter(function (p) {
      if (ui.posCat !== 'all' && p.cat !== ui.posCat) return false;
      if (!query) return true;
      var haystack = (p.name + ' ' + p.sku + ' ' + p.note + ' ' + categoryById(p.cat).label).toLowerCase();
      return haystack.indexOf(query) > -1;
    });
  }

  function productCard(product) {
    var stock = stockOf(product.id);
    var out = stock <= 0;
    var low = stock > 0 && stock <= product.lowAt;
    var inCart = Number(state.cart[product.id] || 0);
    var stockText = out ? 'Out' : low ? stock + ' left' : stock + ' in stock';
    return '<button type="button" class="product-card cat-' + product.cat + (out ? ' is-out' : '') + (inCart ? ' is-in-cart' : '') + '" data-add-id="' + product.id + '"' + (out ? ' disabled' : '') + '>' +
      '<span class="sr-only">' + (out ? 'Out of stock: ' : 'Add ') + '</span>' +
      '<span class="prod-thumb cat-' + product.cat + '">' +
        '<span class="prod-cat">' + esc(productLabel(product)) + '</span>' +
        '<span class="stock-tag' + (out ? ' stock-tag--out' : low ? ' stock-tag--low' : '') + '">' + stockText + '</span>' +
        icon(productIcon(product)) +
      '</span>' +
      '<span class="prod-body">' +
        '<span class="prod-name">' + esc(product.name) + '</span>' +
        '<span class="prod-note">' + esc(product.note) + '</span>' +
        '<span class="prod-foot"><span class="prod-price">' + price0(product.price) + '</span>' +
        '<span class="prod-add">' + (inCart ? '<span class="prod-count">' + inCart + '</span>' : icon('plus')) + '</span></span>' +
      '</span>' +
    '</button>';
  }

  function catalogueMarkup() {
    var products = filteredCatalogue();
    if (!products.length) {
      return '<div class="empty-state"><span class="empty-art">' + icon('search') + '</span><strong>No products match</strong><p>Try a different search or choose another category.</p><button class="btn btn--secondary btn--sm" type="button" data-action="clear-pos-search">Clear search</button></div>';
    }
    return products.map(productCard).join('');
  }

  function cartCustomerMarkup() {
    var customer = cartCustomer();
    var hint = customer.type === 'walk-in' ? 'Add a customer for credit or a receipt' : customer.phone;
    return '<button class="cart-customer" type="button" data-customer-open="cart">' +
      avatar(customer, 'avatar--sm') +
      '<span class="customer-copy"><strong>' + esc(customer.name) + '</strong><span>' + esc(hint) + '</span></span>' +
      '<span class="change">' + (customer.type === 'walk-in' ? 'Add' : 'Change') + '</span>' +
    '</button>';
  }

  function cartLinesMarkup() {
    var entries = cartEntries();
    if (!entries.length) {
      return '<div class="cart-empty"><span class="empty-art">' + icon('cart') + '</span><strong>Your sale is empty</strong><p>Tap a product to add it. Stock limits are checked automatically.</p></div>';
    }
    return entries.map(function (entry) {
      var p = entry.product;
      var atMax = entry.qty >= stockOf(p.id);
      return '<div class="cart-line" data-line="' + p.id + '">' +
        '<span class="mini-thumb cat-' + p.cat + '">' + icon(productIcon(p)) + '</span>' +
        '<div class="line-main">' +
          '<div class="line-top"><span class="line-name">' + esc(p.name) + '</span><button class="line-remove" type="button" data-remove="' + p.id + '" aria-label="Remove ' + esc(p.name) + '">' + icon('trash') + '</button></div>' +
          '<div class="line-meta">' + price0(p.price) + ' / ' + esc(p.unit) + '</div>' +
          '<div class="line-foot"><span class="stepper">' +
            '<button type="button" data-qty="' + p.id + '" data-delta="-1" aria-label="Decrease quantity of ' + esc(p.name) + '">' + icon('minus') + '</button>' +
            '<span class="qty">' + entry.qty + '</span>' +
            '<button type="button" data-qty="' + p.id + '" data-delta="1" aria-label="Increase quantity of ' + esc(p.name) + '"' + (atMax ? ' disabled' : '') + '>' + icon('plus') + '</button>' +
          '</span><span class="line-total money">' + price0(p.price * entry.qty) + '</span></div>' +
        '</div>' +
      '</div>';
    }).join('');
  }

  function totalsMarkup() {
    var subtotal = cartSubtotal();
    var vat = vatIncluded();
    return '<div class="totals-row is-muted"><span>Subtotal (excl. VAT)</span><span class="money">' + money(subtotal - vat) + '</span></div>' +
      '<div class="totals-row is-muted"><span>VAT (16.5%)</span><span class="money">' + money(vat) + '</span></div>' +
      '<div class="totals-row is-grand"><span>Total payable</span><span class="money">' + money(subtotal) + '</span></div>';
  }

  function cartFootMarkup() {
    var empty = cartCount() === 0;
    return totalsMarkup() +
      '<button class="btn btn--primary btn-pay" type="button" data-pay' + (empty ? ' disabled' : '') + '>' +
        icon('banknote') + (empty ? 'Add items to pay' : 'Pay ' + price0(cartSubtotal())) +
      '</button>';
  }

  function paybarMarkup() {
    var empty = cartCount() === 0;
    return '<button class="paybar-summary" type="button" data-cart-open>' +
      '<span>' + (empty ? 'No items yet' : cartCount() + ' item' + (cartCount() === 1 ? '' : 's') + ' · review sale') + '</span>' +
      '<strong>' + (empty ? esc(CURRENCY_SYMBOL) + ' 0' : price0(cartSubtotal())) + '</strong></button>' +
      '<button class="btn btn--primary" type="button" data-pay' + (empty ? ' disabled' : '') + '>Pay ' + icon('arrow-right') + '</button>';
  }

  function cartMarkup() {
    return '<aside class="pos-cart" id="pos-cart" aria-label="Current sale">' +
      '<div class="cart-head"><div><h3>Current sale</h3><p id="cart-count-label"></p></div>' +
        '<div class="cart-head-actions">' +
          '<button class="icon-btn" type="button" data-clear-cart aria-label="Clear this sale">' + icon('trash') + '</button>' +
          '<button class="icon-btn cart-close" type="button" data-cart-close aria-label="Close cart">' + icon('x') + '</button>' +
        '</div></div>' +
      '<div id="cart-customer-slot"></div>' +
      '<div class="cart-lines" id="cart-lines"></div>' +
      '<div class="cart-foot" id="cart-foot"></div>' +
    '</aside>';
  }

  function viewPos() {
    var count = filteredCatalogue().length;
    var catPills = CATEGORIES.map(function (cat) {
      var n = cat.id === 'all' ? PRODUCTS.length : PRODUCTS.filter(function (p) { return p.cat === cat.id; }).length;
      return '<button class="chip' + (ui.posCat === cat.id ? ' is-active' : '') + '" type="button" data-cat="' + cat.id + '">' + esc(cat.label) + '<span class="count">' + n + '</span></button>';
    }).join('');

    return '<section class="pos">' +
      '<div class="pos-catalog">' +
        '<div class="pos-head"><div><h2>Build the sale</h2><p class="sub">Choose products, check stock, then take payment.</p></div>' +
          '<div class="pos-head-actions"><button class="btn btn--secondary btn--sm" type="button" data-cart-open>' + icon('cart') + '<span>Review sale</span></button></div></div>' +
        '<div class="pos-tools">' +
          '<div class="pos-search-row"><label class="search-field" for="pos-search">' + icon('search') +
            '<input class="input" id="pos-search" type="search" autocomplete="off" placeholder="Search products or SKU…" value="' + esc(ui.posQuery) + '"><kbd>/</kbd></label></div>' +
          '<div class="category-strip-wrap"><div class="category-strip" role="group" aria-label="Product categories">' + catPills + '</div></div>' +
        '</div>' +
        '<div class="catalog-meta"><span><strong id="product-count">' + count + '</strong> product' + (count === 1 ? '' : 's') + '</span><span>VAT inclusive · prices in ' + esc(STORE.currency || CURRENCY_SYMBOL) + '</span></div>' +
        '<div class="product-grid" id="product-grid">' + catalogueMarkup() + '</div>' +
      '</div>' +
      cartMarkup() +
      '<div class="pos-paybar" id="pos-paybar"></div>' +
    '</section>';
  }

  function renderCart() {
    if (!$('#pos-cart')) return;
    var count = cartCount();
    var customer = cartCustomer();
    var label = $('#cart-count-label');
    if (label) label.textContent = count ? count + ' item' + (count === 1 ? '' : 's') + ' · ' + customer.name : 'No items yet';
    var slot = $('#cart-customer-slot');
    if (slot) slot.innerHTML = cartCustomerMarkup();
    var lines = $('#cart-lines');
    if (lines) lines.innerHTML = cartLinesMarkup();
    var foot = $('#cart-foot');
    if (foot) foot.innerHTML = cartFootMarkup();
    var bar = $('#pos-paybar');
    if (bar) bar.innerHTML = paybarMarkup();
    var grid = $('#product-grid');
    if (grid) {
      var products = filteredCatalogue();
      var html = catalogueMarkup();
      if (grid.innerHTML !== html) grid.innerHTML = html;
      var counter = $('#product-count');
      if (counter) counter.textContent = String(products.length);
    }
    updateCardBadges();
    syncBadges();
  }

  function updateCardBadges() {
    $$('.product-card', $('#view')).forEach(function (card) {
      var id = card.getAttribute('data-add-id');
      var qty = Number(state.cart[id] || 0);
      card.classList.toggle('is-in-cart', qty > 0);
      var add = card.querySelector('.prod-add');
      if (add) add.innerHTML = qty ? '<span class="prod-count">' + qty + '</span>' : icon('plus');
    });
  }

  function addToCart(id) {
    var product = productById(id);
    if (!product) return;
    var stock = stockOf(id);
    var current = Number(state.cart[id] || 0);
    if (stock <= 0) { toast(product.name + ' is out of stock.'); return; }
    if (current >= stock) { toast('Only ' + plural(stock, product.unit) + ' left in stock.'); return; }
    state.cart[id] = current + 1;
    saveState();
    renderCart();
    toast(product.name + ' added to the sale.');
  }

  function changeQuantity(id, delta) {
    var product = productById(id);
    if (!product) return;
    var current = Number(state.cart[id] || 0);
    var next = current + delta;
    if (next <= 0) {
      delete state.cart[id];
    } else if (next > stockOf(id)) {
      toast('Only ' + plural(stockOf(id), product.unit) + ' left in stock.');
      return;
    } else {
      state.cart[id] = next;
    }
    saveState();
    renderCart();
  }

  function removeLine(id) {
    var product = productById(id);
    delete state.cart[id];
    saveState();
    renderCart();
    if (product) toast(product.name + ' removed.');
  }

  function openPhoneCart() {
    var pane = $('#pos-cart');
    if (!pane) return;
    if (window.matchMedia('(min-width: 980px)').matches) {
      pane.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      var pay = pane.querySelector('[data-pay]');
      if (pay && !pay.disabled) pay.focus();
      return;
    }
    pane.classList.add('is-open');
    document.body.classList.add('cart-open');
    var close = $('[data-cart-close]');
    if (close) {
      setTimeout(function () { close.focus(); }, 40);
    }
    var catalog = $('.pos-catalog');
    if (catalog) catalog.inert = true;
    var bar = $('#pos-paybar');
    if (bar) bar.inert = true;
    var topbar = $('.topbar');
    if (topbar) topbar.inert = true;
    var bottomNav = $('.bottom-nav');
    if (bottomNav) bottomNav.inert = true;
    var sidebar = $('#sidebar');
    if (sidebar) sidebar.inert = true;
  }

  function closePhoneCart(restore) {
    var pane = $('#pos-cart');
    if (!pane || !pane.classList.contains('is-open')) return;
    pane.classList.remove('is-open');
    document.body.classList.remove('cart-open');
    var catalog = $('.pos-catalog');
    if (catalog) catalog.inert = false;
    var bar = $('#pos-paybar');
    if (bar) bar.inert = false;
    var topbar = $('.topbar');
    if (topbar) topbar.inert = false;
    var bottomNav = $('.bottom-nav');
    if (bottomNav) bottomNav.inert = false;
    var sidebar = $('#sidebar');
    if (sidebar) sidebar.inert = false;
    if (restore !== false) {
      var review = $('.pos-head-actions [data-cart-open]') || $('[data-cart-open]');
      if (review) review.focus();
    }
  }

  /* ---------- Customer picker ------------------------------------------- */

  function customerChoices(query) {
    var q = (query || '').trim().toLowerCase();
    return CUSTOMERS.filter(function (c) {
      if (!q) return true;
      return (c.name + ' ' + c.phone + ' ' + c.location).toLowerCase().indexOf(q) > -1;
    });
  }

  function customerListMarkup(query) {
    var list = customerChoices(query);
    if (!list.length) return '<div class="empty-state" style="padding:24px"><span class="empty-art">' + icon('users') + '</span><strong>No customer found</strong><p>Try a name, phone number or area.</p></div>';
    return '<div class="choice-list">' + list.map(function (c) {
      var selected = c.id === state.customerId;
      var meta = c.type === 'account'
        ? '<span class="meta">Credit limit<strong>' + compactMoney(c.limit) + '</strong></span>'
        : '<span class="meta">' + (c.type === 'walk-in' ? 'Guest' : 'Cash') + '</span>';
      return '<button class="choice' + (selected ? ' is-selected' : '') + '" type="button" data-customer-id="' + c.id + '">' +
        avatar(c) +
        '<span class="copy"><strong>' + esc(c.name) + '</strong><span>' + esc(c.phone) + ' · ' + esc(c.location) + '</span></span>' +
        meta +
        '<span class="check">' + icon('check') + '</span>' +
      '</button>';
    }).join('') + '</div>';
  }

  function openCustomerModal(target) {
    ui.customerTarget = target || 'cart';
    ui.customerQuery = '';
    var fromPayment = target === 'payment';
    mountModal(
      '<div class="dialog" role="dialog" aria-modal="true" aria-labelledby="customer-title" tabindex="-1">' +
        '<div class="dialog-head"><div><h2 id="customer-title">Choose customer</h2><p>Accounts can buy on credit. Walk-in sales stay anonymous.</p></div>' +
          '<button class="icon-btn" type="button" data-modal-close aria-label="Close">' + icon('x') + '</button></div>' +
        '<div class="dialog-body"><label class="search-field modal-search">' + icon('search') + '<input class="input" id="customer-search" type="search" placeholder="Search name, phone or area…" autocomplete="off" data-autofocus></label>' +
          '<div id="customer-list">' + customerListMarkup('') + '</div></div>' +
        (fromPayment ? '<div class="dialog-foot"><button class="btn btn--secondary btn--block" type="button" data-customer-back>' + icon('arrow-left') + 'Back to payment</button></div>' : '') +
      '</div>', 'customer'
    );
    setTimeout(function () { var input = $('#customer-search'); if (input) input.focus(); }, 80);
  }

  function chooseCustomer(id) {
    var customer = customerById(id);
    state.customerId = customer.id;
    saveState();
    renderCart();
    var target = ui.customerTarget;
    ui.customerTarget = null;
    if (target === 'payment') {
      renderPayment();
      toast('Customer set to ' + customer.name);
    } else {
      closeModal();
      toast('Customer set to ' + customer.name);
    }
  }

  /* ---------- Inventory --------------------------------------------------- */

  function inventoryList() {
    var q = ui.invQuery.trim().toLowerCase();
    var list = PRODUCTS.filter(function (p) {
      if (ui.invTab === 'low' && !isLow(p)) return false;
      if (ui.invTab === 'out' && !isOut(p)) return false;
      if (!q) return true;
      return (p.name + ' ' + p.sku + ' ' + categoryById(p.cat).label).toLowerCase().indexOf(q) > -1;
    });
    list.sort(function (a, b) {
      if (ui.invSort === 'stock') return stockOf(a.id) - stockOf(b.id);
      if (ui.invSort === 'price') return b.price - a.price;
      if (ui.invSort === 'category') return categoryById(a.cat).label.localeCompare(categoryById(b.cat).label);
      return a.name.localeCompare(b.name);
    });
    return list;
  }

  function stockMeter(product) {
    var stock = stockOf(product.id);
    var scale = Math.max(product.lowAt * 4, 20);
    var width = Math.max(4, Math.min(100, Math.round((stock / scale) * 100)));
    return '<div class="stock-meter' + (stock <= 0 ? ' is-out' : stock <= product.lowAt ? ' is-low' : '') + '"><span style="width:' + width + '%"></span></div>';
  }

  function inventoryRows(list) {
    return list.map(function (p) {
      return '<tr>' +
        '<td class="thumb-cell"><span class="mini-thumb cat-' + p.cat + '">' + icon(productIcon(p)) + '</span></td>' +
        '<td><span class="cell-strong">' + esc(p.name) + '</span><span class="cell-sub">' + esc(p.sku) + ' · ' + esc(p.note) + '</span></td>' +
        '<td>' + esc(categoryById(p.cat).label) + '</td>' +
        '<td class="num cell-strong">' + price0(p.price) + '</td>' +
        '<td><div class="stock-cell"><span class="stock-value">' + stockOf(p.id) + ' <small>' + esc(p.unit) + 's</small></span>' + stockMeter(p) + '</div></td>' +
        '<td>' + stockPill(p) + '</td>' +
        '<td class="actions"><button class="icon-btn" type="button" data-product="' + p.id + '" aria-label="View ' + esc(p.name) + '">' + icon('chevron-right') + '</button></td>' +
      '</tr>';
    }).join('');
  }

  function inventoryCards(list) {
    return list.map(function (p) {
      return '<article class="list-card">' +
        '<div class="list-card-top"><span class="mini-thumb cat-' + p.cat + '">' + icon(productIcon(p)) + '</span>' +
          '<div class="list-card-copy"><strong>' + esc(p.name) + '</strong><span>' + esc(p.sku) + ' · ' + esc(categoryById(p.cat).label) + '</span></div>' +
          stockPill(p) +
        '</div>' +
        '<div class="list-card-meta"><span class="muted">' + stockOf(p.id) + ' ' + esc(p.unit) + 's on hand</span><span class="money">' + price0(p.price) + '</span></div>' +
        '<div class="list-card-foot"><div class="stock-meter' + (stockOf(p.id) <= 0 ? ' is-out' : isLow(p) ? ' is-low' : '') + '" style="flex:1"><span style="width:' + Math.max(4, Math.min(100, Math.round((stockOf(p.id) / Math.max(p.lowAt * 4, 20)) * 100))) + '%"></span></div>' +
          '<button class="btn btn--secondary btn--sm" type="button" data-product="' + p.id + '">View</button></div>' +
      '</article>';
    }).join('');
  }

  function inventoryResults(list) {
    var empty = '<div class="empty-state"><span class="empty-art">' + icon('box') + '</span><strong>No products in this view</strong><p>Change the filter or search for another product.</p></div>';
    return '<div class="table-wrap">' + (list.length
      ? '<table class="data-table"><thead><tr><th scope="col"><span class="sr-only">Product image</span></th><th scope="col">Product</th><th scope="col">Category</th><th scope="col" class="num">Price</th><th scope="col">On hand</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>' + inventoryRows(list) + '</tbody></table>'
      : '') + '</div>' +
      (list.length ? '<div class="list-cards" style="padding:12px">' + inventoryCards(list) + '</div>' : empty);
  }

  function viewInventory() {
    var list = inventoryList();
    var stockValue = PRODUCTS.reduce(function (sum, p) { return sum + stockOf(p.id) * p.price; }, 0);
    var tabs = [
      { id: 'all', label: 'All', count: PRODUCTS.length },
      { id: 'low', label: 'Low stock', count: lowCount() },
      { id: 'out', label: 'Out of stock', count: outCount() }
    ];
    var tabHtml = tabs.map(function (tab) {
      return '<button class="tab' + (ui.invTab === tab.id ? ' is-active' : '') + '" type="button" data-inv-tab="' + tab.id + '">' + tab.label + ' <span class="count">' + tab.count + '</span></button>';
    }).join('');

    return '<div class="page">' +
      '<div class="page-head"><div class="page-head-copy"><h2>Stock on hand</h2><p class="sub">Stock on hand at ' + esc(STORE.branch || 'this store') + '. Low-stock lines are flagged automatically.</p></div>' +
        '<div class="page-actions"><button class="btn btn--secondary" type="button" data-action="export">' + icon('download') + 'Export CSV</button><button class="btn btn--primary" type="button" data-route="pos">' + icon('cart') + 'New sale</button></div></div>' +
      '<div class="inv-summary">' +
        '<article class="card summary-card tone-green"><span class="summary-icon">' + icon('wallet') + '</span><div class="summary-copy"><span>Stock value</span><strong>' + compactMoney(stockValue) + '</strong></div></article>' +
        '<article class="card summary-card tone-blue"><span class="summary-icon">' + icon('box') + '</span><div class="summary-copy"><span>Active products</span><strong>' + PRODUCTS.length + ' <small>lines</small></strong></div></article>' +
        '<article class="card summary-card tone-amber"><span class="summary-icon">' + icon('alert') + '</span><div class="summary-copy"><span>Low stock</span><strong>' + lowCount() + ' <small>to reorder</small></strong></div></article>' +
        '<article class="card summary-card tone-rose"><span class="summary-icon">' + icon('box') + '</span><div class="summary-copy"><span>Out of stock</span><strong>' + outCount() + ' <small>line</small></strong></div></article>' +
      '</div>' +
      '<div class="toolbar"><div class="tabs">' + tabHtml + '</div><span class="spacer"></span>' +
        '<label class="search-field" for="inv-search">' + icon('search') + '<input class="input" id="inv-search" type="search" placeholder="Search inventory…" value="' + esc(ui.invQuery) + '"></label>' +
        '<label class="sr-only" for="inv-sort">Sort inventory</label><select class="select" id="inv-sort" style="width:auto;min-width:140px">' +
          '<option value="name"' + (ui.invSort === 'name' ? ' selected' : '') + '>Name A–Z</option>' +
          '<option value="stock"' + (ui.invSort === 'stock' ? ' selected' : '') + '>Lowest stock</option>' +
          '<option value="price"' + (ui.invSort === 'price' ? ' selected' : '') + '>Highest price</option>' +
          '<option value="category"' + (ui.invSort === 'category' ? ' selected' : '') + '>Category</option>' +
        '</select></div>' +
      '<section class="card" id="inv-results">' + inventoryResults(list) + '</section>' +
    '</div>';
  }

  /* ---------- Orders ------------------------------------------------------ */

  function orderList() {
    var q = ui.orderQuery.trim().toLowerCase();
    return state.orders.filter(function (order) {
      if (ui.orderTab === 'paid' && order.method === 'credit') return false;
      if (ui.orderTab === 'credit' && order.method !== 'credit') return false;
      if (ui.orderTab === 'mobile' && order.method !== 'mobile' && order.method !== 'card') return false;
      if (!q) return true;
      return (order.id + ' ' + order.customerName + ' ' + (order.reference || '')).toLowerCase().indexOf(q) > -1;
    });
  }

  function orderResults(list) {
    var empty = '<div class="empty-state"><span class="empty-art">' + icon('receipt') + '</span><strong>No orders in this view</strong><p>Complete a sale or change the filter to see orders.</p></div>';
    return '<div class="table-wrap">' + (list.length
      ? '<table class="data-table"><thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Method</th><th scope="col" class="num">Total</th><th scope="col">Reference</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>' +
        list.map(function (order) {
          return '<tr><td><span class="cell-strong order-code">' + esc(order.id) + '</span><span class="order-date">' + esc(orderWhen(order.date)) + '</span></td>' +
            '<td><span class="cell-strong">' + esc(order.customerName) + '</span><span class="cell-sub">' + order.itemCount + ' item' + (order.itemCount === 1 ? '' : 's') + '</span></td>' +
            '<td>' + methodPill(order.method) + '</td>' +
            '<td class="num cell-strong">' + price0(order.total) + '</td>' +
            '<td><span class="cell-sub" style="margin:0">' + esc(order.reference || '—') + '</span></td>' +
            '<td class="actions"><button class="icon-btn" type="button" data-order="' + esc(order.id) + '" aria-label="View order ' + esc(order.id) + '">' + icon('chevron-right') + '</button></td></tr>';
        }).join('') + '</tbody></table>'
      : '') + '</div>' +
      (list.length ? '<div class="list-cards" style="padding:12px">' + orderCards(list) + '</div>' : empty);
  }

  function viewOrders() {
    var list = orderList();
    var total = list.reduce(function (sum, o) { return sum + o.total; }, 0);
    var tabs = [
      { id: 'all', label: 'All' },
      { id: 'paid', label: 'Paid' },
      { id: 'credit', label: 'Credit' },
      { id: 'mobile', label: 'Mobile & card' }
    ];
    var tabHtml = tabs.map(function (tab) {
      return '<button class="tab' + (ui.orderTab === tab.id ? ' is-active' : '') + '" type="button" data-order-tab="' + tab.id + '">' + tab.label + '</button>';
    }).join('');

    return '<div class="page">' +
      '<div class="page-head"><div class="page-head-copy"><h2>Sales history</h2><p class="sub">Completed sales, credit charges and mobile payments from this till.</p></div>' +
        '<div class="page-actions"><button class="btn btn--secondary" type="button" data-action="export-orders">' + icon('download') + 'Export sales</button><button class="btn btn--primary" type="button" data-route="pos">' + icon('plus') + 'New sale</button></div></div>' +
      '<div class="order-summary"><span class="stat"><strong id="order-count">' + list.length + '</strong> orders</span><span class="stat"><strong id="order-total">' + money0(total) + '</strong> total</span><span class="stat"><strong>' + creditCustomers().length + '</strong> credit accounts</span></div>' +
      '<div class="toolbar"><div class="tabs">' + tabHtml + '</div><span class="spacer"></span>' +
        '<label class="search-field" for="order-search">' + icon('search') + '<input class="input" id="order-search" type="search" placeholder="Search order or customer…" value="' + esc(ui.orderQuery) + '"></label></div>' +
      '<section class="card" id="order-results">' + orderResults(list) + '</section>' +
    '</div>';
  }

  /* ---------- Settings ---------------------------------------------------- */

  function viewSettings() {
    var themes = window.KKTheme.THEMES;
    var swatches = Object.keys(themes).map(function (key) {
      var t = themes[key];
      return '<button class="theme-swatch' + (appearance.color === key ? ' is-active' : '') + '" type="button" data-theme-color="' + key + '" aria-pressed="' + (appearance.color === key) + '" style="--s700:' + t[700] + ';--s900:' + t[900] + '">' +
        '<span class="swatch-dot" aria-hidden="true"></span><span class="name">' + esc(t.label) + '</span><span class="tick">' + icon('check') + '</span></button>';
    }).join('');
    var modes = [
      { id: 'light', label: 'Light', icon: 'sun' },
      { id: 'dark', label: 'Dark', icon: 'moon' },
      { id: 'system', label: 'System', icon: 'monitor' }
    ];
    var modeHtml = modes.map(function (m) {
      var active = appearance.mode === m.id;
      return '<button class="mode-card' + (active ? ' is-active' : '') + '" type="button" data-mode-choice="' + m.id + '" aria-pressed="' + active + '">' + icon(m.icon) + m.label + '</button>';
    }).join('');
    var creditTotal = creditCustomers().reduce(function (sum, c) { return sum + outstandingOf(c); }, 0);

    return '<div class="page">' +
      '<div class="page-head"><div class="page-head-copy"><h2>Workspace settings</h2><p class="sub">Appearance and store details. Theme colours stay connected to the existing UltimatePOS business setting.</p></div>' +
        '<div class="page-actions"><span class="pill pill--paid">' + icon('check') + 'Live data</span></div></div>' +
      '<div class="settings-grid">' +
        '<div class="settings-col">' +
          '<section class="card settings-section"><div class="settings-section-head"><div><h3>Theme colour</h3><p>Same options as Business Settings → System Settings → Theme Color. Every surface, button and active state follows this choice.</p></div><span class="pill pill--neutral" id="theme-current-label">' + esc(themes[appearance.color].label) + '</span></div>' +
            '<div class="theme-grid" role="group" aria-label="Theme colour">' + swatches + '</div>' +
            '<div class="mode-grid" role="group" aria-label="Interface mode">' + modeHtml + '</div>' +
            '<p class="theme-preview-note">Dark and light mode is remembered on this device. The business theme colour is managed in UltimatePOS Business Settings; changes here are a preview until the next reload.</p></section>' +
          '<section class="card settings-section"><div class="settings-section-head"><div><h3>How this connects</h3><p>These components read the same <code>--theme-700/800/900</code> variables that UltimatePOS sets from Business Settings → Theme Color. A theme change flows through automatically, with no per-screen hex values.</p></div></div></section>' +
        '</div>' +
        '<div class="settings-col">' +
          '<section class="card"><div class="card-head"><div><h3>Store</h3><p>Register and business details</p></div></div><div class="card-body"><div class="info-list">' +
            '<div class="info-row"><span>Business</span><strong>' + esc(STORE.name) + '</strong></div>' +
            '<div class="info-row"><span>Branch</span><strong>' + esc(STORE.branch) + '</strong></div>' +
            '<div class="info-row"><span>Register</span><strong>' + esc(STORE.register) + '</strong></div>' +
            '<div class="info-row"><span>Cashier</span><strong>' + esc(STORE.cashier) + '</strong></div>' +
            '<div class="info-row"><span>Currency</span><strong>' + esc(STORE.currency || CURRENCY_SYMBOL) + (STORE.currency_symbol && STORE.currency_symbol !== STORE.currency ? ' · ' + esc(STORE.currency_symbol) : '') + '</strong></div>' +
            '<div class="info-row"><span>Credit due</span><strong>' + money0(creditTotal) + '</strong></div>' +
          '</div></div></section>' +
          '<section class="card settings-section"><div class="settings-section-head"><div><h3>Data connection</h3><p>Catalogue, customers, stock and orders are read from UltimatePOS.</p></div></div>' +
            '<div class="notice">' + icon('check') + '<span><strong>Live data.</strong> This screen is read-only for checkout in the current release. Sale posting is the next integration step.</span></div>' +
            '<div class="settings-actions" style="margin-top:14px"><button class="btn btn--secondary btn--sm" type="button" data-action="export">' + icon('download') + 'Export inventory</button></div></section>' +
        '</div>' +
      '</div>' +
    '</div>';
  }

  /* ---------- Detail modals ---------------------------------------------- */

  function openOrderDetail(id) {
    var order = state.orders.find(function (o) { return o.id === id; });
    if (!order) return;
    var items = order.items.map(function (item) {
      var p = productById(item.productId);
      return '<div class="order-item"><span class="mini-thumb cat-' + (p ? p.cat : 'cement') + '">' + icon(productIcon(p)) + '</span>' +
        '<div class="copy"><strong>' + esc(item.name) + '</strong><span>' + item.qty + ' × ' + price0(item.price) + '</span></div>' +
        '<span class="line-money">' + price0(item.qty * item.price) + '</span></div>';
    }).join('');
    mountModal(
      '<div class="dialog dialog--wide" role="dialog" aria-modal="true" aria-labelledby="order-title" tabindex="-1">' +
        '<div class="dialog-head"><div><h2 id="order-title">Order ' + esc(order.id) + '</h2><p>' + esc(fmtDateTime(order.date)) + ' · ' + esc(order.customerName) + '</p></div>' +
          '<button class="icon-btn" type="button" data-modal-close aria-label="Close">' + icon('x') + '</button></div>' +
        '<div class="dialog-body"><div class="order-detail">' +
          '<div class="order-detail-head"><div><h3>' + esc(order.customerName) + '</h3><p>' + esc(order.itemCount) + ' items · ' + esc(methodLabel(order.method)) + '</p></div><div class="money">' + money(order.total) + '</div></div>' +
          '<div class="order-meta-grid">' +
            '<div class="order-meta"><span>Method</span><strong>' + esc(methodLabel(order.method)) + '</strong></div>' +
            '<div class="order-meta"><span>Status</span><strong>' + (order.method === 'credit' ? 'Charged to account' : 'Paid in full') + '</strong></div>' +
            '<div class="order-meta"><span>Reference</span><strong>' + esc(order.reference || '—') + '</strong></div>' +
            '<div class="order-meta"><span>Served by</span><strong>' + esc(STORE.cashier) + '</strong></div>' +
          '</div>' +
          '<div class="order-items">' + items + '</div>' +
          '<div class="order-total"><span>Total</span><span class="money">' + money(order.total) + '</span></div>' +
          (order.method === 'credit' ? '<div class="notice">' + icon('alert') + '<span>This sale is on account. Follow up with ' + esc(order.customerName) + ' for payment.</span></div>' : '') +
        '</div></div>' +
        '<div class="dialog-foot"><button class="btn btn--secondary" type="button" data-modal-close>Close</button><span class="spacer"></span><button class="btn btn--primary" type="button" data-copy-order="' + esc(order.id) + '">' + icon('copy') + 'Copy receipt</button></div>' +
      '</div>', 'order'
    );
  }

  function openProductDetail(id) {
    var p = productById(id);
    if (!p) return;
    var out = isOut(p);
    mountModal(
      '<div class="dialog" role="dialog" aria-modal="true" aria-labelledby="product-title" tabindex="-1">' +
        '<div class="dialog-head"><div><h2 id="product-title">Product</h2><p>Stock and pricing at ' + esc(STORE.branch) + '</p></div><button class="icon-btn" type="button" data-modal-close aria-label="Close">' + icon('x') + '</button></div>' +
        '<div class="dialog-body"><div class="product-detail">' +
          '<span class="prod-thumb cat-' + p.cat + '">' + icon(productIcon(p)) + '</span>' +
          '<div class="product-detail-copy"><h3>' + esc(p.name) + '</h3><p class="sku">' + esc(p.sku) + ' · ' + esc(categoryById(p.cat).label) + '</p>' +
            '<div class="price">' + money(p.price) + ' <small>per ' + esc(p.unit) + '</small></div>' + stockPill(p) + '</div>' +
        '</div><div class="detail-grid">' +
          '<div class="detail-cell"><span>On hand</span><strong>' + stockOf(p.id) + ' ' + esc(p.unit) + 's</strong></div>' +
          '<div class="detail-cell"><span>Reorder at</span><strong>' + p.lowAt + ' ' + esc(p.unit) + 's</strong></div>' +
          '<div class="detail-cell"><span>Pack / size</span><strong>' + esc(p.note) + '</strong></div>' +
          '<div class="detail-cell"><span>Category</span><strong>' + esc(categoryById(p.cat).label) + '</strong></div>' +
        '</div></div>' +
        '<div class="dialog-foot"><button class="btn btn--secondary" type="button" data-modal-close>Close</button><span class="spacer"></span>' +
          '<button class="btn btn--primary" type="button" data-start-sale="' + p.id + '"' + (out ? ' disabled' : '') + '>' + icon('cart') + (out ? 'Out of stock' : 'Add to sale') + '</button></div>' +
      '</div>', 'product'
    );
  }

  function openNotifications() {
    var low = lowProducts();
    var out = outProducts();
    var credit = creditCustomers();
    var rows = '';
    low.forEach(function (p) {
      rows += '<div class="notice-card tone-amber"><span class="notice-icon">' + icon('alert') + '</span><div class="copy"><strong>' + esc(p.name) + '</strong><span>' + stockOf(p.id) + ' ' + esc(p.unit) + 's left · reorder at ' + p.lowAt + '</span></div><button class="btn btn--secondary btn--sm" type="button" data-notice-go="inventory">View</button></div>';
    });
    out.forEach(function (p) {
      rows += '<div class="notice-card tone-rose"><span class="notice-icon">' + icon('box') + '</span><div class="copy"><strong>' + esc(p.name) + '</strong><span>Out of stock · last sold this week</span></div><button class="btn btn--secondary btn--sm" type="button" data-notice-go="inventory">View</button></div>';
    });
    credit.forEach(function (c) {
      rows += '<div class="notice-card tone-plum"><span class="notice-icon">' + icon('users') + '</span><div class="copy"><strong>' + esc(c.name) + '</strong><span>' + money0(outstandingOf(c)) + ' outstanding</span></div><button class="btn btn--secondary btn--sm" type="button" data-notice-go="orders">Orders</button></div>';
    });
    mountModal(
      '<div class="dialog" role="dialog" aria-modal="true" aria-labelledby="notif-title" tabindex="-1">' +
        '<div class="dialog-head"><div><h2 id="notif-title">Notifications</h2><p>' + (low.length + out.length + credit.length) + ' items need attention before close.</p></div><button class="icon-btn" type="button" data-modal-close aria-label="Close">' + icon('x') + '</button></div>' +
        '<div class="dialog-body"><div class="notice-list">' + rows + '</div></div>' +
        '<div class="dialog-foot"><button class="btn btn--secondary btn--block" type="button" data-modal-close>Close</button></div>' +
      '</div>', 'notifications'
    );
  }

  function openConfirmClear() {
    var count = cartCount();
    if (!count) { toast('The sale is already empty.'); return; }
    mountModal(
      '<div class="dialog" role="dialog" aria-modal="true" aria-labelledby="clear-title" tabindex="-1">' +
        '<div class="dialog-head"><div><h2 id="clear-title">Clear this sale?</h2><p>The cart will be emptied. Stock is not affected.</p></div><button class="icon-btn" type="button" data-modal-close aria-label="Close">' + icon('x') + '</button></div>' +
        '<div class="dialog-body"><div class="confirm-body"><span class="confirm-icon">' + icon('trash') + '</span><div class="confirm-copy"><h3>' + count + ' item' + (count === 1 ? '' : 's') + ' · ' + price0(cartSubtotal()) + '</h3><p>The customer choice stays selected, so you can start the next sale faster.</p></div></div></div>' +
        '<div class="dialog-foot"><button class="btn btn--secondary" type="button" data-modal-close>Keep sale</button><span class="spacer"></span><button class="btn btn--danger" type="button" data-confirm-clear>Clear sale</button></div>' +
      '</div>', 'confirm'
    );
  }


  /* ---------- Modal plumbing --------------------------------------------- */

  var modal = { lastFocus: null, kind: '' };

  function mountModal(html, kind, keepFocus) {
    var root = $('#modal-root');
    if (!root) return;
    var wasOpen = root.classList.contains('is-open');
    if (!wasOpen) modal.lastFocus = document.activeElement;
    var toastEl = $('#toast');
    if (toastEl) toastEl.classList.remove('is-visible');
    root.innerHTML = '<div class="modal-backdrop" data-modal-close aria-hidden="true"></div>' + html;
    root.classList.add('is-open');
    document.body.classList.add('is-locked');
    modal.kind = kind || '';
    var dialog = root.querySelector('.dialog');
    if (!dialog || keepFocus) return;
    var target = dialog.querySelector('[data-autofocus]') ||
      dialog.querySelector('button, [href], input, select, textarea') || dialog;
    setTimeout(function () {
      if (!root.classList.contains('is-open')) return;
      if (target && document.contains(target) && target.focus) target.focus();
      else dialog.focus();
    }, 40);
  }

  function closeModal() {
    var root = $('#modal-root');
    if (!root || !root.classList.contains('is-open')) return;
    var wasPayment = modal.kind === 'payment';
    // Keep the payment dialog open until UltimatePOS answers.
    if (wasPayment && payState && payState.busy) return;
    root.classList.remove('is-open');
    root.innerHTML = '';
    document.body.classList.remove('is-locked');
    if (modal.kind === 'customer') ui.customerTarget = null;
    modal.kind = '';
    if (wasPayment) resetPayState();
    var last = modal.lastFocus;
    modal.lastFocus = null;
    if (last && document.contains(last) && last.focus) last.focus();
  }

  function focusablesIn(dialog) {
    return $$('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])', dialog).filter(function (el) {
      return el.offsetParent !== null || el === document.activeElement;
    });
  }

  /* ---------- Payment flow ------------------------------------------------ */

  var payState = null;

  function resetPayState() {
    payState = { step: 1, method: 'cash', cash: '', reference: '', phone: '', provider: 'Airtel Money', creditId: '', order: null, busy: false, error: '', errorLink: null };
  }

  function openPayment() {
    if (!cartCount()) { toast('Add a product before taking payment.'); return; }
    resetPayState();
    var customer = cartCustomer();
    if (customer.type === 'account') payState.creditId = customer.id;
    renderPayment();
  }

  function payProgress(step) {
    return '<div class="pay-progress" aria-hidden="true">' +
      [1, 2, 3].map(function (i) { return '<span' + (i <= step ? ' class="is-done"' : '') + '></span>'; }).join('') +
    '</div>';
  }

  function payHead(title, sub, step, backAttr) {
    return '<div class="pay-head"><div class="pay-head-top">' +
      (backAttr ? '<button class="icon-btn" type="button" ' + backAttr + ' aria-label="Back">' + icon('arrow-left') + '</button>' : '') +
      '<div><h2 id="pay-title">' + esc(title) + '</h2><p class="pay-sub">' + esc(sub) + '</p></div>' +
      '<button class="icon-btn pay-close" type="button" data-modal-close aria-label="Close payment">' + icon('x') + '</button>' +
    '</div>' + payProgress(step) + '</div>';
  }

  function payAmountBlock() {
    var count = cartCount();
    return '<div class="pay-amount"><span>Total to pay</span><strong>' + money(cartSubtotal()) + '</strong><small>' +
      count + ' item' + (count === 1 ? '' : 's') + ' · VAT included</small></div>';
  }

  function methodNote(method) {
    if (method === 'mobile') return { icon: 'smartphone', text: 'Send a payment prompt to the customer, then record the provider reference. The sale is marked paid when you confirm.' };
    if (method === 'card') return { icon: 'card', text: 'Take the card on the terminal, then record the terminal reference so the sale can be reconciled.' };
    if (method === 'credit') return { icon: 'users', text: 'Credit sales are added to the customer account. Choose an account with enough available headroom.' };
    return { icon: 'banknote', text: 'Enter the cash received. The change is calculated for you and printed on the receipt.' };
  }

  function payStepMethod() {
    var total = cartSubtotal();
    var customer = cartCustomer();
    var methods = [
      { id: 'cash', label: 'Cash', desc: 'Notes and coins', icon: 'banknote' },
      { id: 'mobile', label: 'Mobile money', desc: 'Airtel · TNM Mpamba', icon: 'smartphone' },
      { id: 'card', label: 'Card', desc: 'Debit or credit', icon: 'card' },
      { id: 'credit', label: 'Credit account', desc: 'Charge to account', icon: 'users' }
    ];
    var methodHtml = methods.map(function (m) {
      var selected = payState.method === m.id;
      return '<button class="method-card' + (selected ? ' is-selected' : '') + '" type="button" data-method="' + m.id + '" aria-pressed="' + selected + '">' +
        '<span class="method-icon">' + icon(m.icon) + '</span>' +
        '<span class="method-copy"><strong>' + m.label + '</strong><span>' + m.desc + '</span></span>' +
        '<span class="method-check" aria-hidden="true"></span></button>';
    }).join('');
    var note = methodNote(payState.method);
    return '<div class="dialog pay-dialog" role="dialog" aria-modal="true" aria-labelledby="pay-title" tabindex="-1">' +
      payHead('Take payment', 'Step 1 of 3 · Method and customer', 1) +
      '<div class="pay-body">' + payAmountBlock() +
        '<div class="pay-section"><div class="pay-section-head"><h3>Customer</h3><button class="link" type="button" data-customer-open="payment">' + (customer.type === 'walk-in' ? 'Add customer' : 'Change') + '</button></div>' +
          '<button class="customer-choice" type="button" data-customer-open="payment">' + avatar(customer, 'avatar--sm') +
            '<span class="copy"><strong>' + esc(customer.name) + '</strong><span>' + esc(customer.type === 'walk-in' ? 'Walk-in sale · no account' : customer.phone + ' · ' + customer.location) + '</span></span>' +
            '<span class="change">' + (customer.type === 'walk-in' ? 'Add' : 'Change') + '</span>' + icon('chevron-right') + '</button></div>' +
        '<div class="pay-section"><div class="pay-section-head"><h3>Payment method</h3><span class="muted" style="font-size:11.5px">' + price0(total) + '</span></div><div class="method-grid">' + methodHtml + '</div></div>' +
        '<div class="pay-note">' + icon(note.icon) + '<span>' + note.text + '</span></div>' +
      '</div>' +
      '<div class="pay-foot"><button class="btn btn--secondary btn--back" type="button" data-modal-close>Cancel</button>' +
        '<button class="btn btn--primary" type="button" data-pay-next>Continue ' + icon('arrow-right') + '</button></div>' +
    '</div>';
  }

  function cashSuggestions(total) {
    var values = [total];
    [1000, 5000, 10000, 20000, 50000].forEach(function (step) {
      var v = Math.ceil(total / step) * step;
      if (v > total && v <= total + 150000) values.push(v);
    });
    [50000, 100000, 200000].forEach(function (v) { if (v >= total) values.push(v); });
    var unique = [];
    values.forEach(function (v) {
      v = Math.round(v);
      if (v >= total && unique.indexOf(v) === -1) unique.push(v);
    });
    unique.sort(function (a, b) { return a - b; });
    return unique.slice(0, 4);
  }

  function cashStepBody(total) {
    var cash = parseMoney(payState.cash);
    var suggestions = cashSuggestions(total);
    return '<div class="pay-section" style="margin-top:0"><div class="pay-section-head"><h3>Cash received</h3>' +
        '<button class="link" type="button" data-cash-exact>Use exact amount</button></div>' +
        '<label class="cash-box"><span>' + esc(CURRENCY_SYMBOL) + '</span><input id="cash-input" type="text" inputmode="decimal" autocomplete="off" placeholder="0" value="' + esc(payState.cash) + '" data-autofocus aria-label="Cash received in ' + esc(STORE.currency || CURRENCY_SYMBOL) + '"></label>' +
        '<div class="quick-cash">' + suggestions.map(function (v) {
          return '<button type="button" data-quick-cash="' + v + '">' + (v === Math.round(total) ? 'Exact · ' : '') + price0(v) + '</button>';
        }).join('') + '</div>' +
        '<div class="change-box' + (cash >= total ? '' : cash > 0 ? ' is-short' : ' is-neutral') + '" id="change-box">' +
          '<span id="change-label">' + (cash >= total ? 'Change due' : cash > 0 ? 'Still to collect' : 'Amount to collect') + '</span>' +
          '<strong id="change-value">' + (cash >= total ? money(cash - total) : money(Math.max(total - cash, 0))) + '</strong>' +
        '</div></div>' +
      '<div class="pay-note">' + icon('banknote') + '<span>Cash received is recorded on the receipt together with the change given.</span></div>';
  }

  function mobileStepBody() {
    var customer = cartCustomer();
    var phone = payState.phone || (customer.type === 'walk-in' ? '' : customer.phone);
    var providers = [
      { name: 'Airtel Money', hint: 'Airtel numbers', color: '#e2231a' },
      { name: 'TNM Mpamba', hint: 'TNM numbers', color: '#0f7b6c' }
    ];
    return '<div class="pay-section" style="margin-top:0"><div class="pay-section-head"><h3>Provider</h3></div><div class="provider-grid">' +
        providers.map(function (p) {
          var active = payState.provider === p.name;
          return '<button class="provider-card' + (active ? ' is-selected' : '') + '" type="button" data-provider="' + p.name + '" aria-pressed="' + active + '">' +
            '<span class="provider-dot" style="background:' + p.color + '" aria-hidden="true"></span><div><strong>' + p.name + '</strong><span>' + p.hint + '</span></div></button>';
        }).join('') + '</div></div>' +
      '<div class="pay-section"><div class="pay-section-head"><h3>Customer number</h3><span class="muted" style="font-size:11.5px">Optional</span></div>' +
        '<input class="input" id="pay-phone" type="tel" autocomplete="off" placeholder="+265 99 000 0000" value="' + esc(phone) + '"></div>' +
      '<div class="pay-section"><div class="pay-section-head"><h3>Payment reference</h3><span class="muted" style="font-size:11.5px">Generated if empty</span></div>' +
        '<input class="input" id="pay-reference" type="text" autocomplete="off" placeholder="e.g. MP241204.1042.A4521" value="' + esc(payState.reference) + '" data-autofocus></div>' +
      '<div class="pay-note">' + icon('smartphone') + '<span>Ask the customer to approve the prompt on their phone, then enter the reference from the confirmation SMS.</span></div>';
  }

  function cardStepBody() {
    return '<div class="pay-section" style="margin-top:0"><div class="pay-section-head"><h3>Card terminal</h3></div>' +
        '<div class="pay-note" style="margin-top:0">' + icon('card') + '<span>Insert, tap or swipe the card on the terminal and wait for approval. Record the reference shown on the slip.</span></div></div>' +
      '<div class="pay-section"><div class="pay-section-head"><h3>Terminal reference</h3><span class="muted" style="font-size:11.5px">Generated if empty</span></div>' +
        '<input class="input" id="pay-reference" type="text" autocomplete="off" placeholder="e.g. TXN-884120" value="' + esc(payState.reference) + '" data-autofocus></div>' +
      '<div class="pay-note">' + icon('shield') + '<span>The reference links the sale to the acquirer statement during reconciliation.</span></div>';
  }

  function creditHeadroom(customer) { return customer.limit - outstandingOf(customer); }

  function validCreditCustomer() {
    if (!payState.creditId) return null;
    var customer = CUSTOMERS.find(function (c) { return c.id === payState.creditId; });
    if (!customer || customer.type !== 'account') return null;
    return creditHeadroom(customer) >= cartSubtotal() ? customer : null;
  }

  function creditStepBody() {
    var total = cartSubtotal();
    var accounts = CUSTOMERS.filter(function (c) { return c.type === 'account'; });
    var options = accounts.map(function (c) {
      var available = creditHeadroom(c);
      var selected = payState.creditId === c.id;
      var short = available < total;
      return '<button class="credit-option' + (selected ? ' is-selected' : '') + '" type="button" data-credit-customer="' + c.id + '" aria-pressed="' + selected + '"' + (short ? ' disabled' : '') + '>' +
        avatar(c, 'avatar--sm') +
        '<span class="copy"><strong>' + esc(c.name) + '</strong><span>' + (short ? 'Not enough headroom' : 'Available ' + money0(available)) + '</span></span>' +
        '<span class="limit">Limit<strong>' + compactMoney(c.limit) + '</strong></span></button>';
    }).join('');
    var selected = validCreditCustomer();
    return '<div class="pay-section" style="margin-top:0"><div class="pay-section-head"><h3>Charge to account</h3><span class="muted" style="font-size:11.5px">' + money0(total) + '</span></div>' +
        '<div class="credit-list">' + options + '</div></div>' +
      (selected
        ? '<div class="change-box"><span>Available after this sale</span><strong>' + money0(creditHeadroom(selected) - total) + '</strong></div>'
        : '<div class="notice notice--warn" style="margin-top:12px">' + icon('alert') + '<span>Select an account with enough headroom to complete this credit sale.</span></div>') +
      '<div class="pay-note">' + icon('users') + '<span>The sale appears in Orders and is added to the customer account balance for follow-up.</span></div>';
  }

  function payStepTender() {
    var total = cartSubtotal();
    var method = payState.method;
    var title = method === 'cash' ? 'Cash payment' : method === 'mobile' ? 'Mobile money' : method === 'card' ? 'Card payment' : 'Credit account';
    var sub = method === 'credit' ? 'Step 2 of 3 · Choose the account' : 'Step 2 of 3 · Confirm the payment';
    var body = method === 'cash' ? cashStepBody(total) : method === 'mobile' ? mobileStepBody() : method === 'card' ? cardStepBody() : creditStepBody();
    var cashOk = method !== 'cash' || parseMoney(payState.cash) >= total;
    var creditOk = method !== 'credit' || !!validCreditCustomer();
    var disabled = payState.busy || !(cashOk && creditOk);
    var error = payState.error
      ? '<div class="notice notice--danger" role="alert" style="margin-top:12px">' + icon('alert') + '<span>' + esc(payState.error) +
          (payState.errorLink ? ' <a href="' + esc(payState.errorLink.href) + '">' + esc(payState.errorLink.label) + '</a>' : '') + '</span></div>'
      : '';
    return '<div class="dialog pay-dialog" role="dialog" aria-modal="true" aria-labelledby="pay-title" tabindex="-1"' + (payState.busy ? ' aria-busy="true"' : '') + '>' +
      payHead(title, sub, 2, 'data-pay-back') +
      '<div class="pay-body">' + payAmountBlock() + body + error + '</div>' +
      '<div class="pay-foot"><button class="btn btn--secondary btn--back" type="button" data-pay-back' + (payState.busy ? ' disabled' : '') + '>' + icon('arrow-left') + 'Back</button>' +
        '<button class="btn btn--primary" type="button" data-pay-complete' + (disabled ? ' disabled' : '') + '>' + icon('check') + (payState.busy ? 'Recording sale…' : 'Complete sale') + '</button></div>' +
    '</div>';
  }

  var LOGO_SVG = '<svg viewBox="0 0 40 40"><rect x="1" y="1" width="38" height="38" rx="12" fill="currentColor"/><path d="M14 10.5v19M26 10.5 15.8 20 26 29.5" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><circle cx="29.5" cy="11.5" r="2.6" fill="#E7B34A"/></svg>';

  var VAT_PERCENT = VAT_RATE > 0 ? (VAT_RATE * 100).toFixed(1).replace(/\.0$/, '') : '0';

  var RECEIPT_CONFIG = {
    displayName: STORE.name || 'Kingdom Key Investment Group',
    address: [STORE.address, STORE.register].filter(Boolean).join(' · '),
    contact: STORE.phone || '',
    website: STORE.website || '',
    taxLabel: STORE.tax_label || 'VAT',
    taxInfo: VAT_PERCENT + '%' + (STORE.tax_number ? ' · ' + STORE.tax_number : ''),
    invoiceHeading: STORE.invoice_heading || 'Tax Invoice',
    invoicePrefix: '',
    dateLabel: 'Date',
    customerLabel: 'Customer',
    salesPersonLabel: 'Served by',
    tableProductLabel: 'Product',
    tableQtyLabel: 'Qty',
    tableUnitPriceLabel: 'Unit Price',
    tableSubtotalLabel: 'Subtotal',
    subtotalLabel: 'Subtotal',
    taxLabel2: (STORE.tax_label || 'VAT') + ' (' + VAT_PERCENT + '%)',
    totalLabel: 'Total',
    totalPaidLabel: 'Total Paid',
    changeLabel: 'Change',
    footerText: STORE.receipt_footer || 'Thank you for shopping with us.'
  };

  function receiptPaper(order) {
    var vat = order.total - order.total / (1 + VAT_RATE);
    var subtotalExcl = order.total - vat;
    var customer = customerById(order.customerId);
    var isWalkin = customer && customer.type === 'walk-in';

    // Build line items
    var rows = order.items.map(function (item, idx) {
      var lineTotal = item.price * item.qty;
      return '<tr>' +
        '<td>' + esc(item.name) + '</td>' +
        '<td class="text-right">' + esc(item.qty) + ' ' + esc(item.unit) + '</td>' +
        '<td class="text-right">' + price0(item.price) + '</td>' +
        '<td class="text-right">' + price0(lineTotal) + '</td>' +
      '</tr>';
    }).join('');

    // Payment method display
    var methodDisplay = methodLabel(order.method);
    if (order.reference) methodDisplay += ' (Ref: ' + esc(order.reference) + ')';
    if (order.cashReceived) methodDisplay += ' · Cash: ' + money(order.cashReceived) + ' · Change: ' + money(order.change);

    return '<div class="receipt-paper classic" id="receipt-paper">' +
      // Header - Business info
      '<div class="receipt-header">' +
        '<div class="receipt-logo">' + (STORE.logo_url ? '<img src="' + esc(STORE.logo_url) + '" alt="">' : '<span class="brand-mark">' + LOGO_SVG + '</span>') + '</div>' +
        '<div class="receipt-business">' +
          '<h2>' + esc(RECEIPT_CONFIG.displayName) + '</h2>' +
          '<p class="receipt-address">' + esc(RECEIPT_CONFIG.address) + '</p>' +
          '<p class="receipt-contact">' + esc(RECEIPT_CONFIG.contact) + ' · ' + esc(RECEIPT_CONFIG.website) + '</p>' +
          '<p class="receipt-tax-info"><strong>' + esc(RECEIPT_CONFIG.taxLabel) + '</strong> ' + esc(RECEIPT_CONFIG.taxInfo) + '</p>' +
        '</div>' +
      '</div>' +
      // Invoice heading
      '<h3 class="receipt-title">' + esc(RECEIPT_CONFIG.invoiceHeading) + '</h3>' +
      // Invoice meta
      '<div class="receipt-meta-grid">' +
        '<div class="receipt-meta-left">' +
          '<div><strong>' + esc(RECEIPT_CONFIG.invoicePrefix) + '</strong> ' + esc(order.id) + '</div>' +
          (!isWalkin ? '<div><strong>' + esc(RECEIPT_CONFIG.customerLabel) + '</strong> ' + esc(order.customerName) + '</div>' : '') +
          '<div><strong>' + esc(RECEIPT_CONFIG.salesPersonLabel) + '</strong> ' + esc(STORE.cashier) + '</div>' +
        '</div>' +
        '<div class="receipt-meta-right">' +
          '<div><strong>' + esc(RECEIPT_CONFIG.dateLabel) + '</strong> ' + esc(fmtDateTime(order.date)) + '</div>' +
        '</div>' +
      '</div>' +
      // Line items table
      '<table class="receipt-items-table">' +
        '<thead><tr>' +
          '<th>' + esc(RECEIPT_CONFIG.tableProductLabel) + '</th>' +
          '<th class="text-right">' + esc(RECEIPT_CONFIG.tableQtyLabel) + '</th>' +
          '<th class="text-right">' + esc(RECEIPT_CONFIG.tableUnitPriceLabel) + '</th>' +
          '<th class="text-right">' + esc(RECEIPT_CONFIG.tableSubtotalLabel) + '</th>' +
        '</tr></thead>' +
        '<tbody>' + rows + '</tbody>' +
      '</table>' +
      // Totals
      '<div class="receipt-totals">' +
        '<div class="totals-row"><span>' + esc(RECEIPT_CONFIG.subtotalLabel) + '</span><span class="money">' + money(subtotalExcl) + '</span></div>' +
        '<div class="totals-row"><span>' + esc(RECEIPT_CONFIG.taxLabel2) + '</span><span class="money">' + money(vat) + '</span></div>' +
        '<div class="totals-row is-grand"><span>' + esc(RECEIPT_CONFIG.totalLabel) + '</span><span class="money">' + money(order.total) + '</span></div>' +
      '</div>' +
      // Payment info
      '<div class="receipt-payments">' +
        '<div class="totals-row"><span>' + esc(RECEIPT_CONFIG.totalPaidLabel) + '</span><span class="money">' + money(order.total) + '</span></div>' +
        (order.cashReceived ? '<div class="totals-row"><span>' + esc(RECEIPT_CONFIG.changeLabel) + '</span><span class="money">' + money(order.change) + '</span></div>' : '') +
        '<div class="receipt-payment-method">' + esc(methodDisplay) + '</div>' +
      '</div>' +
      // Footer
      '<div class="receipt-footer">' + esc(RECEIPT_CONFIG.footerText).replace(/\n/g, '<br>') + '</div>' +
    '</div>';
  }

  function payStepReceipt() {
    var order = payState.order;
    if (!order) return payStepMethod();
    var chips = '<span class="pill pill--paid">' + icon('check') + 'Paid</span>' +
      (order.change > 0 ? '<span class="pill pill--neutral">Change ' + price0(order.change) + '</span>' : '') +
      (order.reference ? '<span class="pill pill--neutral">' + esc(order.reference) + '</span>' : '');
    return '<div class="dialog pay-dialog" role="dialog" aria-modal="true" aria-labelledby="pay-title" tabindex="-1">' +
      payHead('Sale complete', 'Step 3 of 3 · Receipt ready', 3) +
      '<div class="pay-body">' +
        '<div class="receipt-success"><span class="success-orb">' + icon('check') + '</span><h3>Payment received</h3>' +
          '<p>' + esc(order.customerName) + ' · ' + esc(methodLabel(order.method)) + ' · ' + esc(order.id) + '</p>' +
          '<div class="receipt-amount">' + money(order.total) + '</div>' +
          '<div class="receipt-chips">' + chips + '</div>' +
          '<div class="receipt-actions"><button class="btn btn--secondary btn--sm" type="button" data-copy-receipt>' + icon('copy') + 'Copy receipt</button>' +
            '<button class="btn btn--secondary btn--sm" type="button" data-print>' + icon('printer') + 'Print</button></div></div>' +
        receiptPaper(order) +
      '</div>' +
      '<div class="pay-foot"><button class="btn btn--secondary btn--back" type="button" data-modal-close>Close</button>' +
        '<button class="btn btn--primary" type="button" data-new-sale>' + icon('plus') + 'New sale</button></div>' +
    '</div>';
  }

  function renderPayment(keepFocus) {
    if (!payState) resetPayState();
    var html = payState.step === 1 ? payStepMethod() : payState.step === 2 ? payStepTender() : payStepReceipt();
    mountModal(html, 'payment', keepFocus);
    if (keepFocus) {
      var dialog = $('#modal-root .dialog');
      if (dialog && dialog.focus) dialog.focus();
    }
    if (payState.step === 2 && payState.method === 'cash') {
      var input = $('#cash-input');
      if (input) {
        input.focus();
        try { input.setSelectionRange(input.value.length, input.value.length); } catch (err) { /* noop */ }
      }
      updateChange();
    }
  }

  function updateChange() {
    var total = cartSubtotal();
    var cash = parseMoney(payState.cash);
    var box = $('#change-box');
    var label = $('#change-label');
    var value = $('#change-value');
    var complete = $('[data-pay-complete]');
    if (!box || !value) return;
    if (cash >= total) {
      box.classList.remove('is-short', 'is-neutral');
      if (label) label.textContent = 'Change due';
      value.textContent = money(cash - total);
      if (complete) complete.disabled = !!payState.busy;
    } else {
      box.classList.toggle('is-short', cash > 0);
      box.classList.toggle('is-neutral', cash <= 0);
      if (label) label.textContent = cash > 0 ? 'Still to collect' : 'Amount to collect';
      value.textContent = money(total - cash);
      if (complete) complete.disabled = true;
    }
  }

  function goToTender() {
    payState.step = 2;
    renderPayment();
  }

  function payBack() {
    if (!payState) return;
    if (payState.step === 3) { closeModal(); return; }
    payState.step = 1;
    renderPayment();
  }

  function makeReference(prefix) {
    var d = new Date();
    function p(n) { return String(n).padStart(2, '0'); }
    var stamp = String(d.getFullYear()).slice(2) + p(d.getMonth() + 1) + p(d.getDate()) + '.' + p(d.getHours()) + p(d.getMinutes());
    var rand = Math.random().toString(36).slice(2, 6).toUpperCase();
    return prefix + stamp + '.' + rand;
  }

  function saleFailed(ps, message, link) {
    ps.busy = false;
    ps.error = message;
    ps.errorLink = link || null;
    if (payState === ps && ps.step === 2) renderPayment();
    else toast(message);
  }

  // Sends the cart to UltimatePOS. Prices, tax and stock are checked on the
  // server; the screen only updates once the sale is saved there.
  function completePayment() {
    if (!payState || payState.busy) return;
    var ps = payState;
    var total = cartSubtotal();
    if (!cartCount()) { toast('The sale is empty.'); return; }
    var method = ps.method;
    var cashReceived = 0;
    var change = 0;
    var reference = (ps.reference || '').trim();
    var customer = cartCustomer();
    var phone = '';

    if (method === 'cash') {
      cashReceived = parseMoney(ps.cash);
      if (cashReceived < total) { toast('Enter at least ' + money(total) + ' in cash.'); return; }
      change = cashReceived - total;
      reference = '';
    }
    if (method === 'mobile') {
      reference = reference || makeReference('MP');
      phone = (ps.phone || (customer.type === 'walk-in' ? '' : customer.phone) || '').trim();
      if (phone === 'No phone number') phone = '';
    }
    if (method === 'card') reference = reference || makeReference('TXN-');
    if (method === 'credit') {
      var account = validCreditCustomer();
      if (!account) { toast('Choose an account with enough headroom.'); return; }
      customer = account;
      reference = '';
    }

    var entries = cartEntries();
    var payload = {
      customer_id: customer.id,
      method: method,
      items: entries.map(function (entry) { return { id: entry.product.id, qty: entry.qty }; }),
      cash_received: method === 'cash' ? cashReceived : null,
      reference: reference || null,
      provider: method === 'mobile' ? ps.provider : null,
      phone: phone || null,
      expected_total: Math.round(total * 100) / 100
    };

    ps.busy = true;
    ps.error = '';
    ps.errorLink = null;
    renderPayment();

    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    fetch(window.KK_SALE_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': tokenMeta ? tokenMeta.getAttribute('content') : ''
      },
      body: JSON.stringify(payload)
    }).then(function (response) {
      return response.json().catch(function () { return null; }).then(function (body) {
        return { status: response.status, body: body };
      });
    }).then(function (res) {
      var body = res.body || {};
      if (res.status === 401 || res.status === 419) {
        saleFailed(ps, 'Your session has expired, so the sale was not recorded. Reload the page and sign in again.');
        return;
      }
      if (!body.success) {
        var link = body.open_register_url ? { href: body.open_register_url, label: 'Open a register' } : null;
        var message = body.msg || body.message || 'The sale was not recorded. Try again.';
        if (body.errors) {
          var first = Object.keys(body.errors)[0];
          if (first && body.errors[first][0]) message = body.errors[first][0];
        }
        saleFailed(ps, message, link);
        return;
      }
      recordSaleLocally(ps, body.sale, customer, entries, method, reference, change, cashReceived);
    }).catch(function () {
      saleFailed(ps, 'Could not reach UltimatePOS, so the sale was not recorded. Check the connection and try again.');
    });
  }

  function recordSaleLocally(ps, sale, customer, entries, method, reference, change, cashReceived) {
    var total = Number(sale.total);
    var order = {
      id: sale.invoice_no || ('SALE-' + sale.id),
      customerId: customer.id,
      customerName: customer.name,
      date: sale.date || new Date().toISOString(),
      method: method,
      status: method === 'credit' ? 'Credit' : 'Paid',
      reference: reference,
      change: change,
      cashReceived: cashReceived,
      items: entries.map(function (entry) {
        return {
          productId: entry.product.id,
          name: entry.product.name,
          qty: entry.qty,
          price: entry.product.price,
          unit: entry.product.unit,
          cat: entry.product.cat
        };
      }),
      itemCount: entries.reduce(function (sum, entry) { return sum + entry.qty; }, 0),
      total: total
    };

    if (method === 'credit') state.outstanding[customer.id] = outstandingOf(customer) + total;
    entries.forEach(function (entry) {
      var next = stockOf(entry.product.id) - entry.qty;
      state.stock[entry.product.id] = Math.max(0, next);
    });
    state.orders.unshift(order);
    state.cart = {};
    state.customerId = defaultCustomerId();
    saveState();

    ps.busy = false;
    ps.order = order;
    ps.step = 3;
    if (payState === ps) renderPayment();
    else toast('Sale ' + order.id + ' recorded.');
    renderCart();
    syncBadges();
  }

  function finishSale() {
    closeModal();
    resetPayState();
    if (location.hash.indexOf('#/pos') === 0) renderRoute();
    else navigate('/pos');
    setTimeout(function () {
      var search = $('#pos-search');
      if (search) search.focus();
    }, 160);
  }

  /* ---------- Clipboard + export ----------------------------------------- */

  function legacyCopy(text) {
    var area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '-1000px';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    try { document.execCommand('copy'); } catch (err) { /* ignore */ }
    document.body.removeChild(area);
  }

  function copyText(text, message) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () {
        toast(message);
      }).catch(function () {
        legacyCopy(text);
        toast(message);
      });
    } else {
      legacyCopy(text);
      toast(message);
    }
  }

  function receiptText(order) {
    var lines = [];
    lines.push(STORE.name);
    lines.push(STORE.branch + ' · ' + STORE.register);
    lines.push('Receipt ' + order.id + '  ' + fmtDateTime(order.date));
    lines.push('Customer: ' + order.customerName);
    lines.push('--------------------------------');
    order.items.forEach(function (item) {
      lines.push(item.qty + ' × ' + item.name);
      lines.push('  ' + price0(item.price) + ' each        ' + price0(item.price * item.qty));
    });
    lines.push('--------------------------------');
    lines.push('Total: ' + money(order.total));
    lines.push('Method: ' + methodLabel(order.method));
    if (order.reference) lines.push('Reference: ' + order.reference);
    if (order.cashReceived) {
      lines.push('Cash received: ' + money(order.cashReceived));
      lines.push('Change: ' + money(order.change));
    }
    if (STORE.receipt_footer) {
      lines.push('');
      lines.push(STORE.receipt_footer);
    }
    return lines.join('\n');
  }

  function downloadFile(filename, content, mime) {
    var blob = new Blob([content], { type: mime || 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }

  function exportInventory() {
    var rows = [['SKU', 'Product', 'Category', 'Unit', 'Price (' + (STORE.currency || CURRENCY_SYMBOL) + ')', 'Stock on hand', 'Reorder at', 'Status']];
    PRODUCTS.forEach(function (p) {
      var stock = stockOf(p.id);
      rows.push([
        p.sku, p.name, categoryById(p.cat).label, p.unit, p.price, stock, p.lowAt,
        stock <= 0 ? 'Out of stock' : stock <= p.lowAt ? 'Low stock' : 'In stock'
      ]);
    });
    var csv = rows.map(function (row) {
      return row.map(function (cell) {
        var text = String(cell);
        return /[",\n]/.test(text) ? '"' + text.replace(/"/g, '""') + '"' : text;
      }).join(',');
    }).join('\r\n');
    downloadFile('kingdom-key-inventory.csv', csv);
    toast('Inventory CSV downloaded.');
  }

  function exportOrders() {
    var rows = [['Order', 'Date', 'Customer', 'Method', 'Status', 'Items', 'Total (' + (STORE.currency || CURRENCY_SYMBOL) + ')', 'Reference']];
    state.orders.forEach(function (order) {
      rows.push([
        order.id, fmtDateTime(order.date), order.customerName, methodLabel(order.method),
        order.status, order.itemCount, order.total, order.reference || ''
      ]);
    });
    var csv = rows.map(function (row) {
      return row.map(function (cell) {
        var text = String(cell);
        return /[",\n]/.test(text) ? '"' + text.replace(/"/g, '""') + '"' : text;
      }).join(',');
    }).join('\r\n');
    downloadFile('kingdom-key-sales.csv', csv);
    toast('Sales CSV downloaded.');
  }

  /* ---------- List refresh helpers --------------------------------------- */

  function refreshCatalogue() {
    var products = filteredCatalogue();
    var grid = $('#product-grid');
    if (grid) grid.innerHTML = catalogueMarkup();
    var count = $('#product-count');
    if (count) count.textContent = String(products.length);
    $$('.category-strip .chip').forEach(function (chip) {
      var active = chip.getAttribute('data-cat') === ui.posCat;
      chip.classList.toggle('is-active', active);
    });
  }

  function refreshInventory() {
    var box = $('#inv-results');
    if (box) box.innerHTML = inventoryResults(inventoryList());
    $$('[data-inv-tab]').forEach(function (tab) {
      tab.classList.toggle('is-active', tab.getAttribute('data-inv-tab') === ui.invTab);
    });
  }

  function refreshOrders() {
    var list = orderList();
    var box = $('#order-results');
    if (box) box.innerHTML = orderResults(list);
    var count = $('#order-count');
    if (count) count.textContent = String(list.length);
    var total = $('#order-total');
    if (total) total.textContent = money0(list.reduce(function (sum, o) { return sum + o.total; }, 0));
    $$('[data-order-tab]').forEach(function (tab) {
      tab.classList.toggle('is-active', tab.getAttribute('data-order-tab') === ui.orderTab);
    });
  }

  /* ---------- Actions ----------------------------------------------------- */

  function handleAction(action) {
    switch (action) {
      case 'open-menu': openMenu(); break;
      case 'close-menu': closeMenu(); break;
      case 'notifications': openNotifications(); break;
      case 'export': exportInventory(); break;
      case 'export-orders': exportOrders(); break;
      case 'range': toast('Showing the last 7 days.'); break;
      case 'clear-pos-search':
        ui.posQuery = '';
        renderRoute();
        setTimeout(function () { var input = $('#pos-search'); if (input) input.focus(); }, 60);
        break;
      default: break;
    }
  }

  function toggleThemeColor(key) {
    appearance = window.KKTheme.apply({ color: key, mode: appearance.mode }, true);
    $$('[data-theme-color]').forEach(function (swatch) {
      var active = swatch.getAttribute('data-theme-color') === key;
      swatch.classList.toggle('is-active', active);
      swatch.setAttribute('aria-pressed', String(active));
    });
    var label = $('#theme-current-label');
    if (label) label.textContent = window.KKTheme.THEMES[key].label;
    toast('Theme colour set to ' + window.KKTheme.THEMES[key].label + '.');
  }

  function toggleMode(mode) {
    appearance = window.KKTheme.apply({ color: appearance.color, mode: mode }, true);
    $$('.mode-card[data-mode-choice]').forEach(function (card) {
      var active = card.getAttribute('data-mode-choice') === mode;
      card.classList.toggle('is-active', active);
      card.setAttribute('aria-pressed', String(active));
    });
    toast(mode === 'system' ? 'Following your device appearance.' : mode === 'dark' ? 'Dark mode on.' : 'Light mode on.');
  }

  /* ---------- Events ------------------------------------------------------ */

  function onClick(event) {
    var el;

    if (event.target.closest('[data-skip]')) {
      event.preventDefault();
      var view = $('#view');
      if (view) {
        view.focus();
        view.scrollIntoView({ block: 'start' });
      }
      return;
    }

    if ((el = event.target.closest('[data-modal-close]'))) {
      event.preventDefault();
      closeModal();
      return;
    }

    if ((el = event.target.closest('[data-action]'))) {
      event.preventDefault();
      handleAction(el.getAttribute('data-action'));
      return;
    }

    if ((el = event.target.closest('[data-route]'))) {
      event.preventDefault();
      if (el.hasAttribute('data-inv')) ui.invTab = el.getAttribute('data-inv');
      if (el.hasAttribute('data-order-tab')) ui.orderTab = el.getAttribute('data-order-tab');
      navigate(el.getAttribute('data-route'));
      return;
    }

    if ((el = event.target.closest('[data-add-id]'))) {
      event.preventDefault();
      addToCart(el.getAttribute('data-add-id'));
      return;
    }

    if ((el = event.target.closest('[data-qty]'))) {
      event.preventDefault();
      changeQuantity(el.getAttribute('data-qty'), Number(el.getAttribute('data-delta')));
      return;
    }

    if ((el = event.target.closest('[data-remove]'))) {
      event.preventDefault();
      removeLine(el.getAttribute('data-remove'));
      return;
    }

    if ((el = event.target.closest('[data-clear-cart]'))) {
      event.preventDefault();
      openConfirmClear();
      return;
    }

    if (event.target.closest('[data-confirm-clear]')) {
      event.preventDefault();
      state.cart = {};
      saveState();
      closeModal();
      renderCart();
      toast('Sale cleared.');
      return;
    }

    if ((el = event.target.closest('[data-pay]'))) {
      event.preventDefault();
      if (el.disabled) return;
      openPayment();
      return;
    }

    if (event.target.closest('[data-pay-next]')) {
      event.preventDefault();
      goToTender();
      return;
    }

    if (event.target.closest('[data-pay-back]')) {
      event.preventDefault();
      payBack();
      return;
    }

    if (event.target.closest('[data-pay-complete]')) {
      event.preventDefault();
      completePayment();
      return;
    }

    if ((el = event.target.closest('[data-method]'))) {
      event.preventDefault();
      payState.method = el.getAttribute('data-method');
      if (payState.method === 'credit') {
        var current = cartCustomer();
        if (!payState.creditId && current.type === 'account') payState.creditId = current.id;
      }
      renderPayment(true);
      return;
    }

    if ((el = event.target.closest('[data-provider]'))) {
      event.preventDefault();
      payState.provider = el.getAttribute('data-provider');
      renderPayment(true);
      return;
    }

    if ((el = event.target.closest('[data-credit-customer]'))) {
      event.preventDefault();
      if (el.disabled) return;
      payState.creditId = el.getAttribute('data-credit-customer');
      state.customerId = payState.creditId;
      saveState();
      renderPayment(true);
      return;
    }

    if ((el = event.target.closest('[data-quick-cash]'))) {
      event.preventDefault();
      payState.cash = el.getAttribute('data-quick-cash');
      var input = $('#cash-input');
      if (input) input.value = payState.cash;
      updateChange();
      return;
    }

    if (event.target.closest('[data-cash-exact]')) {
      event.preventDefault();
      payState.cash = String(Math.round(cartSubtotal()));
      var cashInput = $('#cash-input');
      if (cashInput) cashInput.value = payState.cash;
      updateChange();
      return;
    }

    if ((el = event.target.closest('[data-new-sale]'))) {
      event.preventDefault();
      finishSale();
      return;
    }

    if ((el = event.target.closest('[data-customer-open]'))) {
      event.preventDefault();
      openCustomerModal(el.getAttribute('data-customer-open'));
      return;
    }

    if ((el = event.target.closest('[data-customer-id]'))) {
      event.preventDefault();
      chooseCustomer(el.getAttribute('data-customer-id'));
      return;
    }

    if (event.target.closest('[data-customer-back]')) {
      event.preventDefault();
      ui.customerTarget = null;
      renderPayment();
      return;
    }

    if (event.target.closest('[data-copy-receipt]')) {
      event.preventDefault();
      if (payState && payState.order) copyText(receiptText(payState.order), 'Receipt copied to clipboard.');
      return;
    }

    if (event.target.closest('[data-copy-order]')) {
      event.preventDefault();
      var copyId = event.target.closest('[data-copy-order]').getAttribute('data-copy-order');
      var order = state.orders.find(function (o) { return o.id === copyId; });
      if (order) copyText(receiptText(order), 'Receipt copied to clipboard.');
      return;
    }

    if (event.target.closest('[data-print]')) {
      event.preventDefault();
      window.print();
      return;
    }

    if ((el = event.target.closest('[data-theme-color]'))) {
      event.preventDefault();
      toggleThemeColor(el.getAttribute('data-theme-color'));
      return;
    }

    if ((el = event.target.closest('.mode-card[data-mode-choice]'))) {
      event.preventDefault();
      toggleMode(el.getAttribute('data-mode-choice'));
      return;
    }

    if ((el = event.target.closest('[data-cat]'))) {
      event.preventDefault();
      ui.posCat = el.getAttribute('data-cat');
      refreshCatalogue();
      return;
    }

    if ((el = event.target.closest('[data-inv-tab]'))) {
      event.preventDefault();
      ui.invTab = el.getAttribute('data-inv-tab');
      refreshInventory();
      return;
    }

    if ((el = event.target.closest('[data-order-tab]'))) {
      event.preventDefault();
      ui.orderTab = el.getAttribute('data-order-tab');
      refreshOrders();
      return;
    }

    if ((el = event.target.closest('[data-product]'))) {
      event.preventDefault();
      openProductDetail(el.getAttribute('data-product'));
      return;
    }

    if ((el = event.target.closest('[data-order]'))) {
      event.preventDefault();
      openOrderDetail(el.getAttribute('data-order'));
      return;
    }

    if ((el = event.target.closest('[data-start-sale]'))) {
      event.preventDefault();
      if (el.disabled) return;
      var id = el.getAttribute('data-start-sale');
      closeModal();
      addToCart(id);
      navigate('/pos');
      return;
    }

    if ((el = event.target.closest('[data-notice-go]'))) {
      event.preventDefault();
      var route = el.getAttribute('data-notice-go');
      closeModal();
      navigate('/' + route);
      return;
    }

    if (event.target.closest('[data-cart-open]')) {
      event.preventDefault();
      openPhoneCart();
      return;
    }

    if (event.target.closest('[data-cart-close]')) {
      event.preventDefault();
      closePhoneCart();
      return;
    }

    if (event.target.closest('.sidebar-scrim')) {
      closeMenu();
      return;
    }
  }

  function onInput(event) {
    var id = event.target.id;
    if (id === 'pos-search') {
      ui.posQuery = event.target.value;
      refreshCatalogue();
      return;
    }
    if (id === 'inv-search') {
      ui.invQuery = event.target.value;
      refreshInventory();
      return;
    }
    if (id === 'order-search') {
      ui.orderQuery = event.target.value;
      refreshOrders();
      return;
    }
    if (id === 'cash-input') {
      payState.cash = event.target.value.replace(/[^0-9.]/g, '');
      updateChange();
      return;
    }
    if (id === 'pay-reference') {
      payState.reference = event.target.value;
      return;
    }
    if (id === 'pay-phone') {
      payState.phone = event.target.value;
      return;
    }
    if (id === 'customer-search') {
      ui.customerQuery = event.target.value;
      var list = $('#customer-list');
      if (list) list.innerHTML = customerListMarkup(ui.customerQuery);
    }
  }

  function onChange(event) {
    if (event.target.id === 'inv-sort') {
      ui.invSort = event.target.value;
      refreshInventory();
    }
  }

  function onKeyDown(event) {
    var root = $('#modal-root');
    var open = root && root.classList.contains('is-open');

    if (open) {
      if (event.key === 'Escape') {
        event.preventDefault();
        if (modal.kind === 'customer' && ui.customerTarget === 'payment') {
          ui.customerTarget = null;
          renderPayment();
        } else if (modal.kind === 'payment' && payState && payState.step === 2) {
          payBack();
        } else {
          closeModal();
        }
        return;
      }
      if (event.key === 'Tab') {
        var dialog = root.querySelector('.dialog');
        if (!dialog) return;
        var focusables = focusablesIn(dialog);
        if (!focusables.length) { event.preventDefault(); dialog.focus(); return; }
        var first = focusables[0];
        var last = focusables[focusables.length - 1];
        if (event.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
      return;
    }

    var cartPane = $('#pos-cart');
    if (cartPane && cartPane.classList.contains('is-open')) {
      if (event.key === 'Escape') {
        event.preventDefault();
        closePhoneCart();
        return;
      }
      if (event.key === 'Tab') {
        var cartFocusables = focusablesIn(cartPane);
        if (!cartFocusables.length) { event.preventDefault(); cartPane.focus(); return; }
        var cartFirst = cartFocusables[0];
        var cartLast = cartFocusables[cartFocusables.length - 1];
        if (!cartPane.contains(document.activeElement)) {
          event.preventDefault();
          cartFirst.focus();
        } else if (event.shiftKey && document.activeElement === cartFirst) {
          event.preventDefault();
          cartLast.focus();
        } else if (!event.shiftKey && document.activeElement === cartLast) {
          event.preventDefault();
          cartFirst.focus();
        }
        return;
      }
    }

    var tag = (event.target.tagName || '').toLowerCase();
    var typing = tag === 'input' || tag === 'textarea' || tag === 'select' || event.target.isContentEditable;
    if (event.key === '/' && !typing && document.body.dataset.view === 'pos') {
      var search = $('#pos-search');
      if (search) { event.preventDefault(); search.focus(); }
    }
    if (event.key === 'Escape') {
      var cartPane = $('#pos-cart');
      if (cartPane && cartPane.classList.contains('is-open')) {
        event.preventDefault();
        closePhoneCart();
        return;
      }
      closeMenu();
    }
  }

  function onAppearance(event) {
    appearance = { color: event.detail.color, mode: event.detail.mode };
  }

  /* ---------- Router + boot ---------------------------------------------- */

  VIEWS.pos = viewPos;
  VIEWS.inventory = viewInventory;
  VIEWS.orders = viewOrders;
  VIEWS.settings = viewSettings;

  function renderRoute() {
    var route = parseRoute();
    var name = ROUTES[route.name] ? route.name : 'overview';
    updateShell(name);
    document.body.dataset.view = name;
    var view = $('#view');
    if (!view) return;
    view.innerHTML = (VIEWS[name] || viewOverview)();
    window.scrollTo(0, 0);

    if (name === 'pos') {
      renderCart();
      if (route.sub === 'pay' && cartCount() > 0) openPayment();
    }

    if (name === 'inventory') {
      var filter = route.params.get('filter');
      if (filter === 'low' || filter === 'out') {
        ui.invTab = filter;
        refreshInventory();
      }
    }
  }

  function boot() {
    injectIcons();
    document.addEventListener('click', onClick);
    document.addEventListener('input', onInput);
    document.addEventListener('change', onChange);
    document.addEventListener('keydown', onKeyDown);
    document.addEventListener('kk:appearance', onAppearance);
    window.addEventListener('hashchange', function () {
      closePhoneCart(false);
      renderRoute();
    });

    if (!location.hash) history.replaceState(null, '', location.pathname + location.search + '#/overview');
    renderRoute();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
