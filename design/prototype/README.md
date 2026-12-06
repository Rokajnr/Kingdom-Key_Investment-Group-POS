# Design reference: the Kingdom Key POS prototype

This is the clickable prototype the UltimatePOS restyle is based on. It is the visual
reference for the team (`.claude/TEAM.md`): match its look, not its data.

It lives outside `public/`, so the website never serves it. It runs from static files,
with no build step, database or network request.

## Open it

From the project root:

```
php -S 127.0.0.1:8768 -t design/prototype
```

Then open http://127.0.0.1:8768/ . The preview page at
http://127.0.0.1:8768/preview.html shows phone (390 x 844), tablet (1024 x 768) and
desktop (1440 x 900) frames side by side.

## Screens

| Route | Screen | Used for |
| --- | --- | --- |
| `#/overview` | Trading overview: stat tiles, collections chart, needs-attention list, top products | Dashboard (Sprint 3), stat tiles, charts |
| `#/pos` | Catalogue, category chips, cart | POS screen (`kk-pos.css`) |
| `#/inventory` | Stock list with filters, search, sort, detail | Product and stock lists |
| `#/orders` | Orders with detail and receipt | Sales lists, receipts |
| `#/settings` | Theme colour, light/dark mode, store details | How the brand colour drives the theme |

The payment dialog is inside the POS screen: method and customer, then tender, then receipt.

## What is the reference, and what is not

**Copy from it:** colours and how they follow the theme colour (`js/theme.js`), type
sizes, spacing, radii, shadows, cards, stat tiles, chips, buttons, badges, tables,
dialogs, icons (`js/icons.js`), and the phone / tablet / desktop layouts
(`css/responsive.css`).

**Do not copy from it:**

- The data in `js/data.js` (products, prices, customers, the store, the "MWK" currency).
  It is made-up sample data for one business. In UltimatePOS everything comes from the
  database and the business settings.
- The Kingdom Key name and logo. The real system takes these from settings and must
  work for any shop or organisation.
- Its behaviour (`js/app.js`). UltimatePOS's own JavaScript runs sales, stock and
  payments; we only restyle it.

## Where it came from

Restored from commit `0473f01` (branch `pos-prototype-design`). The prototype was taken
out of `public/pos-redesign/` when it was wired into UltimatePOS; that folder still holds
the retired `/pos/app` screen's files, which read live data and are not the reference.
The prototype's original README is kept as `README-original.md`.
