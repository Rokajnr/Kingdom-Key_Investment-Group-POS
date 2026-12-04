# Kingdom Key Retail POS — clickable demo

A self-contained, front-end-only retail POS prototype for **Kingdom Key Investment Group** (Lilongwe, Malawi). It covers the selling journey, payment capture, receipt, dashboard, inventory and orders on phone, tablet and desktop.

Everything runs from static files. There is no build step, framework, database or network request.

## Open it

```bash
php -S 127.0.0.1:8899 -t public/pos-redesign
```

Then visit <http://127.0.0.1:8899/>. The preview studio is at <http://127.0.0.1:8899/preview.html> and shows live 390 × 844, 1024 × 768 and 1440 × 900 frames.

## Screens

| Route | Screen |
| --- | --- |
| `#/overview` | Trading overview: collections, orders, average basket, credit, needs-attention list, top products |
| `#/pos` | Product catalogue, category filters, live cart, stock ceilings |
| `#/inventory` | Stock value, low/out filters, search, sort, product detail |
| `#/orders` | Paid, credit and mobile/card orders with detail and receipt copy |
| `#/settings` | Theme colour, light/dark/system mode, store details, demo reset |

The payment flow is a three-step dialog inside the sale: **method + customer → tender/reference → receipt**. On phones it becomes full-screen.

## What the demo actually does

- Adds products to a cart with quantity steppers and hard stock ceilings.
- Selects a customer, including credit accounts with live headroom.
- Completes cash, mobile money, card and credit sales.
- Calculates cash change and validates the received amount.
- Generates order IDs and payment references.
- Decrements stock, prepends the order to Orders, updates low/out badges.
- Adds credit sales to the customer’s outstanding balance and recalculates available headroom.
- Produces a receipt that can be copied or printed (print CSS outputs a 78 mm slip).
- Persists cart, stock, credit balances, orders and appearance in `localStorage`.
- Exports inventory and sales as CSV.
- Resets all demo data from Settings.

There is no backend, no payment integration, no offline queue and no accounting logic. Sample prices and customers are illustrative.

## Theme connection

The demo deliberately does **not** introduce a competing theme system. It reads the same 14-colour map that UltimatePOS already exposes in *Business Settings → System Settings → Theme Color* (`resources/views/layouts/partials/css.blade.php`) and writes the same `--theme-700`, `--theme-800` and `--theme-900` custom properties (`js/theme.js`).

Component tokens derive from those variables with `color-mix()`:

```css
--brand: var(--theme-800);
--brand-soft: color-mix(in srgb, var(--theme-700) 9%, var(--surface));
```

Nothing hard-codes Kingdom Key green in a component. Changing the theme colour updates buttons, active navigation, charts, receipt marks and focus rings together.

`green` is the default. Light, dark and system modes are an extension of the same token layer: `[data-mode="dark"]` overrides the neutral/surface tokens while brand tokens continue to resolve from `--theme-*`. Preference is stored under `kk-appearance-v1` and applied before first paint by `js/theme.js`.

Demo data uses a separate key, `kk-pos-demo-v1`.

## Files

```
index.html            app shell
preview.html          phone / tablet / desktop preview studio
css/base.css          tokens, reset, shell, buttons, forms, modal shell
css/views.css         dashboard, POS, payment, inventory, orders, settings
css/responsive.css    breakpoints, motion, print
js/theme.js           existing-theme bridge + appearance persistence
js/icons.js           inline Lucide-style icon paths
js/data.js            sample catalogue, customers, orders, dashboard values
js/app.js             state, router, views, cart, payment, receipts
```

## Notes and limits

- Fonts are the system UI stack; icons are inline SVG. No Google Fonts or icon libraries.
- Currency is MWK. Shelf prices include 16.5 % VAT; the cart and receipt show the VAT-exclusive subtotal, the tax portion and the total payable.
- Seed orders are dated relative to when the demo first loads, so “Today” always reads correctly.
- The theme map is duplicated from the Blade partial on purpose, because this demo is not rendered by Laravel. If the production map changes, update `js/theme.js` to match.
- Theme selection is local to the browser. In production it would continue to come from the business setting.
- The three frames in `preview.html` share this browser’s storage. A theme change made inside one frame applies to that frame immediately; the others pick it up when reloaded.
- Product imagery is abstract iconography, not photography, so the demo stays dependency-free.
