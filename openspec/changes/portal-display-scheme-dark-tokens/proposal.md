## Why

A client who chose Donker on Mijn Conduction saw dark cards on a light page ground, with light text that was hard to read. The site overrides its theme set with its own light colour tokens, and those apply in both schemes, so the set's dark variant alone cannot turn the page dark. Story: ConductionNL/portaliq#5544.

## What changes

- A portal may carry an optional `tokensDark` map beside `tokens`. It is filtered by the same rules and rendered after the light tokens, on `body[data-theme-dark]` and under `prefers-color-scheme: dark` when the page has no stored choice.
- Mijn Conduction gives dark values for its light surface, border and ink tokens, and keeps its sign-in hero navy with white text.
- The dark values are configuration on the portal, next to its light `tokens`, not portal CSS.
