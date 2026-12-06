# Design

- The name keeps today's mechanism (a block folded to `n * 1em`, text still read by screen readers); the new token only gives the footer its own `n`, with the logo text size as fallback.
- Font tokens sit behind `@container style(--nldesign-website-footer-text: on)`: an unset custom property without a fallback would reset the inherited value of every portal, and a fallback cannot name "what it was". Browsers without style queries keep today's text.
- The legal gutter wraps the existing page gutter chain, so the fallback is exactly the old value.
