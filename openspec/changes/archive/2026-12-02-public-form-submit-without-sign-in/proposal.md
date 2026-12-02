---
kind: code
---

# Proposal: public-form-submit-without-sign-in

## Why

A form can be public: its binding and form ask no sign-in, and the destination takes an anonymous write (the binding guard checks that before the binding can be published). The portal already renders such a form to a visitor without a session (REQ-IPS-002). But the submit is still behind the portal's bearer gate, so the visitor fills in every field and gets "Het versturen is niet gelukt" (401 `authenticated: false`). Board FormSignIn draws the opposite: "Doorgaan zonder in te loggen. U vult alles zelf in." The Zuiddrecht Woo-verzoek is that form (coordinator, STILL TO BUILD, 2 Dec 2026; Ruben's answer on the form boards, option a).

## What changes

- `PortalAuthMiddleware` lets `PortalIntakeController::submit` through without a session, as it already does for the form render. The controller's own per-binding sign-in gate (`FormSignInGate`) still decides: when the portal, the binding or the form asks for a sign-in, a visitor without a session gets 401 `sign_in_required`, and a session at too low a level gets 403. Nothing else changes.
- A binding's destination MAY name `answersAt`: the form's answers then travel as one object at that property (`{intakeAnswers: {onderwerp, periode, email}}`) instead of one property per field. A destination that reads a form's answers from one object, as dossiq's `case.intakeAnswers` does for its portal case types, keeps them; flat fields the case schema does not declare were dropped. The Zuiddrecht Buurtfeest and Woo-verzoek bindings use it.
- The submit keeps its own `#[AnonRateLimit]`. Every other intake route (family, pay, status, onBehalf, drafts) keeps the bearer gate.

## Out of scope

Anonymous drafts, step fetches and payments. They keep their own rules.
