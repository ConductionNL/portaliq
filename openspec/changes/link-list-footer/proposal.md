# A link list may draw a footer under its links

Board conduction/PtAccount draws the account menu as a card with four entries and, under a rule, a small part about the organisation: the caption "Je organisatie", the signed-in organisation's name and the link "Naar Team". The phone board PtAccountPhone draws the same part. The link list widget could only draw links, so the mijn-conduction account menu had "Team" as a fifth menu entry instead.

The link list widget (`nlLinkList`) gets an optional `footer`: a caption, one line that may name the signed-in organisation with `{organisationName}`, and one link. Each part takes its words per page language (`captions`, `texts`, the link's `labels`). The line is left out when no organisation is signed in, and a link without words or without an address the site can open is left out. The page read without JavaScript lists the footer's link after the other links.

The mijn-conduction account pages, in Dutch and in English, move "Team" from the menu into this footer, as the board draws it.

Story: ConductionNL/portaliq#5229. ADRs followed: ADR-109 and ADR-017. Content stays configuration in `lib/Settings/sites/mijn-conduction.json`, and the footer is a generic option of an existing widget, not a page-specific component.
