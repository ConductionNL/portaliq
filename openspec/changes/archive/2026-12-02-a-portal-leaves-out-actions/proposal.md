# Proposal: a-portal-leaves-out-actions

## Why

The installed apps offer their actions to every portal on the instance. Dossiq
offers a start action for each case type that declares `portalStart`; on a shared
demo instance that put the municipality's "Parkeervergunning aanvragen" and
"Bezoekersuren kopen" under "Wat kan ik regelen" on the ministry's citizen portal
MijnOverheid (voorbeeld), where a ministry has no parking. A portal could choose its
pages (`navigation`) and hide case types by id (`hiddenCaseTypes`), but a case type
id is only known after install, so a shipped site could not leave an action out.

## What

- Portal property `hiddenActions`: actions this portal does not offer, as
  `app:actionId` (stable, declared by the app), applied to the signed-in aggregate
  next to the navigation choice. Presentation only, like a hidden page.
- Generic code (`ActionChoice`); which actions a portal leaves out is configuration.
- The example site `mijnoverheid-voorbeeld` leaves out dossiq's two parking starts.
