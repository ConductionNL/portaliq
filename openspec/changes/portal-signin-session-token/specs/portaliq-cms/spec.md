## MODIFIED Requirements

### Requirement: The account way in may ask for its fields in the page
The fields in the page MUST post with a request token the platform has stored in the visitor's session, read from the platform's own sign-in page, with the platform's token route as the fallback, and from a page whose referrer policy sends its own origin to the same host (`same-origin`), so the platform does not refuse the post as coming from another origin.

#### Scenario: A visitor without a session signs in
- GIVEN a visitor who opened the portal and nothing else on the instance
- WHEN they fill a working e-mail address and password and press "Inloggen"
- THEN the platform signs them in and sends them through the account route back to the portal
- AND they do not see the platform's own sign-in page

#### Scenario: The post carries the page's origin
- GIVEN the instance answers every page with `Referrer-Policy: no-referrer`
- WHEN the site page posts the account fields to the platform's sign-in
- THEN the post carries the site's own origin, not `null`
- AND a link to another host still sends no referrer
