# Commonground environment tabs

## Why

Board commonground/PtEnvironment and PtCredentials draw one row of tabs under
the head of every environment page. mijn-commonground drew none, so a client
on the access details page had no way to the apps or the updates except the
main menu (portaliq#5380).

## What changes

- The heads of stackiq:clientEnvironments, stackiq:clientMaintenance and
  keepiq:credentialHandovers carry the tabs Apps, Updates and Toegangsgegevens
  (en: Apps, Updates, Access details). The tab of the page on screen is marked.
- stackiq:clientMaintenance gets a head with the eyebrow Omgeving en apps, so it
  can carry the tabs.
- Configuration only, in `lib/Settings/sites/mijn-commonground.json`.

## Not in this change

The board's tabs Domein en inloggen, Back-ups and Koppelingen have no page yet,
and a tab cannot show a count. The head buttons Rotatie aanvragen and Bekijk wat
klaarstaat need a rotation request form and an anchor. The summary line, the
Staat klaar highlight, the log block and the administrators under Wie mag
bekijken need generic blocks that portaliq#5232 needs as well.
