# Proposal: portal-follows-the-house-style

## Why

A Nextcloud instance wears one house style: the theme app's (thematiq) active token set. Its
portals did not. Each portal names its own `theme`, so restyling the instance
(`occ config:app:set thematiq token_set --value=rijkshuisstijl`, or `./demo up <type> --style <set>`
in workspace-demo) restyled Nextcloud and left every portal in its old colours, logo and fonts.
A portal without a `theme` rendered unthemed even though the instance had a house style.

## What changes

- A portal without a `theme` of its own renders with the theme app's active set.
- A new app config switch, `portaliq theme_follows_house_style` = `1`, makes every portal follow
  the active set. A portal that named another set then gives up that set's own brand tweaks
  (`tokens`, `logo`, `favicon`) with it, so the house style's logo and colours show.
- Without the switch a portal's own `theme` wins, as before.
- The stock set (`nextcloud`), an empty value or a set that does not resolve is no house style:
  portals keep what they have.
- Read per request: a change is seen on the next page load, no cache flush or re-render.

Generic: one service (`PortalHouseStyle`) applied where the public site and the site API resolve
the serving portal. The stored portal is never changed; the admin screens keep showing the
portal's own choice.

## Out of scope

- Thematiq shipping an `img/logos/<set>.svg` for sets that carry their logo only inline
  (the `kvk` set): the portal shows a set's logo through that file.
