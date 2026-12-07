/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * My details drawn from the account's linked record (openspec
 * details-from-linked-record, board kvk/PtCompany): placeholders, dates and
 * lists filled from the record, empty rows and sections left out, the page
 * language, and the kvk site's own config read against a record shaped as
 * the kvk seed writes it.
 */
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	filledFrom,
	momentInWords,
	recordPage,
	sectionOf,
	textIn,
} from '../src/site/pages/e/recordDetails.js'

const record = {
	tradeName: 'Bakkerij De Gouden Korst',
	kvkNumber: '90412736',
	legalForm: 'Eenmanszaak',
	tradeNames: ['Bakkerij De Gouden Korst', 'De Gouden Korst Banket'],
	incorporatedOn: '2026-12-01',
	registeredOn: '2026-12-03',
	employees: 3,
	registrationChannel: 'Online via Mijn KVK, afgerond op KVK-kantoor Utrecht',
	establishments: [
		{ identifier: '990000412701', address: { street: 'Broodmarkt', houseNumber: '12', postcode: '3811 KX', place: 'Amersfoort' }, main: true, employees: 3, startedOn: '2026-12-01', postalAddress: 'Zelfde als het bezoekadres' },
	],
	pendingChange: { title: 'Nevenvestiging Marktplein 4, 3811 LP Amersfoort', reportedOn: '2026-12-01', caseReference: 'HR-2026-0431' },
	activityDescription: 'het bakken en verkopen van brood.',
	activityCodes: [
		{ code: '10.71', description: 'Vervaardiging van brood en vers banketbakkerswerk', note: 'Hoofdactiviteit', kind: 'Hoofdactiviteit', main: true },
		{ code: '47.24', description: 'Winkels in brood en banket', note: 'De winkel aan de Broodmarkt', kind: 'Nevenactiviteit', main: false },
	],
	officers: [{ name: 'Fenna Roelofs', role: 'Eigenaar', authority: 'Zelfstandig bevoegd', since: '2026-12-01' }],
	contactDetails: { phone: '033 123 45 67 (voorbeeldnummer)', email: 'info@degoudenkorst.example' },
	_updated: '2026-12-06T09:14:00',
	lastChangedAt: '2026-12-06T09:14:00',
}

test('placeholders read paths, lists, dates, lower case and initials', () => {
	assert.equal(filledFrom('{kvkNumber}', record), '90412736')
	assert.equal(filledFrom('{tradeNames}', record), 'Bakkerij De Gouden Korst\nDe Gouden Korst Banket')
	assert.equal(filledFrom('{incorporatedOn|date}', record, 'nl'), '1 december 2026')
	assert.equal(filledFrom('{officers.0.authority|lower}', record), 'zelfstandig bevoegd')
	assert.equal(filledFrom('{officers.0.name|initials}', record), 'FR')
	assert.equal(filledFrom('vestigingsnummer {establishments.0.identifier}', record), 'vestigingsnummer 990000412701')
})

test('a template whose every placeholder is empty is empty, fixed text alone stays', () => {
	assert.equal(filledFrom('Telefoon {contactDetails.website}', record), '')
	assert.equal(filledFrom('Geen. Een eenmanszaak deponeert geen jaarrekening.', record), 'Geen. Een eenmanszaak deponeert geen jaarrekening.')
})

test('the moment it changed reads today with the time, else the date', () => {
	const now = new Date('2026-12-06T15:00:00')
	assert.equal(momentInWords('2026-12-06T09:14:00', 'nl', now), 'vandaag, 09.14 uur')
	assert.equal(momentInWords('2026-12-03T09:14:00', 'nl', now), '3 december, 09.14 uur')
	assert.equal(momentInWords('2026-12-06T09:14:00', 'en', now), 'today, 09:14')
	assert.equal(momentInWords('', 'nl', now), '')
})

test('the moment it changed reads English, never Dutch, in a language the page does not carry', () => {
	const now = new Date('2026-12-06T15:00:00')
	assert.equal(momentInWords('2026-12-06T09:14:00', 'fr', now), 'today, 09:14')
	assert.equal(momentInWords('2026-12-03T09:14:00', 'de-DE', now), 'December 3, 09:14')
	assert.equal(momentInWords('2026-12-06T09:14:00', '', now), 'vandaag, 09.14 uur')
})

test('a text in the page language falls back to the default', () => {
	assert.equal(textIn({ title: 'Onderneming', titles: { en: 'Business' } }, 'title', 'en-GB'), 'Business')
	assert.equal(textIn({ title: 'Onderneming', titles: { en: 'Business' } }, 'title', 'nl'), 'Onderneming')
})

test('a section leaves out its empty rows, and an empty section is left out', () => {
	const section = sectionOf({
		title: 'Contactgegevens',
		rows: [{ label: 'Telefoon', value: '{contactDetails.phone}' }, { label: 'Website', value: '{contactDetails.website}' }],
	}, record, 'nl', new Date())
	assert.deepEqual(section.rows, [{ label: 'Telefoon', value: '033 123 45 67 (voorbeeldnummer)' }])
	assert.equal(sectionOf({ title: 'Leeg', rows: [{ label: 'Website', value: '{contactDetails.website}' }] }, record, 'nl', new Date()), null)
})

test('list items take their badge tone from a field or a fixed tone', () => {
	const activities = sectionOf({ title: 'Activiteiten', list: { path: 'activityCodes', code: '{code}', title: '{description}', badge: '{kind}', badgeTone: 'main' } }, record, 'nl', new Date())
	assert.deepEqual(activities.items.map((item) => [item.code, item.badge, item.tone]), [['10.71', 'Hoofdactiviteit', 'info'], ['47.24', 'Nevenactiviteit', 'done']])
	const people = sectionOf({ title: 'Eigenaar', people: { path: 'officers', mark: '{name|initials}', title: '{name}', badge: 'Dat ben jij', tone: 'info' } }, record, 'nl', new Date())
	assert.deepEqual(people.people[0], { code: '', mark: 'FR', title: 'Fenna Roelofs', text: '', badge: 'Dat ben jij', tone: 'info' })
})

test('without detailsRecord or a record there is no record page', () => {
	assert.equal(recordPage(null, record), null)
	assert.equal(recordPage({ title: '{tradeName}' }, null), null)
})

test('the kvk site draws Fenna\'s company as board kvk/PtCompany', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-kvk.json', import.meta.url), 'utf8'))
	const page = recordPage(site.portal.detailsRecord, record, 'nl', new Date('2026-12-06T15:00:00'))
	assert.equal(page.meta, 'Handelsregister · bijgewerkt vandaag, 09.14 uur')
	assert.equal(page.title, 'Bakkerij De Gouden Korst')
	assert.deepEqual(page.actions.map((action) => [action.label, action.tone]), [['Wijziging doorgeven', 'primary'], ['Uittreksel downloaden', 'secondary']])
	assert.deepEqual(page.main.map((section) => section.title), ['Onderneming', 'Vestiging', 'Activiteiten', 'Eigenaar en bevoegdheid'])
	assert.deepEqual(page.aside.map((section) => section.title), ['Contactgegevens', 'Andere registers', 'Wat je hier niet wijzigt', 'Wie gebruikt deze gegevens'])
	assert.equal(page.main[0].rows[2].value, 'Bakkerij De Gouden Korst\nDe Gouden Korst Banket')
	assert.equal(page.main[1].lead, 'Hoofdvestiging')
	assert.equal(page.main[1].leadMeta, 'vestigingsnummer 990000412701')
	assert.equal(page.main[1].rows[0].value, 'Broodmarkt 12\n3811 KX Amersfoort')
	assert.equal(page.main[0].rows[5].value, '3 (eigenaar meegeteld)')
	assert.deepEqual(page.main[2].items.map((item) => [item.code, item.title]), [['10.71', 'Vervaardiging van brood en vers banketbakkerswerk'], ['47.24', 'Winkels in brood en banket']])
	assert.equal(page.aside[0].rows[0].value, '033 123 45 67 (voorbeeldnummer)')
	assert.equal(page.main[1].notice.text, 'Doorgegeven op 1 december 2026 · HR-2026-0431 · verschijnt hier zodra KVK het bewijs van het adres heeft')
	assert.equal(page.main[3].people[0].text, 'Eigenaar sinds 1 december 2026 · zelfstandig bevoegd · woonadres niet openbaar')
	assert.equal(page.aside[3].tone, 'tint')
	const english = recordPage(site.portal.detailsRecord, record, 'en', new Date('2026-12-06T15:00:00'))
	assert.equal(english.main[0].title, 'Business')
})
