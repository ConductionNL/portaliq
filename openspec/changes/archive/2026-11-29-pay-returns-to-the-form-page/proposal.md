# Proposal: pay-returns-to-the-form-page

## Why

After paying, the resident is sent back to `?route=<the binding's route>&reference=…`. A form usually sits on a site page with its own route, and an `intakeForm` widget points at the binding. So the return address names a page that does not exist, and the resident lands on "Pagina niet gevonden" instead of the confirmation with "Paid".

Found live on 29 Nov 2026 in buildiq `forms-fee-on-submit` T07, the full portal pay walk. This repo's own e2e seeds the same split: the binding is on `aanvragen/…` and the page on `/e2e/…`.

## What changes

- "Pay now" sends the site route of the page the resident is on (`returnRoute`) beside the reference. It sends no amount, as before.
- The pay route builds the return address from the portal's own site address with that route, when it is a plain site path (letters, digits, `-`, `_`, separated by `/`, at most 512 characters).
- Without a route, or with any other value, it uses the binding's route as before.
- The route is only ever a path on the portal's own site address, so it cannot send the payer anywhere else.

## Out of scope

Portals served at the root of their own host. Their return address is built the same way as before.
