# Proposal: a line column may link each line to a page

Board conduction/PtEnvironment ends every row of the apps table with an action under "Actie" ("Details" for an app that is up to date). A field of lines can only draw text, numbers, dates and status chips, so the portal cannot draw that link.

A column of a field of lines may now ask for `render: link`, with `href`, an address in which `{value}` stands for the line's value, and `text`, the word the link reads. The portal keeps only an https address or a path on its own host, so an app can never put a script or another scheme in the page. A line without a value draws no link. A portal words the link's `text` through its texts, like a column's label. Totals never link.

stackiq then adds the column to the client environment's apps, linking each app to its page in the Nextcloud app store.

Refs ConductionNL/portaliq#5242
