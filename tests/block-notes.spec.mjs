// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal's own note under a contributed block (blockNotes): the Mijn
// Zuidwaard maintenance contract under planninq's installations.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { blockNoteFor, lineParts, lineWords } from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const NOTE = {
	app: 'planninq',
	collection: 'clientInstallations',
	title: 'Onderhoudscontract',
	text: 'Na de oplevering kun je kiezen voor Basis of Zeker.',
	label: 'Vergelijk Basis en Zeker',
	route: '/onderhoudscontract',
	translations: {
		en: { title: 'Maintenance contract', text: 'After the handover you can choose.', label: 'Compare Basis and Zeker' },
	},
}

test('the note under its block, in Dutch', () => {
	assert.deepEqual(
		blockNoteFor([NOTE], { app: 'planninq', collection: 'clientInstallations' }, 'nl'),
		{
			title: 'Onderhoudscontract',
			text: 'Na de oplevering kun je kiezen voor Basis of Zeker.',
			label: 'Vergelijk Basis en Zeker',
			route: '/onderhoudscontract',
		},
	)
})

test('in English, also for en-GB', () => {
	for (const locale of ['en', 'en-GB']) {
		const note = blockNoteFor([NOTE], { app: 'planninq', collection: 'clientInstallations' }, locale)
		assert.equal(note.title, 'Maintenance contract')
		assert.equal(note.label, 'Compare Basis and Zeker')
	}
})

test('another app or another block gets no note', () => {
	assert.equal(blockNoteFor([NOTE], { app: 'pipelinq', collection: 'clientInstallations' }, 'nl'), null)
	assert.equal(blockNoteFor([NOTE], { app: 'planninq', collection: 'clientProjects' }, 'nl'), null)
	const anyApp = { ...NOTE, app: undefined }
	assert.ok(blockNoteFor([anyApp], { app: 'pipelinq', collection: 'clientInstallations' }, 'nl'))
})

test('no notes, no text, or a link that leaves the site', () => {
	assert.equal(blockNoteFor(null, { collection: 'clientInstallations' }, 'nl'), null)
	assert.equal(blockNoteFor([{ collection: 'x' }], { collection: 'x' }, 'nl'), null)
	const away = blockNoteFor([{ collection: 'x', text: 'A note.', label: 'Away', route: '//example.com' }], { collection: 'x' }, 'nl')
	assert.deepEqual(away, { title: '', text: 'A note.', label: '', route: '' })
})

test('Mijn Zuidwaard places the maintenance contract under the installations, nl and en', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-zuidwaard.json'))
	const [note] = site.portal.blockNotes
	// The shell serves link.label and link.route flat (PortalBlockNotes).
	const served = { ...note, label: note.link.label, route: note.link.route }
	const nl = blockNoteFor([served], { app: 'planninq', collection: 'clientInstallations' }, 'nl')
	assert.equal(nl.title, 'Onderhoudscontract')
	assert.match(nl.text, /€ 165/)
	assert.equal(nl.route, '/onderhoudscontract')
	assert.ok(site.pages.some((page) => page.route === '/onderhoudscontract'), 'the link opens a page of the site')
	const en = blockNoteFor([served], { app: 'planninq', collection: 'clientInstallations' }, 'en')
	assert.equal(en.label, 'Compare Basis and Zeker')
	for (const text of [nl.text, en.text, nl.title, en.title]) {
		assert.ok(!text.includes('—'), 'no em-dash')
	}
})

test('the page draws the note under a collection block or a detail card', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /<BlockNote\s+v-if="\s*\(\s*item.kind\s*===\s*'table'\s*\|\|\s*item.kind\s*===\s*'detail'(?:\s*\|\|\s*item.kind\s*===\s*'recordNotes')?,?\s*\)\s*&&\s*blockNote(?:Of|Under)\(\s*item,?\s*\)\s*"/)
	assert.match(page, /this\.portal\?\.blockNotes/)
	const shell = read('lib/Service/Cms/PortalOverviewShell.php')
	assert.match(shell, /'blockNotes'\s+=> \(new PortalBlockNotes\(\)\)->project/)
})

// A side-column note filled from the open record: the term card and who sees
// the case, as board rijkshuisstijl/PtCase draws them.
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record

const { asideNotesFor, noteForRecord, termValues, viewerValues } = await import('../src/site/components/mijn/blockNotes.js')

const CASE = {
	identifier: 'MVZ-2026-1187',
	termStartsAt: '2026-11-05',
	startDate: '2026-11-04T16:12:00+01:00',
	deadline: '2026-12-17',
	termNote: 'Vier weken, eenmaal verlengd met twee weken.',
	assignedGroupPublicName: 'Team Woo',
}

const TERM = {
	collection: 'mijnZaken',
	place: 'aside',
	fromRecord: true,
	title: 'Termijn',
	figure: 'Dag {termDay} van {termDays}',
	figureNote: 'uiterlijk {termUntil}',
	text: '{termNote}',
	term: { from: ['termStartsAt', 'startDate'], until: 'deadline' },
	translations: { en: { title: 'Term', figure: 'Day {termDay} of {termDays}', figureNote: 'by {termUntil}' } },
}

const WHO = {
	collection: 'mijnZaken',
	place: 'aside',
	fromRecord: true,
	display: 'rows',
	title: 'Wie ziet deze zaak',
	text: '{viewer} | verzoeker (u)\n{assignedGroupPublicName} | behandelaar\n{handlerName} | left out while empty',
}

const where = { app: 'dossiq', blocks: [{ type: 'steps', collection: 'mijnZaken' }] }

test('the term counts its days from the first filled start to the deadline', () => {
	const today = new Date(2026, 11, 2)
	assert.deepEqual(termValues(CASE, TERM.term, today, 'nl'), { termDay: '28', termDays: '42', termUntil: '17 december' })
	assert.equal(termValues({ ...CASE, termStartsAt: '' }, TERM.term, today, 'en').termDays, '43')
	// Held between day 1 and the last day; no dates, no term.
	assert.equal(termValues(CASE, TERM.term, new Date(2027, 0, 9), 'nl').termDay, '42')
	assert.equal(termValues(CASE, TERM.term, new Date(2026, 9, 1), 'nl').termDay, '1')
	assert.deepEqual(termValues({ deadline: '2026-12-16' }, TERM.term, today, 'nl'), {})
	// A case that has ended has no running term.
	const ends = { ...TERM.term, endedField: 'isFinalStatus' }
	assert.deepEqual(termValues({ ...CASE, isFinalStatus: true }, ends, today, 'nl'), {})
	assert.equal(termValues({ ...CASE, isFinalStatus: false }, ends, today, 'nl').termDay, '28')
	assert.deepEqual(termValues({ ...CASE, deadline: '2026-11-01' }, TERM.term, today, 'nl'), {})
})

test('the term card in Dutch and English', () => {
	const today = new Date(2026, 11, 2)
	const [nl] = asideNotesFor([TERM], where, 'nl')
	assert.deepEqual(noteForRecord(nl, CASE, { locale: 'nl', today }), {
		title: 'Termijn',
		text: 'Vier weken, eenmaal verlengd met twee weken.',
		label: '',
		route: '',
		figure: 'Dag 28 van 42',
		figureNote: 'uiterlijk 17 december',
	})
	const [en] = asideNotesFor([TERM], where, 'en')
	const filled = noteForRecord(en, CASE, { locale: 'en', today })
	assert.equal(filled.title, 'Term')
	assert.equal(filled.figure, 'Day 28 of 42')
	assert.equal(filled.figureNote, 'by 17 December')
})

test('who sees the case: one row per line, a line without its value left out', () => {
	const [note] = asideNotesFor([WHO], where, 'nl')
	const filled = noteForRecord(note, CASE, { locale: 'nl', viewer: 'Esther van Dam' })
	assert.deepEqual(filled.rows, [
		{ head: 'Esther van Dam', sub: 'verzoeker (u)' },
		{ head: 'Team Woo', sub: 'behandelaar' },
	])
	assert.equal(filled.lines, undefined)
})

test('no record, or nothing left to show, draws no note; a plain note is untouched', () => {
	const [note] = asideNotesFor([WHO], where, 'nl')
	assert.equal(noteForRecord(note, null, {}), null)
	assert.equal(noteForRecord(note, { identifier: 'x' }, {}), null)
	const plain = { title: 'Uw rechten', text: 'Een.\nTwee.', label: '', route: '', lines: ['Een.', 'Twee.'] }
	assert.equal(noteForRecord(plain, null, {}), plain)
	// A note that is not filled from the record keeps no figure, rows or term.
	const [unfilled] = asideNotesFor([{ ...TERM, fromRecord: undefined }], where, 'nl')
	assert.equal(unfilled.figure, undefined)
	assert.equal(unfilled.term, undefined)
})

test('the page fills its side-column notes from the open record', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /noteForRecord\(note, this\.activeRecord/)
	const component = read('src/site/components/mijn/BlockNote.vue')
	assert.match(component, /note\.figure/)
	assert.match(component, /note\.rows/)
})

test('the ministry portal draws Termijn and Wie ziet deze zaak beside the case, nl and en', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const titles = site.portal.blockNotes.filter((note) => note.place === 'aside').map((note) => note.title)
	assert.deepEqual(titles, ['Termijn', 'Wie ziet deze zaak', 'Uw rechten', 'Uw gegevens', 'Machtigingen', 'Instellingen'])
	// The case page draws its three; the overview's three stand beside its cases block.
	assert.deepEqual(asideNotesFor(site.portal.blockNotes, where, 'nl').map((note) => note.title), ['Termijn', 'Wie ziet deze zaak', 'Uw rechten'])
	const overview = asideNotesFor(site.portal.blockNotes, { app: 'dossiq', blocks: [{ type: 'cases', collection: 'mijnZaken' }] }, 'en')
	assert.deepEqual(overview.map((note) => note.title), ['Your details', 'Authorisations', 'Settings'])
	assert.deepEqual(noteForRecord(overview[0], null, { locale: 'en', viewer: 'Esther van Dam' }).terms, [{ term: 'Name', value: 'Esther van Dam' }])
	assert.deepEqual(noteForRecord(overview[0], null, { locale: 'en', viewer: 'Esther van Dam', address: 'Populierenlaan 22, 2595 AB Den Haag' }).terms, [
		{ term: 'Name', value: 'Esther van Dam' },
		{ term: 'Address', value: 'Populierenlaan 22, 2595 AB Den Haag' },
	])
	const [term, who] = asideNotesFor(site.portal.blockNotes, where, 'en')
	const today = new Date(2026, 11, 2)
	const record = { ...CASE, isFinalStatus: false }
	assert.equal(noteForRecord(term, record, { locale: 'en', today }).figure, 'Day 28 of 42')
	assert.deepEqual(noteForRecord(who, record, { locale: 'en', viewer: 'Esther van Dam' }).rows[0], { head: 'Esther van Dam', sub: 'requester (you)' })
	assert.equal(noteForRecord(term, { ...record, isFinalStatus: true }, { locale: 'nl', today }).figure, undefined)
	for (const note of site.portal.blockNotes) {
		assert.ok(!JSON.stringify(note).includes('—'), 'no em-dash')
	}
})

test('a side-column note without a record names the viewer and draws its lines as terms (board rijkshuisstijl/PtOverview)', () => {
	const [details] = asideNotesFor(
		[
			{
				collection: 'mijnZaken',
				type: 'cases',
				place: 'aside',
				display: 'terms',
				title: 'Uw gegevens',
				text: 'Naam | {viewer}\nUit de Basisregistratie Personen.',
				link: { label: 'Alle gegevens', route: '/mijn/details' },
				label: 'Alle gegevens',
				route: '/mijn/details',
			},
		],
		{ app: 'dossiq', blocks: [{ type: 'cases', collection: 'mijnZaken' }] },
		'nl',
	)
	assert.equal(details.display, 'terms')
	const filled = noteForRecord(details, null, { locale: 'nl', viewer: 'Esther van Dam' })
	assert.deepEqual(filled.terms, [{ term: 'Naam', value: 'Esther van Dam' }])
	assert.equal(filled.text, 'Uit de Basisregistratie Personen.')
	assert.equal(filled.route, '/mijn/details')
	assert.equal(filled.lines, undefined)

	// Without a name the term is left out; the sentence stays.
	const anonymous = noteForRecord(details, null, { locale: 'nl', viewer: '' })
	assert.deepEqual(anonymous.terms, [])
	assert.equal(anonymous.text, 'Uit de Basisregistratie Personen.')
})

test('a plain note without a placeholder or display comes back as it is', () => {
	const note = { title: 'Machtigingen', text: 'Bepaal wie uw zaken mag inzien.', label: '', route: '' }
	assert.equal(noteForRecord(note, null, { viewer: 'Esther van Dam' }), note)
})

// Board rijkshuisstijl/PtOverview's Machtigingen: "U handelt ook namens
// **uw vader, J. van Dam**", from the mandates the person holds.
test('a side-column note names whom the person acts for, in bold, and reads its emptyText without a mandate', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const where = { app: 'dossiq', blocks: [{ type: 'cases', collection: 'mijnZaken' }] }
	// As the shell serves them: the link's label and route on the note.
	const served = site.portal.blockNotes.map((note) => ({ ...note, label: note.link?.label, route: note.link?.route }))
	const pick = (locale) =>
		asideNotesFor(served, where, locale).find((note) => note.route === '/mijn/access')

	const nl = pick('nl')
	assert.deepEqual(nl.emphasis, ['mandates'])
	const held = noteForRecord(nl, null, { locale: 'nl', viewer: 'Esther van Dam', mandates: ['J. van Dam'] })
	assert.equal(held.text, 'U handelt ook namens J. van Dam. Kies boven in het menu voor wie u kijkt.')
	assert.deepEqual(held.parts, [
		{ text: 'U handelt ook namens ' },
		{ text: 'J. van Dam', strong: true },
		{ text: '. Kies boven in het menu voor wie u kijkt.' },
	])
	assert.equal(held.label, 'Machtigingen beheren')
	assert.equal(held.emptyText, undefined)

	const none = noteForRecord(nl, null, { locale: 'nl', viewer: 'Esther van Dam', mandates: [] })
	assert.equal(none.text, 'Bepaal wie uw zaken mag inzien of namens u mag regelen.')
	assert.equal(none.parts, undefined)
	assert.equal(none.route, '/mijn/access')

	const en = noteForRecord(pick('en'), null, { locale: 'en', viewer: 'Esther van Dam', mandates: ['J. van Dam', 'Bakkerij Lindelaan B.V.'] })
	assert.equal(en.text, 'You also act on behalf of J. van Dam and Bakkerij Lindelaan B.V.. Choose at the top of the menu whose view you see.')
	assert.equal(en.parts[1].text, 'J. van Dam and Bakkerij Lindelaan B.V.')
})

test('the mandates read as one list in the page language, each label once', () => {
	assert.deepEqual(viewerValues(' Esther ', ['J. van Dam', ' ', 'J. van Dam', 'Bakkerij Lindelaan B.V.'], 'nl'), {
		viewer: 'Esther',
		mandates: 'J. van Dam en Bakkerij Lindelaan B.V.',
		address: '',
		bsn: '',
	})
	assert.equal(viewerValues('', null, 'en').mandates, '')
})

test('a note without emptyText whose every line is left out draws nothing', () => {
	const note = { title: 'Machtigingen', text: 'U handelt ook namens {mandates}.', label: '', route: '' }
	assert.equal(noteForRecord(note, null, { viewer: 'Esther van Dam', mandates: [] }), null)
})

test('the page passes the mandates held to its side-column notes, and the note draws the bold parts', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /actingFor\.mandates/)
	assert.match(page, /noteForRecord\(note, this\.activeRecord, \{\s*locale: this\.lang,\s*viewer,\s*mandates,/)
	assert.match(read('src/site/components/mijn/BlockNote.vue'), /<strong\s*v-if="\s*part\.strong\s*"/)
})

// Uw gegevens names the registered address (board rijkshuisstijl/PtOverview).
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-name-whom-the-person-acts-for

const { notesAsk } = await import('../src/site/components/mijn/blockNotes.js')
const { addressLine } = await import('../src/site/pages/e/registeredDetails.js')

test('an overview note fills {address} from the registered details and drops the line without one', () => {
	const note = { place: 'aside', display: 'terms', title: 'Uw gegevens', text: 'Naam | {viewer}\nAdres | {address}\nUit de BRP.' }
	const answer = {
		available: true,
		kind: 'person',
		person: { name: 'Esther van Dam', address: { street: 'Populierenlaan', number: '22', postcode: '2595 AB', city: 'Den Haag' } },
	}
	const address = addressLine(answer)
	assert.equal(address, 'Populierenlaan 22, 2595 AB Den Haag')
	assert.deepEqual(noteForRecord(note, null, { locale: 'nl', viewer: 'Esther van Dam', address }).terms, [
		{ term: 'Naam', value: 'Esther van Dam' },
		{ term: 'Adres', value: 'Populierenlaan 22, 2595 AB Den Haag' },
	])
	const unavailable = addressLine({ available: false, reason: 'source_unavailable' })
	assert.equal(unavailable, '')
	assert.deepEqual(noteForRecord(note, null, { locale: 'nl', viewer: 'Esther van Dam', address: unavailable }).terms, [
		{ term: 'Naam', value: 'Esther van Dam' },
	])
	assert.equal(addressLine({ available: true, kind: 'company', company: {} }), '')
	assert.equal(addressLine(null), '')
	assert.equal(viewerValues('Esther', [], 'nl', ' Populierenlaan 22 ').address, 'Populierenlaan 22')
})

test('the page asks for the registered details only when a note shows {address}', () => {
	assert.equal(notesAsk([{ text: 'Naam | {viewer}' }], 'address'), false)
	assert.equal(notesAsk([{ text: 'Naam', translations: { en: { text: 'Address | {address}' } } }], 'address'), true)
	assert.equal(notesAsk(null, 'address'), false)
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	assert.equal(notesAsk(site.portal.blockNotes, 'address'), true)
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /notesAsk\(notes, 'address'\) \|\| notesAsk\(notes, 'bsn'\)/)
	assert.match(page, /address: this\.registeredAddress/)
	assert.match(page, /bsn: this\.registeredBsn/)
	assert.equal(notesAsk(site.portal.blockNotes, 'bsn'), true)
})

// Uw gegevens shows the BSN masked to its last four digits (Ruben, 5 Dec 2026:
// board rijkshuisstijl/PtOverview); the whole BSN never reaches the browser.
// @spec openspec/specs/registered-details/spec.md#requirement-a-resident-sees-their-own-brp-record-req-ird-001

const { maskedBsn } = await import('../src/site/pages/e/registeredDetails.js')

test('an overview note fills {bsn} with the masked BSN and drops the line without one', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const [details] = asideNotesFor(site.portal.blockNotes, { app: 'dossiq', blocks: [{ type: 'cases', collection: 'mijnZaken' }] }, 'nl')
	const answer = { available: true, kind: 'person', person: { name: 'Esther van Dam', bsnMasked: '****3021', address: {} } }
	const bsn = maskedBsn(answer)
	assert.equal(bsn, '****3021')
	assert.deepEqual(noteForRecord(details, null, { locale: 'nl', viewer: 'Esther van Dam', bsn, address: 'Populierenlaan 22, 2595 AB Den Haag' }).terms, [
		{ term: 'Naam', value: 'Esther van Dam' },
		{ term: 'BSN', value: '****3021' },
		{ term: 'Adres', value: 'Populierenlaan 22, 2595 AB Den Haag' },
	])
	assert.deepEqual(noteForRecord(details, null, { locale: 'nl', viewer: 'Esther van Dam' }).terms, [
		{ term: 'Naam', value: 'Esther van Dam' },
	])
	// Anything but four stars and four digits is never shown: a whole BSN that slipped through stays out.
	assert.equal(maskedBsn({ ...answer, person: { bsnMasked: '999993653' } }), '')
	assert.equal(maskedBsn({ available: false, reason: 'not_found' }), '')
	assert.equal(maskedBsn({ available: true, kind: 'company', company: {} }), '')
	assert.equal(maskedBsn(null), '')
})

// Board zuidwaard/PtAccount: under "Betalen en facturen" the direct-debit line,
// a note on shillinq's myBilling detail card, in both languages.
test('Mijn Zuidwaard notes the direct debit under the payment card', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-zuidwaard.json'))
	const served = site.portal.blockNotes.find((note) => note.collection === 'myBilling')
	assert.ok(served, 'a note on myBilling')
	const nl = blockNoteFor([served], { app: 'shillinq', collection: 'myBilling', type: 'detail' }, 'nl')
	assert.equal(nl.text, 'Een automatische incasso hoort bij een onderhoudscontract. Kies je na de oplevering voor Basis of Zeker, dan regel je hem daar.')
	assert.equal(nl.title, '')
	const en = blockNoteFor([served], { app: 'shillinq', collection: 'myBilling', type: 'detail' }, 'en')
	assert.match(en.text, /^A direct debit comes with a maintenance contract/)
	assert.equal(blockNoteFor([served], { app: 'shillinq', collection: 'myBilling', type: 'collection' }, 'nl'), null, 'only under the detail card')
})

// Board zuidwaard/PtAccount, Ruben's 5 Dec answer: the e-mail address stays out
// of the Contact card's change (security review H2), and a note under the card
// says how to change it instead, in both languages.
test('Mijn Zuidwaard says how to change the e-mail address under the Contact card', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-zuidwaard.json'))
	const served = site.portal.blockNotes.find((note) => note.collection === 'myContact')
	assert.ok(served, 'a note on myContact')
	const nl = blockNoteFor([served], { app: 'shillinq', collection: 'myContact', type: 'detail' }, 'nl')
	assert.equal(nl.text, 'Ander e-mailadres? Bel of mail ons, dan passen wij het aan.')
	assert.equal(nl.title, '')
	const en = blockNoteFor([served], { app: 'shillinq', collection: 'myContact', type: 'detail' }, 'en')
	assert.equal(en.text, 'Different e-mail address? Call or e-mail us and we change it for you.')
	assert.equal(blockNoteFor([served], { app: 'pipelinq', collection: 'myContact', type: 'detail' }, 'nl'), null, 'only under shillinq\'s card')
	assert.doesNotMatch(JSON.stringify(site), /bevestiging naar het oude/, 'the old e-mail change promise is gone')
})

// Board zuidwaard/PtAccount closes 'Machtigingen en toestemmingen' with what
// withdrawing means: a note on shillinq's myConsents rows, in both languages.
test('Mijn Zuidwaard notes what withdrawing does under the consents', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-zuidwaard.json'))
	const served = site.portal.blockNotes.find((note) => note.collection === 'myConsents')
	assert.ok(served, 'a note on myConsents')
	const nl = blockNoteFor([served], { app: 'shillinq', collection: 'myConsents', type: 'collection' }, 'nl')
	assert.equal(nl.text, 'Een machtiging die je intrekt, stopt vanaf dat moment. Wat al is aangevraagd, loopt door.')
	assert.equal(nl.title, '')
	const en = blockNoteFor([served], { app: 'shillinq', collection: 'myConsents', type: 'collection' }, 'en')
	assert.equal(en.text, 'An authorisation you withdraw stops from that moment. What has already been applied for continues.')
	assert.equal(blockNoteFor([served], { app: 'planninq', collection: 'myConsents' }, 'nl'), null, 'only under shillinq\'s block')
})

// Board rijkshuisstijl/PtCase "Uw rechten" links 'in gebreke stellen' and
// 'intrekken' inside its sentences: a note's line may hold links of its own.
test('a line may link in the site or open a call to action of the page', () => {
	assert.equal(lineParts('Een zin zonder link.'), null)
	assert.deepEqual(lineParts('Dan kunt u de organisatie [in gebreke stellen](/veelgestelde-vragen).'), [
		{ text: 'Dan kunt u de organisatie ' },
		{ text: 'in gebreke stellen', route: '/veelgestelde-vragen' },
		{ text: '.' },
	])
	assert.deepEqual(lineParts('U kunt uw verzoek op elk moment [intrekken](action:withdraw).'), [
		{ text: 'U kunt uw verzoek op elk moment ' },
		{ text: 'intrekken', action: 'withdraw' },
		{ text: '.' },
	])
	// A link out of the site, or an action that is no name, reads as its words.
	assert.deepEqual(lineParts('[weg](//example.com) en [ook](https://example.com) en [niet](action:1x)'), [
		{ text: 'weg' },
		{ text: ' en ' },
		{ text: 'ook' },
		{ text: ' en ' },
		{ text: 'niet' },
	])
	assert.equal(lineWords('op elk moment [intrekken](action:withdraw).'), 'op elk moment intrekken.')
})

test('the ministry portal links in gebreke stellen and intrekken in Uw rechten, nl and en', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const [, , rights] = asideNotesFor(site.portal.blockNotes, where, 'nl')
	assert.equal(rights.title, 'Uw rechten')
	const [late, , withdraw] = rights.lines.map(lineParts)
	assert.deepEqual(late[1], { text: 'in gebreke stellen', route: '/veelgestelde-vragen' })
	assert.deepEqual(withdraw[1], { text: 'intrekken', action: 'withdraw' })
	assert.equal(lineWords(rights.lines[2]), 'U kunt uw verzoek op elk moment intrekken.')
	const en = asideNotesFor(site.portal.blockNotes, where, 'en')[2]
	assert.deepEqual(lineParts(en.lines[0])[1], { text: 'notice of default', route: '/veelgestelde-vragen' })
	assert.deepEqual(lineParts(en.lines[2])[1], { text: 'withdraw', action: 'withdraw' })
	// The link lands on an answer about a late decision, in both languages.
	const faq = (route, locale) => site.pages.find((page) => page.route === route && page.locale === locale)
	const items = (page) => page.body.widgets.find((widget) => widget.widgetKey === 'nlAccordion').props.items.map((item) => item.title)
	assert.ok(items(faq('/veelgestelde-vragen', 'nl')).includes('Wat kan ik doen als een besluit te laat is?'))
	assert.ok(items(faq('/veelgestelde-vragen', 'en')).includes('What can I do when a decision is late?'))
})

test('a line\'s action opens what the case screen offers, also without its withdraw button', () => {
	const note = read('src/site/components/mijn/NoteInlineParts.vue')
	assert.match(note, /part\.action && offers\(part\.action\)/)
	assert.match(read('src/site/components/mijn/BlockNote.vue'), /<NoteInlineParts\s+:parts="parts"\s+:actions="actions"/)
	assert.match(note, /\$emit\('action', part\.action\)/)
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /@offers="caseOffers = \$event"/)
	assert.match(page, /actions: this\.openableActions/)
	assert.match(page, /this\.caseOffers\?\.\[action\]/)
	const screen = read('src/site/components/e/CitizenCase.vue')
	// The confirmation hangs on what may be withdrawn, not on the drawn button.
	assert.match(screen, /v-if="withdrawalOffer\.kind === 'button' && confirming"/)
	assert.match(screen, /\$emit\(\s*'offers',\s*kind\s*===\s*'button'\s*\?\s*\{\s*withdraw:\s*\(\s*,?\s*\)\s*=>\s*this\.openWithdraw\(\s*,?\s*\)\s*,?\s*\}\s*:\s*\{\s*,?\s*\},?\s*\)/)
})

// A note's button may open a form an action block keeps behind its button
// (board conduction/PtTickets: "Meld een storing" opens "Nieuw ticket").
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-person

const { noteActionOpens } = await import('../src/site/components/mijn/blockNotes.js')

test('a note action opens a head button first, then a form behind a button, else nothing', () => {
	assert.equal(noteActionOpens('replyToMessage', { head: ['replyToMessage'], forms: ['replyToMessage'] }), 'head')
	assert.equal(noteActionOpens('createRequest', { head: [], forms: ['createRequest'] }), 'form')
	assert.equal(noteActionOpens('createRequest', { head: ['other'], forms: [] }), '')
	assert.equal(noteActionOpens('', { head: [''], forms: [''] }), '')
	assert.equal(noteActionOpens('createRequest', null), '')
})

test('the page opens a form behind a button from a note, and the block opens it', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /item\.kind\s*===\s*'action'\s*&&\s*item\.block\?\.behindButton\s*===\s*true\s*&&\s*item\.block\?\.action/)
	assert.match(page, /noteActionOpens\(note\.action, this\.noteActionTargets\) !== ''/)
	assert.match(page, /noteActionOpens\(\s*action,\s*this\.noteActionTargets,?\s*\)\s*===\s*'form',?\s*\)\s*\{\s*this\.headPick\s*=\s*\{\s*key:\s*'',\s*action,/)
	assert.match(page, /:opening="\s*item\.kind\s*===\s*'cta'\s*\|\|\s*\(\s*item\.block\s*&&\s*item\.block\.behindButton,?\s*\)\s*\?\s*openingFor\(\s*item,?\s*\)\s*:\s*null\s*"/)
	const block = read('src/site/components/c/ActionBlock.vue')
	assert.match(block, /v-if="!block\.behindButton \|\| open"[^>]*ref="form"/)
})

// A side-column note may draw a live widget under its title (board
// commonground/PtTickets "Storingen en onderhoud": the environment's state).
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
test('an aside note keeps a public widget, by key and props', async () => {
	const { asideNotesFor, noteWidgetOf } = await import('../src/site/components/mijn/blockNotes.js')
	const note = {
		app: 'pipelinq',
		collection: 'clientRequests',
		type: 'collection',
		place: 'aside',
		title: 'Storingen en onderhoud',
		widget: { widgetKey: 'nlOwnHealth', props: { app: 'stackiq', collection: 'clientEnvironmentChecks', summaryOnly: true } },
	}
	const where = { app: 'pipelinq', blocks: [{ type: 'collection', collection: 'clientRequests' }] }
	const [shown] = asideNotesFor([note], where, 'nl')
	assert.deepEqual(shown.widget, {
		id: 'note-nlOwnHealth',
		widgetKey: 'nlOwnHealth',
		props: { app: 'stackiq', collection: 'clientEnvironmentChecks', summaryOnly: true },
	})
	assert.equal(shown.title, 'Storingen en onderhoud')
	// Without a widget the same note has no text and is not drawn.
	assert.deepEqual(asideNotesFor([{ ...note, widget: undefined }], where, 'nl'), [])
	// An editor-only or unknown-shaped key draws nothing.
	assert.equal(noteWidgetOf({ widget: { widgetKey: 'mijnCases' } }), null)
	assert.equal(noteWidgetOf({ widget: { widgetKey: '' } }), null)
	assert.equal(noteWidgetOf({ widget: ['nlOwnHealth'] }), null)
	assert.deepEqual(noteWidgetOf({ widget: { widgetKey: 'nlOwnChanges', props: [1] } }).props, {})
})

test('mijn-commonground puts the environment state under the tickets', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const note = site.portal.blockNotes.find((one) => one.title === 'Storingen en onderhoud')
	assert.ok(note, 'the note is configured')
	assert.equal(note.place, 'foot')
	assert.equal(note.collection, 'clientRequests')
	assert.equal(note.widget[0].widgetKey, 'nlOwnHealth')
	assert.equal(note.widget[0].props.summaryOnly, true)
	assert.equal(note.widget[1].widgetKey, 'nlOwnMaintenance')
	assert.equal(note.widget[1].props.collection, 'clientMaintenance')
	assert.equal(note.translations.en.title, 'Outages and maintenance')
})

test('the side column hands the note its widget', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.equal((page.match(/<AsideNoteList\n/g) || []).length, 2)
	const list = read('src/site/pages/collections/AsideNoteList.vue')
	assert.match(list, /<GridFreeWidget\s+v-for="widget in note\.widgets \|\| \[\]"/)
	assert.match(list, /:mijn="mijn"/)
	assert.match(read('src/site/components/mijn/BlockNote.vue'), /<slot \/>/)
})

// A live widget in a side note reads the signed-in visitor's rows: it gets the
// shell's data, as WidgetGrid hands it, so a signed-in visitor never sees
// "Log in om dit te zien." there (board commonground/PtStart "Storingen en onderhoud").
test('a side note hands its live widgets the signed-in data', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	// A free widget, the widgets of a note under a block, of a note inside its
	// block's card (`in: card`) and of a foot-row note; the two aside lists
	// through their shared props.
	assert.equal((page.match(/:mijn="mijnContext"/g) || []).length, 4)
	assert.equal((page.match(/v-bind="asideListProps"/g) || []).length, 2)
	assert.match(page, /mijn: this\.mijnContext/)
	// The side-column notes themselves read the visitor's own row for a chip
	// (aside-note-chip), and so do their widgets.
	const asideList = read('src/site/pages/collections/AsideNoteList.vue')
	assert.equal((asideList.match(/:mijn="mijn"/g) || []).length, 2)
	// The row-action dialog under a block takes one set of props, whichever block it sits under.
	assert.equal((page.match(/v-bind="rowActionStepProps\(item\)"/g) || []).length, 2)
	assert.match(page, /rowActionStepProps\(item\) \{\n\t\t\treturn \{\n\t\t\t\tpending: this\.pending,\n\t\t\t\tviewAction: item\.viewAction,/)
	assert.match(page, /mijnContext\(\) \{\n\t\t\treturn mijnContextOf\(this\)/)
	const free = read('src/site/pages/collections/GridFreeWidget.vue')
	assert.match(free, /SIGNED_IN_WIDGETS\.includes\(this\.widget\.widgetKey\)\n\t+\? \{ \.\.\.props, mijn: this\.mijn/)
})

// A side-column note may draw several live widgets in order (board
// commonground/PtTickets "Storingen en onderhoud": the state, then the next
// planned maintenance).
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-several-live-widgets
test('an aside note keeps a list of at most three widgets, in order', async () => {
	const { asideNotesFor, noteWidgetsOf } = await import('../src/site/components/mijn/blockNotes.js')
	const health = { widgetKey: 'nlOwnHealth', props: { summaryOnly: true } }
	const next = { widgetKey: 'nlOwnMaintenance', props: { app: 'stackiq', collection: 'clientMaintenance' } }
	const note = {
		app: 'pipelinq',
		collection: 'clientRequests',
		type: 'collection',
		place: 'aside',
		title: 'Storingen en onderhoud',
		widget: [health, { widgetKey: 'mijnCases' }, next],
	}
	const where = { app: 'pipelinq', blocks: [{ type: 'collection', collection: 'clientRequests' }] }
	const [shown] = asideNotesFor([note], where, 'nl')
	assert.deepEqual(shown.widgets.map((one) => one.widgetKey), ['nlOwnHealth', 'nlOwnMaintenance'])
	assert.equal(shown.widget.widgetKey, 'nlOwnHealth')
	// One widget still comes as a list of one.
	assert.deepEqual(noteWidgetsOf({ widget: health }).map((one) => one.id), ['note-nlOwnHealth'])
	// At most three; the same widget twice gets its own id.
	assert.deepEqual(
		noteWidgetsOf({ widget: [health, health, next, next] }).map((one) => one.id),
		['note-nlOwnHealth', 'note-nlOwnHealth-2', 'note-nlOwnMaintenance'],
	)
	assert.deepEqual(noteWidgetsOf({ widget: [] }), [])
	assert.deepEqual(noteWidgetsOf({}), [])
})

test('Mijn commonground.nu tickets: "Zelf oplossen" is three links to pages the site has (board commonground/PtTickets)', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const note = site.portal.blockNotes.find((n) => n.title === 'Zelf oplossen')
	assert.ok(note, 'the note is configured')
	assert.equal(note.app, 'pipelinq')
	assert.equal(note.collection, 'clientRequests')
	const pages = new Set(site.pages.map((page) => page.route))
	const areas = new Set(Object.keys(site.portal.residentMenu.labels).map((key) => `/mijn/${key.replace(':', '/')}`))
	for (const text of [note.text, note.translations.en.text]) {
		const lines = text.split('\n')
		assert.equal(lines.length, 3)
		for (const line of lines) {
			const parts = lineParts(line)
			assert.equal(parts.length, 1, line)
			assert.ok(parts[0].route, line)
			assert.ok(pages.has(parts[0].route) || areas.has(parts[0].route), `${parts[0].route} is a page of the site`)
		}
	}
	assert.equal(lineWords(note.text.split('\n')[0]), 'Een bestand terugzetten uit de back-up')
	assert.equal(lineWords(note.translations.en.text.split('\n')[2]), 'Turn an app on or off')
})

// A note's lines and its one-line text draw their links the same way: an
// in-site link, a button for a call to action the page offers, else words.
test('a note draws its inline links and offered actions, in its lines and its text', async () => {
	const { renderSfc } = await import('./support/render-sfc.mjs')
	const plain = (html) => html.replace(/<!--[\s\S]*?-->/g, '')
	const lines = plain(await renderSfc('src/site/components/mijn/BlockNote.vue', {
		note: { title: 'Uw rechten', lines: ['Lees [de regels](/regels).', 'U kunt [intrekken](action:withdraw).'] },
		actions: ['withdraw'],
	}))
	assert.match(lines, /<a class="utrecht-link" href="[^"]*regels[^"]*" data-testid="mijn-block-note-inline-link">de regels<\/a>/)
	assert.match(lines, /data-testid="mijn-block-note-inline-action">\s*intrekken\s*<\/button>/)
	const text = plain(await renderSfc('src/site/components/mijn/BlockNote.vue', {
		note: { title: 'Uw rechten', text: 'U kunt [intrekken](action:withdraw) of [lezen](/regels).' },
		actions: [],
	}))
	assert.doesNotMatch(text, /mijn-block-note-inline-action/, 'an action the page does not offer reads as words')
	assert.match(text, /U kunt intrekken of <a class="utrecht-link"[^>]*data-testid="mijn-block-note-inline-link">lezen<\/a>/)
})
