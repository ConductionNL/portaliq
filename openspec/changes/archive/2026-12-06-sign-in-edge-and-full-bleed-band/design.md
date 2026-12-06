# Design

Both are set options with today's behaviour as the default (BUILD-BRIEF: differences between demos are configuration).

- The sign-in page is the own area's content while nobody is signed in (`.pq-account__content:has(> [data-testid=site-account-signin])`); its padding reads the new tokens, falling back to `--nldesign-website-account-content-inset` / `-padding-block-start`.
- The full-bleed band is a style query on `--nldesign-website-band-full-bleed`, because a plain token cannot switch the shadow off for one set without changing every other one. Inside it, `.container.pq-row-band` takes `max-width: none`, no margin, no shadow and no clip, and `padding-inline: max(gutter, (100% - page-max-width) / 2 + gutter)`, so its rows keep the page column's left edge at every width.
