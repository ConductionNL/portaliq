# Design: inbox-split

The split is a branch of InboxPage, not a new page: it reuses the loaded conversations, the tab
filter (`messagesOnTab`, now with `files`), `markRead`, `download`, the case route and the shown
body. Pure helpers live in inbox.js (`splitTabs`, `openBeside`, `withCounts`, `paragraphsOf`) and
are tested in node. The styles hang on `.pq-inbox-page--split`, which only a portal with
`inboxSplit` renders, so no other inbox changes. Every colour is a set token (card border, primary,
primary light, action, muted text, the account ground for the hairlines) with a currentcolor-based
fallback; the chosen row's 4px bar is an inset shadow on a square row (radius 0), so it stays
straight. The notice choices move into the line under the heading in the split (no longer
absolutely placed). Rows are buttons with `aria-current`; the list has an sr-only heading.
