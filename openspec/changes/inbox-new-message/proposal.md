# Proposal: inbox-new-message

## Why

Board conduction/PtMessages puts "Nieuw bericht" over the client's messages. The page head could carry
the button, but the inbox page did not know how to open a call to action, so a client could only answer.

## What changes

- The inbox page opens a call to action the page head names (`openFromAction`) when the contributions
  declare it as an endpoint action: a form with a subject and a message, sent through portaliq's
  endpoint forward (`forwardAction`), after which the inbox reloads.
- mijn-conduction's messages head carries "Nieuw bericht" for pipelinq's `sendMessage` (pipelinq#5568).

No register change: `pageHeads.*.actions` already exists.
