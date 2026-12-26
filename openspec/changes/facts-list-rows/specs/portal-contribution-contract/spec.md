## ADDED Requirements

### Requirement: A fact may draw one row per item of a list

A fact of the own-facts widget MAY declare `itemLabel`, and with it
`itemCount` and `itemAmount`, naming fields of the items of a list value. The
portal SHALL then draw one description list row per item, labelled with the
item's `itemLabel` field, valued with its `itemAmount` as euros in the page
language preceded by its `itemCount` and " × " and followed by " = " and the
line's total when that count is not 1 (change `fact-item-line-total`), or the
count alone without an amount. It SHALL leave out an item without a label
or a value, and draw nothing for a value that is not a list.

#### Scenario: A contract's lines

- **GIVEN** a contract with lines Licenties pakket Gemeente (420 at 3) and 2 TB extra opslag (1 at 80)
- **WHEN** the "Je contract" card is drawn on a Dutch page
- **THEN** it shows "Licenties pakket Gemeente  420 × € 3,00 = € 1.260,00" and "2 TB extra opslag  € 80,00" under Pakket

#### Scenario: An item without a label

- **GIVEN** a list item whose label field is empty
- **WHEN** the facts are drawn
- **THEN** that item draws no row

### Requirement: A fact may follow its value with a suffix per language

A fact of the own-facts widget MAY declare `suffix`, per language in
`suffixes`. The portal SHALL write it after a non-empty value, separated by a
space ("€ 1.340,00 zonder btw"), and SHALL draw no row for an empty value.

#### Scenario: The amount per month without VAT

- **GIVEN** the "Per maand" fact with render currency and suffix "zonder btw" (en "excl. VAT")
- **WHEN** the card is drawn on a Dutch page and on an English page
- **THEN** it reads "€ 1.340,00 zonder btw" and "€1,340.00 excl. VAT"
