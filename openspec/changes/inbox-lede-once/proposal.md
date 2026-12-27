# The inbox says its line under the heading once

Board conduction/PtMessages puts one line under the Berichten heading: "Gesprekken met je team bij Conduction. Tickets hebben hun eigen gesprek." The signed-in render of mijn-conduction on 26 December 2026 showed that line twice, once as the page head's lede and once more as the inbox split's intro just below it. mijn-conduction is the only site that sets both.

mijn-conduction now leaves the split's intro out, so the page head's lede is the only line, in Dutch and in English. The notice settings link stays where it was. The inbox widget itself does not change; sites that set only the split's intro (mijn-kvk, mijn-lindenmark) keep it.

Story: ConductionNL/portaliq#5225. Content stays configuration in `lib/Settings/sites/mijn-conduction.json` over the generic inbox widget (ADR-109, ADR-017).
