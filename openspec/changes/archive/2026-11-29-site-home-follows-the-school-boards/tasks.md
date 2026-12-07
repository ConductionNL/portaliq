# Tasks: site home follows the school boards

- [x] 1. `lib/footerLine.js` and `FooterColumns.vue`: only the address is a link.
- [x] 2. `heroActions()` and `HeroBlock.vue`: `style: link`, `chevron`; styles.
- [x] 3. `css/site-theme.css`: the date tile month case; one frame in the hero aside.
- [x] 4. `tests/site-look/home-boards.spec.mjs`.
- [x] 5. Live check on :8092.
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB (not :8092), OpenRegister main, portaliq, learniq and thematiq development, learniq example sets po, vo, mbo and training on their designed thematiq sets, beside wilgenboom/Home, vaartveld/Home, warmtepompacademie/Home and esdoornveen/Home.
    - Footer: on all four sites only "[e-mailadres]" is the link; "E-mail: " is text.
    - Date tiles: the academy's month reads "DEC" (computed `text-transform: uppercase` from the set); Wilgenboom's reads "nov" as its board draws.
    - Hero aside: the academy's course list stands in one card with no inner frame.
    - Hero actions: learniq's vo home did not declare the props this change reads, so Vaartveld showed two outlined boxes. With `chevron: true` on "Kom kennismaken" and `style: "link"` on "Lees wat er speelt op school" on the stored page, the first renders as the filled button with the chevron and the second as `pq-hero__action--link` (underlined, transparent border), as drawn. learniq#2951 adds those props and `iconStyle: "plain"` for the vo and mbo Direct regelen tiles.
