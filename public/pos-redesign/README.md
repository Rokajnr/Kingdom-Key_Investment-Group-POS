# POS mobile redesign prototypes

Static HTML/CSS/JS prototypes for the mobile POS redesign. These pages are not wired into Laravel and do not modify the live POS screens.

## Open the prototype

Open `public/pos-redesign/index.html` in a browser, or serve the app and visit:

```text
/pos-redesign/index.html
```

The gallery links to each interactive screen:

- POS with cart items: `pos.html?screen=cart`
- Empty cart: `pos.html?screen=empty`
- Product picker: `pos.html?screen=products`
- Customer picker: `pos.html?screen=customers`
- More actions: `pos.html?screen=more`
- Adjust totals: `pos.html?screen=adjust`

## Files

- `index.html` — gallery of the prototype screens
- `pos.html` — interactive POS prototype
- `prototype.js` — mock cart, product picker, customer picker, and sheet interactions
- `base.css` — shared tokens, app shell, top bar, customer/search, cart shell
- `pos.css` — cart cards, totals, action dock
- `pickers.css` — product and customer pickers
- `sheets.css` — overlays, bottom sheets, actions, adjustment form, toast
- `gallery.css` — prototype gallery
- `_mobile-preview.html` — local preview wrapper at 390 × 844

## Scope

These are review-only screens. The next step would be to map the approved layout back into the real POS Blade partials and `pos.js` while preserving:

- `table#pos_table` and `.product_row`
- existing input/class names used by `pos.js`
- tax, discount, shipping, and line-total calculations
- payment submission and desktop behavior
