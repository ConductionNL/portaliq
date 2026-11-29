# Proposal: a-task-on-its-own-weekdays

## Why

learniq `bpv-hours-per-day` T4: on board esdoornveen/MijnOverzicht the student's overview says "Je uren van vandaag zijn nog niet geschreven" with the button "Uren van vandaag schrijven", on a placement workday for which she wrote no hours yet. A tasks block lists every row of its collection, so a row that is a task only on some days of the week, and only until it is done for the day, cannot be drawn.

## What changes

- A tasks block MAY declare `today: {weekdays, doneDates}`: two fields of its collection. A row is then a task only when today's ISO weekday (1 Monday to 7 Sunday) is listed in its `weekdays` field and today's date is not listed in its `doneDates` field. "Today" is the visitor's own day, as the deadline badges already count it.
- `titleTemplate` MAY be a plain sentence without `{field}` places, so such a task reads as the board draws it rather than by the row's name.

Both keys are opt-in; a block that declares neither renders as before.

## Who owns what

The app owns the two fields and keeps them true (learniq stamps the dates of the day lines on the placement); portaliq only reads them. Portaliq stores nothing.

## Boards

- esdoornveen/MijnOverzicht: "Je uren van vandaag zijn nog niet geschreven", "Uren van vandaag schrijven".
