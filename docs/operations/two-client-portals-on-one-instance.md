---
title: Two client portals on one instance
sidebar_label: Two client portals, one instance
---

# Two client portals on one instance

One Nextcloud can serve two client portals, each on its own host and in its own house style. This page shows how for mijn.conduction.nl and mijn.commonground.nu on cloud.conduction.nl. It is for whoever runs that instance.

| Portal | Site definition | Host | Theme |
| --- | --- | --- | --- |
| Mijn Conduction | `mijn-conduction` | `mijn.conduction.nl` | `conduction-new` |
| Mijn commonground.nu | `mijn-commonground` | `mijn.commonground.nu` | `commonground` |

## 1. Install the two sites

```bash
occ portaliq:example-site:install mijn-conduction
occ portaliq:example-site:install mijn-commonground
```

Each install writes a published portal with its menus and its start page. It never changes an object that already exists. Neither file claims a host: you add the host yourself in step 2.

Both portals bind to the instance's default organisation. The `commonground` theme set comes with thematiq. Until that set is installed, Mijn commonground.nu renders without a house style and the log names the missing theme.

## 2. Add and verify each host

A portal answers only on a host that is verified. An unknown or unverified host gets 404, never another portal. See [Custom domains](./custom-domains.md) for the full steps.

1. In the settings of each portal, add its host under Domains. Portaliq shows a token per portal.
2. Publish the token as TXT in the zone of that host:

   ```
   _portaliq-verify.mijn.conduction.nl     TXT  "portaliq-site-verification=<token of mijn-conduction>"
   _portaliq-verify.mijn.commonground.nu   TXT  "portaliq-site-verification=<token of mijn-commonground>"
   ```

   The token is per portal. A record for one portal cannot verify the other.
3. Point each host at the instance, then choose Verify. Leave the TXT records in place: Portaliq checks them again.
4. Optional: set `landingRoute` to `/mijn` on a host whose visitors should land in the signed-in area.

## 3. Tell Nextcloud about both hosts

```bash
occ config:system:set trusted_domains 3 --value=mijn.conduction.nl
occ config:system:set trusted_domains 4 --value=mijn.commonground.nu
```

Pick free index numbers. Set `trusted_proxies` for the proxy of step 4. Do not set `overwritehost`: with two hosts it sends every link and every sign-in callback to one of them.

## 4. A reverse proxy for the extra hosts

To verify on the box. Nextcloud AIO's own web server answers on the one domain chosen at install. As far as we know, it does not take extra hosts by itself. To serve the two portal hosts as well, run AIO behind a reverse proxy that:

- holds a certificate for `cloud.conduction.nl`, `mijn.conduction.nl` and `mijn.commonground.nu`;
- passes every host to AIO's Apache port with the original `Host` header and `X-Forwarded-Proto`;
- is the only way in, so `trusted_proxies` can name it.

AIO documents this as running behind a reverse proxy. Check on the instance that the AIO version in use keeps the `Host` header and accepts the extra trusted domains, before you change DNS.

Short addresses such as `https://mijn.conduction.nl/tickets` need a rewrite in that proxy as well. Without it, the bare address still works: Portaliq redirects `/` of a verified host to its site. See [Custom domains, step 6](./custom-domains.md#6-serve-the-site-at-the-root-of-the-domain-optional).

## 5. One session per host

A client's session belongs to one host. Signing in on mijn.conduction.nl does not sign you in on mijn.commonground.nu, and that is what you want: each portal keeps its own clients. Do not link the two portals to each other for signed-in pages.

A Conduction employee signs in to the workplace on cloud.conduction.nl as before. The portal hosts leave `/login` alone.

## Check

| Check | Expect |
| --- | --- |
| `dig +short TXT _portaliq-verify.mijn.conduction.nl @1.1.1.1` | the token of `mijn-conduction` |
| `curl -sI https://mijn.conduction.nl/` | a redirect to the site, not the Nextcloud login |
| `curl -sI https://mijn.commonground.nu/` | the same, with the commonground house style on the page |
| A host you did not add, such as `test.conduction.nl` | 404 |
