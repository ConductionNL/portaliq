# Design

The button-link stylesheet reads the same `--utrecht-button-*` tokens as the button and derives
its colours from the same private `--_utrecht-button-appearance-*` names. So the own-area rule
sets those private names and the box measures on the link classes too. Fallbacks:

| property | fallback (as @utrecht/button-link-css 3.1) |
| --- | --- |
| border-radius | `var(--utrecht-button-border-radius)` |
| min-block-size | `var(--utrecht-button-min-block-size, 44px)` |
| padding-inline | `var(--utrecht-button-padding-inline-start/-end)` |
| padding-block | `var(--utrecht-button-padding-block-start/-end)` |
| appearance colours | the secondary/primary action tokens |

The plain face (2px edge, 500, no underline) stays behind the existing style query
`--nldesign-website-account-button-plain: on`.

The primary link keeps its own rule: the button's primary rule falls back to 0.25em/1.25em,
which the link never had, so the link rule uses the link's own fallbacks.
