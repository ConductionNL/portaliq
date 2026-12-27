## Why

Board conduction/PtTeam draws the team page as people, roles and the organisation, with a rail of Mensen, Rollen, Organisatie and Inloggen via je organisatie. The team page of mijn-conduction also carried the person's own account card and the notices card, which board conduction/PtAccount draws on the account page, where mijn-conduction already shows them. Its organisation card listed Adres and E-mailadres, where the board lists Organisatie, Klantnummer, Domein, Contract and Factuuradres.

## What changes

- The team page no longer shows the own account card or the notices card. Both stay on /account.
- The rail on the team page lists Mensen and Organisatie, as the board does, plus a link to the account page so it stays reachable from the team page.
- The organisation card lists Organisatie, Klantnummer, Domein and Factuuradres from pipelinq's `clientOrganisation` (`name`, `customerNumber`, `website`, `email`), in Dutch and English, below the team.

Left out for now: the Rollen rail link (it waits on the roles block of team-roles-block), the Contract row (the organisation row does not carry the contract) and the Inloggen via je organisatie block (no reader for the identity provider link yet).

## Impact

Configuration only: `lib/Settings/sites/mijn-conduction.json` and `tests/own-account.spec.mjs`. No register, schema or widget change.
