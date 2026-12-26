# Account menu entry opens the account page

The first entry of the account menu on mijn-conduction ("Account") opened the own area at /mijn, so the account page (/account, board conduction/PtAccount) was only reachable from a link in the team page's rail. A portal can now name the route of that entry in `headerTools.accountEntryRoute`; mijn-conduction points it at /account and the team rail drops its "Je account" link, as board PtTeam draws none.

Story: ConductionNL/portaliq#5449. ADRs followed: ADR-109 (shared manifest runtime), ADR-017 (composition); the route is portal configuration over the generic header, no new component.
