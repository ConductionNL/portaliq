# Design

The designed-site rule for `.nl-signin-card--outline .utrecht-button.nl-signin-card__button` (css/site-theme.css) reads `font-weight: var(--nldesign-website-signin-button-font-weight, 600)`. The fallback is the value it had, so a set without the token renders as before.

Generic: any portal with an outline sign-in card. KVK configures it in thematiq `css/tokens/kvk.css`: `--nldesign-website-signin-button-font-weight: 500`.
