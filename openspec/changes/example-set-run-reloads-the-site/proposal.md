# A new example set run reloads the shipped site

The example set's seed hook installed the shipped site and never changed existing content, so a fix to the shipped site (photos, menu, pages) did not reach a portal that already held the site, even after the set's `run` was raised.

The seed hook now installs with a reload mode. Objects that still hold what the install last wrote take the shipped version, objects an editor changed are kept, and objects with no fingerprint (a site installed before fingerprints were kept) are kept too, unless the seed's options say `replaceUnrecorded: true`. OpenRegister already passes a seed's `options` to the hook, so no OpenRegister change is needed.

The hook's return value still names only what the run created, so a reload that only replaced objects records nothing new for the revert. The lists of replaced, edited and unrecorded objects stay in the installer's report, as they do for the admin reload.

Refs ConductionNL/portaliq#6455
