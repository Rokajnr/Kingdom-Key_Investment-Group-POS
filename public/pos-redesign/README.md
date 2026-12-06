# Kingdom Key POS screen

> **Retired.** The Kingdom Key design now lives in UltimatePOS's own POS screen
> (`/pos/create`), through `public/css/kk-pos.css` and the product tile partials,
> so every classic POS feature keeps working. This screen is off unless
> `POS_REDESIGN_ENABLED=true`, and is kept for reference.
> The original clickable prototype (the design reference) is in `design/prototype/`.

The redesigned POS that ships inside UltimatePOS at `/pos/app`. It keeps the
audited Kingdom Key look — strong theme colour, inline SVG icons, colourful
metrics, phone/tablet/desktop layouts — while reading products, stock, customers,
orders and dashboard numbers from the existing Laravel application.

There is still no build step. Laravel renders one Blade shell, injects a
`window.KK_DATA` payload, and the same vanilla CSS/JS that was audited runs the
screen.

## Where it lives

| Piece | Path |
| --- | --- |
| Route + payload | `app/Http/Controllers/PosAppController.php` |
| Data builder | `app/Utils/PosUtil.php` |
| Blade shell | `resources/views/pos/app.blade.php` |
| Screen styles | `public/pos-redesign/css/*.css` |
| Screen behaviour | `public/pos-redesign/js/app.js` |
| Theme bridge | `public/pos-redesign/js/theme.js` |
| Icons | `public/pos-redesign/js/icons.js` |

The route is registered before `Route::resource('pos', SellPosController::class)`
so `/pos/app` is never captured by the resource route.

## What is real

- Products and variations for the signed-in user's location, including stock on
  hand and reorder level.
- Customers with credit limits and outstanding balances.
- Recent completed sales.
- Weekly collections, order count, average basket, daily chart and top products.
- Business name, branch, cashier, currency, tax label and tax number.
- The UltimatePOS theme colour, read from `business.theme_color`.
- Inventory and order CSV exports generated from that live data.

## Recording sales

"Complete sale" posts the cart to `POST /pos/app/sale`
(`PosAppController::storeSale`). `app/Utils/PosSaleUtil.php` turns it into the
same form input the classic POS screen sends and hands it to
`SellPosController::store`. Invoice numbers, stock, the cash register, credit
limits, overselling rules, accounting and notifications all run unchanged.

- Prices and tax come from the database, not the browser. If they changed since
  the page loaded, the sale is refused and the cashier is asked to reload.
- A cash register must be open, as on the classic POS. If none is, the payment
  dialog links to *Open register*.
- Payment methods: cash → `cash` with change returned, card → `card` with the
  terminal reference, mobile money → the first custom payment method whose
  label looks like mobile money (Airtel, Mpamba, …), otherwise `other`. Credit
  is a credit sale with no payment; the walk-in customer cannot buy on credit.
- The method must be enabled for the location under *Business Locations →
  Payment settings*.
- Combo products are refused for now; sell them from the classic POS.
- The screen updates its own stock, orders and balances only after UltimatePOS
  confirms the sale, and shows the real invoice number on the receipt.

## Theme

`config/theme_colors.php` is the single source of truth for the 14 colours that
UltimatePOS exposes in *Business Settings → System Settings → Theme Color*. Both
`resources/views/layouts/partials/css.blade.php` and the POS read it.

The POS writes only `--theme-700`, `--theme-800` and `--theme-900`, exactly like
the rest of the application. Component colours derive from those variables with
`color-mix()`, so nothing hard-codes Kingdom Key green in a component. When the
business has no colour set, the POS falls back to green. Light/dark/system is a
local display preference stored in `localStorage`; the business colour always
wins after reload.

## Responsive and accessible

- The three-step payment flow is a full-screen sheet on phones and a dialog on
  larger screens.
- Every screen reflows for phone, tablet and desktop.
- Keyboard focus is trapped in dialogs and the phone cart; Escape closes them.
- Tables use `scope="col"`; controls have accessible names; contrast tokens were
  tuned in the audit.
- Fonts are the system UI stack; icons are inline SVG. No Google Fonts.

## Local check

The screen needs a logged-in UltimatePOS session, so it is tested through the
application rather than a static server:

```
php artisan serve
```

then open `/pos/app` after signing in. The user tests the deployed branch at
`dev.kkinvestmentgroup.com`.
