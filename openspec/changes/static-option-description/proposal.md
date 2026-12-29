# A static choice may carry a second line

## Why

Board conduction/PtTicketNew draws the kinds of ticket as four cards, each with a line under its
label ("Bug melden" with "Iets werkt anders dan het hoort."). A choice card already shows an
option's `description`, and a collection provider may name one (`descriptionField`), but the
contribution normaliser dropped `description` from every static option, so an app could not give
a fixed list its lines. Story ConductionNL/portaliq#5310.

## What changes

- `ActionOptionsNormaliser` keeps a static option's `description` when it is a non-empty string,
  trimmed. Other values are left out, as before.
- The site's choice cards already show it as the card's second line.
