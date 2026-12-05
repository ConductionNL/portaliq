# site-chrome: French and German

## ADDED Requirements

### Requirement: a language a site module does not carry reads English (REQ-SFG-001)

A site module that carries its own words for some languages MUST show the page's language when
it carries it, and English otherwise. It MUST NOT show Dutch on a page that is not Dutch. Dates
and numbers the module formats MUST follow the same language as its words.

#### Scenario: a French page and a module with nl and en only

- GIVEN a portal that offers nl, en and fr
- AND a module that carries Dutch and English words
- WHEN a visitor reads a page in French
- THEN the module shows its English words and an English date, not Dutch ones

#### Scenario: the form layer and the skip link on a French page

- GIVEN a portal that offers fr
- WHEN a visitor opens a form page or any page with `?lang=fr`
- THEN the form layer's own words (step line, required-fields line) read English, not Dutch
- AND the skip link reads in the page's language, English for a language it does not carry

### Requirement: the site's own words may read French and German (REQ-SFG-002)

The site's shared catalogue MUST carry French and German for every key it carries in Dutch.
A Dutch or English page MUST NOT download them.

#### Scenario: a German page

- GIVEN a portal that offers de
- WHEN a visitor opens a page with `?lang=de`
- THEN the site's own words read German
- AND a visitor of the Dutch page downloads no German catalogue

### Requirement: the signed-out chrome speaks French and German (REQ-SFG-003)

The brand header, footer, hero search, sign-in card, link lists and language switch MUST read
French on a French page and German on a German page.

#### Scenario: the start page of a site in French

- GIVEN a portal that offers fr
- WHEN a visitor opens `/` with `?lang=fr`
- THEN the search, the sign-in card (its "or" between the ways in included) and the footer headings read French

### Requirement: Mijn Lindenmark offers French and German (REQ-SFG-004)

The example site `mijn-lindenmark` MUST declare nl, en, fr and de, so the language switch shows
NL, EN, FR and DE as board frankendesk/PtHeader draws it, and MUST carry `/`, its footer menus
and its footer's information pages in French and German.

A portal MAY set `languageSwitch` to `codes`: the header's switch then shows each language's
code (NL, EN, FR, DE) and keeps the language's own name in the link's accessible name; the
footer keeps the names. Empty or unknown means `names`, the switch as it was. Mijn Lindenmark
sets `codes`.

#### Scenario: a visitor switches to German

- GIVEN the site is installed
- WHEN a visitor chooses DE in the header
- THEN the start page reads German

#### Scenario: the header switch by code

- GIVEN a portal with `languageSwitch: codes` and locales nl, en, fr and de
- WHEN a visitor opens `/` at desktop width
- THEN the header's switch reads NL EN FR DE, each link named in full for a screen reader
- AND the footer lists Nederlands, English, Français and Deutsch
