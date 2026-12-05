# Tasks: documents-told-apart-in-the-layout

- [x] **T1**: `blockTogether` on a blockLayout entry, site and projection — node `tests/block-layout.spec.mjs`, PHPUnit `PortalBlockLayoutTest`
- [x] **T2**: portal schema `blockLayout.items.blockTogether` (portal 0.66.0, register 0.173.0) — `PortaliqRegisterConfigTest`, `tests/example-site.spec.mjs`
- [x] **T3**: Mijn Zuidwaard lays out `salesInvoices` in two columns as board zuidwaard/PtInvoices (Betaalbewijzen and the questions note aside), nl + en
- [x] **T4**: live on Nextcloud 34 + PostgreSQL 16 (OpenRegister main, shillinq/pipelinq/planninq/thematiq development, set zuidwaard) as Wilma Brands: at 1440 nl and en the main column holds the list, VF-2026-0318 with 'Betaal € 185,00 met iDEAL' and its own Documenten; the side column 'Betaalbewijzen' (Betaalbewijs aanbetaling + Factuur VF-2026-0288) and 'Vragen over een factuur?'; at 390 one column, side column after main; 0 page errors
