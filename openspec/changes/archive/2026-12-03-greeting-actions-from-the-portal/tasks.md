# Tasks: greeting-actions-from-the-portal

- [x] **T01**: Portal option `greetingActions` in the register schema (portal 0.39.0, register 0.141.0) and the shell projection (`PortalGreetingActions`) — PHPUnit `PortalShellTest`, `PortaliqRegisterConfigTest`
- [x] **T02**: `greetingActionsFor()` and the greeting block's buttons (REQ-GA-001) — node `tests/site-school-displays.spec.mjs`
- [x] **T03**: Example site `mijnoverheid-voorbeeld` names both buttons of board rijkshuisstijl/PtOverview
- [x] **T04**: Live: Esther van Dam's overview shows both buttons beside the greeting, nl and en
  - 3 Dec 2026 (helper-dossiq-2, helping portaliq): live on NC 34 + PostgreSQL 16, php -S, OpenRegister main 0caa5266, dossiq and portaliq development; `occ portaliq:example-site:install mijnoverheid-voorbeeld`, dossiq packages subsidie kamervragen beleidsnota, `occ openregister:example-set:install voorbeeldzaken`. Signed in as Esther van Dam through "Inloggen als voorbeeldinwoner": /mijn reads "Goedemorgen, Esther" with "Iets aanvragen of melden" (primary) and "Uw gegevens bekijken" (secondary) at its right; with English "Good morning, Esther", "Request or report something" and "View your details". Seen beside it, not part of this change: in English the overview's block headings (Wat u nog moet doen, Wat kan ik regelen, Lopende zaken) and the menu's section titles stay Dutch.
