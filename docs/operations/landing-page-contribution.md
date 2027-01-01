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

## Post a form to another instance

A site form can send its answers to an endpoint on another Nextcloud instance, for example a pipelinq web form on your own instance. The browser never calls that instance: Portaliq posts for the visitor, server side, with an `Idempotency-Key` header and a timeout of eight seconds.

The site definition names the other instance only by a short name:

```json
"destination": {
    "remote": "conduction",
    "endpoint": "/index.php/apps/pipelinq/api/web-forms/demo-access/submit"
}
```

The administrator decides which names exist and where they point. Set the list in Portaliq's app config, as name to https base address:

```bash
php occ config:app:set portaliq remoteFormDestinations --value '{"conduction":"https://cloud.conduction.nl"}'
```

An administrator can also read and change the list through `GET` and `PUT /apps/portaliq/api/settings/remote-form-destinations` with the body `{"remotes": {"conduction": "https://cloud.conduction.nl"}}`. Only plain https addresses are accepted.

A form that names a remote not on the list gets a finding when the site is installed, and a submit is refused without posting anything. When the other instance is down, the visitor reads that the request could not be sent, keeps what they typed, and the failure is recorded in the submit failure log.

## What Portaliq does not do here

Portaliq renders the page and collects the submission. It does not create a
lead, book revenue, or run attribution logic: that stays in your app, built
against the object your destination receives.

## Next step

Declare the destination schema in your register, then dispatch a
`LandingPageRequestedEvent` from wherever your campaign is created.
