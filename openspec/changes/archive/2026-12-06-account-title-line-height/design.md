# Design

The rule for `.pq-account__content > h1`, `.pq-cases > h1` and `#pq-account-title, #pq-details-title, #pq-access-title` in css/site-theme.css reads `line-height: var(--nldesign-website-account-title-line-height, var(--nldesign-website-page-title-line-height, var(--utrecht-heading-1-line-height, revert)))`. Public page titles keep the page title line.

Generic: every portal with the designed header. KVK configures it in thematiq `css/tokens/kvk.css`: `--nldesign-website-account-title-line-height: 43.2px`.
