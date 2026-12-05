## MODIFIED Requirements

### Requirement: The account way in may ask for its fields in the page
The fields in the page MUST post with a request token the platform has stored in the visitor's session, read from the platform's own sign-in page, with the platform's token route as the fallback. The site page MUST let the browser name its origin on that post (`<meta name="referrer" content="same-origin">`, as the platform's own sign-in page does), because the platform refuses a sign-in whose Origin is not one of its trusted domains.

#### Scenario: A visitor without a session signs in
- GIVEN a visitor who opened the portal and nothing else on the instance
- WHEN they fill a working e-mail address and password and press "Inloggen"
- THEN the platform signs them in and sends them through the account route back to the portal
- AND the post carries the site's own origin, not `null`
- AND they do not see the platform's own sign-in page
