# Design

The rules live in the existing record-cards style query at the end of `css/site-theme.css`, so a set that does not
set `--nldesign-website-record-cards: on` never matches them. Their selectors carry one more class than the
designed-header step rules (`.denhaag-process-steps__step`), so they win over the done and current weights without
`!important`. The line reads its colours from the denhaag connector tokens a set already words for its markers
(kvk: #1e6b34 done, #d9d9d9 to do), with the old border and primary colours as fallbacks.
