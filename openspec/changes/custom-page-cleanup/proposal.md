# The shared block layout is a tab of the block's page

`SharedBlockLayout` (`/shared-blocks/:id/layout`) was a second route to the same
`PageLayoutDesigner` that a page edits its layout in as a tab. A shared block now does
the same: `SharedBlockDetail` has a Layout tab with the embedded designer, and the
separate route and the two actions that opened it are removed. The designer reads the
block from the detail route (`SharedBlockDetail`).

Story: ConductionNL/portaliq#5867.
