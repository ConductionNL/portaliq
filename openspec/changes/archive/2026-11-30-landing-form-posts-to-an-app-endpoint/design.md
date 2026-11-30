# Design: landing-form-posts-to-an-app-endpoint

## Where the change sits

`FormSubmitActions::destinationOf()` accepts the endpoint form of the destination. `ContributionController::writeAnonymous()` already branches on `destination`; it gains one more branch before `submitIntoDestination()`: an endpoint destination goes to a new `submitToEndpoint()`, which builds the body (whitelisted answers, then `fixed` on top, wrapped under `bodyKey` when set) and calls `PortalActionForwarder::forward()` with an anonymous subject. The answer is relayed through the existing `decodeBody()` and refusal shape.

## The visitor's address and the endpoint's rate limit

The forward goes through `InstanceLoopback`, so the endpoint sees this server as the caller. An endpoint that limits anonymous callers by address (stackiq's intake: `#[AnonRateLimit(limit: 5, period: 3600)]`) would then count every visitor as one. Two halves:

1. portaliq limits the anonymous submit per visitor before forwarding (`PortalRateLimit::refusal(endpoint: 'form-endpoint', subject: null)`), so a single visitor cannot flood the endpoint through the portal.
2. The forward carries the `X-Portal-Subject` assertion as every A6 forward does (an anonymous subject: empty subjectRef, trust `none`). stackiq's intake route keeps its address limit for direct callers; for portal forwards it needs a limit that is not the loopback address. That is a stackiq task (Task 12 step 2 notes it), not portaliq's: options there are a second route that verifies the assertion, or a limit raised to fit the portal's own per-visitor limit.

## Why not a destination schema

A stackiq `organizationRegistration` schema that a listener turns into an organisation would also close anonymous creates, but the decision names the intake endpoint, and the intake already does the duplicate check and the pending status in one place.
