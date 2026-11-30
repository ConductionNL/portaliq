// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The words and rules of the plan pages (shared-plans-with-a-caseworker),
// in Dutch and English. Imports nothing, so the node specs run it as a plain
// script, and the words stay out of the site's shared catalogue.

const WORDS = {
	nl: {
		title: 'Samenwerken',
		newPlan: 'Nieuw plan',
		intro: 'Plannen die u samen met uw begeleider of uw contacten maakt. Iedereen in een plan ziet het doel, de acties en de bestanden, en kan acties afvinken.',
		yourPlans: 'Uw plannen',
		running: 'Lopend',
		action: 'Actie vereist',
		done: 'Afgerond',
		all: 'Alle',
		noPlans: 'U heeft nog geen plannen.',
		loading: 'Laden…',
		failed: 'Dit lukte niet. Probeer het later opnieuw.',
		madeByYou: 'Door u gemaakt',
		sharedBy: 'Door {name} met u gedeeld',
		endsIn: 'Loopt over {days} dagen af',
		endsToday: 'Loopt vandaag af',
		endsOne: 'Loopt morgen af',
		ended: 'Einddatum verstreken',
		goal: 'Doel',
		endDate: 'Einddatum',
		openActions: 'Open acties: {count}',
		openActionsLabel: 'Open acties',
		shared: 'Gedeeld',
		progress: '{done} van {total} acties klaar',
		open: 'Openen',
		back: 'Alle plannen',
		download: 'Download als PDF',
		alert: 'Dit plan loopt over {days} dagen af, op {date}',
		alertDetail:
			'Er staan nog {count} acties open. Verleng het plan met uw begeleider, of rond de acties af.',
		editGoal: 'Doel aanpassen',
		actions: 'Acties',
		addAction: 'Actie toevoegen',
		actionsProgress: '{done} van {total} klaar.',
		pencilHint: 'Verander de status van een actie met het potlood.',
		actionsCaption: 'Acties in het plan {plan}',
		actionColumn: 'Actie',
		editAction: 'Actie bewerken',
		actionDate: 'Uiterlijk',
		actionWho: 'Wie',
		status: 'Status',
		notes: 'Notities',
		editNote: 'Notitie aanpassen',
		participants: 'Deelnemers',
		you: 'U',
		maker: 'maker van het plan',
		addParticipant: 'Deelnemer toevoegen',
		remove: 'Verwijderen',
		save: 'Opslaan',
		cancel: 'Annuleren',
		markDone: 'Plan afronden',
		deletePlan: 'Plan verwijderen',
		sure: 'Weet u het zeker?',
		startTitle: 'Een nieuw plan starten',
		startWhere: 'Waar wilt u mee beginnen?',
		emptyPlan: 'Leeg plan',
		planName: 'Naam van het plan',
		withWhom: 'Met wie maakt u dit plan? (niet verplicht)',
		noContacts: 'U heeft nog geen goedgekeurde contacten.',
		start: 'Plan starten',
		saved: 'Uw wijziging is opgeslagen.',
		pdfUnavailable: 'De pdf kan nu niet worden gemaakt.',
		files: 'Bestanden',
		addFile: 'Bestand toevoegen',
		newVersion: 'Nieuwe versie uploaden',
		version: 'Versie {version}',
		newest: 'nieuwste',
		earlier: 'Eerdere versies ({count})',
		versionNote:
			'Een nieuwe versie vervangt het bestand niet. De vorige versie blijft hieronder staan.',
		noFiles: 'Er zijn nog geen bestanden.',
		addedBy: '{name}, {date}',
		chooseFile: 'Kies een bestand',
		madeOn: 'Gemaakt door {name} op {date}',
		made: 'Gemaakt door {name}',
		youObject: 'u',
		sharedWith: 'Gedeeld met {names}',
		and: 'en',
		changedOn: 'Laatst gewijzigd {date} door {name}',
		changed: 'Laatst gewijzigd {date}',
	},
	en: {
		title: 'Collaborate',
		newPlan: 'New plan',
		intro: 'Plans you make with your caseworker or your contacts. Everyone in a plan sees the goal, the actions and the files, and can tick off actions.',
		yourPlans: 'Your plans',
		running: 'Running',
		action: 'Action needed',
		done: 'Done',
		all: 'All',
		noPlans: 'You have no plans yet.',
		loading: 'Loading…',
		failed: 'That did not work. Try again later.',
		madeByYou: 'Made by you',
		sharedBy: 'Shared with you by {name}',
		endsIn: 'Ends in {days} days',
		endsToday: 'Ends today',
		endsOne: 'Ends tomorrow',
		ended: 'End date has passed',
		goal: 'Goal',
		endDate: 'End date',
		openActions: 'Open actions: {count}',
		openActionsLabel: 'Open actions',
		shared: 'Shared',
		progress: '{done} of {total} actions done',
		open: 'Open',
		back: 'All plans',
		download: 'Download as PDF',
		alert: 'This plan ends in {days} days, on {date}',
		alertDetail:
			'{count} actions are still open. Extend the plan with your caseworker, or finish the actions.',
		editGoal: 'Change the goal',
		actions: 'Actions',
		addAction: 'Add an action',
		actionsProgress: '{done} of {total} done.',
		pencilHint: 'Change the status of an action with the pencil.',
		actionsCaption: 'Actions in the plan {plan}',
		actionColumn: 'Action',
		editAction: 'Edit action',
		actionDate: 'Due',
		actionWho: 'Who',
		status: 'Status',
		notes: 'Notes',
		editNote: 'Change the note',
		participants: 'Participants',
		you: 'You',
		maker: 'maker of the plan',
		addParticipant: 'Add a participant',
		remove: 'Remove',
		save: 'Save',
		cancel: 'Cancel',
		markDone: 'Finish the plan',
		deletePlan: 'Delete the plan',
		sure: 'Are you sure?',
		startTitle: 'Start a new plan',
		startWhere: 'Where do you want to begin?',
		emptyPlan: 'Empty plan',
		planName: 'Name of the plan',
		withWhom: 'Who do you make this plan with? (optional)',
		noContacts: 'You have no approved contacts yet.',
		start: 'Start the plan',
		saved: 'Your change is saved.',
		pdfUnavailable: 'The PDF cannot be made right now.',
		files: 'Files',
		addFile: 'Add a file',
		newVersion: 'Upload a new version',
		version: 'Version {version}',
		newest: 'newest',
		earlier: 'Earlier versions ({count})',
		versionNote:
			'A new version does not replace the file. The previous version stays listed below.',
		noFiles: 'There are no files yet.',
		addedBy: '{name}, {date}',
		chooseFile: 'Choose a file',
		madeOn: 'Made by {name} on {date}',
		made: 'Made by {name}',
		youObject: 'you',
		sharedWith: 'Shared with {names}',
		and: 'and',
		changedOn: 'Last changed {date} by {name}',
		changed: 'Last changed {date}',
	},
}

/**
 * The words in a language; Dutch unless the locale is English.
 *
 * @param {string} locale The locale.
 * @return {Record<string, string>} The words.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t03
 */
export function planWords(locale) {
	return String(locale || '')
		.toLowerCase()
		.startsWith('en')
		? WORDS.en
		: WORDS.nl
}

/**
 * Fill `{name}` placeholders.
 *
 * @param {string} text The text.
 * @param {Record<string, string|number>} vars The values.
 * @return {string} The text.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t03
 */
export function fill(text, vars = {}) {
	return text.replace(/\{(\w+)\}/g, (_, key) => String(vars[key] ?? ''))
}

/**
 * The plans a filter chip shows: `running` counts everything not done (plans
 * that need action still run), `action` and `done` their own.
 *
 * @param {Array<object>} plans The cards.
 * @param {string} chip `all`, `running`, `action` or `done`.
 * @return {Array<object>} The plans.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t03
 */
export function plansOfChip(plans, chip) {
	const list = Array.isArray(plans) ? plans : []
	if (chip === 'running') {
		return list.filter((plan) => plan.state !== 'done')
	}
	if (chip === 'action' || chip === 'done') {
		return list.filter((plan) => plan.state === chip)
	}
	return list
}

/**
 * The count on a chip.
 *
 * @param {{running: number, action: number, done: number}} counts The server's counts.
 * @param {string} chip The chip.
 * @return {number} The count.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t03
 */
export function chipCount(counts, chip) {
	const c = counts || {}
	const running = Number(c.running || 0)
	const action = Number(c.action || 0)
	const done = Number(c.done || 0)
	return (
		{ all: running + action + done, running: running + action, action, done }[
			chip
		] ?? 0
	)
}

/**
 * The days before the end date in which a card warns that the plan ends
 * (design.md: the end alert shows in the last 14 days; board Plannen).
 */
export const ENDING_SOON_DAYS = 14

/**
 * Whether a card warns that its plan ends: in the last 14 days, or after.
 *
 * @param {number|null} days Whole days left, null without an end date.
 * @return {boolean} True when the warning shows.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t10
 */
export function endingSoon(days) {
	return typeof days === 'number' && days <= ENDING_SOON_DAYS
}

/**
 * "Loopt over 12 dagen af": how a card says how long the plan has left.
 *
 * @param {number|null} days Whole days left, null without an end date.
 * @param {Record<string, string>} words The words.
 * @return {string} The line, or ''.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t03
 */
export function daysLine(days, words) {
	if (typeof days !== 'number') {
		return ''
	}
	if (days < 0) {
		return words.ended
	}
	if (days === 0) {
		return words.endsToday
	}
	return days === 1 ? words.endsOne : fill(words.endsIn, { days })
}

/**
 * The words of a participant on the plan page: "U, maker van het plan".
 *
 * @param {{displayName: string, isOwner: boolean, ref: string}} person The participant.
 * @param {string} viewer The viewer's subject reference.
 * @param {Record<string, string>} words The words.
 * @return {string} The line.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t04
 */
export function personLine(person, viewer, words) {
	const name = person.ref === viewer ? words.you : person.displayName
	return person.isOwner ? `${name}, ${words.maker}` : name
}

/**
 * "Mark Jansen", "u en Piet de Boer", "Piet, Kees en u": names in a sentence.
 *
 * @param {Array<string>} names The names.
 * @param {Record<string, string>} words The words.
 * @return {string} The list.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t10
 */
export function nameList(names, words) {
	const list = (Array.isArray(names) ? names : []).filter((name) => name !== '')
	if (list.length < 2) {
		return list.join('')
	}
	return `${list.slice(0, -1).join(', ')} ${words.and} ${list[list.length - 1]}`
}

/**
 * The line under a plan's title (board Plan): "Gemaakt door u op 1 september
 * 2026", "Gedeeld met Mark Jansen", "Laatst gewijzigd 6 oktober 2026 door
 * Mark Jansen". A part without its data is left out; a change of the plan
 * itself names nobody.
 *
 * @param {object} plan The plan view: `role`, `participants` and `history`.
 * @param {string} viewer The viewer's subject reference.
 * @param {Record<string, string>} words The words.
 * @param {(value: string) => string} dateOf Writes a date in words, '' when it does not parse.
 * @return {Array<string>} The parts, in order.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t10
 */
export function metaParts(plan, viewer, words, dateOf) {
	const people = Array.isArray(plan?.participants) ? plan.participants : []
	const history = plan?.history || {}
	const owner = people.find((person) => person.isOwner) || null
	const nameOf = (person) => (person.ref === viewer ? words.youObject : person.displayName)
	const parts = []

	let maker = owner ? nameOf(owner) : ''
	if (plan?.role === 'owner') {
		maker = words.youObject
	}
	const made = dateOf(history.createdAt || '')
	if (maker !== '') {
		parts.push(fill(made !== '' ? words.madeOn : words.made, { name: maker, date: made }))
	}

	const shared = nameList(people.filter((person) => !person.isOwner).map(nameOf), words)
	if (shared !== '') {
		parts.push(fill(words.sharedWith, { names: shared }))
	}

	const changed = dateOf(history.changedAt || '')
	if (changed !== '') {
		const by = String(history.changedBy || '')
		parts.push(fill(by !== '' ? words.changedOn : words.changed, { date: changed, name: by }))
	}
	return parts
}

/**
 * "Versie 2, nieuwste": the version line of a file on the plan page.
 *
 * @param {{version: number}} file The version.
 * @param {boolean} newest Whether it is the newest version.
 * @param {Record<string, string>} words The words.
 * @return {string} The line.
 *
 * @spec openspec/changes/shared-plans-with-a-caseworker/tasks.md#t04
 */
export function versionLine(file, newest, words) {
	const line = fill(words.version, { version: Number(file?.version) || 1 })
	return newest ? `${line}, ${words.newest}` : line
}
