# A portal restates the blocks of a contributed page

## Why
Two portals of the same stack read the same app contribution. The business portal Mijn KVK and the resident portal Mijn Zuidwaard both open on dossiq's overview page, but their boards draw that overview differently: the business overview shows the date with the greeting, tasks as dated rows, cases with their step progress, a grid of start tiles and the registration facts beside it. Changing dossiq's overview would change every portal that reads it.

## What changes
- A portal's navigation entry (`navigation.<audience>[]`, `{page, hidden}`) may carry `blocks`: a list in the shape an app declares blocks. On that portal only, the page shows those blocks in place of its own.
- The blocks resolve against the page's own contribution with the same block resolver, so a block naming a collection, action or page the app does not offer drops, exactly as it would in the app's manifest. When none survives, the page keeps its own blocks.
- Without `blocks` nothing changes (today's behaviour for every portal).
- The navigation editor keeps the stored `blocks` of an entry when it saves a new order.

## Configuration example (Mijn KVK)
`lib/Settings/sites/mijn-kvk.json` -> `portal.navigation.business: [{ "page": "dossiq:overzicht", "blocks": [ ... ] }]`.

## Not in scope
New block types or displays; those are separate changes.
