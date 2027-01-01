## MODIFIED Requirements

### Requirement: A marketer writes and reads an article in portaliq

The portaliq menu SHALL carry Articles under Website, after News. The index SHALL open as a table with a cards view (hero image, title, summary, status). The article page SHALL render the body as formatted text, show the hero image and the agent mark, offer the lifecycle actions and list where the article is used. New article SHALL open the article editor in create mode over the Articles page, and a saved article SHALL open on its own page. The editor SHALL write the body with a markdown editor and pick the hero image from Nextcloud Files. A hero image written `app:<app>/<file>` SHALL resolve to that app's `img/` folder, so articles moved from pipelinq keep their images.

#### Scenario: The Articles page lists the articles

- **GIVEN** an instance with the demo articles
- **WHEN** an editor opens Website and then Articles
- **THEN** the page SHALL list the demo articles, each with its title and status
- @e2e tests/e2e/articles.spec.ts ("Website, then Articles, lists the demo articles with title and status"); also tests/articles-pages.spec.mjs ("the index lists articles with title and status, and never opens the object form")

#### Scenario: A marketer writes an article and publishes it

- **WHEN** an editor creates an article, writes a body and publishes it
- **THEN** the article SHALL appear on the Articles page with status `published`
- @e2e tests/e2e/articles.spec.ts ("a marketer writes an article, publishes it, and it is listed as published"); also tests/articles-api.spec.mjs ("publish and archive have their own routes and send no body")

#### Scenario: New article opens the editor over the list

- **GIVEN** the Articles page
- **WHEN** the reader chooses New article
- **THEN** the article editor SHALL open in create mode over the list, and no `/articles/new` page SHALL exist
- @e2e tests/e2e/articles.spec.ts ("article-create-modal: New article opens the article editor in create mode"); also tests/articles-pages.spec.mjs ("New article is a registry modal that opens the new article on save, not a custom page")

#### Scenario: A saved article opens on its own page

- **GIVEN** the article editor opened from New article
- **WHEN** the article is saved
- **THEN** the modal SHALL close and ArticleDetail SHALL open for the new article's id
- @e2e tests/e2e/articles.spec.ts ("a marketer writes an article, publishes it, and it is listed as published")

#### Scenario: Closing the editor stays on the list

- **GIVEN** the article editor opened from New article
- **WHEN** the reader closes it without saving
- **THEN** the reader SHALL be on the Articles page, with nothing created
