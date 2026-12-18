// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The words and rules of the plan pages (shared-plans-with-a-caseworker),
// in Dutch and English. Imports nothing, so the node specs run it as a plain
// script, and the words stay out of the site's shared catalogue.

import { readsEnglish } from '../../shared/readingLanguage.js'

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
		openMine: '{count}, waarvan {mine} voor u deze week',
		shared: 'Gedeeld',
		progress: '{done} van {total} acties klaar',
		open: 'Openen',
		back: 'Alle plannen',
		download: 'Download als PDF',
		alert: 'Dit plan loopt over {days} dagen af, op {date}',
		alertDetail:
			'Er staan nog {count} acties open. Verleng het plan met uw begeleider, of rond de acties af.',
		editGoal: 'Doel aanpassen',
		editPlan: 'Plan bewerken',
		messageTo: 'Stuur {name} een bericht',
		messageSent: 'Uw bericht is verstuurd. U vindt het gesprek onder Berichten.',
		planTitle: 'Titel van het plan',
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
		emptyPlanHint: 'U vult zelf het doel en de acties in.',
		templateActions: 'Vult het doel in en zet {count} acties klaar.',
		templateActionsOne: 'Vult het doel in en zet 1 actie klaar.',
		templateWeeks: 'Einddatum na {weeks} weken.',
		templateDays: 'Einddatum na {days} dagen.',
		startIntro:
			'Begin met een leeg plan of kies een voorbeeld. Een voorbeeld vult het doel en de eerste acties al in. U kunt alles daarna nog aanpassen.',
		startFootnote:
			'De voorbeelden zet de gemeente klaar. Een afgerond plan blijft een jaar zichtbaar onder "Afgerond".',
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
		addedBy: '{date}, {name}',
		chooseFile: 'Kies een bestand',
		madeOn: 'Gemaakt door {name} op {date}',
		made: 'Gemaakt door {name}',
		youObject: 'u',
		sharedWith: 'Gedeeld met {names}',
		and: 'en',
		changedOn: 'Laatst gewijzigd {date} door {name}',
		changed: 'Laatst gewijzigd {date}',
		roleBegeleider: 'begeleider',
		roleOrganisatie: 'organisatie',
		endNotice:
			'U krijgt een e-mail en een melding op uw overzicht als het plan of een actie bijna afloopt.',
		noticeSettings: 'Meldingen instellen',
		filesIntro: '{names} zien dezelfde bestanden en versies.',
		runningOne: '1 lopend plan.',
		runningMany: '{count} lopende plannen.',
		runningSplitOne: 'U maakte er {own} zelf, {shared} is met u gedeeld.',
		runningSplitMany: 'U maakte er {own} zelf, {shared} zijn met u gedeeld.',
		keepTitle: 'Plan bewaren',
		keepText:
			'Download het plan met doel, acties en notities als PDF, bijvoorbeeld voor een gesprek.',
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
		openMine: '{count}, {mine} of them yours this week',
		shared: 'Shared',
		progress: '{done} of {total} actions done',
		open: 'Open',
		back: 'All plans',
		download: 'Download as PDF',
		alert: 'This plan ends in {days} days, on {date}',
		alertDetail:
			'{count} actions are still open. Extend the plan with your caseworker, or finish the actions.',
		editGoal: 'Change the goal',
		editPlan: 'Edit the plan',
		messageTo: 'Send {name} a message',
		messageSent:
			'Your message has been sent. You find the conversation under Messages.',
		planTitle: 'Title of the plan',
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
		emptyPlanHint: 'You fill in the goal and the actions yourself.',
		templateActions: 'Fills in the goal and sets out {count} actions.',
		templateActionsOne: 'Fills in the goal and sets out 1 action.',
		templateWeeks: 'Ends after {weeks} weeks.',
		templateDays: 'Ends after {days} days.',
		startIntro:
			'Begin with an empty plan or choose an example. An example fills in the goal and the first actions. You can change everything afterwards.',
		startFootnote:
			'The municipality sets up the examples. A finished plan stays visible for a year under "Done".',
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
		addedBy: '{date}, {name}',
		chooseFile: 'Choose a file',
		madeOn: 'Made by {name} on {date}',
		made: 'Made by {name}',
		youObject: 'you',
		sharedWith: 'Shared with {names}',
		and: 'and',
		changedOn: 'Last changed {date} by {name}',
		changed: 'Last changed {date}',
		roleBegeleider: 'caseworker',
		roleOrganisatie: 'organisation',
		endNotice:
			'You get an e-mail and a notice on your overview when the plan or an action is about to end.',
		noticeSettings: 'Notification settings',
		filesIntro: '{names} see the same files and versions.',
		runningOne: '1 running plan.',
		runningMany: '{count} running plans.',
		runningSplitOne: 'You made {own} yourself, {shared} was shared with you.',
		runningSplitMany: 'You made {own} yourself, {shared} were shared with you.',
		keepTitle: 'Keep the plan',
		keepText:
			'Download the plan with its goal, actions and notes as a PDF, for a meeting for example.',
	},
}

/**
 * The words in a language; Dutch unless the locale is English.
 *
 * @param {string} locale The locale.
 * @return {Record<string, string>} The words.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t03
 */
export function planWords(locale) {
	return readsEnglish(locale) ? WORDS.en : WORDS.nl
}

/**
 * Fill `{name}` placeholders.
 *
 * @param {string} text The text.
 * @param {Record<string, string|number>} vars The values.
 * @return {string} The text.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t03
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t03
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t03
 */
export function chipCount(counts, chip) {
	const c = counts || {}
	const number = (key) => Number(c[key] || 0)
	const running = number('running')
	const action = number('action')
	const done = number('done')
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t03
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
export function metaParts(plan, viewer, words, dateOf) {
	const people = Array.isArray(plan?.participants) ? plan.participants : []
	const history = plan?.history || {}
	const dateAt = (key) => dateOf(history[key] || '')
	const nameOf = (person) =>
		person.ref === viewer ? words.youObject : person.displayName
	return [
		madePart(
			{
				name:
					plan?.role === 'owner' ? words.youObject : maker(people, nameOf),
				date: dateAt('createdAt'),
			},
			words,
		),
		sharedPart({ people, nameOf }, words),
		changedPart(
			{ date: dateAt('changedAt'), by: String(history.changedBy || '') },
			words,
		),
	].filter((part) => part !== '')
}

/**
 * The maker of the plan as the viewer reads the name, or ''.
 *
 * @param {Array<object>} people The participants, the maker marked `isOwner`.
 * @param {(person: object) => string} nameOf A participant's name as the viewer reads it.
 * @return {string} The name.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
function maker(people, nameOf) {
	const owner = people.find((person) => person.isOwner)
	return owner ? nameOf(owner) : ''
}

/**
 * "Gemaakt door u op 1 september 2026", or without the date.
 *
 * @param {{name: string, date: string}} made The maker ('' for none) and the day it was made, in words, or ''.
 * @param {Record<string, string>} words The words.
 * @return {string} The part, or ''.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
function madePart(made, words) {
	const { name, date } = made
	if (name === '') {
		return ''
	}
	return fill(date !== '' ? words.madeOn : words.made, { name, date })
}

/**
 * "Gedeeld met Mark Jansen": everyone in the plan but its maker.
 *
 * @param {{people: Array<object>, nameOf: (person: object) => string}} shared The participants and a participant's name as the viewer reads it.
 * @param {Record<string, string>} words The words.
 * @return {string} The part, or ''.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
function sharedPart(shared, words) {
	const names = nameList(
		shared.people.filter((person) => !person.isOwner).map(shared.nameOf),
		words,
	)
	return names === '' ? '' : fill(words.sharedWith, { names })
}

/**
 * "Laatst gewijzigd 6 oktober 2026 door Mark Jansen", or without the name.
 *
 * @param {{date: string, by: string}} change The day of the last change, in words, or '', and who made it, or ''.
 * @param {Record<string, string>} words The words.
 * @return {string} The part, or ''.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
function changedPart(change, words) {
	const { date, by } = change
	if (date === '') {
		return ''
	}
	return fill(by !== '' ? words.changedOn : words.changed, { date, name: by })
}

/**
 * The line under a participant's name in the panel (board Plan): "U, maker
 * van het plan", "Begeleider, Gemeente Zuiddrecht". The role and line come
 * from the viewer's own contact for that person; a plain contact has no
 * role word.
 *
 * @param {{ref: string, isOwner: boolean, role?: string, line?: string}} person The participant.
 * @param {string} viewer The viewer's subject reference.
 * @param {Record<string, string>} words The words.
 * @return {string} The line, or ''.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
export function personSub(person, viewer, words) {
	const roles = {
		begeleider: words.roleBegeleider,
		organisatie: words.roleOrganisatie,
	}
	const parts = [
		person?.ref === viewer ? words.you : '',
		person?.isOwner ? words.maker : '',
		roles[person?.role] || '',
		String(person?.line || ''),
	].filter((part) => part !== '')
	const line = parts.join(', ')
	return line.charAt(0).toUpperCase() + line.slice(1)
}

/**
 * "U en Mark Jansen zien dezelfde bestanden en versies.": who shares the
 * files (board Plan), the viewer first; '' for a plan of one person.
 *
 * @param {Array<{ref: string, displayName: string}>} participants The plan's people.
 * @param {string} viewer The viewer's subject reference.
 * @param {Record<string, string>} words The words.
 * @return {string} The line, or ''.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
export function filesIntro(participants, viewer, words) {
	const people = Array.isArray(participants) ? participants : []
	if (people.length < 2) {
		return ''
	}
	const me = people
		.filter((person) => person.ref === viewer)
		.map(() => words.youObject)
	const others = people
		.filter((person) => person.ref !== viewer)
		.map((person) => person.displayName)
	const names = nameList([...me, ...others], words)
	return fill(words.filesIntro, {
		names: names.charAt(0).toUpperCase() + names.slice(1),
	})
}

/**
 * "2 lopende plannen. U maakte er 1 zelf, 1 is met u gedeeld." (board
 * Plannen, design.md): the plans not done, split in own and shared. The
 * split shows only when both kinds are there.
 *
 * @param {Array<{state: string, role: string}>} plans The cards.
 * @param {Record<string, string>} words The words.
 * @return {string} The line, or '' without running plans.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
export function runningSummary(plans, words) {
	const running = (Array.isArray(plans) ? plans : []).filter(
		(plan) => plan.state !== 'done',
	)
	if (running.length === 0) {
		return ''
	}
	const own = running.filter((plan) => plan.role === 'owner').length
	const shared = running.length - own
	const count =
		running.length === 1
			? words.runningOne
			: fill(words.runningMany, { count: running.length })
	if (own === 0 || shared === 0) {
		return count
	}
	return `${count} ${fill(shared === 1 ? words.runningSplitOne : words.runningSplitMany, { own, shared })}`
}

/**
 * What a template sets up (board Plannen): "Vult het doel in en zet 5
 * acties klaar. Einddatum na 8 weken." The length reads in weeks when it is
 * whole weeks, else in days; a template without actions or length says less.
 *
 * @param {{actionCount?: number, durationDays?: number}} template A template.
 * @param {Record<string, string>} words The words.
 * @return {string} The line.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
export function templateHint(template, words) {
	return [
		...actionsPart(countOf(template?.actionCount), words),
		...lengthPart(countOf(template?.durationDays), words),
	].join(' ')
}

/**
 * @param {unknown} value A number or anything.
 * @return {number} The number, 0 when it is not one.
 */
function countOf(value) {
	return Number(value) || 0
}

/**
 * @param {number} count How many actions the template sets up.
 * @param {Record<string, string>} words The words.
 * @return {Array<string>} The phrase, or nothing without actions.
 */
function actionsPart(count, words) {
	if (count <= 0) {
		return []
	}
	return [
		count === 1
			? words.templateActionsOne
			: fill(words.templateActions, { count }),
	]
}

/**
 * @param {number} days The template's length in days.
 * @param {Record<string, string>} words The words.
 * @return {Array<string>} The phrase in weeks or days, or nothing without a length.
 */
function lengthPart(days, words) {
	if (days <= 0) {
		return []
	}
	return [
		days % 7 === 0
			? fill(words.templateWeeks, { weeks: days / 7 })
			: fill(words.templateDays, { days }),
	]
}

/**
 * "Versie 2, nieuwste": the version line of a file on the plan page.
 *
 * @param {{version: number}} file The version.
 * @param {boolean} newest Whether it is the newest version.
 * @param {Record<string, string>} words The words.
 * @return {string} The line.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
 */
export function versionLine(file, newest, words) {
	const line = fill(words.version, { version: Number(file?.version) || 1 })
	return newest ? `${line}, ${words.newest}` : line
}

/**
 * "184 kB": a file's size as the Plan board writes it after who added it;
 * '' for a file stored before sizes were kept.
 *
 * @param {number} bytes The size in bytes.
 * @param {string} locale The reader's locale; a decimal comma unless English.
 * @return {string} The size in kB, or in MB with one decimal from 1 MB on.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
export function sizeText(bytes, locale) {
	const size = Number(bytes) || 0
	if (size <= 0) {
		return ''
	}
	if (size < 1024 * 1024) {
		return `${Math.max(1, Math.round(size / 1024))} kB`
	}
	const megabytes = (size / (1024 * 1024)).toFixed(1)
	return `${readsEnglish(locale) ? megabytes : megabytes.replace('.', ',')} MB`
}

/**
 * Whether a file is drawn with the PDF icon (board Plan) or the plain file icon.
 *
 * @param {string} name The file name.
 * @return {boolean} True for a name ending in .pdf.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
 */
export function isPdf(name) {
	return /\.pdf$/i.test(String(name || ''))
}
