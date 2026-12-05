# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Cashiers at the Kingdom Key counter are the primary users: they build a sale, take payment and hand over a receipt on phone, tablet or desktop. Store managers use the same system to watch stock, prices and daily totals. The owner reviews performance, credit and purchasing at a higher level.

## Product Purpose

The product is the Kingdom Key retail POS interface: a clickable design prototype covering selling, payment and receipt, trading overview, inventory and orders for an agro-input and hardware retailer in Lilongwe, Malawi. Success means the counter flow is faster and clearer, and the same look and feel can be carried into the existing UltimatePOS application without a parallel design system.

## Positioning

The prototype is the agreed visual and interaction direction for Kingdom Key's POS. It keeps the current design language the owner likes, while fitting the existing UltimatePOS theme settings, components and business logic instead of replacing them.

## Operating Context

- Kingdom Key Investment Group, Lilongwe, Malawi; currency MWK; shelf prices include 16.5% VAT.
- Catalogue spans cement and building materials, hybrid maize and soya seed, fertiliser and crop care, and hardware.
- Counter payments: cash, mobile money, card, and credit accounts with limits and outstanding balances.
- The demo runs as a single store and register (Lilongwe · Main, Register 01) on phone, tablet and desktop.
- The prototype is static HTML/CSS/JS with local browser storage; the production target is the existing UltimatePOS Laravel codebase.

## Capabilities and Constraints

- Routes: overview, new sale, inventory, orders, settings.
- Working demo state: cart with stock ceilings, customer selection, three-step payment, receipt copy/print, sale completion, stock decrement, order history, credit balance updates, and persistence.
- Theme: derives from the existing UltimatePOS `--theme-700/800/900` variables and 14-colour theme map; green is the Kingdom Key default. Theme colour and light/dark/system appearance persist locally.
- Responsive from phone through desktop; system font stack and inline SVG icons only; no Google Fonts or icon libraries.
- No backend, payment processing or production data; sample prices and customers are illustrative.
- Any production integration must reuse UltimatePOS theme settings, classes and business logic rather than adding a competing theme architecture.

## Brand Commitments

- Kingdom Key Investment Group name and identity.
- The current POS design is the reference the owner wants to keep; changes should improve usability without replacing the look.
- The existing UltimatePOS theme colour choices and switching behaviour remain part of the product.

## Evidence on Hand

- `public/pos-redesign/` contains the clickable prototype, including `index.html`, `preview.html` and the theme bridge.
- Sample catalogue of 15 products, 9 customers and 8 seed orders; these are demo data, not production prices or sales.
- No real sales, stock, credit or customer records are included in the prototype.

## Product Principles

1. Keep the design; raise the craft. Improve hierarchy, spacing, clarity and interaction without discarding the current visual direction.
2. Fit UltimatePOS. Reuse its theme tokens, settings and patterns so the prototype can become the product.
3. Counter speed first. Every screen should shorten the path from product to paid sale.
4. One system, three depths. Cashiers get speed, managers get stock and daily control, the owner gets performance and credit visibility.
5. Demonstrate real behaviour. No fake offline queues, dead controls or invented success states.
