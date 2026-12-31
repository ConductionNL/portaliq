# Environment page beside board conduction/PtEnvironment

Rendered on 31 December 2026 on a sandbox Nextcloud 35 with OpenRegister, stackiq and portaliq from `main`, without thematiq, so colours and fonts are the unthemed defaults and are not compared. The example site was installed with `occ portaliq:example-site:install mijn-conduction`; the customer signed in through the dev login as a client of the organisation `conduction`. The stackiq collections (one environment with seven apps, 30 availability days, one backup, one event) are routed, because the sandbox carries no client data, and their field names are a best guess, so a missing block below may be a mock-shape gap rather than a site gap.

Files: `board-1440.png` (board), `render-nl-1440.png`, `render-en-1440.png`, `render-nl-390.png`, `render-en-390.png`.

## What matches
- Eyebrow with the host, "Je omgeving", the lede with "zeven apps ... Gehost in Nederland, door Procolix", and the two head actions.
- The key facts row (Nextcloud, Host, Pakket, Klant sinds), "Opslag en gebruikers", the apps table with the "Plan alle updates" link and the aside with "Toegangsgegevens", "Back-ups" and "Laatste wijzigingen".
- At 390 px nothing overflows and the aside stacks under the table.

## What differs from the board
1. The tab strip shows "Overzicht" and "Toegangsgegevens"; the board adds Apps, Koppelingen, Gebruikers and Logboek.
2. The apps table has no "Gebruik" values and no "Actie" column (Details, Plan de update, Bekijk het plan); on the phone the Status column is cut as well.
3. The availability card with the 30-day strip and the percentage did not render for the routed data.
4. Storage and users show as text; the board draws bars with "612 GB van 1 TB".
5. The maintenance card is the empty state ("Geen onderhoud gepland"); the board shows the window with "Lees het draaiboek" and "Verzet".
6. Back-ups and "Laatste wijzigingen" show their empty state for the routed rows, not the board's lists.
7. Key facts values are bare ("31.0.4", "Procolix"); the board adds "Enterprise", "Procolix, Ede (NL)".
8. The header shows no counts on Tickets, Berichten and no Team item.

Not yet fixed: points 1 to 8 need the real stackiq row shapes to separate site gaps from mock gaps.
