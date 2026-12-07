# Tasks

- [x] 1. Heading 1, tiles heading and names, checks colour, sign-in button colour as set tokens
- [x] 2. Measure kvk-PtStart again
  - 5 Dec 2026 (dossiq-3, overflow), sandbox Nextcloud 34.0.6 + PostgreSQL 16.16, OpenRegister main 4058e674,
    thematiq development 9ccda48, portaliq development 05a00518 (with #3654), `occ portaliq:example-site:install mijn-kvk`,
    design-system main 2dd8079 (board fresh), `compdiff --board kvk-PtStart --url '/index.php/apps/portaliq/site?portal=mijn-kvk' --login none`:
    board 16, live 15, paired 13, flagged 4. Task 1's measures hold: the page title 44px (pageHeader 0 flags), the six
    task names 20px (each tile 0 flags, 0% crop), the list of checks in rgb(52, 52, 52) as the board, the "Inloggen"
    button rgb(170, 65, 140) on both screenshots.
  - The four flags left are outside this change: the band "Inloggen bij Mijn KVK" (live draws the full-width band
    with a wide border on a 1260px column, the board a 1440px band; the head-wrapper artifact already named on
    portal-sign-in-in-page), the footer "Contact" and its button (PtFooter), and the sign-in card's spacing
    (gap below its title 17.4 vs 14: the board spaces the card 10/20/20 under a 28px title line, the set's one
    `--nldesign-website-signin-card-gap` gives 14/20/14 under 26.4px). The last needs a heading-to-intro gap and a
    title line height as set tokens in portaliq and thematiq's kvk set; NOTE in COORDINATOR-QUEUE.md.
