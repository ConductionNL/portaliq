# site-search Specification

## Purpose
How a resident searches the public site: what a search field sends, and how a page that reads data shows a failed read instead of an empty block.

## Requirements

### Requirement: Enter in a search field must search for the typed words

The site MUST hand a widget's search to the shell only when it is the typed words. A browser
event MUST NOT become a search term.

#### Scenario: Enter in the catalogue's search field
- GIVEN the catalogue page with its search field
- WHEN the visitor types "rekenen" and presses Enter
- THEN the results are for "rekenen", never for "[object Event]"
- @e2e exclude covered in part by tests/portal-subject-rate-limit.spec.mjs 'the grid hands on a widget's search only when it is the typed words' and 'every widget slot in the grid forwards its search through that check' (node: a browser event is never a search term, the typed words are). Not covered: the catalogue page's results list in a browser.
