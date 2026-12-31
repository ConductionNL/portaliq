# Proposal: overview-column-heading

## Why

Board conduction/PtHome heads the first column of the overview's "Open tickets" table "Ticket". The
tickets page already does (portaliq#5259), but the declared overview keeps only plain field names in
a collection block's `columns`, so the overview table still reads "Onderwerp", the collection's own
heading. Story: ConductionNL/portaliq#5224.

## What changes

- A `collection` block of the declared overview may list a column as `{field, label, labels}`, as a
  blockLayout table block already may (table-block-own-columns). The server keeps it through the
  same column rules (`PortalBlockLayoutColumns`), so names and own columns share one shape.
- The site reads an own column's heading in the page language: `labels[<lang>]`, else `label`.
- The register schema accepts that object in an overview block's `columns`: register 0.261.0,
  portal 0.144.0. Without it OpenRegister refuses the site install.
- mijn-conduction's "Open tickets" heads its first column "Ticket" in Dutch and in English.

## Out of scope

- The other blocks of PtHome; they are already drawn.
- A heading per language on the tickets page: blockLayout entries arrive with their translations
  merged, so that page is unchanged.
