# Design

`.nl-note-block__button` (NlNote.vue) and `.pq-signin__block-button` (css/site-theme.css) read `block-size: var(--nldesign-website-block-button-height, 44px)`, both `box-sizing: border-box`, so the token is the outer height including the edge. The sign-in block button was already border-box through the site's base rule (it measured 44 with its 2px edge), so the explicit declaration changes nothing on its own.

Generic: any portal with toned notes or sign-in blocks. KVK configures it in thematiq `css/tokens/kvk.css`: `--nldesign-website-block-button-height: 48px`.
