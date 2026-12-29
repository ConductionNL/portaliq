## Why

The tickets list of mijn-conduction (board conduction/PtTickets) measured 16 high flags. Four of them are sizes and looks a token set can carry: the side column's width, the white table head, the magnifier in the search field and the initials badge. The collection table and the page grid had them fixed in the component, so the set could not draw them.

## What changes

- A page with a side column reads its width from `--nldesign-website-page-aside-width`; unset it keeps the 2:1 columns it had.
- The search field draws a magnifier from `--nldesign-website-search-icon` and starts its text at `--nldesign-website-search-padding-inline-start`; unset it stays plain.
- The initials badge of a person cell reads its size from `--nldesign-website-table-initials-size` and its corner from `--nldesign-website-table-initials-radius`; unset it stays 1.75rem and round.
- A priority pill may draw its text in the face, size, weight, tracking and case a set gives for its field (`--nldesign-website-table-badge-<field>-font-*`, `-letter-spacing`, `-text-transform`); unset it inherits.
- mijn-conduction's own tokens (`lib/Settings/sites/mijn-conduction.json`) give the values the board draws, as they already do for the badges.


