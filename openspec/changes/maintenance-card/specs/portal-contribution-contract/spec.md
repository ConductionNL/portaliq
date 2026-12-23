## ADDED Requirements

### Requirement: The next maintenance may draw as a card with what it means and what to do

The `nlOwnMaintenance` widget MAY take `display: "card"`. It SHALL then draw
its heading as an eyebrow, the next planned window's subject (`Nextcloud
{version}` for a core update, else the window's title) with its moment written
out as the title, and what the window means: how long the environment is
unreachable (`downtimeMinutes`) and, once `testedOnTestEnvironmentAt` lies in
the past, that the test environment already had the update. It SHALL draw the
authored `actions` as buttons, the first as the main one, each only with its
words in the page language and a site path or an http(s) address. Without a
planned window it SHALL keep the calm line. Board commonground/PtStart
"Volgende update" places it in the overview aside.

#### Scenario: the municipality sees the next update and can move it

- **GIVEN** a planned window on Saturday 19 December at 02.00 updating Nextcloud to 33.0.2 with 10 minutes downtime, tested on the test environment the week before
- **WHEN** a contact of Gemeente Noorderwaard opens `/mijn` on mijn-commonground
- **THEN** the aside shows "Volgende update", "Nextcloud 33.0.2, zaterdag 19 december, 02.00 uur", "Je omgeving is 10 minuten niet bereikbaar. Je testomgeving kreeg de update al: kijk of je koppelingen nog werken." and the buttons "Wat verandert er" and "Verplaatsen"
- @e2e exclude covered by tests/own-maintenance.spec.mjs 'the card display names the update and its moment, then what it means (board commonground/PtStart)' (node)

#### Scenario: an unsafe link is dropped

- **GIVEN** a card action whose `href` is `javascript:alert(1)`
- **WHEN** the widget draws the card
- **THEN** that button does not show
- @e2e exclude covered by tests/own-maintenance.spec.mjs 'the card links keep their words in the page language and only a safe address' (node)
