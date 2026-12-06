## ADDED Requirements

### Requirement: A side-column note may carry an icon before its title
A block in a portal's `overviewAside` MAY declare `icon`, a Material Design Icons name. When the site knows the name it draws the icon before the block's title, decorative and in the title's colour; otherwise the title stands alone. A block without `icon` is unchanged.

#### Scenario: Fenna's safety note
- GIVEN mijn-kvk's block "Zo herken je KVK" with `icon` "ShieldCheck" and the link "Hoe je oplichting herkent"
- WHEN Fenna opens /mijn
- THEN a 22px shield sits 10px before the title "Zo herken je KVK"
- AND the link "Hoe je oplichting herkent" follows the text

#### Scenario: A name that is not an icon name
- GIVEN a block whose `icon` is markup or a list
- WHEN the portal is projected
- THEN the block keeps no `icon` and its title draws without one
