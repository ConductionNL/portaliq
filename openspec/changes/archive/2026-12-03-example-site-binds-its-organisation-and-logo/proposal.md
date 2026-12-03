# Proposal: example-site-binds-its-organisation-and-logo

## Why

Live check on the KVK demo (3 Dec 2026): a clerk's "Account aanmaken" answered 503. The example site
`mijn-kvk` names organisation `kvk`, and that slug resolves to no OpenRegister organisation on the demo
(it has only the default organisation), so every portal read and write refuses ("the portal
organisation does not resolve"). An example site cannot know the organisations of the instance it is
installed on. The same check showed the Mijn KVK header with another organisation's logo: the kvk token
set draws its header logo directly, and the portal had no logo of its own that could win.

## What changes

- An example portal declaration may say `bindsDefaultOrganisation: true`. The install then writes the
  slug of the instance's default organisation as the portal's `organisation` (the declared slug stays
  when no default organisation resolves). Same idea as learniq's example portals.
- An example portal declaration may name `logoAsset`, an image this app ships under `img/`. The install
  writes its address as the portal's `logo` when the portal declares no `logo` of its own.
- The site header draws the portal's own `logo` (the schema already says the logo is shown in the
  portal header) over the logo its token set draws. A portal without a logo is unchanged.
- `mijn-kvk` binds the default organisation and ships the KVK logo.

An existing portal row is still never changed by an install: an instance that has `mijn-kvk` already
removes it (`occ portaliq:example-site:remove mijn-kvk`) and installs it again.

## Out of scope

The footer logo (the set's light logo); thematiq's kvk token set itself.
