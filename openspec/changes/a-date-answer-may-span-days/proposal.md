# Proposal: a-date-answer-may-span-days

## Why

learniq `trainer-reads-whose-week-it-is` T3 (FINISH-ORDER DECISIONS 29 Nov 2026, learniq#1884 option (a)): on board wilgenboom/MobielDetail the guardian's absence form asks one question, "Wanneer?", that answers both the first and the last day of the absence: "Vandaag", "Morgen", "Tot ... weer beter is" and "Een andere dag". Portaliq asks a date field as its own question, so the form asks "Eerste dag afwezig" and "Laatste dag afwezig" one after the other. The end day cannot be stamped by the app afterwards: OpenRegister validates `required` before any listener runs, and learniq's `excuse-request` requires `dateTo` for every kind except illness.

## What changes

- A `dateChoices` field MAY declare `rangeEnd`: the name of another date field of the same action. The two fields are then asked as one question, on the start field's place: a named day answers both fields with that day; "Een andere dag" opens the start date and a "Laatste dag" date, the last day starting at the first.
- The same field MAY declare `openEndLabel`, a card ("Tot ... weer beter is") that answers today as the start and leaves the end empty.
- The normaliser keeps `rangeEnd` only when it names another field of the action whose input is a date, and `openEndLabel` only with `rangeEnd`.

Both keys are opt-in; a field that declares neither renders as before. What is sent is the same two values the two questions sent.

## Who owns what

The app declares the keys and its schema still decides what is valid (learniq refuses an open end for anything but illness). Portaliq stores nothing.

## Boards

- wilgenboom/MobielDetail: "Wanneer?" with "Vandaag", "Morgen", "Tot ... weer beter is", "Een andere dag of een deel van de dag".
