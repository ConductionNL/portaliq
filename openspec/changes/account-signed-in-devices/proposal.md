# The account page lists where you are signed in

Board conduction/PtAccount ends the Beveiliging card with "Waar je bent ingelogd": every device the person is signed in on, with its last use, "Dit apparaat" beside this one and "Log uit" beside every other one. Mijn Conduction's account page showed only this session's sign-in date.

The portal already lists and signs out the person's own sessions (`GET` and `DELETE /portal/api/session/devices`, REQ-IWI-015), and the resident portal shows them on its own security screen. The Beveiliging widget (`nlOwnSecurity`) now takes an optional `showDevices` switch that reads the same route and draws the same rows, with a sign-out button per other device. Mijn Conduction's account page turns it on in Dutch and in English. Other sites keep the card as it was.

No backend change: the routes only ever answer the bearer's own sessions.

Story: ConductionNL/portaliq#5229. Content stays configuration in `lib/Settings/sites/mijn-conduction.json` over the generic widget (ADR-109, ADR-017).
