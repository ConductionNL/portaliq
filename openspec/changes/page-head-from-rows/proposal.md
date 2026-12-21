# Page head from rows

## Why

Board commonground/PtInvoices titles "Facturen en contract" with the client's own money: "€ 1.340 per
maand" as the h1, and the lede ends with where the invoice goes ("naar crediteuren@noorderwaard.nl").
A page head (`pageHeads`) only held fixed words, so the page title stayed the menu label "Facturen"
and the lede could not name the billing e-mail.

## What changes

- A page head MAY name up to three collections (`rows: [{app, collection}]`) and templates with
  `{field}` placeholders (`filledTitle`, `filledLede`, also per language under `translations`). The
  site reads the first own row of each collection through the subject-scoped api (an earlier
  collection wins a field both carry) and fills the templates sentence by sentence, as a text block
  on a record page does: a sentence naming an empty field is left out whole.
- Without a filled title the page keeps its menu label; without a filled lede the plain `lede` stays.
  A visitor without a contribution for a collection, or a failed read, simply fills nothing.
- A head row MAY carry an `every` rule (field, values, as, word): when every own row of the
  collection holds one of the values, the word fills the placeholder `as` ("alles betaald"). A
  template MAY be a list tried in order.
- Mijn commonground.nu's invoices head: title "€ {valuePerInterval} per maand" from the client's
  contract, lede "... als e-factuur (UBL) en pdf, naar {email}." from the client's organisation (en
  "€ {valuePerInterval} a month", "..., at {email}.").

Portal-level field this needs on an installed portal: `pageHeads` (applied by a site reload since
beta.19).
