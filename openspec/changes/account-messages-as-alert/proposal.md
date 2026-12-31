# Account messages show as an alert above the content

## Why
The no-access message and the failed sign-in message were drawn inside the header. On a municipal
site that crowds the header and the language switch. A resident reads a notice above the page
content more easily, and the header keeps its place and size.

## What changes
- `src/site/App.vue` draws `signinMessage` as an NL Design System alert (`utrecht-alert`, warning)
  at the top of `<main>`, under the header. The header no longer receives it.
- The zuiddrecht site words the no-access sentence with "u" through its own `texts`
  (`lib/Settings/sites/zuiddrecht.json`); mijn-conduction keeps "je".

## Out of scope
Other notices (`SiteNotices`) and the header's own sign-in links.
