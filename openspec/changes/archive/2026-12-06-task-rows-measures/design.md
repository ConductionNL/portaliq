# Design

- Dotted paths are resolved in `datedTaskRows.js` (`valueAtPath`); `textOfValue` still reads only strings and numbers, so an object row under a plain field still yields nothing (no accidental JSON in the page).
- `SchoolBlockKeys::datedRowKeys` checks the projection on the path's first field only; the nested key is read client side from the projected value.
- The button face cannot be a plain token with a neutral fallback: an unset custom property makes `text-decoration-line` compute to its initial value, which would change every portal. A container style query (`@container style(--nldesign-website-account-button-plain: on)`) applies it only to a theme that opts in; browsers without style queries keep today's face.
- The task row button rule doubles a class so it wins over the own-area secondary rule (0,4,0) that comes earlier; its fallback chain equals that rule's height.
