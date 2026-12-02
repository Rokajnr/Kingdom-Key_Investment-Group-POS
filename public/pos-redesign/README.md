# KK Investment POS redesign

Static HTML/CSS/JS prototype for a modern, vibrant POS at 390, 430, 768, 820, 1024, 1180, and 1440px. These pages are not wired into Laravel and do not modify the live POS screens.

## Open the prototype

Open `public/pos-redesign/index.html` in a browser, or serve the app and visit:

```text
/pos-redesign/index.html
```

The gallery links to each interactive state:

- Sale: `pos.html?screen=cart`
- Empty sale: `pos.html?screen=empty`
- Products: `pos.html?screen=products`
- Customer: `pos.html?screen=customers`
- More actions: `pos.html?screen=more`
- Adjust sale: `pos.html?screen=adjust`
- Payment: `pos.html?screen=pay`

Add `&reset=1` to clear the saved prototype sale from this browser.

## Files

- `index.html` — gallery of the prototype states
- `pos.html` — responsive POS shell and all dialogs
- `redesign.css` — tokens, phone layout, tablet two-pane layout, PC product table, dialogs
- `app.js` — sample data and interactions: sale, search, pricing, customers, adjustments, payment, receipts, keyboard shortcuts, saved state
- `base.css`, `gallery.css` — gallery chrome only
- `_mobile-preview.html` — local 390 × 844 preview wrapper

The older `prototype.js`, `pos.css`, `pickers.css`, and `sheets.css` are left in place for reference but are not loaded by `pos.html`.

## Behaviour in the prototype

- WIVOKIL × 1 and SHUMBA SUPER × 1 start the sale at K 15,500.00.
- Unknown prices stay as `K --` until a price is entered; out-of-stock products cannot be added.
- Search never opens a dropdown over the sale. On phones it opens the full-screen product sheet.
- `/` or `F2` focuses search, `Enter` adds the top result, `Esc` closes dialogs, and `Ctrl+Enter` opens or confirms payment.
- The pay bar keeps the total and method visible at every width. Deep green anchors the floating pay bar, with mint and category accents across the sale.
- Sale state is saved in `localStorage`; the header reports when the device is offline.

## Scope

These are review-only screens. The next step is to map the approved layout back into the real POS Blade partials and `pos.js` while preserving:

- `table#pos_table` and `.product_row`
- existing input/class names used by `pos.js`
- tax, discount, shipping, and line-total calculations
- payment submission and desktop behavior
