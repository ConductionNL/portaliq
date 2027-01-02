// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The words of the mijn omgeving components, in Dutch, English, French and German. Keys are
// the English source text. They live here, beside the components that load on
// demand, and not in src/shared/i18n: that catalogue sits in the site's entry,
// which has almost no room left under its budget.
//
// Residents read the "u" form. No em-dashes.
//
// Imports nothing, so tests/mijn-components.spec.mjs reads it as node.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004

export default {
	nl: {
		// overview-strip-card: nlOwnBalance (board conduction/PtHome Strippenkaart)
		'{amount} used': '{amount} gebruikt',
		'{used} of {total} used': '{used} van {total} gebruikt',
		'What you do not use lapses on {date}':
			'Wat je niet gebruikt, vervalt op {date}',
		'valid until {date}': 'geldig tot {date}',
		'Last booked: {hours} on {date}, {note}.':
			'Laatst geboekt: {hours} op {date}, {note}.',
		'Last booked: {hours} on {date}.': 'Laatst geboekt: {hours} op {date}.',
		// board conduction/PtAccount Beveiliging: nlOwnSecurity
		'You sign in with your Nextcloud account.':
			'Je logt in met je Nextcloud-account.',
		'You sign in with DigiD.': 'Je logt in met DigiD.',
		'You sign in with eHerkenning.': 'Je logt in met eHerkenning.',
		'You sign in with a link sent to your e-mail address.':
			'Je logt in met een link die we naar je e-mailadres sturen.',
		"You sign in through your organisation's account.":
			'Je logt in via het account van je organisatie.',
		'Second step': 'Tweede stap',
		On: 'Aan',
		Off: 'Uit',
		Manage: 'Beheer',
		'This session': 'Deze sessie',
		'Signed in on {date}': 'Ingelogd op {date}',
		// account-signed-in-devices: nlOwnSecurity devices list (board conduction/PtAccount)
		'Where you are signed in': 'Waar je bent ingelogd',
		// portal-display-scheme: the Weergave choice (boards conduction/PtAccount, PtAccountDark)
		Display: 'Weergave',
		'Light, dark or follow your device.': 'Licht, donker of volg je apparaat.',
		'Follow my device': 'Volg mijn apparaat',
		Light: 'Licht',
		Dark: 'Donker',
		'This device': 'Dit apparaat',
		'Sign that device out': 'Log uit',
		Phone: 'Telefoon',
		Tablet: 'Tablet',
		Computer: 'Computer',
		'Unknown device': 'Onbekend apparaat',
		'Last active {when}': 'Laatst actief {when}',
		'Last active {when} · signed in on {date}':
			'Laatst actief {when} · ingelogd op {date}',
		'Last active {when} · signed in with the link of {date}':
			'Laatst actief {when} · ingelogd via de link van {date}',
		'Your devices could not be loaded.':
			'Je apparaten konden niet worden geladen.',
		// environment-maintenance-window: nlOwnMaintenance card label (board conduction/PtEnvironment)
		'Maintenance window': 'Onderhoudsvenster',
		'Update planned': 'Update gepland',
		// maintenance-card-window-range: nlOwnMaintenance card title as the window's span (board conduction/PtEnvironment)
		'{day}, {from} to {to}': '{day}, {from} tot {to}',
		// aside-note-planned-maintenance: nlOwnMaintenance (board commonground/PtTickets)
		'Planned: {what}.': 'Gepland: {what}.',
		'No maintenance planned.': 'Geen onderhoud gepland.',
		'{day} {time}': '{day} {time} uur',
		'{hours}:{minutes}': '{hours}.{minutes}',
		'update to {version}': 'update naar {version}',
		'{count} minutes': '{count} minuten',
		'1 minute': '1 minuut',
		'without downtime': 'zonder onderbreking',
		// maintenance-card: nlOwnMaintenance display card (board commonground/PtStart)
		'{day}, {time}': '{day}, {time} uur',
		'Nextcloud {version}': 'Nextcloud {version}',
		'Your environment is unreachable for {count} minutes.':
			'Je omgeving is {count} minuten niet bereikbaar.',
		'Your environment is unreachable for 1 minute.':
			'Je omgeving is 1 minuut niet bereikbaar.',
		'Your environment stays reachable.': 'Je omgeving blijft bereikbaar.',
		'Your test environment already had this update: check that your connections still work.':
			'Je testomgeving kreeg de update al: kijk of je koppelingen nog werken.',
		// board conduction/PtTeam: the notice switches
		'A new message': 'Een nieuw bericht',
		'By e-mail, as soon as it arrives': 'Per e-mail, zodra het binnenkomt',
		'A change on your request': 'Een wijziging in je verzoek',
		'By e-mail, when its status changes': 'Per e-mail, als de status verandert',
		News: 'Nieuws',
		'Releases and news, at most once a month':
			'Releases en nieuws, hooguit eens per maand',
		'Your choices are saved.': 'Je keuzes zijn bewaard.',
		'Your choices could not be saved. Try again.':
			'Je keuzes konden niet worden bewaard. Probeer het opnieuw.',
		// board conduction/PtTeam: the own account card
		'E-mail address': 'E-mailadres',
		"Comes from your organisation's account.":
			'Komt uit het account van je organisatie.',
		Job: 'Functie',
		'Phone for outages': 'Telefoon voor storingen',
		'Kept by your contact at the operator. Ask them to change it.':
			'Bijgehouden door je contactpersoon bij de beheerder. Vraag hem of haar om een wijziging.',
		// site-nlds-widget-palette T9: a Mijn omgeving widget, signed out
		'Sign in to see this.': 'Log in om dit te zien.',
		'Sign in': 'Inloggen',
		'There is nothing to show here yet.': 'Er is hier nog niets te zien.',
		// client-environment-status task 2: a source that does not answer (REQ-CES-011)
		'Not available right now.': 'Niet beschikbaar op dit moment.',
		Document: 'Document',
		Folder: 'Map',
		Date: 'Datum',
		Amount: 'Bedrag',
		Size: 'Grootte',
		'Pay by': 'Betalen voor',
		Description: 'Omschrijving',
		Actions: 'Acties',
		Download: 'Download',
		Share: 'Delen',
		// client-documents-overview REQ-CDO-005: the search over the table
		'Search documents': 'Zoek in documenten',
		'No documents match your search.':
			'Geen documenten gevonden met deze zoekterm.',
		Status: 'Status',
		// client-environment-status task 4: the health block (REQ-CES-003)
		'Everything works.': 'Alles werkt.',
		'Not working: {services}.': 'Werkt niet: {services}.',
		'Needs attention: {services}.': 'Vraagt aandacht: {services}.',
		'Could not be checked: {services}.': 'Niet te controleren: {services}.',
		'Last check {time}': 'Laatste controle {time}',
		Workplace: 'Werkplek',
		'Sign-in': 'Inloggen',
		Mail: 'Mail',
		'Back-up': 'Back-up',
		'Test environment': 'Testomgeving',
		Certificate: 'Certificaat',
		Works: 'Werkt',
		'Needs attention': 'Vraagt aandacht',
		'Does not work': 'Werkt niet',
		Unknown: 'Onbekend',
		// client-environment-status task 2: the availability block (REQ-CES-004)
		'Availability per day': 'Beschikbaarheid per dag',
		'Availability, last 30 days': 'Beschikbaarheid, laatste 30 dagen',
		'Outage on {date}': 'Storing op {date}',
		'{minutes} min. down on {date}': '{minutes} min. storing op {date}',
		// client-environment-status task 2: the changes block (REQ-CES-009)
		Incident: 'Storing',
		Change: 'Wijziging',
		'{minutes} min.': '{minutes} min.',
		// client-environment-status task 2: the apps block (REQ-CES-005)
		'Cannot be read right now.': 'Kan nu niet worden gelezen.',
		'Planned {date}': 'Gepland {date}',
		Trial: 'Proef',
		'Update ready': 'Update klaar',
		App: 'App',
		Version: 'Versie',
		Available: 'Beschikbaar',
		State: 'Status',
		Use: 'Gebruik',
		'Up to date': 'Actueel',
		'Installed {version}': 'Geïnstalleerd {version}',
		'Available {version}': 'Beschikbaar {version}',
		// self-hosted client: the app store's release notes (REQ-CES-012)
		'Release notes': 'Release-notes',
		// client-environment-status task 2: the back-ups block (REQ-CES-008)
		'Daily back-up': 'Dagelijkse back-up',
		'Database back-up': 'Back-up van de database',
		'Copy elsewhere': 'Kopie op een andere plek',
		'Restore test': 'Terugzettest',
		'Last restore test': 'Laatste hersteltest',
		'Access details': 'Toegangsgegevens',
		'{count} is ready': '{count} staat klaar',
		'{count} are ready': '{count} staan klaar',
		'From {name}, to view once. Expires {date}.':
			'Van {name}, één keer te bekijken. Vervalt {date}.',
		'To view once. Expires {date}.': 'Eén keer te bekijken. Vervalt {date}.',
		'From {name}, to view once.': 'Van {name}, één keer te bekijken.',
		'To view once.': 'Eén keer te bekijken.',
		'Viewed, waiting for your confirmation.':
			'Bekeken, wacht op je bevestiging.',
		'Rotation requested, ready by {date}.':
			'Rotatie aangevraagd, uiterlijk {date} klaar.',
		'Rotation requested.': 'Rotatie aangevraagd.',
		'Address of the workplace': 'Adres van de werkplek',
		'Other addresses': 'Andere adressen',
		'Certificate valid until': 'Certificaat geldig tot',
		'Identity provider': 'Identiteitsprovider',
		'Group synchronisation': 'Groepen synchroniseren',
		'Second step for administrators': 'Tweede stap voor beheerders',
		Required: 'Verplicht',
		'Not required': 'Niet verplicht',
		Succeeded: 'Gelukt',
		Failed: 'Mislukt',
		Running: 'Bezig',
		// client-environment-status task 2: the storage and users block (REQ-CES-006)
		Storage: 'Opslag',
		Users: 'Gebruikers',
		'{used} in use': '{used} in gebruik',
		'{used} of {contracted}': '{used} van {contracted}',
		'Almost full': 'Bijna vol',
		// client-documents-overview REQ-CDO-014: the prepaid-hours block (board conduction/PtStripCards)
		Valid: 'Loopt',
		'Used up': 'Op',
		Ended: 'Verlopen',
		'Strip card': 'Strippenkaart',
		'Bought on {date}.': 'Gekocht op {date}.',
		'Valid until {date}.': 'Geldig tot {date}.',
		'{left} hours left of {bought}': '{left} uur over van {bought}',
		'{used} hours used': '{used} uur gebruikt',
		Extend: 'Uitbreiden',
		// client-organisation-users task 2: the team block (REQ-COU-002)
		Administrator: 'Beheerder',
		Member: 'Lid',
		'Last active {date}': 'Laatst actief {date}',
		'{used} of {limit} seats in use': '{used} van {limit} plekken in gebruik',
		'{used} seats in use': '{used} plekken in gebruik',
		'{used} seat in use': '{used} plek in gebruik',
		'Only an administrator sees the team.':
			'Alleen een beheerder ziet het team.',
		'Sign in through your organisation': 'Inloggen via je organisatie',
		'Your organisation signs in with portal accounts.':
			'Je organisatie logt in met portaalaccounts.',
		'Your organisation signs in through {provider} of {domain}.':
			'Je organisatie logt in via {provider} van {domain}.',
		'Your organisation signs in through {provider} of {domain} since {since}.':
			'Je organisatie logt in via {provider} van {domain} sinds {since}.',
		'Only an administrator sees how the organisation signs in.':
			'Alleen een beheerder ziet hoe de organisatie inlogt.',
		'Ask for a change': 'Vraag een wijziging aan',
		'Make administrator': 'Maak beheerder',
		'Make member': 'Maak lid',
		// board conduction/PtTeam: the team table's heads and what each role may
		Name: 'Naam',
		May: 'Mag',
		'Last active': 'Laatst actief',
		Action: 'Actie',
		'Everything, the team too': 'Alles, ook het team',
		'One person from your organisation. An administrator invites and assigns roles.':
			'Eén persoon uit je organisatie. Een beheerder nodigt uit en kent rollen toe.',
		'{count} people from your organisation. An administrator invites and assigns roles.':
			'{count} mensen uit je organisatie. Een beheerder nodigt uit en kent rollen toe.',
		'Only for administrators': 'Alleen voor beheerders',
		'Everything except the team': 'Alles behalve het team',
		Roles: 'Rollen',
		'Everyone has one role. Change it in the table above.':
			'Elke collega heeft één rol. Wijzig die in de tabel hierboven.',
		'Not signed in yet': 'Nog niet ingelogd',
		"That's you": 'Dat ben jij',
		'Withdraw access': 'Toegang intrekken',
		'The change could not be saved.': 'De wijziging kon niet worden opgeslagen.',
		// client-organisation-users task 3: invite a colleague (REQ-COU-003)
		'E-mail address of your colleague': 'E-mailadres van je collega',
		Role: 'Rol',
		Invite: 'Uitnodigen',
		'The invitation has been sent.': 'De uitnodiging is verstuurd.',
		'There is no free seat for another colleague.':
			'Er is geen vrije plek voor nog een collega.',
		'Only an administrator invites colleagues.':
			"Alleen een beheerder nodigt collega's uit.",
		'Enter a valid e-mail address.': 'Vul een geldig e-mailadres in.',
		'The invitation could not be mailed. Try again later.':
			'De uitnodiging kon niet worden gemaild. Probeer het later opnieuw.',
		'The invitation could not be sent.':
			'De uitnodiging kon niet worden verstuurd.',
		// capability-rows-said-and-planned T07: the messages on a case
		Messages: 'Berichten',
		'The messages could not be loaded.':
			'De berichten konden niet worden geladen.',
		'There are no messages about this case yet.':
			'Er zijn nog geen berichten over deze zaak.',
		'Ask a question about this case': 'Een vraag over deze zaak?',
		'You wrote': 'U schreef',
		'{name} wrote': '{name} schreef',
		'The organisation wrote': 'De organisatie schreef',
		You: 'U',
		'The organisation': 'De organisatie',
		Unread: 'Ongelezen',
		Attachments: 'Bijlagen',
		// calendar-timetable-display
		'Choose a day': 'Kies een dag',
		'Nothing on the timetable this day.':
			'Op deze dag staat niets op het rooster.',
		'Break, {minutes} minutes': 'Pauze, {minutes} minuten',
		Cancelled: 'Vervalt',
		'1 lesson': '1 lesuur',
		'{count} lessons': '{count} lesuren',
		'1 change': '1 wijziging',
		'{count} changes': '{count} wijzigingen',
		'done at {time}': 'uit om {time} uur',
		// site-school-blocks
		Open: 'Openen',
		'Nothing here yet.': 'Hier staat nog niets.',
		'Good morning': 'Goedemorgen',
		'Good afternoon': 'Goedemiddag',
		'Good evening': 'Goedenavond',
		'Good morning, {name}': 'Goedemorgen, {name}',
		'Good afternoon, {name}': 'Goedemiddag, {name}',
		'Good evening, {name}': 'Goedenavond, {name}',
		// mijnoverheid-greeting (board rijkshuisstijl/PtOverview): the previous sign-in over the greeting
		'Last signed in on {date} at {time}': 'Laatst ingelogd op {date} om {time}',
		'of {total} {unit}': 'van {total} {unit}',
		'below the pass mark': 'onvoldoende',
		Average: 'Gemiddeld',
		'Before {date}': 'Voor {date}',
		'{count} days left': 'Nog {count} dagen',
		'1 day left': 'Nog 1 dag',
		'Due today': 'Vandaag',
		// An unfinished form among the tasks (board frankendesk/PtOverview)
		'Finish your application {name}': 'Maak uw aanvraag {name} af',
		'Draft, saved on {date}': 'Concept, opgeslagen op {date}',
		'{done} of {total} parts filled in':
			'{done} van {total} onderdelen ingevuld',
		Draft: 'Concept',
		Continue: 'Verder',
		// a-row-may-carry-a-line-above-its-title: a row due today
		Today: 'Vandaag',
		Overdue: 'Verlopen',
		New: 'Nieuw',
		Loading: 'Bezig met laden',
		'You have nothing to do right now.': 'U hoeft nu niets te doen.',
		'You have no messages yet.': 'U heeft nog geen berichten.',
		'All messages': 'Alle berichten',
		'All seen': 'Alles gezien',
		'Nothing has changed on your records lately.':
			'Er is de laatste tijd niets veranderd aan uw zaken.',
		'Your messages could not be loaded.':
			'Uw berichten konden niet worden geladen.',
		'Today at {time}': 'Vandaag om {time} uur',
		'{date} at {time}': '{date} om {time} uur',
		'today {time}': 'vandaag {time} uur',
		'{date} {time}': '{date} {time} uur',
		'Try again': 'Opnieuw proberen',
		'Your tasks could not be loaded.': 'Uw taken konden niet worden geladen.',
		'Your conversations could not be loaded.':
			'Uw gesprekken konden niet worden geladen.',
		'Your appointments could not be loaded.':
			'Uw afspraken konden niet worden geladen.',
		'The service levels could not be loaded.':
			'De servicenormen konden niet worden geladen.',
		'{minutes} min': '{minutes} min',
		'{hours} h': '{hours} uur',
		'{hours} h {minutes} min': '{hours} uur {minutes} min',
		'Exactly on the target': 'Precies op de afspraak',
		'{duration} within the target': '{duration} binnen de afspraak',
		'{duration} over the target': '{duration} over de afspraak',
		'Within {duration}': 'Binnen {duration}',
		'This month on average {duration}': 'Deze maand gemiddeld {duration}',
		'Nothing measured this month': 'Deze maand nog niets gemeten',
		'Took place': 'Geweest',
		Planned: 'Gepland',
		'Your cases could not be loaded.': 'Uw zaken konden niet worden geladen.',
		'What you still have to do could not be loaded.':
			'Wat u nog moet doen kon niet worden geladen.',
		'Where your case stands could not be loaded.':
			'Waar uw zaak staat kon niet worden geladen.',
		'You have no running cases.': 'U heeft geen lopende zaken.',
		'You have no cases yet.': 'U heeft nog geen zaken.',
		'There are no steps to show yet.': 'Er zijn nog geen stappen om te tonen.',
		'{label} on {date}': '{label} op {date}',
		'All cases': 'Alle zaken',
		'Case {reference}': 'Zaak {reference}',
		'{title}, case {number}': '{title}, zaak {number}',
		'Case number': 'Zaaknummer',
		'Step {current} of {total}': 'Stap {current} van {total}',
		'step {current} of {total}': 'stap {current} van {total}',
		'Answer by {date}': 'Antwoord uiterlijk {date}',
		'ready by {date}': 'klaar uiterlijk {date}',
		'{result} on {date}': '{result} op {date}',
		'Closed on {date}': 'Afgerond op {date}',
		'no later than {date}': 'uiterlijk {date}',
		'No date': 'Geen datum',
		today: 'vandaag',
		yesterday: 'gisteren',
		'Add a document': 'Document toevoegen',
		'{name} has been added to your case.': '{name} is toegevoegd aan uw zaak.',
		'The document could not be added. Try again.':
			'Het document kon niet worden toegevoegd. Probeer het opnieuw.',
		Done: 'Gereed',
		'Current step': 'Huidige stap',
		'Next step: {step}': 'Volgende stap: {step}',
		'Still to come': 'Nog niet begonnen',
		Closed: 'Afgerond',
		'Welcome, {name}': 'Welkom, {name}',
		Welcome: 'Welkom',
		'What you still have to do': 'Wat u nog moet doen',
		'Running cases': 'Lopende zaken',
		'New messages': 'Nieuwe berichten',
		'Choose for whom': 'Kies voor wie',
		'From you': 'Van u',
		'From {organisation}': 'Van {organisation}',
		Documents: 'Documenten',
		'What happened': 'Wat er is gebeurd',
		'The documents could not be loaded.':
			'De documenten konden niet worden geladen.',
		'What happened could not be loaded.':
			'Wat er is gebeurd kon niet worden geladen.',
		'There are no documents on this case yet.':
			'Er staan nog geen stukken bij deze zaak.',
		'Nothing has happened yet.': 'Er is nog niets gebeurd.',
		'The document could not be opened. Try again.':
			'Het document kon niet worden geopend. Probeer het opnieuw.',
		'Conditions for {name}': 'Voorwaarden voor {name}',
		'Read the conditions and accept them before you download this document.':
			'Lees de voorwaarden en ga ermee akkoord voordat u dit document downloadt.',
		'Accept and download': 'Akkoord en downloaden',
		Cancel: 'Annuleren',
		'The conditions could not be accepted. Try again.':
			'De voorwaarden konden niet worden geaccepteerd. Probeer het opnieuw.',
		'On whose behalf you act': 'Namens wie u werkt',
		'You are now acting for {party}.': 'U regelt nu zaken voor {party}.',
		'You are now handling your own affairs.': 'U regelt nu uw eigen zaken.',
		'You now see the cases of everyone you act for.':
			'U ziet nu de zaken van iedereen voor wie u zaken regelt.',
		'Switch to': 'Wissel naar',
		'Yourself, {name}': 'Uzelf, {name}',
		Yourself: 'Uzelf',
		'Everyone you act for': 'Iedereen voor wie u zaken regelt',
		'Arrange access to cases': 'Toegang tot zaken regelen',
		'{value} of {total} {label}': '{value} van {total} {label}',
	},
	en: {
		// overview-strip-card: nlOwnBalance (board conduction/PtHome Strippenkaart)
		'{amount} used': '{amount} used',
		'{used} of {total} used': '{used} of {total} used',
		'What you do not use lapses on {date}':
			'What you do not use lapses on {date}',
		'valid until {date}': 'valid until {date}',
		'Last booked: {hours} on {date}, {note}.':
			'Last booked: {hours} on {date}, {note}.',
		'Last booked: {hours} on {date}.': 'Last booked: {hours} on {date}.',
		// board conduction/PtAccount Beveiliging: nlOwnSecurity
		'You sign in with your Nextcloud account.':
			'You sign in with your Nextcloud account.',
		'You sign in with DigiD.': 'You sign in with DigiD.',
		'You sign in with eHerkenning.': 'You sign in with eHerkenning.',
		'You sign in with a link sent to your e-mail address.':
			'You sign in with a link sent to your e-mail address.',
		"You sign in through your organisation's account.":
			"You sign in through your organisation's account.",
		'Second step': 'Second step',
		On: 'On',
		Off: 'Off',
		Manage: 'Manage',
		'This session': 'This session',
		'Signed in on {date}': 'Signed in on {date}',
		// account-signed-in-devices: nlOwnSecurity devices list (board conduction/PtAccount)
		'Where you are signed in': 'Where you are signed in',
		// portal-display-scheme: the Weergave choice (boards conduction/PtAccount, PtAccountDark)
		Display: 'Display',
		'Light, dark or follow your device.': 'Light, dark or follow your device.',
		'Follow my device': 'Follow my device',
		Light: 'Light',
		Dark: 'Dark',
		'This device': 'This device',
		'Sign that device out': 'Sign out',
		Phone: 'Phone',
		Tablet: 'Tablet',
		Computer: 'Computer',
		'Unknown device': 'Unknown device',
		'Last active {when}': 'Last active {when}',
		'Last active {when} · signed in on {date}':
			'Last active {when} · signed in on {date}',
		'Last active {when} · signed in with the link of {date}':
			'Last active {when} · signed in with the link of {date}',
		'Your devices could not be loaded.': 'Your devices could not be loaded.',
		// environment-maintenance-window: nlOwnMaintenance card label (board conduction/PtEnvironment)
		'Maintenance window': 'Maintenance window',
		'Update planned': 'Update planned',
		// maintenance-card-window-range: nlOwnMaintenance card title as the window's span (board conduction/PtEnvironment)
		'{day}, {from} to {to}': '{day}, {from} to {to}',
		// aside-note-planned-maintenance: nlOwnMaintenance (board commonground/PtTickets)
		'Planned: {what}.': 'Planned: {what}.',
		'No maintenance planned.': 'No maintenance planned.',
		'{day} {time}': '{day} {time}',
		'{hours}:{minutes}': '{hours}:{minutes}',
		'update to {version}': 'update to {version}',
		'{count} minutes': '{count} minutes',
		'1 minute': '1 minute',
		'without downtime': 'without downtime',
		// maintenance-card: nlOwnMaintenance display card (board commonground/PtStart)
		'{day}, {time}': '{day}, {time}',
		'Nextcloud {version}': 'Nextcloud {version}',
		'Your environment is unreachable for {count} minutes.':
			'Your environment is unreachable for {count} minutes.',
		'Your environment is unreachable for 1 minute.':
			'Your environment is unreachable for 1 minute.',
		'Your environment stays reachable.': 'Your environment stays reachable.',
		'Your test environment already had this update: check that your connections still work.':
			'Your test environment already had this update: check that your connections still work.',
		// board conduction/PtTeam: the notice switches
		'A new message': 'A new message',
		'By e-mail, as soon as it arrives': 'By e-mail, as soon as it arrives',
		'A change on your request': 'A change on your request',
		'By e-mail, when its status changes': 'By e-mail, when its status changes',
		News: 'News',
		'Releases and news, at most once a month':
			'Releases and news, at most once a month',
		'Your choices are saved.': 'Your choices are saved.',
		'Your choices could not be saved. Try again.':
			'Your choices could not be saved. Try again.',
		// board conduction/PtTeam: the own account card
		'E-mail address': 'E-mail address',
		"Comes from your organisation's account.":
			"Comes from your organisation's account.",
		Job: 'Job',
		'Phone for outages': 'Phone for outages',
		'Kept by your contact at the operator. Ask them to change it.':
			'Kept by your contact at the operator. Ask them to change it.',
		'Sign in to see this.': 'Sign in to see this.',
		'Sign in': 'Sign in',
		'There is nothing to show here yet.': 'There is nothing to show here yet.',
		// client-environment-status task 2: a source that does not answer (REQ-CES-011)
		'Not available right now.': 'Not available right now.',
		Document: 'Document',
		Folder: 'Folder',
		Date: 'Date',
		Amount: 'Amount',
		Size: 'Size',
		'Pay by': 'Pay by',
		Description: 'Description',
		Actions: 'Actions',
		Download: 'Download',
		Share: 'Share',
		// client-documents-overview REQ-CDO-005: the search over the table
		'Search documents': 'Search documents',
		'No documents match your search.': 'No documents match your search.',
		Status: 'Status',
		// client-environment-status task 4: the health block (REQ-CES-003)
		'Everything works.': 'Everything works.',
		'Not working: {services}.': 'Not working: {services}.',
		'Needs attention: {services}.': 'Needs attention: {services}.',
		'Could not be checked: {services}.': 'Could not be checked: {services}.',
		'Last check {time}': 'Last check {time}',
		Workplace: 'Workplace',
		'Sign-in': 'Sign-in',
		Mail: 'Mail',
		'Back-up': 'Back-up',
		'Test environment': 'Test environment',
		Certificate: 'Certificate',
		Works: 'Works',
		'Needs attention': 'Needs attention',
		'Does not work': 'Does not work',
		Unknown: 'Unknown',
		// client-environment-status task 2: the availability block (REQ-CES-004)
		'Availability per day': 'Availability per day',
		'Availability, last 30 days': 'Availability, last 30 days',
		'Outage on {date}': 'Outage on {date}',
		'{minutes} min. down on {date}': '{minutes} min. down on {date}',
		// client-environment-status task 2: the changes block (REQ-CES-009)
		Incident: 'Incident',
		Change: 'Change',
		'{minutes} min.': '{minutes} min.',
		// client-environment-status task 2: the apps block (REQ-CES-005)
		'Cannot be read right now.': 'Cannot be read right now.',
		'Planned {date}': 'Planned {date}',
		Trial: 'Trial',
		'Update ready': 'Update ready',
		App: 'App',
		Version: 'Version',
		Available: 'Available',
		State: 'State',
		Use: 'Use',
		'Up to date': 'Up to date',
		'Installed {version}': 'Installed {version}',
		'Available {version}': 'Available {version}',
		// self-hosted client: the app store's release notes (REQ-CES-012)
		'Release notes': 'Release notes',
		// client-environment-status task 2: the back-ups block (REQ-CES-008)
		'Daily back-up': 'Daily back-up',
		'Database back-up': 'Database back-up',
		'Copy elsewhere': 'Copy elsewhere',
		'Restore test': 'Restore test',
		'Last restore test': 'Last restore test',
		'Access details': 'Access details',
		'{count} is ready': '{count} is ready',
		'{count} are ready': '{count} are ready',
		'From {name}, to view once. Expires {date}.':
			'From {name}, to view once. Expires {date}.',
		'To view once. Expires {date}.': 'To view once. Expires {date}.',
		'From {name}, to view once.': 'From {name}, to view once.',
		'To view once.': 'To view once.',
		'Viewed, waiting for your confirmation.':
			'Viewed, waiting for your confirmation.',
		'Rotation requested, ready by {date}.':
			'Rotation requested, ready by {date}.',
		'Rotation requested.': 'Rotation requested.',
		'Address of the workplace': 'Address of the workplace',
		'Other addresses': 'Other addresses',
		'Certificate valid until': 'Certificate valid until',
		'Identity provider': 'Identity provider',
		'Group synchronisation': 'Group synchronisation',
		'Second step for administrators': 'Second step for administrators',
		Required: 'Required',
		'Not required': 'Not required',
		Succeeded: 'Succeeded',
		Failed: 'Failed',
		Running: 'Running',
		// client-environment-status task 2: the storage and users block (REQ-CES-006)
		Storage: 'Storage',
		Users: 'Users',
		'{used} in use': '{used} in use',
		'{used} of {contracted}': '{used} of {contracted}',
		'Almost full': 'Almost full',
		// client-documents-overview REQ-CDO-014: the prepaid-hours block (board conduction/PtStripCards)
		Valid: 'Valid',
		'Used up': 'Used up',
		Ended: 'Ended',
		'Strip card': 'Strip card',
		'Bought on {date}.': 'Bought on {date}.',
		'Valid until {date}.': 'Valid until {date}.',
		'{left} hours left of {bought}': '{left} hours left of {bought}',
		'{used} hours used': '{used} hours used',
		Extend: 'Extend',
		// client-organisation-users task 2: the team block (REQ-COU-002)
		Administrator: 'Administrator',
		Member: 'Member',
		'Last active {date}': 'Last active {date}',
		'{used} of {limit} seats in use': '{used} of {limit} seats in use',
		'{used} seats in use': '{used} seats in use',
		'{used} seat in use': '{used} seat in use',
		'Only an administrator sees the team.':
			'Only an administrator sees the team.',
		'Sign in through your organisation': 'Sign in through your organisation',
		'Your organisation signs in with portal accounts.':
			'Your organisation signs in with portal accounts.',
		'Your organisation signs in through {provider} of {domain}.':
			'Your organisation signs in through {provider} of {domain}.',
		'Your organisation signs in through {provider} of {domain} since {since}.':
			'Your organisation signs in through {provider} of {domain} since {since}.',
		'Only an administrator sees how the organisation signs in.':
			'Only an administrator sees how the organisation signs in.',
		'Ask for a change': 'Ask for a change',
		'Make administrator': 'Make administrator',
		'Make member': 'Make member',
		// board conduction/PtTeam: the team table's heads and what each role may
		Name: 'Name',
		May: 'May',
		'Last active': 'Last active',
		Action: 'Action',
		'Everything, the team too': 'Everything, the team too',
		'One person from your organisation. An administrator invites and assigns roles.':
			'One person from your organisation. An administrator invites and assigns roles.',
		'{count} people from your organisation. An administrator invites and assigns roles.':
			'{count} people from your organisation. An administrator invites and assigns roles.',
		'Only for administrators': 'Only for administrators',
		'Everything except the team': 'Everything except the team',
		Roles: 'Roles',
		'Everyone has one role. Change it in the table above.':
			'Everyone has one role. Change it in the table above.',
		'Not signed in yet': 'Not signed in yet',
		"That's you": "That's you",
		'Withdraw access': 'Withdraw access',
		'The change could not be saved.': 'The change could not be saved.',
		// client-organisation-users task 3: invite a colleague (REQ-COU-003)
		'E-mail address of your colleague': 'E-mail address of your colleague',
		Role: 'Role',
		Invite: 'Invite',
		'The invitation has been sent.': 'The invitation has been sent.',
		'There is no free seat for another colleague.':
			'There is no free seat for another colleague.',
		'Only an administrator invites colleagues.':
			'Only an administrator invites colleagues.',
		'Enter a valid e-mail address.': 'Enter a valid e-mail address.',
		'The invitation could not be mailed. Try again later.':
			'The invitation could not be mailed. Try again later.',
		'The invitation could not be sent.': 'The invitation could not be sent.',
		// capability-rows-said-and-planned T07: the messages on a case
		Messages: 'Messages',
		'The messages could not be loaded.': 'The messages could not be loaded.',
		'There are no messages about this case yet.':
			'There are no messages about this case yet.',
		'Ask a question about this case': 'A question about this case?',
		'You wrote': 'You wrote',
		'{name} wrote': '{name} wrote',
		'The organisation wrote': 'The organisation wrote',
		You: 'You',
		'The organisation': 'The organisation',
		Unread: 'Unread',
		Attachments: 'Attachments',
		// calendar-timetable-display
		'Choose a day': 'Choose a day',
		'Nothing on the timetable this day.': 'Nothing on the timetable this day.',
		'Break, {minutes} minutes': 'Break, {minutes} minutes',
		Cancelled: 'Cancelled',
		'1 lesson': '1 lesson',
		'{count} lessons': '{count} lessons',
		'1 change': '1 change',
		'{count} changes': '{count} changes',
		'done at {time}': 'done at {time}',
		// site-school-blocks
		Open: 'Open',
		'Nothing here yet.': 'Nothing here yet.',
		'Good morning': 'Good morning',
		'Good afternoon': 'Good afternoon',
		'Good evening': 'Good evening',
		'Good morning, {name}': 'Good morning, {name}',
		'Good afternoon, {name}': 'Good afternoon, {name}',
		'Good evening, {name}': 'Good evening, {name}',
		'Last signed in on {date} at {time}': 'Last signed in on {date} at {time}',
		'of {total} {unit}': 'of {total} {unit}',
		'below the pass mark': 'below the pass mark',
		Average: 'Average',
		'Before {date}': 'Before {date}',
		'{count} days left': '{count} days left',
		'1 day left': '1 day left',
		'Due today': 'Due today',
		'Finish your application {name}': 'Finish your application {name}',
		'Draft, saved on {date}': 'Draft, saved on {date}',
		'{done} of {total} parts filled in': '{done} of {total} parts filled in',
		Draft: 'Draft',
		Continue: 'Continue',
		Today: 'Today',
		Overdue: 'Overdue',
		New: 'New',
		Loading: 'Loading',
		'You have nothing to do right now.': 'You have nothing to do right now.',
		'You have no messages yet.': 'You have no messages yet.',
		'All messages': 'All messages',
		'All seen': 'All seen',
		'Nothing has changed on your records lately.':
			'Nothing has changed on your records lately.',
		'Your messages could not be loaded.': 'Your messages could not be loaded.',
		'Today at {time}': 'Today at {time}',
		'{date} at {time}': '{date} at {time}',
		'today {time}': 'today {time}',
		'{date} {time}': '{date} {time}',
		'Try again': 'Try again',
		'Your tasks could not be loaded.': 'Your tasks could not be loaded.',
		'Your conversations could not be loaded.':
			'Your conversations could not be loaded.',
		'Your appointments could not be loaded.':
			'Your appointments could not be loaded.',
		'The service levels could not be loaded.':
			'The service levels could not be loaded.',
		'{minutes} min': '{minutes} min',
		'{hours} h': '{hours} h',
		'{hours} h {minutes} min': '{hours} h {minutes} min',
		'Exactly on the target': 'Exactly on the target',
		'{duration} within the target': '{duration} within the target',
		'{duration} over the target': '{duration} over the target',
		'Within {duration}': 'Within {duration}',
		'This month on average {duration}': 'This month on average {duration}',
		'Nothing measured this month': 'Nothing measured this month',
		'Took place': 'Took place',
		Planned: 'Planned',
		'Your cases could not be loaded.': 'Your cases could not be loaded.',
		'What you still have to do could not be loaded.':
			'What you still have to do could not be loaded.',
		'Where your case stands could not be loaded.':
			'Where your case stands could not be loaded.',
		'You have no running cases.': 'You have no running cases.',
		'You have no cases yet.': 'You have no cases yet.',
		'There are no steps to show yet.': 'There are no steps to show yet.',
		'{label} on {date}': '{label} on {date}',
		'All cases': 'All cases',
		'Case {reference}': 'Case {reference}',
		'{title}, case {number}': '{title}, case {number}',
		'Case number': 'Case number',
		'Step {current} of {total}': 'Step {current} of {total}',
		'step {current} of {total}': 'step {current} of {total}',
		'Answer by {date}': 'Answer by {date}',
		'ready by {date}': 'ready by {date}',
		'{result} on {date}': '{result} on {date}',
		'Closed on {date}': 'Closed on {date}',
		'no later than {date}': 'no later than {date}',
		'No date': 'No date',
		today: 'today',
		yesterday: 'yesterday',
		'Add a document': 'Add a document',
		'{name} has been added to your case.': '{name} has been added to your case.',
		'The document could not be added. Try again.':
			'The document could not be added. Try again.',
		Done: 'Done',
		'Current step': 'Current step',
		'Next step: {step}': 'Next step: {step}',
		'Still to come': 'Still to come',
		Closed: 'Closed',
		'Welcome, {name}': 'Welcome, {name}',
		Welcome: 'Welcome',
		'What you still have to do': 'What you still have to do',
		'Running cases': 'Running cases',
		'New messages': 'New messages',
		'Choose for whom': 'Choose for whom',
		'From you': 'From you',
		'From {organisation}': 'From {organisation}',
		Documents: 'Documents',
		'What happened': 'What happened',
		'The documents could not be loaded.': 'The documents could not be loaded.',
		'What happened could not be loaded.': 'What happened could not be loaded.',
		'There are no documents on this case yet.':
			'There are no documents on this case yet.',
		'Nothing has happened yet.': 'Nothing has happened yet.',
		'The document could not be opened. Try again.':
			'The document could not be opened. Try again.',
		'Conditions for {name}': 'Conditions for {name}',
		'Read the conditions and accept them before you download this document.':
			'Read the conditions and accept them before you download this document.',
		'Accept and download': 'Accept and download',
		Cancel: 'Cancel',
		'The conditions could not be accepted. Try again.':
			'The conditions could not be accepted. Try again.',
		'On whose behalf you act': 'On whose behalf you act',
		'You are now acting for {party}.': 'You are now acting for {party}.',
		'You are now handling your own affairs.':
			'You are now handling your own affairs.',
		'You now see the cases of everyone you act for.':
			'You now see the cases of everyone you act for.',
		'Switch to': 'Switch to',
		'Yourself, {name}': 'Yourself, {name}',
		Yourself: 'Yourself',
		'Everyone you act for': 'Everyone you act for',
		'Arrange access to cases': 'Arrange access to cases',
		'{value} of {total} {label}': '{value} of {total} {label}',
	},
	// site-french-and-german: Mijn Lindenmark reads fr and de
	fr: {
		// overview-strip-card: nlOwnBalance (board conduction/PtHome Strippenkaart)
		'{amount} used': '{amount} utilisées',
		'{used} of {total} used': '{used} sur {total} utilisées',
		'What you do not use lapses on {date}':
			"Ce que vous n'utilisez pas expire le {date}",
		'valid until {date}': "valable jusqu'au {date}",
		'Last booked: {hours} on {date}, {note}.':
			'Dernière réservation : {hours} le {date}, {note}.',
		'Last booked: {hours} on {date}.':
			'Dernière réservation : {hours} le {date}.',
		// board conduction/PtAccount Beveiliging: nlOwnSecurity
		'You sign in with your Nextcloud account.':
			'Vous vous connectez avec votre compte Nextcloud.',
		'You sign in with DigiD.': 'Vous vous connectez avec DigiD.',
		'You sign in with eHerkenning.': 'Vous vous connectez avec eHerkenning.',
		'You sign in with a link sent to your e-mail address.':
			'Vous vous connectez avec un lien envoyé à votre adresse e-mail.',
		"You sign in through your organisation's account.":
			'Vous vous connectez via le compte de votre organisation.',
		'Second step': 'Deuxième étape',
		On: 'Activée',
		Off: 'Désactivée',
		Manage: 'Gérer',
		'This session': 'Cette session',
		'Signed in on {date}': 'Connecté le {date}',
		// account-signed-in-devices: nlOwnSecurity devices list (board conduction/PtAccount)
		'Where you are signed in': 'Où vous êtes connecté',
		// portal-display-scheme: the Weergave choice (boards conduction/PtAccount, PtAccountDark)
		Display: 'Affichage',
		'Light, dark or follow your device.':
			'Clair, sombre ou selon votre appareil.',
		'Follow my device': 'Suivre mon appareil',
		Light: 'Clair',
		Dark: 'Sombre',
		'This device': 'Cet appareil',
		'Sign that device out': 'Déconnecter',
		Phone: 'Téléphone',
		Tablet: 'Tablette',
		Computer: 'Ordinateur',
		'Unknown device': 'Appareil inconnu',
		'Last active {when}': 'Dernière activité {when}',
		'Last active {when} · signed in on {date}':
			'Dernière activité {when} · connecté le {date}',
		'Last active {when} · signed in with the link of {date}':
			'Dernière activité {when} · connecté avec le lien du {date}',
		'Your devices could not be loaded.':
			"Vos appareils n'ont pas pu être chargés.",
		// environment-maintenance-window: nlOwnMaintenance card label (board conduction/PtEnvironment)
		'Maintenance window': 'Fenêtre de maintenance',
		'Update planned': 'Mise à jour planifiée',
		// maintenance-card-window-range: nlOwnMaintenance card title as the window's span (board conduction/PtEnvironment)
		'{day}, {from} to {to}': '{day}, de {from} à {to}',
		// aside-note-planned-maintenance: nlOwnMaintenance (board commonground/PtTickets)
		'Planned: {what}.': 'Prévu : {what}.',
		'No maintenance planned.': 'Aucune maintenance prévue.',
		'{day} {time}': '{day} à {time}',
		'{hours}:{minutes}': '{hours} h {minutes}',
		'update to {version}': 'mise à jour vers {version}',
		'{count} minutes': '{count} minutes',
		'1 minute': '1 minute',
		'without downtime': 'sans interruption',
		// maintenance-card: nlOwnMaintenance display card (board commonground/PtStart)
		'{day}, {time}': '{day}, à {time}',
		'Nextcloud {version}': 'Nextcloud {version}',
		'Your environment is unreachable for {count} minutes.':
			'Votre environnement est inaccessible pendant {count} minutes.',
		'Your environment is unreachable for 1 minute.':
			'Votre environnement est inaccessible pendant 1 minute.',
		'Your environment stays reachable.': 'Votre environnement reste accessible.',
		'Your test environment already had this update: check that your connections still work.':
			'Votre environnement de test a déjà reçu cette mise à jour : vérifiez que vos connexions fonctionnent toujours.',
		// board conduction/PtTeam: the notice switches
		'A new message': 'Un nouveau message',
		'By e-mail, as soon as it arrives': 'Par e-mail, dès son arrivée',
		'A change on your request': 'Un changement de votre demande',
		'By e-mail, when its status changes': 'Par e-mail, quand son statut change',
		News: 'Actualités',
		'Releases and news, at most once a month':
			'Versions et actualités, au plus une fois par mois',
		'Your choices are saved.': 'Vos choix sont enregistrés.',
		'Your choices could not be saved. Try again.':
			"Vos choix n'ont pas pu être enregistrés. Réessayez.",
		// board conduction/PtTeam: the own account card
		'E-mail address': 'Adresse e-mail',
		"Comes from your organisation's account.":
			'Vient du compte de votre organisation.',
		Job: 'Fonction',
		'Phone for outages': 'Téléphone pour les pannes',
		'Kept by your contact at the operator. Ask them to change it.':
			"Tenu à jour par votre contact chez l'opérateur. Demandez-lui de le modifier.",
		'Sign in to see this.': 'Connectez-vous pour voir ceci.',
		'Sign in': 'Se connecter',
		'There is nothing to show here yet.': "Il n'y a encore rien à afficher ici.",
		// client-environment-status task 2: a source that does not answer (REQ-CES-011)
		'Not available right now.': 'Pas disponible pour le moment.',
		Document: 'Document',
		Folder: 'Dossier',
		Date: 'Date',
		Amount: 'Montant',
		Size: 'Taille',
		'Pay by': 'À payer avant le',
		Description: 'Description',
		Actions: 'Actions',
		Download: 'Télécharger',
		Share: 'Partager',
		// client-documents-overview REQ-CDO-005: the search over the table
		'Search documents': 'Rechercher dans les documents',
		'No documents match your search.':
			'Aucun document ne correspond à votre recherche.',
		Status: 'Statut',
		// client-environment-status task 4: the health block (REQ-CES-003)
		'Everything works.': 'Tout fonctionne.',
		'Not working: {services}.': 'Ne fonctionne pas : {services}.',
		'Needs attention: {services}.': "Demande de l'attention : {services}.",
		'Could not be checked: {services}.': 'Impossible à vérifier : {services}.',
		'Last check {time}': 'Dernière vérification {time}',
		Workplace: 'Poste de travail',
		'Sign-in': 'Connexion',
		Mail: 'Messagerie',
		'Back-up': 'Sauvegarde',
		'Test environment': 'Environnement de test',
		Certificate: 'Certificat',
		Works: 'Fonctionne',
		'Needs attention': "Demande de l'attention",
		'Does not work': 'Ne fonctionne pas',
		Unknown: 'Inconnu',
		// client-environment-status task 2: the availability block (REQ-CES-004)
		'Availability per day': 'Disponibilité par jour',
		'Availability, last 30 days': 'Disponibilité, 30 derniers jours',
		'Outage on {date}': 'Panne le {date}',
		'{minutes} min. down on {date}': '{minutes} min. de panne le {date}',
		// client-environment-status task 2: the changes block (REQ-CES-009)
		Incident: 'Incident',
		Change: 'Modification',
		'{minutes} min.': '{minutes} min.',
		// client-environment-status task 2: the apps block (REQ-CES-005)
		'Cannot be read right now.': 'Ne peut pas être lu pour le moment.',
		'Planned {date}': 'Prévu le {date}',
		Trial: 'Essai',
		'Update ready': 'Mise à jour prête',
		App: 'Application',
		Version: 'Version',
		Available: 'Disponible',
		State: 'État',
		Use: 'Utilisation',
		'Up to date': 'À jour',
		'Installed {version}': 'Installée {version}',
		'Available {version}': 'Disponible {version}',
		// self-hosted client: the app store's release notes (REQ-CES-012)
		'Release notes': 'Notes de version',
		// client-environment-status task 2: the back-ups block (REQ-CES-008)
		'Daily back-up': 'Sauvegarde quotidienne',
		'Database back-up': 'Sauvegarde de la base de données',
		'Copy elsewhere': 'Copie ailleurs',
		'Restore test': 'Test de restauration',
		'Last restore test': 'Dernier test de restauration',
		'Access details': "Données d'accès",
		'{count} is ready': '{count} est prêt',
		'{count} are ready': '{count} sont prêts',
		'From {name}, to view once. Expires {date}.':
			'De {name}, à consulter une fois. Expire le {date}.',
		'To view once. Expires {date}.': 'À consulter une fois. Expire le {date}.',
		'From {name}, to view once.': 'De {name}, à consulter une fois.',
		'To view once.': 'À consulter une fois.',
		'Viewed, waiting for your confirmation.':
			'Consulté, en attente de votre confirmation.',
		'Rotation requested, ready by {date}.':
			'Rotation demandée, prête au plus tard le {date}.',
		'Rotation requested.': 'Rotation demandée.',
		'Address of the workplace': 'Adresse du poste de travail',
		'Other addresses': 'Autres adresses',
		'Certificate valid until': "Certificat valable jusqu'au",
		'Identity provider': "Fournisseur d'identité",
		'Group synchronisation': 'Synchronisation des groupes',
		'Second step for administrators': 'Seconde étape pour les administrateurs',
		Required: 'Obligatoire',
		'Not required': 'Non obligatoire',
		Succeeded: 'Réussie',
		Failed: 'Échouée',
		Running: 'En cours',
		// client-environment-status task 2: the storage and users block (REQ-CES-006)
		Storage: 'Stockage',
		Users: 'Utilisateurs',
		'{used} in use': '{used} utilisés',
		'{used} of {contracted}': '{used} sur {contracted}',
		'Almost full': 'Presque plein',
		// client-documents-overview REQ-CDO-014: the prepaid-hours block (board conduction/PtStripCards)
		Valid: 'En cours',
		'Used up': 'Épuisée',
		Ended: 'Expirée',
		'Strip card': "Carte d'heures",
		'Bought on {date}.': 'Achetée le {date}.',
		'Valid until {date}.': "Valable jusqu'au {date}.",
		'{left} hours left of {bought}': '{left} heures restantes sur {bought}',
		'{used} hours used': '{used} heures utilisées',
		Extend: 'Étendre',
		// client-organisation-users task 2: the team block (REQ-COU-002)
		Administrator: 'Administrateur',
		Member: 'Membre',
		'Last active {date}': 'Dernière activité {date}',
		'{used} of {limit} seats in use': '{used} places utilisées sur {limit}',
		'{used} seats in use': '{used} places utilisées',
		'{used} seat in use': '{used} place utilisée',
		'Only an administrator sees the team.':
			"Seul un administrateur voit l'équipe.",
		'Sign in through your organisation': 'Se connecter via votre organisation',
		'Your organisation signs in with portal accounts.':
			'Votre organisation se connecte avec des comptes du portail.',
		'Your organisation signs in through {provider} of {domain}.':
			'Votre organisation se connecte via {provider} de {domain}.',
		'Your organisation signs in through {provider} of {domain} since {since}.':
			'Votre organisation se connecte via {provider} de {domain} depuis le {since}.',
		'Only an administrator sees how the organisation signs in.':
			"Seul un administrateur voit comment l'organisation se connecte.",
		'Ask for a change': 'Demander une modification',
		'Make administrator': 'Nommer administrateur',
		'Make member': 'Nommer membre',
		// board conduction/PtTeam: the team table's heads and what each role may
		Name: 'Nom',
		May: 'Peut',
		'Last active': 'Dernière activité',
		Action: 'Action',
		'Everything, the team too': "Tout, l'équipe aussi",
		'One person from your organisation. An administrator invites and assigns roles.':
			'Une personne de votre organisation. Un administrateur invite et attribue les rôles.',
		'{count} people from your organisation. An administrator invites and assigns roles.':
			'{count} personnes de votre organisation. Un administrateur invite et attribue les rôles.',
		'Only for administrators': 'Réservé aux administrateurs',
		'Everything except the team': "Tout sauf l'équipe",
		Roles: 'Rôles',
		'Everyone has one role. Change it in the table above.':
			'Chaque collègue a un seul rôle. Modifiez-le dans le tableau ci-dessus.',
		'Not signed in yet': 'Pas encore connecté',
		"That's you": "C'est vous",
		'Withdraw access': "Retirer l'accès",
		'The change could not be saved.':
			"La modification n'a pas pu être enregistrée.",
		// client-organisation-users task 3: invite a colleague (REQ-COU-003)
		'E-mail address of your colleague': 'Adresse e-mail de votre collègue',
		Role: 'Rôle',
		Invite: 'Inviter',
		'The invitation has been sent.': "L'invitation a été envoyée.",
		'There is no free seat for another colleague.':
			"Il n'y a pas de place libre pour un autre collègue.",
		'Only an administrator invites colleagues.':
			'Seul un administrateur invite des collègues.',
		'Enter a valid e-mail address.': 'Saisissez une adresse e-mail valide.',
		'The invitation could not be mailed. Try again later.':
			"L'invitation n'a pas pu être envoyée par e-mail. Réessayez plus tard.",
		'The invitation could not be sent.': "L'invitation n'a pas pu être envoyée.",
		Messages: 'Messages',
		'The messages could not be loaded.':
			"Les messages n'ont pas pu être chargés.",
		'There are no messages about this case yet.':
			"Il n'y a pas encore de messages sur ce dossier.",
		'Ask a question about this case': 'Une question sur ce dossier ?',
		'You wrote': 'Vous avez écrit',
		'{name} wrote': '{name} a écrit',
		'The organisation wrote': "L'organisation a écrit",
		You: 'Vous',
		'The organisation': "L'organisation",
		Unread: 'Non lu',
		Attachments: 'Pièces jointes',
		'Choose a day': 'Choisissez un jour',
		'Nothing on the timetable this day.': "Rien à l'emploi du temps ce jour-là.",
		'Break, {minutes} minutes': 'Pause, {minutes} minutes',
		Cancelled: 'Annulé',
		'1 lesson': '1 cours',
		'{count} lessons': '{count} cours',
		'1 change': '1 modification',
		'{count} changes': '{count} modifications',
		'done at {time}': 'fini à {time}',
		Open: 'Ouvrir',
		'Nothing here yet.': "Rien ici pour l'instant.",
		'Good morning': 'Bonjour',
		'Good afternoon': 'Bonjour',
		'Good evening': 'Bonsoir',
		'Good morning, {name}': 'Bonjour, {name}',
		'Good afternoon, {name}': 'Bonjour, {name}',
		'Good evening, {name}': 'Bonsoir, {name}',
		'Last signed in on {date} at {time}':
			'Dernière connexion le {date} à {time}',
		'of {total} {unit}': 'sur {total} {unit}',
		'below the pass mark': 'sous la note de passage',
		Average: 'Moyenne',
		'Before {date}': 'Avant le {date}',
		'{count} days left': 'Encore {count} jours',
		'1 day left': 'Encore 1 jour',
		'Due today': "À rendre aujourd'hui",
		'Finish your application {name}': 'Terminez votre demande {name}',
		'Draft, saved on {date}': 'Brouillon, enregistré le {date}',
		'{done} of {total} parts filled in': '{done} parties sur {total} remplies',
		Draft: 'Brouillon',
		Continue: 'Continuer',
		Today: "Aujourd'hui",
		Overdue: 'En retard',
		New: 'Nouveau',
		Loading: 'Chargement',
		'You have nothing to do right now.':
			"Vous n'avez rien à faire pour le moment.",
		'You have no messages yet.': "Vous n'avez pas encore de messages.",
		'All messages': 'Tous les messages',
		'All seen': 'Tout est lu',
		'Nothing has changed on your records lately.':
			"Rien n'a changé récemment dans vos dossiers.",
		'Your messages could not be loaded.':
			"Vos messages n'ont pas pu être chargés.",
		'Today at {time}': "Aujourd'hui à {time}",
		'{date} at {time}': '{date} à {time}',
		'today {time}': "aujourd'hui {time}",
		'{date} {time}': '{date} {time}',
		'Try again': 'Réessayer',
		'Your tasks could not be loaded.': "Vos tâches n'ont pas pu être chargées.",
		'Your conversations could not be loaded.':
			"Vos conversations n'ont pas pu être chargées.",
		'Your appointments could not be loaded.':
			"Vos rendez-vous n'ont pas pu être chargés.",
		'The service levels could not be loaded.':
			"Les niveaux de service n'ont pas pu être chargés.",
		'{minutes} min': '{minutes} min',
		'{hours} h': '{hours} h',
		'{hours} h {minutes} min': '{hours} h {minutes} min',
		'Exactly on the target': "Exactement dans l'engagement",
		'{duration} within the target': "{duration} sous l'engagement",
		'{duration} over the target': "{duration} au-delà de l'engagement",
		'Within {duration}': 'En {duration} maximum',
		'This month on average {duration}': 'Ce mois-ci en moyenne {duration}',
		'Nothing measured this month': 'Rien de mesuré ce mois-ci',
		'Took place': 'A eu lieu',
		Planned: 'Prévu',
		'Your cases could not be loaded.': "Vos dossiers n'ont pas pu être chargés.",
		'What you still have to do could not be loaded.':
			"Ce qu'il vous reste à faire n'a pas pu être chargé.",
		'Where your case stands could not be loaded.':
			"L'état de votre dossier n'a pas pu être chargé.",
		'You have no running cases.': "Vous n'avez aucun dossier en cours.",
		'You have no cases yet.': "Vous n'avez pas encore de dossiers.",
		'There are no steps to show yet.':
			"Il n'y a pas encore d'étapes à afficher.",
		'{label} on {date}': '{label} le {date}',
		'All cases': 'Tous les dossiers',
		'Case {reference}': 'Dossier {reference}',
		'{title}, case {number}': '{title}, dossier {number}',
		'Case number': 'Numéro de dossier',
		'Step {current} of {total}': 'Étape {current} sur {total}',
		'step {current} of {total}': 'étape {current} sur {total}',
		'Answer by {date}': 'Répondre avant le {date}',
		'ready by {date}': 'prêt le {date}',
		'{result} on {date}': '{result} le {date}',
		'Closed on {date}': 'Clôturé le {date}',
		'no later than {date}': 'au plus tard le {date}',
		'No date': 'Pas de date',
		today: "aujourd'hui",
		yesterday: 'hier',
		'Add a document': 'Ajouter un document',
		'{name} has been added to your case.':
			'{name} a été ajouté à votre dossier.',
		'The document could not be added. Try again.':
			"Le document n'a pas pu être ajouté. Réessayez.",
		Done: 'Fait',
		'Current step': 'Étape en cours',
		'Next step: {step}': 'Étape suivante : {step}',
		'Still to come': 'À venir',
		Closed: 'Clôturé',
		'Welcome, {name}': 'Bienvenue, {name}',
		Welcome: 'Bienvenue',
		'What you still have to do': "Ce qu'il vous reste à faire",
		'Running cases': 'Dossiers en cours',
		'New messages': 'Nouveaux messages',
		'Choose for whom': 'Choisissez pour qui',
		'From you': 'De votre part',
		'From {organisation}': 'De {organisation}',
		Documents: 'Documents',
		'What happened': "Ce qui s'est passé",
		'The documents could not be loaded.':
			"Les documents n'ont pas pu être chargés.",
		'What happened could not be loaded.':
			"Ce qui s'est passé n'a pas pu être chargé.",
		'There are no documents on this case yet.':
			"Il n'y a pas encore de documents dans ce dossier.",
		'Nothing has happened yet.': "Il ne s'est encore rien passé.",
		'The document could not be opened. Try again.':
			"Le document n'a pas pu être ouvert. Réessayez.",
		'Conditions for {name}': 'Conditions pour {name}',
		'Read the conditions and accept them before you download this document.':
			'Lisez les conditions et acceptez-les avant de télécharger ce document.',
		'Accept and download': 'Accepter et télécharger',
		Cancel: 'Annuler',
		'The conditions could not be accepted. Try again.':
			"Les conditions n'ont pas pu être acceptées. Réessayez.",
		'On whose behalf you act': 'Pour qui vous agissez',
		'You are now acting for {party}.': 'Vous agissez maintenant pour {party}.',
		'You are now handling your own affairs.':
			'Vous gérez maintenant vos propres affaires.',
		'You now see the cases of everyone you act for.':
			'Vous voyez maintenant les dossiers de tous ceux pour qui vous agissez.',
		'Switch to': 'Passer à',
		'Yourself, {name}': 'Vous-même, {name}',
		Yourself: 'Vous-même',
		'Everyone you act for': 'Tous ceux pour qui vous agissez',
		'Arrange access to cases': "Gérer l'accès aux dossiers",
		'{value} of {total} {label}': '{value} sur {total} {label}',
	},
	// site-french-and-german: Mijn Lindenmark reads fr and de
	de: {
		// overview-strip-card: nlOwnBalance (board conduction/PtHome Strippenkaart)
		'{amount} used': '{amount} verbraucht',
		'{used} of {total} used': '{used} von {total} verbraucht',
		'What you do not use lapses on {date}':
			'Was Sie nicht nutzen, verfällt am {date}',
		'valid until {date}': 'gültig bis {date}',
		'Last booked: {hours} on {date}, {note}.':
			'Zuletzt gebucht: {hours} am {date}, {note}.',
		'Last booked: {hours} on {date}.': 'Zuletzt gebucht: {hours} am {date}.',
		// board conduction/PtAccount Beveiliging: nlOwnSecurity
		'You sign in with your Nextcloud account.':
			'Sie melden sich mit Ihrem Nextcloud-Konto an.',
		'You sign in with DigiD.': 'Sie melden sich mit DigiD an.',
		'You sign in with eHerkenning.': 'Sie melden sich mit eHerkenning an.',
		'You sign in with a link sent to your e-mail address.':
			'Sie melden sich mit einem Link an, der an Ihre E-Mail-Adresse gesendet wird.',
		"You sign in through your organisation's account.":
			'Sie melden sich über das Konto Ihrer Organisation an.',
		'Second step': 'Zweiter Schritt',
		On: 'Aktiv',
		Off: 'Inaktiv',
		Manage: 'Verwalten',
		'This session': 'Diese Sitzung',
		'Signed in on {date}': 'Angemeldet am {date}',
		// account-signed-in-devices: nlOwnSecurity devices list (board conduction/PtAccount)
		'Where you are signed in': 'Wo Sie angemeldet sind',
		// portal-display-scheme: the Weergave choice (boards conduction/PtAccount, PtAccountDark)
		Display: 'Darstellung',
		'Light, dark or follow your device.': 'Hell, dunkel oder wie Ihr Gerät.',
		'Follow my device': 'Wie mein Gerät',
		Light: 'Hell',
		Dark: 'Dunkel',
		'This device': 'Dieses Gerät',
		'Sign that device out': 'Abmelden',
		Phone: 'Telefon',
		Tablet: 'Tablet',
		Computer: 'Computer',
		'Unknown device': 'Unbekanntes Gerät',
		'Last active {when}': 'Zuletzt aktiv {when}',
		'Last active {when} · signed in on {date}':
			'Zuletzt aktiv {when} · angemeldet am {date}',
		'Last active {when} · signed in with the link of {date}':
			'Zuletzt aktiv {when} · angemeldet mit dem Link vom {date}',
		'Your devices could not be loaded.':
			'Ihre Geräte konnten nicht geladen werden.',
		// environment-maintenance-window: nlOwnMaintenance card label (board conduction/PtEnvironment)
		'Maintenance window': 'Wartungsfenster',
		'Update planned': 'Update geplant',
		// maintenance-card-window-range: nlOwnMaintenance card title as the window's span (board conduction/PtEnvironment)
		'{day}, {from} to {to}': '{day}, {from} bis {to}',
		// aside-note-planned-maintenance: nlOwnMaintenance (board commonground/PtTickets)
		'Planned: {what}.': 'Geplant: {what}.',
		'No maintenance planned.': 'Keine Wartung geplant.',
		'{day} {time}': '{day} um {time} Uhr',
		'{hours}:{minutes}': '{hours}:{minutes}',
		'update to {version}': 'Update auf {version}',
		'{count} minutes': '{count} Minuten',
		'1 minute': '1 Minute',
		'without downtime': 'ohne Unterbrechung',
		// maintenance-card: nlOwnMaintenance display card (board commonground/PtStart)
		'{day}, {time}': '{day}, um {time} Uhr',
		'Nextcloud {version}': 'Nextcloud {version}',
		'Your environment is unreachable for {count} minutes.':
			'Ihre Umgebung ist {count} Minuten nicht erreichbar.',
		'Your environment is unreachable for 1 minute.':
			'Ihre Umgebung ist 1 Minute nicht erreichbar.',
		'Your environment stays reachable.': 'Ihre Umgebung bleibt erreichbar.',
		'Your test environment already had this update: check that your connections still work.':
			'Ihre Testumgebung hat dieses Update bereits erhalten: Prüfen Sie, ob Ihre Verbindungen noch funktionieren.',
		// board conduction/PtTeam: the notice switches
		'A new message': 'Eine neue Nachricht',
		'By e-mail, as soon as it arrives': 'Per E-Mail, sobald sie eintrifft',
		'A change on your request': 'Eine Änderung an Ihrer Anfrage',
		'By e-mail, when its status changes':
			'Per E-Mail, wenn sich der Status ändert',
		News: 'Neuigkeiten',
		'Releases and news, at most once a month':
			'Releases und Neuigkeiten, höchstens einmal im Monat',
		'Your choices are saved.': 'Ihre Auswahl ist gespeichert.',
		'Your choices could not be saved. Try again.':
			'Ihre Auswahl konnte nicht gespeichert werden. Versuchen Sie es erneut.',
		// board conduction/PtTeam: the own account card
		'E-mail address': 'E-Mail-Adresse',
		"Comes from your organisation's account.":
			'Kommt aus dem Konto Ihrer Organisation.',
		Job: 'Funktion',
		'Phone for outages': 'Telefon für Störungen',
		'Kept by your contact at the operator. Ask them to change it.':
			'Gepflegt von Ihrer Kontaktperson beim Betreiber. Bitten Sie sie um eine Änderung.',
		'Sign in to see this.': 'Melden Sie sich an, um dies zu sehen.',
		'Sign in': 'Anmelden',
		'There is nothing to show here yet.': 'Hier gibt es noch nichts anzuzeigen.',
		// client-environment-status task 2: a source that does not answer (REQ-CES-011)
		'Not available right now.': 'Im Moment nicht verfügbar.',
		Document: 'Dokument',
		Folder: 'Ordner',
		Date: 'Datum',
		Amount: 'Betrag',
		Size: 'Größe',
		'Pay by': 'Zahlbar bis',
		Description: 'Beschreibung',
		Actions: 'Aktionen',
		Download: 'Herunterladen',
		Share: 'Teilen',
		// client-documents-overview REQ-CDO-005: the search over the table
		'Search documents': 'In Dokumenten suchen',
		'No documents match your search.':
			'Keine Dokumente entsprechen Ihrer Suche.',
		Status: 'Status',
		// client-environment-status task 4: the health block (REQ-CES-003)
		'Everything works.': 'Alles funktioniert.',
		'Not working: {services}.': 'Funktioniert nicht: {services}.',
		'Needs attention: {services}.': 'Braucht Aufmerksamkeit: {services}.',
		'Could not be checked: {services}.':
			'Konnte nicht geprüft werden: {services}.',
		'Last check {time}': 'Letzte Prüfung {time}',
		Workplace: 'Arbeitsplatz',
		'Sign-in': 'Anmeldung',
		Mail: 'E-Mail',
		'Back-up': 'Backup',
		'Test environment': 'Testumgebung',
		Certificate: 'Zertifikat',
		Works: 'Funktioniert',
		'Needs attention': 'Braucht Aufmerksamkeit',
		'Does not work': 'Funktioniert nicht',
		Unknown: 'Unbekannt',
		// client-environment-status task 2: the availability block (REQ-CES-004)
		'Availability per day': 'Verfügbarkeit pro Tag',
		'Availability, last 30 days': 'Verfügbarkeit, letzte 30 Tage',
		'Outage on {date}': 'Störung am {date}',
		'{minutes} min. down on {date}': '{minutes} Min. Störung am {date}',
		// client-environment-status task 2: the changes block (REQ-CES-009)
		Incident: 'Störung',
		Change: 'Änderung',
		'{minutes} min.': '{minutes} Min.',
		// client-environment-status task 2: the apps block (REQ-CES-005)
		'Cannot be read right now.': 'Kann derzeit nicht gelesen werden.',
		'Planned {date}': 'Geplant {date}',
		Trial: 'Test',
		'Update ready': 'Update bereit',
		App: 'App',
		Version: 'Version',
		Available: 'Verfügbar',
		State: 'Status',
		Use: 'Nutzung',
		'Up to date': 'Aktuell',
		'Installed {version}': 'Installiert {version}',
		'Available {version}': 'Verfügbar {version}',
		// self-hosted client: the app store's release notes (REQ-CES-012)
		'Release notes': 'Versionshinweise',
		// client-environment-status task 2: the back-ups block (REQ-CES-008)
		'Daily back-up': 'Tägliches Backup',
		'Database back-up': 'Datenbank-Backup',
		'Copy elsewhere': 'Kopie an anderem Ort',
		'Restore test': 'Wiederherstellungstest',
		'Last restore test': 'Letzter Wiederherstellungstest',
		'Access details': 'Zugangsdaten',
		'{count} is ready': '{count} liegt bereit',
		'{count} are ready': '{count} liegen bereit',
		'From {name}, to view once. Expires {date}.':
			'Von {name}, einmal anzusehen. Läuft am {date} ab.',
		'To view once. Expires {date}.': 'Einmal anzusehen. Läuft am {date} ab.',
		'From {name}, to view once.': 'Von {name}, einmal anzusehen.',
		'To view once.': 'Einmal anzusehen.',
		'Viewed, waiting for your confirmation.':
			'Angesehen, wartet auf Ihre Bestätigung.',
		'Rotation requested, ready by {date}.':
			'Rotation angefordert, bis spätestens {date} fertig.',
		'Rotation requested.': 'Rotation angefordert.',
		'Address of the workplace': 'Adresse des Arbeitsplatzes',
		'Other addresses': 'Weitere Adressen',
		'Certificate valid until': 'Zertifikat gültig bis',
		'Identity provider': 'Identitätsanbieter',
		'Group synchronisation': 'Gruppensynchronisierung',
		'Second step for administrators': 'Zweiter Schritt für Administratoren',
		Required: 'Erforderlich',
		'Not required': 'Nicht erforderlich',
		Succeeded: 'Erfolgreich',
		Failed: 'Fehlgeschlagen',
		Running: 'Läuft',
		// client-environment-status task 2: the storage and users block (REQ-CES-006)
		Storage: 'Speicher',
		Users: 'Benutzer',
		'{used} in use': '{used} belegt',
		'{used} of {contracted}': '{used} von {contracted}',
		'Almost full': 'Fast voll',
		// client-documents-overview REQ-CDO-014: the prepaid-hours block (board conduction/PtStripCards)
		Valid: 'Läuft',
		'Used up': 'Aufgebraucht',
		Ended: 'Abgelaufen',
		'Strip card': 'Stundenkontingent',
		'Bought on {date}.': 'Gekauft am {date}.',
		'Valid until {date}.': 'Gültig bis {date}.',
		'{left} hours left of {bought}': '{left} Stunden übrig von {bought}',
		'{used} hours used': '{used} Stunden verbraucht',
		Extend: 'Erweitern',
		// client-organisation-users task 2: the team block (REQ-COU-002)
		Administrator: 'Administrator',
		Member: 'Mitglied',
		'Last active {date}': 'Zuletzt aktiv {date}',
		'{used} of {limit} seats in use': '{used} von {limit} Plätzen belegt',
		'{used} seats in use': '{used} Plätze belegt',
		'{used} seat in use': '{used} Platz belegt',
		'Only an administrator sees the team.':
			'Nur ein Administrator sieht das Team.',
		'Sign in through your organisation': 'Anmelden über Ihre Organisation',
		'Your organisation signs in with portal accounts.':
			'Ihre Organisation meldet sich mit Portalkonten an.',
		'Your organisation signs in through {provider} of {domain}.':
			'Ihre Organisation meldet sich über {provider} von {domain} an.',
		'Your organisation signs in through {provider} of {domain} since {since}.':
			'Ihre Organisation meldet sich seit {since} über {provider} von {domain} an.',
		'Only an administrator sees how the organisation signs in.':
			'Nur ein Administrator sieht, wie sich die Organisation anmeldet.',
		'Ask for a change': 'Änderung anfragen',
		'Make administrator': 'Zum Administrator machen',
		'Make member': 'Zum Mitglied machen',
		// board conduction/PtTeam: the team table's heads and what each role may
		Name: 'Name',
		May: 'Darf',
		'Last active': 'Zuletzt aktiv',
		Action: 'Aktion',
		'Everything, the team too': 'Alles, auch das Team',
		'One person from your organisation. An administrator invites and assigns roles.':
			'Eine Person aus Ihrer Organisation. Ein Administrator lädt ein und vergibt Rollen.',
		'{count} people from your organisation. An administrator invites and assigns roles.':
			'{count} Personen aus Ihrer Organisation. Ein Administrator lädt ein und vergibt Rollen.',
		'Only for administrators': 'Nur für Administratoren',
		'Everything except the team': 'Alles außer dem Team',
		Roles: 'Rollen',
		'Everyone has one role. Change it in the table above.':
			'Jede Kollegin und jeder Kollege hat eine Rolle. Ändere sie in der Tabelle oben.',
		'Not signed in yet': 'Noch nicht angemeldet',
		"That's you": 'Das bist du',
		'Withdraw access': 'Zugang entziehen',
		'The change could not be saved.':
			'Die Änderung konnte nicht gespeichert werden.',
		// client-organisation-users task 3: invite a colleague (REQ-COU-003)
		'E-mail address of your colleague':
			'E-Mail-Adresse Ihrer Kollegin oder Ihres Kollegen',
		Role: 'Rolle',
		Invite: 'Einladen',
		'The invitation has been sent.': 'Die Einladung wurde gesendet.',
		'There is no free seat for another colleague.':
			'Für eine weitere Person ist kein Platz frei.',
		'Only an administrator invites colleagues.':
			'Nur eine Administratorin oder ein Administrator lädt Kolleginnen und Kollegen ein.',
		'Enter a valid e-mail address.':
			'Geben Sie eine gültige E-Mail-Adresse ein.',
		'The invitation could not be mailed. Try again later.':
			'Die Einladung konnte nicht per E-Mail gesendet werden. Versuchen Sie es später erneut.',
		'The invitation could not be sent.':
			'Die Einladung konnte nicht gesendet werden.',
		Messages: 'Nachrichten',
		'The messages could not be loaded.':
			'Die Nachrichten konnten nicht geladen werden.',
		'There are no messages about this case yet.':
			'Zu diesem Vorgang gibt es noch keine Nachrichten.',
		'Ask a question about this case': 'Eine Frage zu diesem Vorgang?',
		'You wrote': 'Sie schrieben',
		'{name} wrote': '{name} schrieb',
		'The organisation wrote': 'Die Organisation schrieb',
		You: 'Sie',
		'The organisation': 'Die Organisation',
		Unread: 'Ungelesen',
		Attachments: 'Anhänge',
		'Choose a day': 'Wählen Sie einen Tag',
		'Nothing on the timetable this day.':
			'An diesem Tag steht nichts im Stundenplan.',
		'Break, {minutes} minutes': 'Pause, {minutes} Minuten',
		Cancelled: 'Entfällt',
		'1 lesson': '1 Stunde',
		'{count} lessons': '{count} Stunden',
		'1 change': '1 Änderung',
		'{count} changes': '{count} Änderungen',
		'done at {time}': 'Schluss um {time}',
		Open: 'Öffnen',
		'Nothing here yet.': 'Hier ist noch nichts.',
		'Good morning': 'Guten Morgen',
		'Good afternoon': 'Guten Tag',
		'Good evening': 'Guten Abend',
		'Good morning, {name}': 'Guten Morgen, {name}',
		'Good afternoon, {name}': 'Guten Tag, {name}',
		'Good evening, {name}': 'Guten Abend, {name}',
		'Last signed in on {date} at {time}':
			'Zuletzt angemeldet am {date} um {time}',
		'of {total} {unit}': 'von {total} {unit}',
		'below the pass mark': 'unter der Bestehensgrenze',
		Average: 'Durchschnitt',
		'Before {date}': 'Vor dem {date}',
		'{count} days left': 'Noch {count} Tage',
		'1 day left': 'Noch 1 Tag',
		'Due today': 'Heute fällig',
		'Finish your application {name}': 'Schließen Sie Ihren Antrag {name} ab',
		'Draft, saved on {date}': 'Entwurf, gespeichert am {date}',
		'{done} of {total} parts filled in': '{done} von {total} Teilen ausgefüllt',
		Draft: 'Entwurf',
		Continue: 'Weiter',
		Today: 'Heute',
		Overdue: 'Überfällig',
		New: 'Neu',
		Loading: 'Wird geladen',
		'You have nothing to do right now.':
			'Sie haben im Moment nichts zu erledigen.',
		'You have no messages yet.': 'Sie haben noch keine Nachrichten.',
		'All messages': 'Alle Nachrichten',
		'All seen': 'Alles gelesen',
		'Nothing has changed on your records lately.':
			'An Ihren Unterlagen hat sich zuletzt nichts geändert.',
		'Your messages could not be loaded.':
			'Ihre Nachrichten konnten nicht geladen werden.',
		'Today at {time}': 'Heute um {time}',
		'{date} at {time}': '{date} um {time}',
		'today {time}': 'heute {time}',
		'{date} {time}': '{date} {time}',
		'Try again': 'Erneut versuchen',
		'Your tasks could not be loaded.':
			'Ihre Aufgaben konnten nicht geladen werden.',
		'Your conversations could not be loaded.':
			'Ihre Gespräche konnten nicht geladen werden.',
		'Your appointments could not be loaded.':
			'Ihre Termine konnten nicht geladen werden.',
		'The service levels could not be loaded.':
			'Die Servicelevels konnten nicht geladen werden.',
		'{minutes} min': '{minutes} Min.',
		'{hours} h': '{hours} Std.',
		'{hours} h {minutes} min': '{hours} Std. {minutes} Min.',
		'Exactly on the target': 'Genau auf der Vereinbarung',
		'{duration} within the target': '{duration} innerhalb der Vereinbarung',
		'{duration} over the target': '{duration} über der Vereinbarung',
		'Within {duration}': 'Innerhalb von {duration}',
		'This month on average {duration}':
			'Diesen Monat durchschnittlich {duration}',
		'Nothing measured this month': 'Diesen Monat noch nichts gemessen',
		'Took place': 'Fand statt',
		Planned: 'Geplant',
		'Your cases could not be loaded.':
			'Ihre Vorgänge konnten nicht geladen werden.',
		'What you still have to do could not be loaded.':
			'Was Sie noch erledigen müssen, konnte nicht geladen werden.',
		'Where your case stands could not be loaded.':
			'Der Stand Ihres Vorgangs konnte nicht geladen werden.',
		'You have no running cases.': 'Sie haben keine laufenden Vorgänge.',
		'You have no cases yet.': 'Sie haben noch keine Vorgänge.',
		'There are no steps to show yet.': 'Es gibt noch keine Schritte anzuzeigen.',
		'{label} on {date}': '{label} am {date}',
		'All cases': 'Alle Vorgänge',
		'Case {reference}': 'Vorgang {reference}',
		'{title}, case {number}': '{title}, Vorgang {number}',
		'Case number': 'Vorgangsnummer',
		'Step {current} of {total}': 'Schritt {current} von {total}',
		'step {current} of {total}': 'Schritt {current} von {total}',
		'Answer by {date}': 'Antworten bis {date}',
		'ready by {date}': 'fertig am {date}',
		'{result} on {date}': '{result} am {date}',
		'Closed on {date}': 'Abgeschlossen am {date}',
		'no later than {date}': 'spätestens am {date}',
		'No date': 'Kein Datum',
		today: 'heute',
		yesterday: 'gestern',
		'Add a document': 'Dokument hinzufügen',
		'{name} has been added to your case.':
			'{name} wurde Ihrem Vorgang hinzugefügt.',
		'The document could not be added. Try again.':
			'Das Dokument konnte nicht hinzugefügt werden. Versuchen Sie es erneut.',
		Done: 'Erledigt',
		'Current step': 'Aktueller Schritt',
		'Next step: {step}': 'Nächster Schritt: {step}',
		'Still to come': 'Noch ausstehend',
		Closed: 'Abgeschlossen',
		'Welcome, {name}': 'Willkommen, {name}',
		Welcome: 'Willkommen',
		'What you still have to do': 'Was Sie noch erledigen müssen',
		'Running cases': 'Laufende Vorgänge',
		'New messages': 'Neue Nachrichten',
		'Choose for whom': 'Wählen Sie, für wen',
		'From you': 'Von Ihnen',
		'From {organisation}': 'Von {organisation}',
		Documents: 'Dokumente',
		'What happened': 'Was geschehen ist',
		'The documents could not be loaded.':
			'Die Dokumente konnten nicht geladen werden.',
		'What happened could not be loaded.':
			'Was geschehen ist, konnte nicht geladen werden.',
		'There are no documents on this case yet.':
			'Zu diesem Vorgang gibt es noch keine Dokumente.',
		'Nothing has happened yet.': 'Es ist noch nichts geschehen.',
		'The document could not be opened. Try again.':
			'Das Dokument konnte nicht geöffnet werden. Versuchen Sie es erneut.',
		'Conditions for {name}': 'Bedingungen für {name}',
		'Read the conditions and accept them before you download this document.':
			'Lesen Sie die Bedingungen und akzeptieren Sie sie, bevor Sie dieses Dokument herunterladen.',
		'Accept and download': 'Akzeptieren und herunterladen',
		Cancel: 'Abbrechen',
		'The conditions could not be accepted. Try again.':
			'Die Bedingungen konnten nicht akzeptiert werden. Versuchen Sie es erneut.',
		'On whose behalf you act': 'In wessen Namen Sie handeln',
		'You are now acting for {party}.': 'Sie handeln jetzt für {party}.',
		'You are now handling your own affairs.':
			'Sie erledigen jetzt Ihre eigenen Angelegenheiten.',
		'You now see the cases of everyone you act for.':
			'Sie sehen jetzt die Vorgänge aller, für die Sie handeln.',
		'Switch to': 'Wechseln zu',
		'Yourself, {name}': 'Sie selbst, {name}',
		Yourself: 'Sie selbst',
		'Everyone you act for': 'Alle, für die Sie handeln',
		'Arrange access to cases': 'Zugang zu Vorgängen regeln',
		'{value} of {total} {label}': '{value} von {total} {label}',
	},
}
