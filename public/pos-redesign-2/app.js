(function () {
  const PRODUCTS = [
    { id: 1, name: 'Dangote Cement 50kg', sku: 'CEM-001', stock: 340, unit: 'bag', price: 24500, cat: 'cement' },
    { id: 2, name: 'Lafarge Supaset 50kg', sku: 'CEM-002', stock: 128, unit: 'bag', price: 25800, cat: 'cement' },
    { id: 3, name: 'WIVOKIL Herbicide 500ml', sku: 'AGR-050', stock: 634, unit: 'litre', price: 7000, cat: 'agro' },
    { id: 4, name: 'NPK 23:21:0+4S 50kg', sku: 'AGR-012', stock: 14, unit: 'bag', price: 78500, cat: 'agro' },
    { id: 5, name: 'Urea Top-Dressing 50kg', sku: 'AGR-015', stock: 0, unit: 'bag', price: 74000, cat: 'agro' },
    { id: 6, name: 'IBR Galvanised Sheet 3.0m', sku: 'ROF-104', stock: 215, unit: 'sheet', price: 19200, cat: 'roofing' },
    { id: 7, name: 'Corrugated Sheet 3.6m', sku: 'ROF-108', stock: 12, unit: 'sheet', price: 21500, cat: 'roofing' },
    { id: 8, name: 'Heavy Wheelbarrow', sku: 'EQP-201', stock: 19, unit: 'piece', price: 115000, cat: 'equipment' },
    { id: 9, name: 'Knapsack Sprayer 16L', sku: 'EQP-214', stock: 42, unit: 'piece', price: 38500, cat: 'equipment' },
    { id: 10, name: 'Hybrid Maize Seed 10kg', sku: 'AGR-088', stock: 9, unit: 'bag', price: 46000, cat: 'agro' }
  ];

  const ORDERS = [
    { id: '#00842', customer: 'Grace Phiri', meta: 'Today, 22:18 · 4 items', total: 69325, status: 'Paid', badge: 'var(--sem-success-bg);color:var(--sem-success)' },
    { id: '#00841', customer: 'Walk-in', meta: 'Today, 16:40 · 4 items', total: 69325, status: 'Paid', badge: 'var(--sem-success-bg);color:var(--sem-success)' },
    { id: '#00840', customer: 'Kamuzu Agro Dealers', meta: 'Today, 14:10 · 12 items', total: 339375, status: 'Lay-bye', badge: 'var(--sem-warning-bg);color:var(--sem-warning)' },
    { id: '#00839', customer: 'Felix Mkandawire', meta: 'Today, 10:19 · 3 items', total: 70500, status: 'Paid', badge: 'var(--sem-success-bg);color:var(--sem-success)' }
  ];

  let cart = [
    { ...PRODUCTS[0], qty: 5 },
    { ...PRODUCTS[5], qty: 4 }
  ];
  let state = { cat: 'all', q: '', total: 0, payMode: 'full', payMethod: 'Cash', editIdx: null, qtyBuf: 1, offline: false };

  const fmt = (n) => 'MWK ' + Math.round(Number(n || 0)).toLocaleString('en-US');

  window.showToast = function (msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.style.display = 'block';
    clearTimeout(t._t);
    t._t = setTimeout(() => { t.style.display = 'none'; }, 2000);
  };

  window.closeModal = (id) => document.getElementById(id)?.classList.remove('is-open');

  window.switchView = function (view) {
    document.querySelectorAll('.view-pane').forEach((p) => p.classList.toggle('is-active', p.id === 'view-' + view));
    document.querySelectorAll('.app-nav-btn').forEach((b) => b.classList.toggle('is-active', b.dataset.view === view));
  };

  function renderGrid() {
    const q = state.q.trim().toLowerCase();
    const list = PRODUCTS.filter((p) => (state.cat === 'all' || p.cat === state.cat) && (!q || p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q)));
    document.getElementById('pos-grid').innerHTML = list.map((p) => {
      const sc = p.stock <= 0 ? 'stock-pill--out' : p.stock <= 15 ? 'stock-pill--low' : 'stock-pill--ok';
      const sl = p.stock <= 0 ? 'Out of stock' : `${p.stock} ${p.unit}s`;
      return `
        <button type="button" class="product-card" data-pid="${p.id}" ${p.stock <= 0 ? 'disabled' : ''}>
          <div style="display:flex; justify-content:space-between; align-items:center; gap:4px;">
            <span class="cat-tag cat-tag--${p.cat}">${p.cat}</span>
            <span class="stock-pill ${sc}">${sl}</span>
          </div>
          <div class="prod-title">${p.name}</div>
          <div style="display:flex; justify-content:space-between; align-items:baseline;">
            <span class="prod-price">${fmt(p.price)}</span>
            <span style="font-size:11px; color:#475569;">/${p.unit}</span>
          </div>
        </button>`;
    }).join('');
  }

  function renderCart() {
    const tbody = document.getElementById('cart-tbody');
    if (cart.length === 0) {
      tbody.innerHTML = `<tr><td colspan="4" style="text-align:center; padding:32px; color:#475569;">Tap any product to start an order.</td></tr>`;
    } else {
      tbody.innerHTML = cart.map((i, idx) => `
        <tr>
          <td><strong style="font-size:13px;">${i.name}</strong><div style="font-size:11px; color:#475569;" class="tnum">${fmt(i.price)} / ${i.unit}</div></td>
          <td style="text-align:center;">
            <div class="qty-stepper">
              <button type="button" data-qdown="${idx}">−</button>
              <button type="button" class="qty-pill" data-qpill="${idx}">${i.qty}</button>
              <button type="button" data-qup="${idx}">+</button>
            </div>
          </td>
          <td style="text-align:right; font-weight:800;" class="tnum">${fmt(i.qty * i.price)}</td>
          <td style="text-align:right;"><button type="button" class="btn" style="height:32px; padding:0 8px; color:var(--sem-danger);" data-rem="${idx}">✕</button></td>
        </tr>`).join('');
    }
    state.total = cart.reduce((s, i) => s + i.qty * i.price, 0);
    document.getElementById('cart-total').textContent = fmt(state.total);
    document.getElementById('phone-cart-label').textContent = `${cart.length} items · ${fmt(state.total)}`;
  }

  function renderLists() {
    const invQ = (document.getElementById('inv-search')?.value || '').trim().toLowerCase();
    const invTab = document.querySelector('#inv-tabs .cat-pill.is-active')?.dataset.inv || 'all';
    const invFiltered = PRODUCTS.filter((p) => {
      if (invTab === 'low' && !(p.stock > 0 && p.stock <= 15)) return false;
      if (invTab === 'out' && p.stock > 0) return false;
      if (invQ && !p.name.toLowerCase().includes(invQ) && !p.sku.toLowerCase().includes(invQ)) return false;
      return true;
    });
    document.getElementById('inventory-list').innerHTML = invFiltered.map((p) => `
      <div class="list-row">
        <div><strong>${p.name}</strong><div style="font-size:12px; color:#475569;">${p.sku} · ${fmt(p.price)} / ${p.unit}</div></div>
        <span class="stock-pill ${p.stock <= 0 ? 'stock-pill--out' : p.stock <= 15 ? 'stock-pill--low' : 'stock-pill--ok'}">${p.stock} ${p.unit}s</span>
      </div>`).join('');

    const ordTab = document.querySelector('#ord-tabs .cat-pill.is-active')?.dataset.ord || 'all';
    const ordFiltered = ORDERS.filter((o) => ordTab === 'all' || o.status === ordTab);
    document.getElementById('orders-list').innerHTML = ordFiltered.map((o) => `
      <div class="list-row">
        <div><strong>${o.id} · ${o.customer}</strong><div style="font-size:12px; color:#475569;">${o.meta}</div></div>
        <div style="text-align:right;">
          <div class="tnum" style="font-weight:800;">${fmt(o.total)}</div>
          <span class="cat-tag" style="background:${o.badge};">${o.status}</span>
        </div>
      </div>`).join('');
  }

  document.addEventListener('click', (e) => {
    const nav = e.target.closest('.app-nav-btn');
    if (nav) { switchView(nav.dataset.view); return; }

    const cat = e.target.closest('.cat-pill');
    if (cat) {
      document.querySelectorAll('.cat-pill').forEach((c) => c.classList.remove('is-active'));
      cat.classList.add('is-active');
      state.cat = cat.dataset.cat;
      renderGrid();
      return;
    }

    const card = e.target.closest('.product-card');
    if (card) {
      const p = PRODUCTS.find((x) => x.id === Number(card.dataset.pid));
      if (!p) return;
      const ex = cart.find((c) => c.id === p.id);
      if (ex) ex.qty += 1; else cart.push({ ...p, qty: 1 });
      renderCart();
      showToast(`+1 ${p.name}`);
      return;
    }

    if (e.target.dataset.qup !== undefined) { cart[e.target.dataset.qup].qty += 1; renderCart(); return; }
    if (e.target.dataset.qdown !== undefined) {
      const idx = Number(e.target.dataset.qdown);
      if (cart[idx].qty > 1) cart[idx].qty -= 1; else cart.splice(idx, 1);
      renderCart();
      return;
    }
    if (e.target.dataset.rem !== undefined) { cart.splice(Number(e.target.dataset.rem), 1); renderCart(); return; }

    if (e.target.dataset.qpill !== undefined) {
      state.editIdx = Number(e.target.dataset.qpill);
      state.qtyBuf = cart[state.editIdx].qty;
      document.getElementById('qty-title').textContent = cart[state.editIdx].name;
      document.getElementById('qty-val').textContent = state.qtyBuf;
      document.getElementById('modal-qty').classList.add('is-open');
      return;
    }

    if (e.target.dataset.add) {
      state.qtyBuf += Number(e.target.dataset.add);
      document.getElementById('qty-val').textContent = state.qtyBuf;
      return;
    }

    const pm = e.target.closest('[data-paymode]');
    if (pm) {
      document.querySelectorAll('[data-paymode]').forEach((x) => x.classList.remove('is-selected'));
      pm.classList.add('is-selected');
      state.payMode = pm.dataset.paymode;
      return;
    }

    const met = e.target.closest('[data-method]');
    if (met) {
      document.querySelectorAll('[data-method]').forEach((x) => x.classList.remove('is-selected'));
      met.classList.add('is-selected');
      state.payMethod = met.dataset.method;
      return;
    }

    if (e.target.dataset.bill) {
      document.getElementById('pay-received').value = e.target.dataset.bill;
      updateChange();
    }
  });

  function updateChange() {
    const rec = Number(document.getElementById('pay-received').value || 0);
    document.getElementById('pay-change').textContent = fmt(Math.max(0, rec - state.total));
  }

  document.getElementById('pos-search')?.addEventListener('input', (e) => { state.q = e.target.value; renderGrid(); });
  document.getElementById('btn-clear-cart')?.addEventListener('click', () => { cart = []; renderCart(); });
  document.getElementById('btn-open-cart')?.addEventListener('click', () => {
    document.getElementById('pos-cart-pane').classList.add('is-open');
    document.getElementById('btn-close-cart').style.display = 'inline-flex';
  });
  document.getElementById('btn-close-cart')?.addEventListener('click', () => {
    document.getElementById('pos-cart-pane').classList.remove('is-open');
  });
  document.getElementById('btn-qty-apply')?.addEventListener('click', () => {
    if (state.editIdx !== null) { cart[state.editIdx].qty = Math.max(1, state.qtyBuf); renderCart(); }
    closeModal('modal-qty');
  });
  document.getElementById('btn-sync')?.addEventListener('click', () => {
    state.offline = !state.offline;
    document.getElementById('btn-sync').classList.toggle('is-offline', state.offline);
    document.getElementById('sync-label').textContent = state.offline ? 'Offline · 3 queued' : 'Online · Synced';
  });

  // Guided 3-step payment
  document.getElementById('btn-take-payment')?.addEventListener('click', () => {
    if (cart.length === 0) return showToast('Add items first');
    document.getElementById('pay-step-sub').textContent = 'Step 1 of 3';
    document.getElementById('pay-step-title').textContent = 'Take Payment';
    document.getElementById('pay-due-1').textContent = fmt(state.total);
    document.getElementById('pay-step-1').style.display = 'flex';
    document.getElementById('pay-step-2').style.display = 'none';
    document.getElementById('pay-step-3').style.display = 'none';
    document.getElementById('modal-payment').classList.add('is-open');
  });

  document.getElementById('btn-pay-next-1')?.addEventListener('click', () => {
    document.getElementById('pay-step-sub').textContent = 'Step 2 of 3';
    document.getElementById('pay-step-title').textContent = 'Take ' + state.payMethod;
    document.getElementById('pay-method-label').textContent = state.payMethod;
    document.getElementById('pay-due-2').textContent = fmt(state.total);
    document.getElementById('pay-received').value = state.total;
    updateChange();
    document.getElementById('pay-step-1').style.display = 'none';
    document.getElementById('pay-step-2').style.display = 'flex';
  });

  document.getElementById('btn-pay-back-2')?.addEventListener('click', () => {
    document.getElementById('pay-step-sub').textContent = 'Step 1 of 3';
    document.getElementById('pay-step-title').textContent = 'Take Payment';
    document.getElementById('pay-step-2').style.display = 'none';
    document.getElementById('pay-step-1').style.display = 'flex';
  });

  document.getElementById('pay-received')?.addEventListener('input', updateChange);
  document.getElementById('btn-exact')?.addEventListener('click', () => {
    document.getElementById('pay-received').value = state.total;
    updateChange();
  });

  document.getElementById('btn-pay-confirm')?.addEventListener('click', () => {
    document.getElementById('pay-step-sub').textContent = 'Step 3 of 3';
    document.getElementById('pay-step-title').textContent = 'Payment Received';
    document.getElementById('pay-done-amt').textContent = fmt(state.total);
    document.getElementById('pay-done-meta').textContent = `${state.payMode === 'laybye' ? 'Lay-bye deposit' : 'Paid in full'} · ${state.payMethod} · Order #00843`;
    document.getElementById('receipt-items').innerHTML = cart.map((i) => `
      <div style="display:flex; justify-content:space-between;">
        <span>${i.qty} × ${i.name}</span>
        <span class="tnum">${fmt(i.qty * i.price)}</span>
      </div>`).join('');
    document.getElementById('pay-step-2').style.display = 'none';
    document.getElementById('pay-step-3').style.display = 'flex';
  });

  document.getElementById('inv-search')?.addEventListener('input', renderLists);
  document.querySelectorAll('#inv-tabs .cat-pill, #ord-tabs .cat-pill').forEach((b) => {
    b.addEventListener('click', () => {
      b.parentElement.querySelectorAll('.cat-pill').forEach((x) => x.classList.remove('is-active'));
      b.classList.add('is-active');
      renderLists();
    });
  });

  document.getElementById('btn-new-sale')?.addEventListener('click', () => {
    cart = [];
    renderCart();
    closeModal('modal-payment');
    document.getElementById('pos-cart-pane').classList.remove('is-open');
  });

  // Expose for studio iframe
  window.setAppTheme = (cls) => {
    document.getElementById('app-body').className = cls;
  };
  window.setAppView = (v) => switchView(v);

  renderGrid();
  renderCart();
  renderLists();
})();
