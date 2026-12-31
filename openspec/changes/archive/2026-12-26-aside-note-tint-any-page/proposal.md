# Aside note tint on any page

## Why

Board commonground/PtInvoices draws "Factuuradres" as a pale yellow card
beside the invoices. A block note's `tone: tint` was drawn only on a record
page (site-theme.css, note-tint-tone); on a collection page such as the
invoices it stayed a white card. The billing e-mail address also ran past the
card's edge, since a description list value did not break a long word.

## What changes

- `.pq-block-note--aside.pq-block-note--tint` (BlockNote.vue) draws a tinted
  note in the side column of any page: ground and edge
  `--nldesign-website-note-tint-background`, else the record page's
  `--nldesign-website-account-aside-tint`, else the subtle ground. A record
  page keeps its own rule.
- A description list value breaks a long word inside its column
  (`overflow-wrap: anywhere`).
- mijn-commonground: the Factuuradres note takes `tone: tint`, the portal's
  tokens `--nldesign-website-note-tint-background: #fef3d7`.
