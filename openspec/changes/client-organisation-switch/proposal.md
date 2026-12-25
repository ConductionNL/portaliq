# Proposal: client-organisation-switch

## Why

Mijn Conduction round 2, item 6: a person can be the contact person of more than one client (a consultant, a holding with several companies). Today the client link refuses such a person: when more than one contact carries the account's verified address, `ClientContactLink` removes every client claim and the portal reads as empty. The person should read one of their organisations and be able to switch to another.

## What changes

- The client link reads up to 20 contacts for the verified address. When several carry it, it links through the contact of the client the person chose (`chosenClientId` in the link's claim namespace), else through the first by client id. One contact behaves as before; no contact still removes the claims.
- `ClientOrganisationSwitch` lists the person's organisations (client id, name, whether it is the one read now) and makes one of them the one the account reads: it refuses a client the person is no contact of, stores the choice and restamps the client claims.
- `GET /portal/api/organisations` and `PUT /portal/api/organisations/active {clientId}` over it, person from the bearer only. The bearer carries no app claims, so the next read already sees the switched organisation.

## Not in this change

- The organisation menu in the portal header: its look follows the boards lane (mijn-conduction-boards-r2-1222).

## Security

The list is exactly the clients whose contact persons carry the account's own verified address, the same match the single-client link already trusts. A choice is checked against that list on the server; the stored choice is only a preference among the person's own clients and never widens what they read.
