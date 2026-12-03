# Design

`AccountStampedValues` is pure: `values(fromAccount, account)` walks each
dotted path (decoding a JSON-encoded level on the way), keeps scalars only and
skips empty results; `stamped(binding, account)` merges them over
`destination.fixed`. `DestinationIntake` takes an optional
`PortalAccountLookup` and applies it after the destination rules routed the
binding, so a routed destination can carry its own `fromAccount`. Publish-time
checks run without an account and see no stamped values, so a stamped
property is never counted as sourced for a required one.
