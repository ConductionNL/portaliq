# Tasks

- [x] 1.1 `earliest` on a status-line clause; `{earliest}` is the earliest date of its counted rows as day and month in the page language.
- [x] 1.2 `nlHeading` may carry a `state` clause; the grid hands only such a heading the signed-in data; the heading reads it and falls back to `text`.
- [x] 1.3 mijn-conduction's invoices pages (nl, en) say the open invoices and the first day to pay.
- [x] 1.4 `nlParagraph` may carry a `state` too, through the shared `ownStateMixin.js`; mijn-conduction's invoices pages say the payment term from myBilling.
- [x] 1.5 `inYear`, `{value}` and `{year}` on a clause; mijn-conduction's invoices pages say this year's total without VAT above the table.
- [x] 1.6 node spec tests/invoices-lead.spec.mjs (check:invoices-lead).
