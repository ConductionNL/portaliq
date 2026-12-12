---
title: Asking Portaliq to create a landing page
sidebar_label: Landing page contribution
---

# Asking Portaliq to create a landing page

An app on the same Nextcloud instance can ask Portaliq to provision a draft
landing page with a bound lead-capture form, then receive each visitor's
submission back. This is a same-instance cross-app command, not an HTTP
call: both directions run as a typed Nextcloud event with a result slot
(ADR-041). There is no new route to call and no bearer token to mint.

The page always lands in `draft` status. Publishing stays an editor's own
action in the CMS designer.

## Request a page

Dispatch `OCA\Portaliq\Event\LandingPageRequestedEvent` and read the result
off the same event instance right after dispatch:

```php
$event = new \OCA\Portaliq\Event\LandingPageRequestedEvent(
    sourceApp: 'YOUR_APP_ID',
    portal: 'open-tilburg',
    route: '/campagne/YOUR_ROUTE_HERE',
    title: 'Webinar: AI voor gemeenten',
    locale: 'nl',
    article: [
        'summary' => 'Praktische AI-toepassingen voor de publieke sector.',
        'body' => "## Programma\n\n- ...",
        'heroImageRef' => null,
        'links' => [],
    ],
    form: [
        'fields' => [
            ['id' => 'name', 'label' => 'Naam', 'type' => 'text', 'required' => true],
            ['id' => 'email', 'label' => 'E-mail', 'type' => 'email', 'required' => true],
        ],
        'submitLabel' => 'Aanmelden',
        'consentText' => 'Ik ga akkoord met de verwerking van mijn gegevens.',
    ],
    utm: ['campaign' => 'webinar-ai-2026q4', 'source' => 'newsletter', 'medium' => 'email'],
    externalReference: 'YOUR_APP_ID:campaign:00000000-0000-0000-0000-000000000000',
    correlationId: 'YOUR_CORRELATION_ID_HERE',
);

$this->eventDispatcher->dispatchTyped($event);

if ($event->getError() !== null) {
    // unknown_portal | duplicate_route | invalid_article | invalid_form | write_failed
}

$pageId = $event->getPageId();
$formId = $event->getFormId();
$publicUrl = $event->getPublicUrl(); // string or null, see below
```

`getPublicUrl()` returns `null` when the portal has no domain configured
yet. `route` is checked for uniqueness within the portal before anything is
written: a collision returns `duplicate_route` and creates nothing.

Guard the dispatch with `class_exists()` so your app stays installable
without Portaliq:

```php
if (class_exists(\OCA\Portaliq\Event\LandingPageRequestedEvent::class) === false) {
    throw new \RuntimeException('Portaliq is not installed');
}
```

## Receive a submission

A visitor's answers go straight into the destination your request named in
`form.destination` (`register`, `schema`, `fields`, `fixed`): Portaliq creates
that object through OpenRegister, with the form's tracking values (`formId`,
`pageRoute`, `portal`, `nonce`, `submittedAt`, `utmFirstTouch`,
`utmLastTouch`) where your schema declares a property for them. The object is
what your app works on; listen for OpenRegister's own object events on your
schema when you need to act on a new one. Portaliq stores nothing of the
submission itself and sends no event of its own any more (the earlier
`LandingPageFormSubmittedEvent` relay was removed with the
`landingPageSubmission` schema). A form whose request named no destination
is not submittable: Portaliq logs it and the page shows no form to send.

## What Portaliq does not do here

Portaliq renders the page and collects the submission. It does not create a
lead, book revenue, or run attribution logic: that stays in your app, built
against the object your destination receives.

## Next step

Declare the destination schema in your register, then dispatch a
`LandingPageRequestedEvent` from wherever your campaign is created.
