# Meter term words

## Why

Board conduction/PtTicket's 'Afspraak' card reads "oplossing binnen 2 dagen"
over the bar, and under a paused bar "De klok staat stil zolang het ticket op
jou wacht." The meter render (meter-render) drew only "55%, gepauzeerd".
pipelinq already projects the term as `agreement.kind` and `agreement.duration`
(client-request-agreement).

## What changes

- On a card (not in a compact table cell) a meter whose value carries a known
  `kind` (resolution, firstResponse, acknowledgement) and an ISO 8601
  `duration` of one unit (P2D, PT4H, PT30M) names its term over the bar:
  "oplossing binnen 2 dagen" / "resolution within 2 days".
- A paused meter on a card says what the pause means: "De klok staat stil
  zolang het op jou wacht." / "The clock stands still while it waits on you."
- Anything else draws as before.
