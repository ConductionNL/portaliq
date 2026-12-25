// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The words of the collection pages, in Dutch and English. Keys are the
// English source text, as in src/shared/i18n/*.json; where the React portal
// already had a key, it is reused with its text. Strings the React portal
// wrote in Dutch only get an English key here.
//
// Imports nothing, so tests/site-collections.spec.mjs reads it as node.
//
// @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014

export default {
	nl: {
		'We still need documents from you. Send them before {due}, and we will decide by {legal}.':
			'Wij hebben nog stukken van u nodig. Stuur ze voor {due}, dan nemen wij uiterlijk {legal} een besluit.',
		'We still need documents from you. Send them before {due}.':
			'Wij hebben nog stukken van u nodig. Stuur ze voor {due}.',
		'We still need documents from you.': 'Wij hebben nog stukken van u nodig.',
		'Your tasks could not be loaded.': 'Uw taken konden niet worden geladen.',
		'Expected decision': 'Verwacht besluit',
		'Ready by': 'Uiterlijk klaar op',
		'Next step: {step}': 'Volgende stap: {step}',
		'See all {label}': 'Bekijk alle {label}',
		'Loading…': 'Laden…',
		Other: 'Overig',
		'No items.': 'Geen items.',
		'Nothing here right now.': 'Hier staat nu niets.',
		'You have no messages yet.': 'Je hebt nog geen berichten.',
		'No messages.': 'Geen berichten.',
		Actions: 'Acties',
		Open: 'Openen',
		Yes: 'Ja',
		No: 'Nee',
		'Select an item.': 'Kies een item.',
		'Add an attachment': 'Bijlage toevoegen',
		'File added: {name}': 'Bestand toegevoegd: {name}',
		'The upload did not work.': 'Uploaden is niet gelukt.',
		'The download did not work.': 'Downloaden is niet gelukt.',
		Attachments: 'Bijlagen',
		'File {id}': 'Bestand {id}',
		'What happened': 'Wat er is gebeurd',
		'Ask a question about this case': 'Stel een vraag over deze zaak',
		'Nothing has happened yet.': 'Er is nog niets gebeurd.',
		'This record is not in your list, so nothing of it is shown.':
			'Dit staat niet in uw lijst, dus we tonen er niets van.',
		'In this dossier': 'In dit dossier',
		'The items could not be loaded.': 'De inhoud kon niet worden geladen.',
		'Too many documents for one zip; choose a shorter period.':
			'Te veel documenten voor een zip; kies een kortere periode.',
		'The documents could not be downloaded.':
			'De documenten konden niet worden gedownload.',
		'Try again': 'Opnieuw proberen',
		'Removed.': 'Verwijderd.',
		'This can no longer be done for this item.':
			'Dit kan voor dit item niet meer.',
		'Nothing in this dossier yet.': 'Er staat nog niets in dit dossier.',
		'No longer public': 'Niet meer openbaar',
		Remove: 'Verwijderen',
		'Remove {title}': '{title} verwijderen',
		'No figures yet.': 'Nog geen cijfers.',
		'Needs attention': 'Let op',
		'Show as': 'Toon als',
		List: 'Lijst',
		Month: 'Maand',
		'Nothing planned from today.': 'Vanaf vandaag staat er niets gepland.',
		'Nothing planned this month.': 'Deze maand staat er niets gepland.',
		'Previous month': 'Vorige maand',
		'Next month': 'Volgende maand',
		'{from} to {to}': '{from} t/m {to}',
		'All news': 'Al het nieuws',
		'Back to {label}': 'Terug naar {label}',
		Breadcrumb: 'Kruimelpad',
		'Open a name to see everything about it.':
			'Open een naam om alles daarover te zien.',
		Pages: "Pagina's",
		'Page {page}': 'Pagina {page}',
		'Go to page {page}': 'Ga naar pagina {page}',
		'Previous page': 'Vorige pagina',
		'Next page': 'Volgende pagina',
	},
	en: {
		'We still need documents from you. Send them before {due}, and we will decide by {legal}.':
			'We still need documents from you. Send them before {due}, and we will decide by {legal}.',
		'We still need documents from you. Send them before {due}.':
			'We still need documents from you. Send them before {due}.',
		'We still need documents from you.': 'We still need documents from you.',
		'Your tasks could not be loaded.': 'Your tasks could not be loaded.',
		'Expected decision': 'Expected decision',
		'Ready by': 'Ready by',
		'Next step: {step}': 'Next step: {step}',
		'See all {label}': 'See all {label}',
		'Loading…': 'Loading…',
		Other: 'Other',
		'No items.': 'No items.',
		'Nothing here right now.': 'Nothing here right now.',
		'You have no messages yet.': 'You have no messages yet.',
		'No messages.': 'No messages.',
		Actions: 'Actions',
		Open: 'Open',
		Yes: 'Yes',
		No: 'No',
		'Select an item.': 'Select an item.',
		'Add an attachment': 'Add an attachment',
		'File added: {name}': 'File added: {name}',
		'The upload did not work.': 'The upload did not work.',
		'The download did not work.': 'The download did not work.',
		Attachments: 'Attachments',
		'File {id}': 'File {id}',
		'What happened': 'What happened',
		'Ask a question about this case': 'Ask a question about this case',
		'Nothing has happened yet.': 'Nothing has happened yet.',
		'This record is not in your list, so nothing of it is shown.':
			'This record is not in your list, so nothing of it is shown.',
		'In this dossier': 'In this dossier',
		'The items could not be loaded.': 'The items could not be loaded.',
		'Too many documents for one zip; choose a shorter period.':
			'Too many documents for one zip; choose a shorter period.',
		'The documents could not be downloaded.':
			'The documents could not be downloaded.',
		'Try again': 'Try again',
		'Removed.': 'Removed.',
		'This can no longer be done for this item.':
			'This can no longer be done for this item.',
		'Nothing in this dossier yet.': 'Nothing in this dossier yet.',
		'No longer public': 'No longer public',
		Remove: 'Remove',
		'Remove {title}': 'Remove {title}',
		'No figures yet.': 'No figures yet.',
		'Needs attention': 'Needs attention',
		'Show as': 'Show as',
		List: 'List',
		Month: 'Month',
		'Nothing planned from today.': 'Nothing planned from today.',
		'Nothing planned this month.': 'Nothing planned this month.',
		'Previous month': 'Previous month',
		'Next month': 'Next month',
		'{from} to {to}': '{from} to {to}',
		'All news': 'All news',
		'Back to {label}': 'Back to {label}',
		Breadcrumb: 'Breadcrumb',
		'Open a name to see everything about it.':
			'Open a name to see everything about it.',
		Pages: 'Pages',
		'Page {page}': 'Page {page}',
		'Go to page {page}': 'Go to page {page}',
		'Previous page': 'Previous page',
		'Next page': 'Next page',
	},
}
