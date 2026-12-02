(function () {
    "use strict";

    var $ = function (selector, root) {
        return (root || document).querySelector(selector);
    };
    var $$ = function (selector, root) {
        return Array.prototype.slice.call((root || document).querySelectorAll(selector));
    };

    var params = new URLSearchParams(window.location.search);
    var startScreen = params.get("screen");

    var products = [
        { id: "wivokil", name: "WIVOKIL", sku: "0050", unit: "Pc(s)", price: 7000, stock: 634, category: "Agro", featured: true },
        { id: "shumba", name: "SHUMBA SUPER", sku: "0049", unit: "Pc(s)", price: 8500, stock: 94, category: "Agro", featured: true },
        { id: "nkope", name: "NKOPE CEMENT", sku: "0038", unit: "Bgs", price: 12500, stock: 81, category: "Cement", featured: false },
        { id: "npk", name: "NPK 50KGs", sku: "0017", unit: "Bgs", price: 37000, stock: 14, category: "Agro", featured: true },
        { id: "roofing", name: "ROOFING NAILS", sku: "0034", unit: "Pc(s)", price: 1200, stock: 608, category: "Roofing", featured: false },
        { id: "urea", name: "UREA 50KGs", sku: "0018", unit: "Bgs", price: 34000, stock: 85, category: "Agro", featured: false },
        { id: "sprayer", name: "SPRAYER 16LTS", sku: "0047", unit: "Pc(s)", price: 4500, stock: 25, category: "Equipment", featured: true },
        { id: "soa", name: "SOA", sku: "0046", unit: "Bgs", price: 0, stock: 0, category: "Agro", featured: false }
    ];

    var customers = [
        { id: "walkin", name: "Walk-In Customer", meta: "Default customer · K 0.00 balance", initials: "W" },
        { id: "c1", name: "Moses Banda", meta: "+260 97 123 4567 · K 1,250.00 balance", initials: "MB" },
        { id: "c2", name: "Grace Phiri", meta: "+260 96 881 2044 · K 0.00 balance", initials: "GP" },
        { id: "c3", name: "Chanda General Dealers", meta: "+260 95 440 1188 · K 4,800.00 balance", initials: "CG" },
        { id: "c4", name: "Mary Tembo", meta: "+260 97 905 3300 · K 320.00 balance", initials: "MT" }
    ];

    var categories = [
        { key: "all", label: "All" },
        { key: "Agro", label: "Agro" },
        { key: "Cement", label: "Cement" },
        { key: "Roofing", label: "Roofing" },
        { key: "Equipment", label: "Equipment" }
    ];

    var state = {
        customer: customers[0],
        cart: [
            { id: "wivokil", qty: 1, price: 7000 },
            { id: "shumba", qty: 1, price: 8500 }
        ],
        discount: 0,
        shipping: 0,
        orderNote: "",
        productTab: "all",
        category: "all"
    };

    if (startScreen === "empty") {
        state.cart = [];
    }

    var cartItems = $("#cartItems");
    var emptyState = $("#emptyState");
    var cartScroll = $("#cartScroll");
    var cartMeta = $("#cartMeta");
    var cartBadge = $("#cartBadge");
    var summaryItems = $("#summaryItems");
    var summarySubtotal = $("#summarySubtotal");
    var summaryTotal = $("#summaryTotal");
    var cashTotal = $("#cashTotal");
    var pickerCartCount = $("#pickerCartCount");
    var productGrid = $("#productGrid");
    var productResultCount = $("#productResultCount");
    var categoryStrip = $("#categoryStrip");
    var pickerSearch = $("#pickerSearch");
    var customerList = $("#customerList");
    var customerSearch = $("#customerSearch");
    var customerName = $("#customerName");
    var customerMeta = $("#customerMeta");
    var discountInput = $("#discountInput");
    var shippingInput = $("#shippingInput");
    var orderNote = $("#orderNote");
    var adjustSubtotal = $("#adjustSubtotal");
    var toast = $("#toast");
    var toastTimer = null;

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (character) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[character];
        });
    }

    function currency(value) {
        return "K " + Number(value || 0).toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatQty(value) {
        return Number(value || 0).toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function shortQty(value) {
        var number = Number(value || 0);
        return Number.isInteger(number) ? String(number) : number.toFixed(2);
    }

    function findProduct(id) {
        return products.filter(function (product) {
            return product.id === id;
        })[0];
    }

    function cartQuantity() {
        return state.cart.reduce(function (total, item) {
            return total + Number(item.qty || 0);
        }, 0);
    }

    function subtotal() {
        return state.cart.reduce(function (total, item) {
            return total + (Number(item.qty || 0) * Number(item.price || 0));
        }, 0);
    }

    function grandTotal() {
        return Math.max(0, subtotal() - Number(state.discount || 0) + Number(state.shipping || 0));
    }

    function showToast(message) {
        toast.textContent = message;
        toast.classList.add("is-visible");
        if (toastTimer) {
            window.clearTimeout(toastTimer);
        }
        toastTimer = window.setTimeout(function () {
            toast.classList.remove("is-visible");
        }, 2300);
    }

    function updateTotals() {
        var quantity = cartQuantity();
        var empty = state.cart.length === 0;

        summaryItems.textContent = formatQty(quantity);
        summarySubtotal.textContent = currency(subtotal());
        summaryTotal.textContent = currency(grandTotal());
        cashTotal.textContent = currency(grandTotal());
        adjustSubtotal.textContent = currency(subtotal());
        cartBadge.textContent = shortQty(quantity);
        cartBadge.hidden = empty;
        pickerCartCount.textContent = shortQty(quantity) + " in cart";
        cartMeta.textContent = shortQty(quantity) + " item" + (quantity === 1 ? "" : "s") + " · " + state.cart.length + " line" + (state.cart.length === 1 ? "" : "s");

        $("#clearCartBtn").hidden = empty;
        $("#cashBtn").disabled = empty;
        $("#cardBtn").disabled = empty;
        $("#adjustBtn").disabled = empty;
    }

    function renderCart() {
        cartItems.innerHTML = state.cart.map(function (item) {
            var product = findProduct(item.id);
            if (!product) {
                return "";
            }

            return [
                '<article class="cart-item" data-cart-id="' + product.id + '">',
                '    <div class="item-main">',
                '        <span class="item-thumb" aria-hidden="true"><svg class="icon"><use href="#i-image"></use></svg></span>',
                '        <div class="item-info">',
                '            <div class="item-name">' + escapeHtml(product.name) + ' <span class="info-badge">i</span></div>',
                '            <div class="item-meta">' + escapeHtml(product.sku) + ' · ' + formatQty(product.stock) + " " + escapeHtml(product.unit) + ' in stock</div>',
                '        </div>',
                '        <button class="delete-btn" type="button" data-cart-action="remove" aria-label="Remove ' + escapeHtml(product.name) + '">',
                '            <svg class="icon" aria-hidden="true"><use href="#i-trash"></use></svg>',
                '        </button>',
                '    </div>',
                '    <div class="item-controls">',
                '        <div class="field">',
                '            <label>Qty</label>',
                '            <div class="stepper">',
                '                <button type="button" data-cart-action="dec" aria-label="Decrease quantity"><svg class="icon" aria-hidden="true"><use href="#i-minus"></use></svg></button>',
                '                <input type="number" min="0.01" step="0.01" inputmode="decimal" value="' + item.qty + '" data-cart-field="qty" aria-label="Quantity for ' + escapeHtml(product.name) + '">',
                '                <button type="button" data-cart-action="inc" aria-label="Increase quantity"><svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg></button>',
                '            </div>',
                '        </div>',
                '        <div class="field">',
                '            <label>Unit price</label>',
                '            <div class="money-field">',
                '                <span>K</span>',
                '                <input type="number" min="0" step="0.01" inputmode="decimal" value="' + Number(item.price).toFixed(2) + '" data-cart-field="price" aria-label="Unit price for ' + escapeHtml(product.name) + '">',
                '            </div>',
                '        </div>',
                '        <div class="line-total">',
                '            <span>Line total</span>',
                '            <strong data-role="line-total">' + currency(item.qty * item.price) + '</strong>',
                '        </div>',
                '    </div>',
                '</article>'
            ].join("");
        }).join("");

        var empty = state.cart.length === 0;
        cartItems.hidden = empty;
        emptyState.hidden = !empty;
        updateTotals();
    }

    function updateLineTotal(row, item) {
        var lineTotal = $("[data-role='line-total']", row);
        if (lineTotal) {
            lineTotal.textContent = currency(Number(item.qty || 0) * Number(item.price || 0));
        }
    }

    function addProduct(id) {
        var product = findProduct(id);
        if (!product || product.stock <= 0) {
            showToast("That product is out of stock.");
            return;
        }

        var existing = state.cart.filter(function (item) {
            return item.id === id;
        })[0];

        if (existing) {
            existing.qty = Number(existing.qty || 0) + 1;
        } else {
            state.cart.push({ id: id, qty: 1, price: product.price });
        }

        renderCart();
        showToast(product.name + " added to cart.");
    }

    function renderCategories() {
        categoryStrip.innerHTML = categories.map(function (category) {
            return '<button class="category-chip' + (category.key === state.category ? " is-active" : "") + '" type="button" data-category="' + category.key + '">' + escapeHtml(category.label) + "</button>";
        }).join("");
    }

    function filteredProducts() {
        var query = pickerSearch.value.trim().toLowerCase();

        return products.filter(function (product) {
            var matchesQuery = !query || [product.name, product.sku, product.category, product.unit].join(" ").toLowerCase().indexOf(query) !== -1;
            var matchesTab = state.productTab === "all" || (state.productTab === "featured" && product.featured) || (state.productTab === "stock" && product.stock > 0);
            var matchesCategory = state.category === "all" || product.category === state.category;
            return matchesQuery && matchesTab && matchesCategory;
        });
    }

    function renderProducts() {
        var list = filteredProducts();

        productResultCount.textContent = list.length + " product" + (list.length === 1 ? "" : "s") + " available";

        if (list.length === 0) {
            productGrid.innerHTML = '<div class="product-empty">No products match this search.<br>Try a different name, SKU, or category.</div>';
            return;
        }

        productGrid.innerHTML = list.map(function (product) {
            var disabled = product.stock <= 0;
            return [
                '<button class="product-card' + (disabled ? " is-disabled" : "") + '" type="button" data-add-product="' + product.id + '"' + (disabled ? " disabled" : "") + '>',
                '    <span class="product-thumb" aria-hidden="true"><svg class="icon"><use href="#i-image"></use></svg></span>',
                '    <span class="product-name">' + escapeHtml(product.name) + ' (' + escapeHtml(product.sku) + ')</span>',
                '    <span class="product-sku">' + escapeHtml(product.category) + '</span>',
                '    <span class="product-bottom">',
                '        <span>',
                '            <span class="product-price">' + currency(product.price) + '</span>',
                '            <span class="stock-pill">' + (disabled ? "Out of stock" : formatQty(product.stock) + " " + escapeHtml(product.unit) + " in stock") + '</span>',
                '        </span>',
                '        <span class="add-circle"><svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg></span>',
                '    </span>',
                '</button>'
            ].join("");
        }).join("");
    }

    function renderCustomers() {
        var query = customerSearch.value.trim().toLowerCase();
        var list = customers.filter(function (customer) {
            return !query || [customer.name, customer.meta].join(" ").toLowerCase().indexOf(query) !== -1;
        });

        if (list.length === 0) {
            customerList.innerHTML = '<div class="customer-empty">No customers match this search.</div>';
            return;
        }

        customerList.innerHTML = list.map(function (customer) {
            var active = state.customer.id === customer.id;
            return [
                '<button class="customer-item' + (active ? " is-active" : "") + '" type="button" data-customer-id="' + customer.id + '">',
                '    <span class="customer-avatar">' + escapeHtml(customer.initials) + '</span>',
                '    <span class="customer-copy">',
                '        <strong>' + escapeHtml(customer.name) + '</strong>',
                '        <span>' + escapeHtml(customer.meta) + '</span>',
                '    </span>',
                '    <span class="customer-check"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span>',
                '</button>'
            ].join("");
        }).join("");
    }

    function updateCustomer() {
        customerName.textContent = state.customer.name;
        customerMeta.textContent = state.customer.meta;
    }

    function syncAdjustInputs() {
        discountInput.value = Number(state.discount || 0).toFixed(2);
        shippingInput.value = Number(state.shipping || 0).toFixed(2);
        orderNote.value = state.orderNote || "";
        adjustSubtotal.textContent = currency(subtotal());
    }

    function openOverlay(overlay) {
        $$("[data-overlay]").forEach(function (item) {
            item.classList.remove("is-open");
            item.setAttribute("aria-hidden", "true");
        });

        overlay.classList.add("is-open");
        overlay.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden";

        var focusTarget = overlay.querySelector("input, button:not([data-close])");
        if (focusTarget) {
            window.setTimeout(function () {
                focusTarget.focus();
            }, 60);
        }
    }

    function closeOverlay(overlay) {
        if (!overlay) {
            return;
        }

        overlay.classList.remove("is-open");
        overlay.setAttribute("aria-hidden", "true");

        if (!$("[data-overlay].is-open")) {
            document.body.style.overflow = "";
        }
    }

    function closeAllOverlays() {
        $$("[data-overlay]").forEach(function (overlay) {
            closeOverlay(overlay);
        });
    }

    function openProducts() {
        renderCategories();
        renderProducts();
        openOverlay($("#productsOverlay"));
    }

    function openCustomers() {
        renderCustomers();
        openOverlay($("#customersOverlay"));
    }

    function openMore() {
        openOverlay($("#moreOverlay"));
    }

    function openAdjust() {
        if (state.cart.length === 0) {
            showToast("Add a product before adjusting the sale.");
            return;
        }
        syncAdjustInputs();
        openOverlay($("#adjustOverlay"));
    }

    function clearCart() {
        state.cart = [];
        state.discount = 0;
        state.shipping = 0;
        state.orderNote = "";
        renderCart();
    }

    function searchAndAdd(query) {
        var normalized = query.trim().toLowerCase();
        if (!normalized) {
            return;
        }

        var match = products.filter(function (product) {
            return product.stock > 0 && (product.name.toLowerCase().indexOf(normalized) !== -1 || product.sku.toLowerCase() === normalized || product.sku.toLowerCase().indexOf(normalized) !== -1);
        })[0];

        if (match) {
            addProduct(match.id);
            $("#productSearch").value = "";
        } else {
            pickerSearch.value = query;
            openProducts();
        }
    }

    // Cart interactions

    cartItems.addEventListener("click", function (event) {
        var button = event.target.closest("[data-cart-action]");
        if (!button) {
            return;
        }

        var row = button.closest("[data-cart-id]");
        if (!row) {
            return;
        }

        var id = row.getAttribute("data-cart-id");
        var item = state.cart.filter(function (entry) {
            return entry.id === id;
        })[0];

        if (!item) {
            return;
        }

        var action = button.getAttribute("data-cart-action");

        if (action === "remove") {
            state.cart = state.cart.filter(function (entry) {
                return entry.id !== id;
            });
            renderCart();
            showToast("Product removed.");
            return;
        }

        if (action === "inc") {
            item.qty = Number(item.qty || 0) + 1;
            renderCart();
            return;
        }

        if (action === "dec") {
            item.qty = Math.max(0.01, Number(item.qty || 1) - 1);
            renderCart();
        }
    });

    cartItems.addEventListener("input", function (event) {
        var input = event.target.closest("[data-cart-field]");
        if (!input) {
            return;
        }

        var row = input.closest("[data-cart-id]");
        var id = row ? row.getAttribute("data-cart-id") : null;
        var item = state.cart.filter(function (entry) {
            return entry.id === id;
        })[0];

        if (!item) {
            return;
        }

        var value = parseFloat(input.value);
        if (isNaN(value) || value < 0) {
            value = 0;
        }

        if (input.getAttribute("data-cart-field") === "qty") {
            item.qty = value;
        } else {
            item.price = value;
        }

        updateLineTotal(row, item);
        updateTotals();
    });

    cartItems.addEventListener("change", function (event) {
        var input = event.target.closest("[data-cart-field]");
        if (!input) {
            return;
        }

        if (input.getAttribute("data-cart-field") === "qty" && (parseFloat(input.value) || 0) <= 0) {
            var row = input.closest("[data-cart-id]");
            var id = row ? row.getAttribute("data-cart-id") : null;
            var item = state.cart.filter(function (entry) {
                return entry.id === id;
            })[0];
            if (item) {
                item.qty = 1;
                renderCart();
            }
        }
    });

    // Product picker interactions

    productGrid.addEventListener("click", function (event) {
        var card = event.target.closest("[data-add-product]");
        if (card && !card.disabled) {
            addProduct(card.getAttribute("data-add-product"));
        }
    });

    pickerSearch.addEventListener("input", renderProducts);

    categoryStrip.addEventListener("click", function (event) {
        var chip = event.target.closest("[data-category]");
        if (!chip) {
            return;
        }
        state.category = chip.getAttribute("data-category");
        renderCategories();
        renderProducts();
    });

    document.addEventListener("click", function (event) {
        var tab = event.target.closest("[data-product-tab]");
        if (tab) {
            state.productTab = tab.getAttribute("data-product-tab");
            $$("[data-product-tab]").forEach(function (item) {
                var active = item === tab;
                item.classList.toggle("is-active", active);
                item.setAttribute("aria-selected", active ? "true" : "false");
            });
            renderProducts();
        }

        var customerButton = event.target.closest("[data-customer-id]");
        if (customerButton) {
            var customer = customers.filter(function (entry) {
                return entry.id === customerButton.getAttribute("data-customer-id");
            })[0];
            if (customer) {
                state.customer = customer;
                updateCustomer();
                renderCustomers();
                closeOverlay($("#customersOverlay"));
                showToast("Customer set to " + customer.name + ".");
            }
        }

        var closeButton = event.target.closest("[data-close]");
        if (closeButton) {
            var overlay = closeButton.closest("[data-overlay]");
            if (overlay) {
                closeOverlay(overlay);
            }
        }

        var toastButton = event.target.closest("[data-toast]");
        if (toastButton) {
            showToast(toastButton.getAttribute("data-toast"));
        }

        var actionButton = event.target.closest("[data-action]");
        if (actionButton && actionButton.getAttribute("data-action") === "cancel-sale") {
            clearCart();
            closeOverlay($("#moreOverlay"));
            showToast("Sale cleared.");
        }
    });

    customerSearch.addEventListener("input", renderCustomers);

    // Buttons

    $("#openProductsBtn").addEventListener("click", openProducts);
    $("#openProductsFromSearch").addEventListener("click", openProducts);
    $("#browseProductsBtn").addEventListener("click", openProducts);
    $("#customerTrigger").addEventListener("click", openCustomers);
    $("#quickAddCustomer").addEventListener("click", openCustomers);
    $("#creditSaleBtn").addEventListener("click", function () {
        showToast("Credit sale flow would open here.");
    });
    $("#topMenuBtn").addEventListener("click", openMore);
    $("#moreBtn").addEventListener("click", openMore);
    $("#adjustBtn").addEventListener("click", openAdjust);
    $("#cartPreviewBtn").addEventListener("click", function () {
        cartScroll.scrollTo({ top: 0, behavior: "smooth" });
        showToast("You are viewing the current sale.");
    });

    $("#clearCartBtn").addEventListener("click", function () {
        if (state.cart.length === 0) {
            return;
        }
        clearCart();
        showToast("Cart cleared.");
    });

    $("#cashBtn").addEventListener("click", function () {
        if (state.cart.length === 0) {
            return;
        }
        showToast("Cash payment sheet would open for " + currency(grandTotal()) + ".");
    });

    $("#cardBtn").addEventListener("click", function () {
        if (state.cart.length === 0) {
            return;
        }
        showToast("Card payment sheet would open for " + currency(grandTotal()) + ".");
    });

    $("#productSearch").addEventListener("keydown", function (event) {
        if (event.key === "Enter") {
            event.preventDefault();
            searchAndAdd(event.target.value);
        }
    });

    $("#addNewCustomerBtn").addEventListener("click", function () {
        showToast("New customer form would open here.");
    });

    $("#resetAdjustBtn").addEventListener("click", function () {
        state.discount = 0;
        state.shipping = 0;
        state.orderNote = "";
        syncAdjustInputs();
        updateTotals();
        showToast("Adjustments reset.");
    });

    $("#applyAdjustBtn").addEventListener("click", function () {
        state.discount = Math.max(0, parseFloat(discountInput.value) || 0);
        state.shipping = Math.max(0, parseFloat(shippingInput.value) || 0);
        state.orderNote = orderNote.value;
        syncAdjustInputs();
        updateTotals();
        closeOverlay($("#adjustOverlay"));
        showToast("Sale adjusted.");
    });

    // Backdrop and keyboard

    $$("[data-overlay]").forEach(function (overlay) {
        overlay.addEventListener("click", function (event) {
            if (event.target === overlay) {
                closeOverlay(overlay);
            }
        });
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeAllOverlays();
        }
    });

    // Initial render

    renderCart();
    renderCategories();
    renderProducts();
    renderCustomers();
    updateCustomer();
    syncAdjustInputs();

    if (startScreen === "products") {
        window.setTimeout(openProducts, 100);
    } else if (startScreen === "customers") {
        window.setTimeout(openCustomers, 100);
    } else if (startScreen === "more") {
        window.setTimeout(openMore, 100);
    } else if (startScreen === "adjust") {
        window.setTimeout(openAdjust, 100);
    }
})();
