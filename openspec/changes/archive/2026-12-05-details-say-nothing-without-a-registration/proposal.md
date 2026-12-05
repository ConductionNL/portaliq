# Proposal: details-say-nothing-without-a-registration

## Why

On Mijn Zuidwaard (a business's customer portal) Wilma Brands signs in with an e-mail link. Her Mijn gegevens read "Bij deze manier van inloggen kan het portaal geen geregistreerde gegevens tonen." under the heading, above the installations, access notes and billing other apps add. Board zuidwaard/PtAccount has no such line: there is no base registration to miss on this portal.

## What Changes

- My details leaves the reason line out when the way in carries no registration identifier (`no_registration_identifier`) and other apps' sections fill the page.
- A source that fails, a record not found or a missing account still says so (REQ-IRD-003), and a page without other sections keeps the line.
