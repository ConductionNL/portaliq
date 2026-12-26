# Tasks: home-inbox-senders

- [x] 1.1 `PortalOverview::DISPLAYS['inbox']` = list, senders; unit test.
- [x] 1.2 `senderInitials` in components/mijn/rows.js.
- [x] 1.3 InboxBlock `display: senders`: initials mark, sender + day, subject, first line; unread bold with a spoken "Nieuw"; "Alle berichten" in the head; token-driven look with plain fallbacks.
- [x] 1.4 mijn-conduction: inbox `display: senders`, `limit: 3`, tokens.
- [x] 1.5 node spec tests/home-inbox-senders.spec.mjs (in check:specs).
- [x] 1.6 Render of the component's server-rendered HTML with its stylesheet and the mijn-conduction tokens next to the board card.
- [x] 1.7 Overview collection `headLink` (Contribution\HeadLink shared with DisplayKeys, PHPUnit) drawn beside a table heading in ContributionPage; mijn-conduction "Alle tickets" (nl + en).
- [x] 2.1 Signed-in render on Mijn Conduction after release, the PUTs and the clientRef fix. (The live check is part of ConductionNL/portaliq#5303.)
