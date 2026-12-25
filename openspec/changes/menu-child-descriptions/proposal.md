# Resident menu: a one-line description under a dropdown item

## Why
Board conduction/PtChrome (design-system#1592) draws a line of text under each child in the header bar's Tickets flyout. The resident menu had no place for that text.

## What changes
- `residentMenu.descriptions` (new, optional): per item name (`app:page`, a section) or, for a plain link, its in-site route (`/aanvragen`), a text per language code.
- `ResidentMenuDescriptions` keeps the map in shape: only item names and in-site routes, at most 40 items, only language-code keys with a non-empty text. `PortalResidentMenu` projects it.
- The site reads a description in the page language, then the language without its region, and never in another language. `SiteMenu` draws it as a muted line under the item's name. An item without a description draws as before.
- mijn-conduction describes the two items of its Tickets dropdown in nl and en.
- Register 0.257.0, portal schema 0.140.0.

## Impact
Additive. A portal without `descriptions` is unchanged.
