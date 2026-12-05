# Proposal: a-detail-field-names-an-account-and-its-holder

## Why

Board zuidwaard/PtAccount writes Wilma Brands' refund account as a bank writes it, in groups of four,
with the name on the account behind it: "Rekening voor terugbetalingen: NL98 BANK 0000 1234 56 ·
W. Brands". A detail field's `fieldConfigs` can say `format` (plate, euros, address) and a
`template` holding `{value}`, but no format groups an account number and a template cannot name a
second field of the same record, so shillinq's `myBilling` shows the bare number.

## What changes

- `fieldConfigs.<field>.format` accepts `iban`: the value reads in groups of four, upper case
  ("NL98 BANK 0000 1234 56"), as the notes under a card already write it (`{field:iban}`).
- A `template` may name other fields of the same record as `{field}` beside `{value}`
  ("{value} · {ibanHolder}"). A named field without a value leaves the template out, so the field
  reads as its bare value rather than with a dangling separator.
