# Tasks: example-site-reload-portal-settings

- [x] 1.1 The install records a fingerprint of the portal object it creates.
- [x] 1.2 A reload replaces an untouched portal's settings; an edited or unrecorded one is kept and its differing declared settings are named (`portal.differs`).
- [x] 1.3 `apply` (dotted paths) takes only the named, declared settings; undeclared paths are skipped and reported.
- [x] 1.4 `POST /api/sites/{portal}/reload` accepts `apply`; anything but a list of setting paths is refused with 400.
- [x] 1.5 PHPUnit: untouched portal, edited portal named, apply list, unrecorded portal; controller apply and refusal.
- [x] 2.1 The detail page's reload asks to take the differing settings and posts them as `apply` (tests/site-reload.spec.mjs).
- [x] 1.6 The instance wiring (organisation, bindsDefaultOrganisation, domains, clientLink, authentication except signInPage, modeLabels and translations) is never written, never named, and left out of the fingerprint; an older fingerprint that held it still matches.
- [x] 1.7 `texts` merges per language; an object keyed by free text is one setting; the answer adds `portal.kept`.
- [x] 2.2 The reload lists the differing fields with a checkbox each (PortalSettingsDialog) and applies only the ticked ones.
- [ ] 3.1 Live: reload mijn-conduction on an instance with a hand-edited portal and read `portal.differs` back.
- [x] 1.8 A reload writes the portal in place: the stored id, uuid and slug stay, so portal accounts keep resolving; a write the store refuses is `portal.error`, `success: false`, HTTP 500, not settings it kept.
