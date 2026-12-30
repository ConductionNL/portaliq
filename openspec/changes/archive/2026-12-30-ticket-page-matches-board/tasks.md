## Tasks
- [x] Head band and overflow button
- [x] Tijdlijn in a card
- [x] Reply block as a card with attachment and right-hand send button (the file line shares the send button's row at 1440 px and stacks under it at 390 px, checked in a signed-in render on 30 Dec 2026)
- [x] Drop the duplicate "Reageren" from Details (`omitActions`)
- [x] "Hoort bij" card (app, version, environment and SLA; the article is not projected by pipelinq, so its row is left out)
- [x] Render signed in at 1440 and 390 and compare (30 Dec 2026: the render found the "Hoort bij" card missing, because the server dropped `again`, `only` and `quietWhenNoFacts` from the block layout; fixed in PortalBlockLayoutTyped)
