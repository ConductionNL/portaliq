# The new-ticket form as board PtTicketNew draws it

## Why

The new-ticket page on mijn-conduction (`/tickets/nieuw`) did not read as board
conduction/PtTicketNew (portaliq#5310, found rendering portaliq#5224): the page
title was "Nieuw ticket" with "Wat wil je melden?" as a loose line, "Stap 1 van
3" showed three times, the Categorie field the page presets was still asked,
the first step ended with "Volgende stap" only, and the aside opened with the
outage alert where the board closes with it.

## What changes

- A form in steps no longer asks a field the page presets, the same as a
  one-page form already did.
- A step may name its forward button (`nextLabel`, "Verder naar bijlagen").
  portaliq keeps the label when it normalises a contribution's steps.
- A contact form block may name a cancel route: the form then offers Annuleer,
  and after "save for later" it leaves for that route too.
- A contact form block may ask for the stepper alone (`progress: "stepper"`):
  no "Stap 1 van 3" line, and the step heading stays for screen readers only.
- mijn-conduction's new-ticket page: the board's title and intro, the cancel
  route and the stepper, and the aside in the board's order, ending with
  "Ligt alles plat?".

## Out of scope, follow-ups on the same story

- pipelinq declares the forward label, the draft (`Bewaar als concept`) and
  drops `category` from the first step of `createRequest`.
- The environment chips with Anders and N.v.t. (the ticket's `environment` is
  a reference to a stackiq environment today).
- Renders at 1440 and 390 against PtTicketNew and PtTicketNewPhone.
