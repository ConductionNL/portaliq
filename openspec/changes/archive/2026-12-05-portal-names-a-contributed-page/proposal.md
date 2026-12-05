# Proposal: portal-names-a-contributed-page

## Why

Board zuidwaard/PtInvoices heads Wilma Brands' invoices "Facturen" (breadcrumb "Overzicht › Facturen"). shillinq names the page "My bills" ("Mijn rekeningen"), the name other portals (a school's parents) read too, and a portal had no way to call an app's page its own way: Mijn Zuidwaard's menu group read "Facturen" over an item "Mijn rekeningen".

## What Changes

- `residentMenu.labels` in the portal record: per `app:page`, a name per language code (register 0.164.0). The server keeps only well-formed entries.
- The site renames the navigation entry, so the menu, the page heading and the breadcrumb all read the portal's name.
- mijn-zuidwaard names `shillinq:salesInvoices` Facturen / Invoices.
