# Design: account-ground

The ground is painted on `.pq-site__main` when it holds the own area (`.pq-account`) and no sign-in
page (`.pq-signin`), with the same edge-to-edge technique as the sign-in ground: a background, a
spread shadow of the same colour and `clip-path: inset(0 -100vmax)`, so it runs to the viewport edges
without a horizontal scrollbar and stops at the footer. The main's own end padding is inside the
ground, so the ground meets the footer. The fallback is `transparent`: no set that leaves the token
unset changes.

The rule sits in a style query on `--nldesign-website-account-ground: on`, as the full-bleed band
(#3828) does, so the clip-path never touches a set that has not opted in.
