'use strict';

const PRODUCTS = [
    { id: 'wivokil', name: 'WIVOKIL', code: 'WIV-001', category: 'Agro', price: 7000, stock: 634 },
    { id: 'shumba', name: 'SHUMBA SUPER', code: 'SHU-002', category: 'Agro', price: 8500, stock: 94 },
    { id: 'nkope', name: 'NKOPE CEMENT', code: 'NKO-003', category: 'Cement', price: null, stock: 81 },
    { id: 'npk', name: 'NPK 50KGs', code: 'NPK-004', category: 'Agro', price: null, stock: 14 },
    { id: 'njati', name: 'NJATI CEMENT', code: 'NJA-005', category: 'Cement', price: null, stock: 0 }
];

const CUSTOMERS = [
    { id: 'walkin', name: 'Walk-in customer', phone: '', debt: 0 },
    { id: 'moses', name: 'Moses Banda', phone: '+265 991 234 567', debt: 4800 },
    { id: 'thoko', name: 'Thoko Phiri', phone: '+265 888 123 456', debt: 0 },
    { id: 'limbe', name: 'Limbe Hardware', phone: '+265 999 555 222', debt: 12000 }
];

const STORAGE_KEY = 'kk-pos-prototype-v2';
const params = new URLSearchParams(window.location.search);

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

const state = {
    cart: [
        { id: 'wivokil', qty: 1, price: 7000 },
        { id: 'shumba', qty: 1, price: 8500 }
    ],
    customerId: 'walkin',
    method: 'cash',
    provider: 'Airtel Money',
    query: '',
    customerQuery: '',
    category: 'All',
    inStock: false,
    sort: { key: 'name', dir: 1 },
    adjustments: { discount: 0, tax: 0, shipping: 0, note: '' },
    customPrices: {},
    productsLoading: true,
    priceContext: null,
    receipt: null
};

const el = {
    app: $('#app'),
    menuBtn: $('#menuBtn'),
    saveState: $('#saveState'),
    saveText: $('#saveText'),
    productsPane: $('#productsPane'),
    closeProductsBtn: $('#closeProductsBtn'),
    productCount: $('#productCount'),
    productSearch: $('#productSearch'),
    scanBtn: $('#scanBtn'),
    inStockToggle: $('#inStockToggle'),
    categoryChips: $('#categoryChips'),
    productTableHead: $('#productTableHead'),
    productList: $('#productList'),
    productEmpty: $('#productEmpty'),
    productEmptyText: $('#productEmptyText'),
    clearFiltersBtn: $('#clearFiltersBtn'),
    backToSaleBtn: $('#backToSaleBtn'),
    customerBtn: $('#customerBtn'),
    customerAvatar: $('#customerAvatar'),
    customerName: $('#customerName'),
    customerDebt: $('#customerDebt'),
    phoneSearch: $('#phoneSearch'),
    phoneScanBtn: $('#phoneScanBtn'),
    phoneBrowseBtn: $('#phoneBrowseBtn'),
    saleCount: $('#saleCount'),
    browseProductsBtn: $('#browseProductsBtn'),
    moreActionsBtn: $('#moreActionsBtn'),
    saleList: $('#saleList'),
    saleEmpty: $('#saleEmpty'),
    emptyBrowseBtn: $('#emptyBrowseBtn'),
    saleSummary: $('#saleSummary'),
    adjustLink: $('#adjustLink'),
    adjustmentLines: $('#adjustmentLines'),
    subtotalRow: $('#subtotalRow'),
    subtotalValue: $('#subtotalValue'),
    discountRow: $('#discountRow'),
    discountValue: $('#discountValue'),
    taxRow: $('#taxRow'),
    taxValue: $('#taxValue'),
    shippingRow: $('#shippingRow'),
    shippingValue: $('#shippingValue'),
    payTotal: $('#payTotal'),
    methodButtons: $$('[data-method]'),
    moreMethodBtn: $('#moreMethodBtn'),
    providerRow: $('#providerRow'),
    providerButtons: $$('[data-provider]'),
    payBtn: $('#payBtn'),
    menuDialog: $('#menuDialog'),
    customerDialog: $('#customerDialog'),
    customerSearch: $('#customerSearch'),
    customerList: $('#customerList'),
    newCustomerBtn: $('#newCustomerBtn'),
    moreDialog: $('#moreDialog'),
    adjustDialog: $('#adjustDialog'),
    discountInput: $('#discountInput'),
    taxInput: $('#taxInput'),
    shippingInput: $('#shippingInput'),
    noteInput: $('#noteInput'),
    clearAdjustBtn: $('#clearAdjustBtn'),
    applyAdjustBtn: $('#applyAdjustBtn'),
    priceDialog: $('#priceDialog'),
    priceTitle: $('#priceTitle'),
    priceProduct: $('#priceProduct'),
    priceInput: $('#priceInput'),
    savePriceBtn: $('#savePriceBtn'),
    paymentDialog: $('#paymentDialog'),
    confirmMethod: $('#confirmMethod'),
    confirmAmount: $('#confirmAmount'),
    confirmCustomerRow: $('#confirmCustomerRow'),
    confirmCustomer: $('#confirmCustomer'),
    confirmProviderField: $('#confirmProviderField'),
    confirmProviderButtons: $$('[data-confirm-provider]'),
    creditNotice: $('#creditNotice'),
    chooseCustomerForCredit: $('#chooseCustomerForCredit'),
    confirmPayBtn: $('#confirmPayBtn'),
    morePayDialog: $('#morePayDialog'),
    cancelDialog: $('#cancelDialog'),
    cancelText: $('#cancelText'),
    confirmCancelBtn: $('#confirmCancelBtn'),
    receiptDialog: $('#receiptDialog'),
    receiptMeta: $('#receiptMeta'),
    receiptLines: $('#receiptLines'),
    receiptTotal: $('#receiptTotal'),
    newSaleBtn: $('#newSaleBtn'),
    toast: $('#toast')
};

const nf0 = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 });
const nf2 = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const nfList = new Intl.NumberFormat('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
const dialogStack = [];
let toastTimer = 0;

const round2 = (value) => Math.round((Number(value) + Number.EPSILON) * 100) / 100;
const fmt0 = (value) => 'K ' + nf0.format(value);
const fmt2 = (value) => 'K ' + nf2.format(value);
const fmtList = (value) => 'K ' + nfList.format(round2(value));
const fmtDebt = (value) => 'K' + nf0.format(value);

function payMoney(value) {
    const hasCents = Math.round(value * 100) % 100 !== 0;
    const format = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: hasCents ? 2 : 0,
        maximumFractionDigits: hasCents ? 2 : 0
    });
    return 'K' + format.format(value);
}

function methodLabel(method) {
    if (method === 'mobile') return 'Mobile money';
    if (method === 'credit') return 'Credit';
    if (method === 'card') return 'Card';
    return 'Cash';
}

function esc(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[character]));
}

function icon(id, className = 'icon') {
    return '<svg class="' + className + '" aria-hidden="true"><use href="#' + id + '"></use></svg>';
}

function productById(id) {
    return PRODUCTS.find((product) => product.id === id) || null;
}

function customerById(id) {
    return CUSTOMERS.find((customer) => customer.id === id) || CUSTOMERS[0];
}

function currentCustomer() {
    return customerById(state.customerId);
}

function cartLine(id) {
    return state.cart.find((line) => line.id === id) || null;
}

function qtyInCart(id) {
    const line = cartLine(id);
    return line ? line.qty : 0;
}

function effectivePrice(product) {
    const custom = state.customPrices[product.id];
    return custom != null ? custom : product.price;
}

function stockText(product) {
    if (product.stock <= 0) return 'Out of stock';
    if (product.stock <= 20) return 'Low: ' + product.stock;
    return product.stock + ' left';
}

function initials(name) {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    return parts.slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase() || '?';
}

function saleTotals() {
    if (!state.cart.length) {
        return { subtotal: 0, discount: 0, tax: 0, shipping: 0, total: 0, adjusted: false };
    }

    const subtotal = round2(state.cart.reduce((sum, line) => sum + line.qty * line.price, 0));
    const discount = Math.min(round2(state.adjustments.discount || 0), subtotal);
    const tax = round2(state.adjustments.tax || 0);
    const shipping = round2(state.adjustments.shipping || 0);
    const total = Math.max(0, round2(subtotal - discount + tax + shipping));
    return {
        subtotal,
        discount,
        tax,
        shipping,
        total,
        adjusted: discount > 0 || tax > 0 || shipping > 0
    };
}

function itemCount() {
    return state.cart.reduce((sum, line) => sum + line.qty, 0);
}

function isPhone() {
    return window.matchMedia('(max-width: 767px)').matches;
}

function toast(message) {
    window.clearTimeout(toastTimer);
    el.toast.textContent = message;
    el.toast.classList.add('is-visible');
    toastTimer = window.setTimeout(() => {
        el.toast.classList.remove('is-visible');
    }, 2800);
}

/* Persistence */

function saveState() {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
            cart: state.cart,
            customerId: state.customerId,
            method: state.method,
            provider: state.provider,
            adjustments: state.adjustments,
            customPrices: state.customPrices
        }));
    } catch (error) {
        /* Storage can be unavailable in private windows. */
    }
}

function loadState() {
    let stored = null;
    try {
        stored = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || 'null');
    } catch (error) {
        stored = null;
    }
    if (!stored || typeof stored !== 'object') return;

    if (Array.isArray(stored.cart)) {
        state.cart = stored.cart
            .filter((line) => line && productById(line.id) && Number(line.qty) > 0)
            .map((line) => ({
                id: line.id,
                qty: Math.max(1, Math.floor(Number(line.qty) || 1)),
                price: round2(Number(line.price) || 0)
            }));
    }
    if (stored.customerId && CUSTOMERS.some((customer) => customer.id === stored.customerId)) {
        state.customerId = stored.customerId;
    }
    if (['cash', 'mobile', 'credit', 'card'].includes(stored.method)) {
        state.method = stored.method;
    }
    if (['Airtel Money', 'Mpamba'].includes(stored.provider)) {
        state.provider = stored.provider;
    }
    if (stored.adjustments && typeof stored.adjustments === 'object') {
        state.adjustments = {
            discount: Math.max(0, Number(stored.adjustments.discount) || 0),
            tax: Math.max(0, Number(stored.adjustments.tax) || 0),
            shipping: Math.max(0, Number(stored.adjustments.shipping) || 0),
            note: String(stored.adjustments.note || '')
        };
    }
    if (stored.customPrices && typeof stored.customPrices === 'object') {
        state.customPrices = stored.customPrices;
    }
}

/* Render: sale */

function saleItemMarkup(line) {
    const product = productById(line.id);
    const total = round2(line.price * line.qty);
    const warning = line.qty > product.stock
        ? '<p class="line-warning">Above stock: only ' + product.stock + ' left</p>'
        : '';

    return '' +
        '<article class="sale-item" data-id="' + product.id + '">' +
            '<div class="sale-item-top">' +
                '<h3 class="sale-item-name">' + esc(product.name) + '</h3>' +
                '<span class="sale-item-total money">' + fmtList(total) + '</span>' +
            '</div>' +
            '<div class="sale-item-bottom">' +
                '<div class="line-controls">' +
                    '<div class="qty-stepper" role="group" aria-label="Quantity for ' + esc(product.name) + '">' +
                        '<button type="button" data-action="dec" aria-label="Remove one ' + esc(product.name) + '" title="Remove one">' + icon('i-minus', 'icon icon-sm') + '</button>' +
                        '<span class="qty-value">' + line.qty + '</span>' +
                        '<button type="button" data-action="inc" aria-label="Add one ' + esc(product.name) + '" title="Add one">' + icon('i-plus', 'icon icon-sm') + '</button>' +
                    '</div>' +
                    '<button class="price-edit" type="button" data-action="price" aria-label="Edit price for ' + esc(product.name) + '">' +
                        '@ ' + fmtList(line.price) + icon('i-pencil') +
                    '</button>' +
                '</div>' +
                '<button class="sale-item-remove" type="button" data-action="remove" aria-label="Remove ' + esc(product.name) + '" title="Remove ' + esc(product.name) + '">' +
                    icon('i-trash') +
                '</button>' +
            '</div>' +
            warning +
        '</article>';
}

function renderSale() {
    const count = itemCount();
    const hasItems = state.cart.length > 0;

    el.saleCount.textContent = count > 0 ? count + (count === 1 ? ' item' : ' items') : 'No items';
    el.saleList.hidden = !hasItems;
    el.saleEmpty.hidden = hasItems;
    el.browseProductsBtn.hidden = !hasItems;
    el.saleList.innerHTML = hasItems ? state.cart.map(saleItemMarkup).join('') : '';
    el.saleSummary.hidden = !hasItems;
}

function updateFooter() {
    const count = itemCount();
    el.backToSaleBtn.textContent = count > 0
        ? 'Back to sale (' + count + (count === 1 ? ' item)' : ' items)')
        : 'Back to sale';
    el.backToSaleBtn.disabled = false;
}

/* Render: totals and payment bar */

function payButtonLabel(total) {
    if (!state.cart.length) return 'No items in sale';
    if (state.method === 'mobile') return 'Take ' + payMoney(total) + ' mobile money';
    if (state.method === 'credit') return 'Put ' + payMoney(total) + ' on credit';
    if (state.method === 'card') return 'Take ' + payMoney(total) + ' by card';
    return 'Take ' + payMoney(total) + ' cash';
}

function renderMethod() {
    el.methodButtons.forEach((button) => {
        const active = button.dataset.method === state.method;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', String(active));
    });

    const cardActive = state.method === 'card';
    el.moreMethodBtn.classList.toggle('is-active', cardActive);
    el.moreMethodBtn.setAttribute('aria-pressed', String(cardActive));
    el.moreMethodBtn.setAttribute('aria-label', cardActive ? 'Payment method: card. More payment options' : 'More payment options');

    el.providerRow.hidden = state.method !== 'mobile';
    el.providerButtons.forEach((button) => {
        const active = button.dataset.provider === state.provider;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', String(active));
    });
}

function renderPayBar() {
    const totals = saleTotals();
    const hasItems = state.cart.length > 0;

    el.payTotal.textContent = fmt2(totals.total);
    el.subtotalRow.hidden = !totals.adjusted;
    el.subtotalValue.textContent = fmt2(totals.subtotal);
    el.discountRow.hidden = totals.discount <= 0;
    el.discountValue.textContent = '−' + fmt2(totals.discount);
    el.taxRow.hidden = totals.tax <= 0;
    el.taxValue.textContent = fmt2(totals.tax);
    el.shippingRow.hidden = totals.shipping <= 0;
    el.shippingValue.textContent = fmt2(totals.shipping);
    el.adjustmentLines.hidden = !totals.adjusted;
    el.adjustLink.textContent = totals.adjusted ? 'Edit adjustments' : 'Add discount';
    el.adjustLink.hidden = !hasItems;

    renderMethod();

    el.payBtn.disabled = !hasItems;
    el.payBtn.textContent = payButtonLabel(totals.total);
}

function refreshSale() {
    renderSale();
    renderPayBar();
    updateFooter();
    saveState();
}

/* Render: customer */

function renderCustomer() {
    const customer = currentCustomer();
    el.customerName.textContent = customer.name;
    el.customerAvatar.textContent = customer.id === 'walkin' ? 'W' : initials(customer.name);
    el.customerDebt.hidden = !(customer.debt > 0);
    el.customerDebt.textContent = customer.debt > 0 ? 'Owes ' + fmtDebt(customer.debt) : '';
}

function renderCustomers() {
    const query = state.customerQuery.trim().toLowerCase();
    const customers = CUSTOMERS.filter((customer) => {
        if (!query) return true;
        return (customer.name + ' ' + customer.phone).toLowerCase().includes(query);
    });

    if (!customers.length) {
        el.customerList.innerHTML = '<div class="pane-empty"><p>No customers match that search.</p></div>';
        return;
    }

    el.customerList.innerHTML = customers.map((customer) => {
        const selected = customer.id === state.customerId;
        const debt = customer.debt > 0
            ? '<span class="customer-debt">Owes ' + fmtDebt(customer.debt) + '</span>'
            : '';
        const check = selected
            ? '<svg class="icon customer-check" aria-hidden="true"><use href="#i-check"></use></svg>'
            : '';

        return '' +
            '<button class="customer-row' + (selected ? ' is-selected' : '') + '" type="button" data-customer="' + customer.id + '" aria-pressed="' + selected + '">' +
                '<span class="avatar">' + esc(customer.id === 'walkin' ? 'W' : initials(customer.name)) + '</span>' +
                '<span class="customer-copy">' +
                    '<span class="customer-line">' +
                        '<span class="customer-name">' + esc(customer.name) + '</span>' +
                        debt +
                    '</span>' +
                    '<span class="customer-phone">' + esc(customer.phone || 'Default customer') + '</span>' +
                '</span>' +
                check +
            '</button>';
    }).join('');
}

/* Render: products */

function visibleProducts() {
    const query = state.query.trim().toLowerCase();
    const items = PRODUCTS.filter((product) => {
        if (state.inStock && product.stock <= 0) return false;
        if (state.category !== 'All' && product.category !== state.category) return false;
        if (!query) return true;
        return (product.name + ' ' + product.code + ' ' + product.category).toLowerCase().includes(query);
    });

    const key = state.sort.key;
    const direction = state.sort.dir;
    items.sort((a, b) => {
        const aValue = key === 'price' ? effectivePrice(a) : a[key];
        const bValue = key === 'price' ? effectivePrice(b) : b[key];

        if (aValue == null && bValue == null) return 0;
        if (aValue == null) return 1;
        if (bValue == null) return -1;

        if (typeof aValue === 'string') {
            return aValue.localeCompare(bValue) * direction;
        }
        return (aValue - bValue) * direction;
    });

    return items;
}

function productRowMarkup(product) {
    const qty = qtyInCart(product.id);
    const price = effectivePrice(product);
    const stockClass = product.stock <= 0 ? 'is-out' : product.stock <= 20 ? 'is-low' : '';
    const disabled = product.stock <= 0;
    const addLabel = disabled
        ? product.name + ' is out of stock'
        : price == null
            ? 'Set price for ' + product.name
            : 'Add ' + product.name + ' to sale';

    let action = '';
    if (qty > 0) {
        action = '' +
            '<div class="mini-stepper" role="group" aria-label="Quantity for ' + esc(product.name) + '">' +
                '<button type="button" data-paction="dec" aria-label="Remove one ' + esc(product.name) + '" title="Remove one">' + icon('i-minus', 'icon icon-sm') + '</button>' +
                '<span>' + qty + ' in sale</span>' +
                '<button type="button" data-paction="inc" aria-label="Add one ' + esc(product.name) + '" title="Add one">' + icon('i-plus', 'icon icon-sm') + '</button>' +
            '</div>';
    }

    const warning = qty > product.stock
        ? '<p class="p-warning">Above stock: only ' + product.stock + ' left</p>'
        : '';

    return '' +
        '<div class="product-row' + (disabled ? ' is-disabled' : '') + '" data-id="' + product.id + '" role="row" aria-disabled="' + disabled + '">' +
            '<div class="p-name" role="cell">' + esc(product.name) + '</div>' +
            '<div class="p-category" role="cell">' + esc(product.category) + '</div>' +
            '<div class="p-meta">' +
                '<span class="p-code" role="cell">' + esc(product.code) + '</span>' +
                '<span class="p-stock ' + stockClass + '" role="cell">' + stockText(product) + '</span>' +
            '</div>' +
            '<div class="p-price money" role="cell">' + (price == null ? 'K --' : fmtList(price)) + '</div>' +
            '<div class="p-action" role="cell">' + action + '</div>' +
            warning +
            '<button class="row-add" type="button" data-add aria-label="' + esc(addLabel) + '"></button>' +
        '</div>';
}

function skeletonMarkup(count) {
    let html = '';
    for (let index = 0; index < count; index += 1) {
        html += '<div class="skeleton-row" aria-hidden="true">' +
            '<div class="skeleton-copy"><span class="sk sk-name"></span><span class="sk sk-meta"></span></div>' +
            '<span class="sk sk-price"></span>' +
        '</div>';
    }
    return html;
}

function renderSortMarks() {
    $$('[data-sort]', el.productTableHead).forEach((button) => {
        const mark = $('.sort-mark', button);
        mark.textContent = button.dataset.sort === state.sort.key
            ? (state.sort.dir === 1 ? '▲' : '▼')
            : '';
    });
}

function renderProducts() {
    if (state.productsLoading) {
        el.productList.hidden = false;
        el.productEmpty.hidden = true;
        el.productList.setAttribute('aria-busy', 'true');
        el.productList.innerHTML = skeletonMarkup(5);
        el.productCount.textContent = 'Loading products';
        renderSortMarks();
        return;
    }

    el.productList.removeAttribute('aria-busy');
    const items = visibleProducts();
    const total = PRODUCTS.length;

    el.productCount.textContent = items.length === total
        ? total + ' products'
        : items.length + ' of ' + total + ' products';

    if (!items.length) {
        el.productList.hidden = true;
        el.productList.innerHTML = '';
        el.productEmpty.hidden = false;
        el.productEmptyText.textContent = state.query
            ? 'No products match “' + state.query + '”.'
            : 'No products match these filters.';
    } else {
        el.productList.hidden = false;
        el.productEmpty.hidden = true;
        el.productList.innerHTML = items.map(productRowMarkup).join('');
    }

    renderSortMarks();
}

function renderCategories() {
    const categories = ['All', ...new Set(PRODUCTS.map((product) => product.category))];
    if (!el.categoryChips.childElementCount) {
        el.categoryChips.innerHTML = categories.map((category) =>
            '<button class="chip" type="button" data-category="' + esc(category) + '" aria-pressed="false">' + esc(category) + '</button>'
        ).join('');
    }

    $$('[data-category]', el.categoryChips).forEach((button) => {
        const active = button.dataset.category === state.category;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', String(active));
    });
}

/* Dialog helpers */

const FOCUSABLE = 'button:not([disabled]), [href], input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';

function firstFocusable(root) {
    return $$(FOCUSABLE, root)[0] || null;
}

function topDialog() {
    return dialogStack.length ? dialogStack[dialogStack.length - 1] : null;
}

function openDialog(overlay, focusTarget, restoreTarget) {
    if (!overlay || overlay.classList.contains('is-open')) return;
    const restore = restoreTarget || document.activeElement;
    dialogStack.push({ overlay, restore });
    window.clearTimeout(toastTimer);
    el.toast.classList.remove('is-visible');
    overlay.hidden = false;
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    el.app.setAttribute('aria-hidden', 'true');

    const target = focusTarget || firstFocusable(overlay);
    if (target) {
        window.requestAnimationFrame(() => target.focus());
    }
}

function closeDialog(overlay) {
    if (!overlay) return;
    const index = dialogStack.map((entry) => entry.overlay).lastIndexOf(overlay);
    const entry = index >= 0 ? dialogStack.splice(index, 1)[0] : null;

    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
    overlay.hidden = true;

    if (!dialogStack.length) {
        el.app.removeAttribute('aria-hidden');
    }

    if (entry && entry.restore && entry.restore.isConnected) {
        window.requestAnimationFrame(() => {
            if (entry.restore.offsetParent !== null) entry.restore.focus();
        });
    }
}

function closeAllDialogs() {
    dialogStack.slice().reverse().forEach((entry) => closeDialog(entry.overlay));
}

/* Search and products */

function syncSearchInputs(source) {
    [el.productSearch, el.phoneSearch].forEach((input) => {
        if (input !== source && input.value !== state.query) {
            input.value = state.query;
        }
    });
}

function setQuery(value, source) {
    state.query = value;
    syncSearchInputs(source);
    renderProducts();
}

function clearQuery() {
    state.query = '';
    syncSearchInputs();
    renderProducts();
    const target = isPhone() ? el.phoneSearch : el.productSearch;
    target.focus();
}

function openProducts() {
    el.productsPane.classList.add('is-open');
    if (isPhone()) {
        window.requestAnimationFrame(() => el.productSearch.focus());
    } else {
        el.productSearch.focus();
    }
}

function closeProducts() {
    el.productsPane.classList.remove('is-open');
    if (isPhone()) {
        const target = el.browseProductsBtn.hidden ? el.phoneSearch : el.browseProductsBtn;
        window.requestAnimationFrame(() => target.focus());
    }
}

function addProduct(id, options = {}) {
    const product = productById(id);
    if (!product) return false;
    if (product.stock <= 0) {
        toast(product.name + ' is out of stock.');
        return false;
    }

    const price = options.price != null ? round2(options.price) : effectivePrice(product);
    if (price == null) {
        openPriceDialog(id, 'add');
        return false;
    }

    const quantity = Math.max(1, options.qty || 1);
    const line = cartLine(id);
    if (line) {
        line.qty += quantity;
        if (options.price != null) line.price = price;
    } else {
        state.cart.push({ id, qty: quantity, price });
    }

    if (options.customPrice) {
        state.customPrices[id] = price;
    }

    if (options.clearQuery) {
        state.query = '';
        syncSearchInputs();
    }

    refreshSale();
    renderProducts();
    toast(product.name + ' added.');
    return true;
}

function addTopResult(input) {
    const items = visibleProducts();
    if (!items.length) {
        toast('No products match that search.');
        return;
    }

    const added = addProduct(items[0].id, { clearQuery: true });
    if (added) {
        input.focus();
    }
}

function changeQty(id, delta, focusAction) {
    const line = cartLine(id);
    if (!line) return;

    line.qty += delta;
    if (line.qty <= 0) {
        state.cart = state.cart.filter((item) => item.id !== id);
    }

    refreshSale();
    renderProducts();

    if (focusAction) {
        window.requestAnimationFrame(() => {
            const row = $('.sale-item[data-id="' + id + '"]', el.saleList);
            if (row) {
                const button = $('[data-action="' + focusAction + '"]', row);
                if (button) button.focus();
            } else {
                (state.cart.length ? el.payBtn : el.productSearch).focus();
            }
        });
    }
}

function removeLine(id) {
    const product = productById(id);
    state.cart = state.cart.filter((line) => line.id !== id);
    refreshSale();
    renderProducts();
    toast((product ? product.name : 'Item') + ' removed.');

    window.requestAnimationFrame(() => {
        const nextRemove = $('.sale-item [data-action="remove"]', el.saleList);
        if (nextRemove) {
            nextRemove.focus();
        } else if (isPhone()) {
            el.phoneSearch.focus();
        } else {
            el.productSearch.focus();
        }
    });
}

/* Price editor */

function openPriceDialog(id, mode) {
    const product = productById(id);
    if (!product) return;

    state.priceContext = { id, mode };
    el.priceTitle.textContent = mode === 'add' ? 'Set price' : 'Edit price';
    el.priceProduct.textContent = product.name;

    const line = cartLine(id);
    const current = mode === 'edit' && line ? line.price : effectivePrice(product);
    el.priceInput.value = current == null ? '' : current;

    openDialog(el.priceDialog, el.priceInput);
    window.requestAnimationFrame(() => {
        el.priceInput.focus();
        el.priceInput.select();
    });
}

function savePrice() {
    const context = state.priceContext;
    if (!context) return;

    const value = parseFloat(el.priceInput.value);
    if (!Number.isFinite(value) || value < 0) {
        toast('Enter a price of zero or more.');
        el.priceInput.focus();
        return;
    }

    const price = round2(value);

    if (context.mode === 'add') {
        state.priceContext = null;
        closeDialog(el.priceDialog);
        addProduct(context.id, { price, customPrice: true });
        return;
    }

    const line = cartLine(context.id);
    if (line) line.price = price;
    state.priceContext = null;
    closeDialog(el.priceDialog);
    refreshSale();
    renderProducts();
    toast('Price updated for this line.');
}

/* Customers */

function openCustomers() {
    state.customerQuery = '';
    el.customerSearch.value = '';
    renderCustomers();
    openDialog(el.customerDialog, el.customerSearch);
}

function selectCustomer(id) {
    const customer = customerById(id);
    const paymentOpen = el.paymentDialog.classList.contains('is-open');

    state.customerId = customer.id;
    renderCustomer();
    renderCustomers();
    saveState();

    closeDialog(el.customerDialog);

    if (paymentOpen) {
        renderPaymentSummary();
        window.requestAnimationFrame(() => el.confirmPayBtn.focus());
    } else {
        toast(customer.name + ' selected.');
    }
}

/* Adjustments */

function openAdjust(focusDiscount = true) {
    el.discountInput.value = state.adjustments.discount || '';
    el.taxInput.value = state.adjustments.tax || '';
    el.shippingInput.value = state.adjustments.shipping || '';
    el.noteInput.value = state.adjustments.note || '';
    openDialog(el.adjustDialog, focusDiscount ? el.discountInput : el.applyAdjustBtn);
}

function applyAdjust() {
    const subtotal = saleTotals().subtotal;
    let discount = Math.max(0, parseFloat(el.discountInput.value) || 0);
    const tax = Math.max(0, parseFloat(el.taxInput.value) || 0);
    const shipping = Math.max(0, parseFloat(el.shippingInput.value) || 0);

    if (discount > subtotal) {
        discount = subtotal;
        toast('Discount limited to the subtotal.');
    }

    state.adjustments = {
        discount: round2(discount),
        tax: round2(tax),
        shipping: round2(shipping),
        note: el.noteInput.value.trim()
    };

    refreshSale();
    closeDialog(el.adjustDialog);
    toast('Sale adjusted.');
}

function clearAdjust() {
    state.adjustments = { discount: 0, tax: 0, shipping: 0, note: '' };
    refreshSale();
    closeDialog(el.adjustDialog);
    toast('Adjustments cleared.');
}

/* Payment */

function renderPaymentSummary() {
    const totals = saleTotals();
    const customer = currentCustomer();
    const creditBlocked = state.method === 'credit' && customer.id === 'walkin';

    el.confirmMethod.textContent = methodLabel(state.method) + (state.method === 'mobile' ? ' · ' + state.provider : '');
    el.confirmAmount.textContent = fmt2(totals.total);
    el.confirmCustomer.textContent = customer.name;
    el.confirmCustomerRow.hidden = state.method !== 'credit';
    el.confirmProviderField.hidden = state.method !== 'mobile';
    el.creditNotice.hidden = !creditBlocked;
    el.confirmPayBtn.disabled = creditBlocked || !state.cart.length;

    el.confirmProviderButtons.forEach((button) => {
        const active = button.dataset.confirmProvider === state.provider;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', String(active));
    });
}

function openPayment() {
    if (!state.cart.length) {
        toast('Add an item before taking payment.');
        return;
    }

    renderPaymentSummary();
    const focusTarget = el.confirmPayBtn.disabled ? el.chooseCustomerForCredit : el.confirmPayBtn;
    openDialog(el.paymentDialog, focusTarget);
}

function renderReceipt() {
    const receipt = state.receipt;
    if (!receipt) return;

    el.receiptMeta.textContent = methodLabel(receipt.method)
        + (receipt.method === 'mobile' ? ' · ' + receipt.provider : '')
        + ' · ' + receipt.customer;

    el.receiptLines.innerHTML = receipt.items.map((item) =>
        '<div class="receipt-line"><span>' + esc(item.name) + ' × ' + item.qty + '</span><span>' + fmt2(item.total) + '</span></div>'
    ).join('');

    el.receiptTotal.textContent = fmt2(receipt.total);
}

function confirmPayment() {
    if (!state.cart.length) return;
    const customer = currentCustomer();
    if (state.method === 'credit' && customer.id === 'walkin') {
        toast('Choose a customer for a credit sale.');
        return;
    }

    const totals = saleTotals();
    state.receipt = {
        items: state.cart.map((line) => ({
            name: productById(line.id).name,
            qty: line.qty,
            total: round2(line.price * line.qty)
        })),
        total: totals.total,
        method: state.method,
        provider: state.provider,
        customer: customer.name
    };

    state.cart = [];
    state.adjustments = { discount: 0, tax: 0, shipping: 0, note: '' };
    state.method = 'cash';
    state.provider = 'Airtel Money';

    refreshSale();
    renderProducts();
    renderReceipt();
    closeDialog(el.paymentDialog);
    openDialog(el.receiptDialog, el.newSaleBtn, el.payBtn);
}

function startNewSale() {
    closeDialog(el.receiptDialog);
    state.customerId = 'walkin';
    state.method = 'cash';
    state.provider = 'Airtel Money';
    state.receipt = null;
    state.query = '';
    syncSearchInputs();
    renderCustomer();
    renderCustomers();
    refreshSale();
    renderProducts();
    toast('Ready for a new sale.');

    const target = isPhone() ? el.phoneSearch : el.productSearch;
    window.requestAnimationFrame(() => target.focus());
}

/* Sheet entry points */

function openMore() {
    openDialog(el.moreDialog, $('[data-more="quote"]', el.moreDialog));
}

function openCancel() {
    const count = itemCount();
    el.cancelText.textContent = count > 0
        ? 'This clears ' + count + (count === 1 ? ' item' : ' items') + ' from the sale. This cannot be undone.'
        : 'This sale has no items. This cannot be undone.';
    openDialog(el.cancelDialog, el.confirmCancelBtn);
}

function cancelSale() {
    state.cart = [];
    state.adjustments = { discount: 0, tax: 0, shipping: 0, note: '' };
    refreshSale();
    renderProducts();
    closeDialog(el.cancelDialog);
    closeDialog(el.moreDialog);
    toast('Sale cancelled.');
}

function renderAll() {
    renderCategories();
    renderCustomer();
    renderCustomers();
    renderProducts();
    refreshSale();
}

/* Online status */

function updateOnlineStatus() {
    const offline = !navigator.onLine;
    el.saveState.classList.toggle('is-offline', offline);
    el.saveText.textContent = offline ? 'Offline · saved' : 'Saved on this device';
}

/* Events */

function trapFocus(event) {
    const dialog = topDialog();
    const container = dialog
        ? dialog.overlay
        : (isPhone() && el.productsPane.classList.contains('is-open') ? el.productsPane : null);

    if (!container) return;

    const focusables = $$(FOCUSABLE, container).filter((item) => item.offsetParent !== null);
    if (!focusables.length) return;

    const first = focusables[0];
    const last = focusables[focusables.length - 1];

    if (!container.contains(document.activeElement)) {
        event.preventDefault();
        first.focus();
        return;
    }

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

function bindEvents() {
    el.menuBtn.addEventListener('click', () => openDialog(el.menuDialog, $('[data-menu="sales"]', el.menuDialog)));
    el.customerBtn.addEventListener('click', openCustomers);
    el.moreActionsBtn.addEventListener('click', openMore);
    el.adjustLink.addEventListener('click', () => openAdjust(true));

    [el.productSearch, el.phoneSearch].forEach((input) => {
        input.addEventListener('input', () => {
            setQuery(input.value, input);
            if (input === el.phoneSearch && isPhone()) openProducts();
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (input === el.phoneSearch && isPhone()) {
                    openProducts();
                } else {
                    addTopResult(input);
                }
            }
        });
    });

    el.phoneSearch.addEventListener('focus', () => {
        if (isPhone()) openProducts();
    });

    el.scanBtn.addEventListener('click', () => {
        el.productSearch.focus();
        toast('Scanner ready. Scan into the search field.');
    });

    el.phoneScanBtn.addEventListener('click', () => {
        openProducts();
        toast('Scanner ready. Scan into the search field.');
    });

    el.inStockToggle.addEventListener('change', () => {
        state.inStock = el.inStockToggle.checked;
        renderProducts();
    });

    el.categoryChips.addEventListener('click', (event) => {
        const chip = event.target.closest('[data-category]');
        if (!chip) return;
        state.category = chip.dataset.category;
        renderCategories();
        renderProducts();
    });

    el.productTableHead.addEventListener('click', (event) => {
        const button = event.target.closest('[data-sort]');
        if (!button) return;
        const key = button.dataset.sort;
        if (state.sort.key === key) {
            state.sort.dir *= -1;
        } else {
            state.sort.key = key;
            state.sort.dir = 1;
        }
        renderProducts();
    });

    el.productList.addEventListener('click', (event) => {
        const row = event.target.closest('.product-row');
        if (!row) return;
        const id = row.dataset.id;
        const action = event.target.closest('[data-paction]');
        if (action) {
            changeQty(id, action.dataset.paction === 'inc' ? 1 : -1, action.dataset.paction);
            return;
        }
        if (event.target.closest('[data-add]')) {
            addProduct(id);
        }
    });

    el.clearFiltersBtn.addEventListener('click', () => {
        state.query = '';
        state.category = 'All';
        state.inStock = false;
        el.inStockToggle.checked = false;
        syncSearchInputs();
        renderCategories();
        renderProducts();
    });

    el.saleList.addEventListener('click', (event) => {
        const item = event.target.closest('.sale-item');
        if (!item) return;
        const action = event.target.closest('[data-action]');
        if (!action) return;
        const id = item.dataset.id;

        if (action.dataset.action === 'inc') {
            changeQty(id, 1, 'inc');
        } else if (action.dataset.action === 'dec') {
            changeQty(id, -1, 'dec');
        } else if (action.dataset.action === 'remove') {
            removeLine(id);
        } else if (action.dataset.action === 'price') {
            openPriceDialog(id, 'edit');
        }
    });

    el.customerSearch.addEventListener('input', () => {
        state.customerQuery = el.customerSearch.value;
        renderCustomers();
    });

    el.customerList.addEventListener('click', (event) => {
        const row = event.target.closest('[data-customer]');
        if (row) selectCustomer(row.dataset.customer);
    });

    el.newCustomerBtn.addEventListener('click', () => {
        toast('New customer form would open here.');
    });

    el.applyAdjustBtn.addEventListener('click', applyAdjust);
    el.clearAdjustBtn.addEventListener('click', clearAdjust);
    el.savePriceBtn.addEventListener('click', savePrice);

    el.methodButtons.forEach((button) => {
        button.addEventListener('click', () => {
            state.method = button.dataset.method;
            renderPayBar();
            saveState();
        });
    });

    el.providerButtons.forEach((button) => {
        button.addEventListener('click', () => {
            state.provider = button.dataset.provider;
            renderPayBar();
            saveState();
        });
    });

    el.moreMethodBtn.addEventListener('click', () => {
        openDialog(el.morePayDialog, $('[data-pay-card]', el.morePayDialog));
    });

    el.payBtn.addEventListener('click', openPayment);
    el.confirmPayBtn.addEventListener('click', confirmPayment);
    el.chooseCustomerForCredit.addEventListener('click', openCustomers);

    el.confirmProviderButtons.forEach((button) => {
        button.addEventListener('click', () => {
            state.provider = button.dataset.confirmProvider;
            renderPayBar();
            renderPaymentSummary();
            saveState();
        });
    });

    $$('[data-pay-card]', el.morePayDialog).forEach((button) => {
        button.addEventListener('click', () => {
            state.method = 'card';
            renderPayBar();
            saveState();
            closeDialog(el.morePayDialog);
            openPayment();
        });
    });

    $$('[data-more]', el.moreDialog).forEach((button) => {
        button.addEventListener('click', () => {
            const action = button.dataset.more;
            if (action === 'quote') {
                closeDialog(el.moreDialog);
                toast('Quotation flow would open here.');
            } else if (action === 'suspend') {
                closeDialog(el.moreDialog);
                toast('Sale suspended. You can resume it from recent sales.');
            } else if (action === 'credit') {
                state.method = 'credit';
                renderPayBar();
                saveState();
                closeDialog(el.moreDialog);
                if (state.customerId === 'walkin') {
                    openCustomers();
                    toast('Choose a customer for the credit sale.');
                } else {
                    toast('Credit selected.');
                }
            } else if (action === 'adjust') {
                closeDialog(el.moreDialog);
                openAdjust(true);
            } else if (action === 'cancel') {
                openCancel();
            }
        });
    });

    el.confirmCancelBtn.addEventListener('click', cancelSale);
    el.newSaleBtn.addEventListener('click', startNewSale);

    $$('[data-menu]', el.menuDialog).forEach((button) => {
        button.addEventListener('click', () => {
            const action = button.dataset.menu;
            closeDialog(el.menuDialog);
            if (action === 'products') {
                openProducts();
            } else if (action === 'customers') {
                openCustomers();
            } else {
                toast(action.charAt(0).toUpperCase() + action.slice(1) + ' screen would open here.');
            }
        });
    });

    [el.browseProductsBtn, el.phoneBrowseBtn, el.emptyBrowseBtn].forEach((button) => {
        button.addEventListener('click', openProducts);
    });

    [el.closeProductsBtn, el.backToSaleBtn].forEach((button) => {
        button.addEventListener('click', closeProducts);
    });

    $$('[data-overlay]').forEach((overlay) => {
        overlay.addEventListener('click', (event) => {
            if (event.target === overlay) closeDialog(overlay);
        });
    });

    document.addEventListener('click', (event) => {
        const close = event.target.closest('[data-close]');
        if (!close) return;
        const overlay = close.closest('.overlay');
        if (overlay) closeDialog(overlay);
    });

    window.addEventListener('online', updateOnlineStatus);
    window.addEventListener('offline', updateOnlineStatus);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            const dialog = topDialog();
            if (dialog) {
                event.preventDefault();
                closeDialog(dialog.overlay);
                return;
            }
            if (isPhone() && el.productsPane.classList.contains('is-open')) {
                event.preventDefault();
                closeProducts();
                return;
            }
            if (document.activeElement === el.phoneSearch || document.activeElement === el.productSearch) {
                event.preventDefault();
                clearQuery();
            }
            return;
        }

        if ((event.key === '/' && !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName)) || event.key === 'F2') {
            if (topDialog()) return;
            event.preventDefault();
            if (isPhone()) {
                openProducts();
            } else {
                el.productSearch.focus();
            }
            return;
        }

        if (event.ctrlKey && event.key === 'Enter') {
            event.preventDefault();
            if (el.paymentDialog.classList.contains('is-open')) {
                confirmPayment();
            } else if (!topDialog() && state.cart.length) {
                openPayment();
            }
            return;
        }

        if (event.key === 'Tab') {
            trapFocus(event);
        }
    });
}

/* Initial state */

function applyScreenParam() {
    if (params.get('screen') === 'empty') {
        state.cart = [];
        state.adjustments = { discount: 0, tax: 0, shipping: 0, note: '' };
    }
}

function handleScreenParam() {
    const screen = params.get('screen');
    if (screen === 'products') {
        openProducts();
    } else if (screen === 'customers') {
        openCustomers();
    } else if (screen === 'more') {
        openMore();
    } else if (screen === 'adjust') {
        openAdjust(true);
    } else if (screen === 'pay') {
        openPayment();
    }
}

function init() {
    try {
        if (params.get('reset') === '1') {
            window.localStorage.removeItem(STORAGE_KEY);
        }
    } catch (error) {
        /* Storage can be unavailable. */
    }

    loadState();
    applyScreenParam();
    bindEvents();
    renderAll();
    updateOnlineStatus();

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.setTimeout(() => {
        state.productsLoading = false;
        renderProducts();
        handleScreenParam();
    }, reduceMotion ? 0 : 500);
}

init();

