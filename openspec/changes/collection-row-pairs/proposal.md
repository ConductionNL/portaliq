# Collection row as label and value pairs

## Why

Board conduction/PtEnvironment draws the client's environment facts (address, package, Nextcloud version, users, status) as label and value lines. The portal draws stackiq's `clientEnvironments` collection as a table, which for one environment is a five-column table with one row. stackiq keeps that list without an inline detail on purpose (a row opens on its own record page), so the portal needs a way to draw the same rows as pairs. Story: portaliq#5242, point 2 of its progress comments.

## What changes

- A portal's `blockLayout` may give a `collection` block the display `pairs`: each row is drawn as its table columns, label over value, with empty cells and the open column left out.
- Mijn Conduction draws stackiq's `clientEnvironments` table that way.

## Impact

Generic: any collection block on any portal can use it; nothing changes for a block without the display.
