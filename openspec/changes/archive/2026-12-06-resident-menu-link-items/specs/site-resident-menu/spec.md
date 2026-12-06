## ADDED Requirements

### Requirement: A portal's layout may place a plain link
A group in `residentMenu.groups` MAY hold, beside section and page names, a plain link
`{name, names?, link}`: `link` an in-site route that starts with one slash, `name` its text in the
site's language and `names` its text per other language. The menu SHALL place it where the layout
declares it, and in the header bar a group holding only that link SHALL be one entry leading to the
route. A link to another site, a protocol-relative link or a link without a name SHALL be left out.

#### Scenario: the KVK header bar holds the change form
- GIVEN the portal `mijn-kvk` with the group "Wijziging doorgeven" holding `{name: "Wijziging doorgeven", link: "/verhuizing-doorgeven"}` and `residentMenu.inHeader: true`
- WHEN Fenna is signed in
- THEN the header bar shows "Wijziging doorgeven" after "Mijn gegevens", leading to `/verhuizing-doorgeven`

#### Scenario: a link elsewhere is left out
- GIVEN a group holding `{name: "Elders", link: "https://example.com/"}`
- WHEN the portal record is projected for the site
- THEN the group holds no item for it

#### Scenario: a link reads its name in the page language
- GIVEN `{name: "Wijziging doorgeven", names: {en: "Report a change"}, link: "/verhuizing-doorgeven"}`
- WHEN the page language is `en-GB`
- THEN the item is named "Report a change"
