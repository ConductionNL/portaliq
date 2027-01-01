# The strip card on the overview links to its bookings

Board conduction/PtHome draws the Strippenkaart block on the overview of mijn.conduction.nl with a link under it: "Bekijk alle boekingen". The site's Strippenkaart block shows the hours left, the bar and the last day, but no link, so a client who wants to see where the hours went has to find the Strippenkaarten folder through Documenten.

The strip card block (`nlOwnBalance`) already draws a link when its placement names one. mijn-conduction's overview now names "Bekijk alle boekingen" ("See all bookings" in English), leading to the Strippenkaarten folder at `/documenten/strippenkaarten`. No code changes and no register change.

The board's other strip card lines ("SK-2026-B" as the card's reference, and "Laatst geboekt: 1,5 uur op 12 december, ...") need fields the block does not read yet. They are left for their own change.

Story: ConductionNL/portaliq#5223 (scenario PtHome). Configuration over the generic widget (ADR-109, ADR-017).
