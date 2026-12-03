# Design: greeting-line-names-the-account

## D1: the portal words the line, the app places the greeting

The greeting block comes from the contribution (dossiq declares `{type: greeting}` on the
overview). The sentence is the portal's (its language, its name for the number), so it is a portal
option, not a block key: one place per portal, every contribution's greeting shows it.

## D2: only the company's own claims

The session serves the claim namespace that already names the company, not every claim of every
app, and only text and numbers. These are the signed-in person's own account claims.

## D3: no half lines

A placeholder without a value hides the whole line: "KVK-nummer ." would read as a fault.
