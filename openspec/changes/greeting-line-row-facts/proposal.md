# Greeting line row facts

## Why

Board commonground/PtStart writes under the greeting "DAWO van Gemeente Noorderwaard · noorderwaard.commonground.nu · pakket Gemeente · laatste controle 09.12 uur". The portal's `greetingLine` fills placeholders from the session only, so the host, the package and the last check cannot be said (story ConductionNL/portaliq#5086).

## What changes

- A portal may declare `greetingLineFacts`: per placeholder name (at most four) a `source` in the shape of a key figure's, the `field` of the first row to say (dotted for a nested field) and an optional `format` (`time`, "09.12" in Dutch).
- The greeting line fills those placeholders from the client's own rows. A part of the line between " · " whose row fact has no value (rows unknown, unreadable or without the field) is left out, so the line never shows a hole. A missing session fact still leaves the whole line out, as before.
- mijn-commonground's line says the host (stackiq `clientEnvironments`), the package (stackiq `clientEnvironments.packageName`) and the time of the last check (stackiq `clientEnvironmentChecks`).
- `PortalShell` keeps `greetingLineFacts` well formed; register and portal schema bumped one above main.
