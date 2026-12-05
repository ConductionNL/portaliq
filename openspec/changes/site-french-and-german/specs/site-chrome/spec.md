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
- THEN the search, the sign-in card and the footer headings read French

### Requirement: Mijn Lindenmark offers French and German (REQ-SFG-004)

The example site `mijn-lindenmark` MUST declare nl, en, fr and de, so the language switch shows
NL, EN, FR and DE as board frankendesk/PtHeader draws it, and MUST carry `/`, its footer menus
and its footer's information pages in French and German.

#### Scenario: a visitor switches to German

- GIVEN the site is installed
- WHEN a visitor chooses DE in the header
- THEN the start page reads German
