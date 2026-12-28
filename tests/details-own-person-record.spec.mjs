/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * My details drawn as the record page from a resident's own BRP record
 * (board frankendesk/PtMyData): rows that end in the register they come from
 * or a 'wijzig' link, the head's export and danger buttons, a list kept to
 * some items, the new formats, and Mijn Lindenmark's own config read against
 * the person answer as the server shapes it for Noor.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	filledFrom,
	recordPage,
	sectionOf,
} from '../src/site/pages/e/recordDetails.js'

const noor = {
	name: 'Noor Elin Lindqvist',
	birthDate: '1988-05-03',
	address: {
		street: 'Kastanjehof',
		number: '4',
		postcode: '1017KH',
		city: 'Lindenstad',
	},
	residentsAtAddress: null,
	bsnMasked: '****3731',
	family: [
		{ name: 'Ava Lindqvist', relation: 'child', birthYear: 2014 },
		{ name: 'Jonas Berg', relation: 'partner', birthYear: 1986 },
	],
	contact: { email: 'noor@voorbeeld.example', phone: '', language: 'nl' },
}

const now = new Date('2026-12-10T12:00:00')

test('the new formats: age, language, masked number and postcode', () => {
	assert.equal(filledFrom('{family.0.birthYear|age}', noor, 'nl', now), '12')
	assert.equal(
		filledFrom('{contact.language|language}', noor, 'nl', now),
		'Nederlands',
	)
	assert.equal(filledFrom('{contact.language|language}', noor, 'en', now), 'Dutch')
	assert.equal(filledFrom('{bsnMasked|masked}', noor, 'nl', now), '•••• 3731')
	assert.equal(
		filledFrom('{address.postcode|postcode}', noor, 'nl', now),
		'1017 KH',
	)
	assert.equal(filledFrom('{contact.phone}', noor, 'nl', now), '')
})

test('a row ends in its source line or its link, and the section says so', () => {
	const section = sectionOf(
		{
			title: 'Wat wij van u weten',
			rows: [
				{
					label: 'Naam',
					value: '{name}',
					meta: 'bevolkingsregister',
					metas: { en: 'population register' },
				},
				{
					label: 'E-mail',
					value: '{contact.email}',
					link: {
						label: 'wijzig',
						labels: { en: 'change' },
						route: '/mijn/account',
					},
				},
				{
					label: 'Telefoon',
					value: '{contact.phone}',
					link: { label: 'wijzig', route: '/mijn/account' },
				},
			],
			note: 'Gegevens uit een register wijzigt u niet hier.',
			noteTranslations: { en: 'You do not change register details here.' },
		},
		noor,
		'en',
		now,
	)
	assert.equal(section.rowEnds, true)
	assert.deepEqual(
		section.rows.map((row) => [
			row.value,
			row.meta || '',
			row.link?.label || '',
		]),
		[
			['Noor Elin Lindqvist', 'population register', ''],
			['noor@voorbeeld.example', '', 'change'],
		],
	)
	assert.equal(section.note, 'You do not change register details here.')
})

test('rows without an end keep two columns', () => {
	const section = sectionOf(
		{ title: 'Kort', rows: [{ label: 'Naam', value: '{name}' }] },
		noor,
		'nl',
		now,
	)
	assert.equal(section.rowEnds, false)
})

test('a list keeps only the items its where names', () => {
	const section = sectionOf(
		{
			title: 'Machtigingen',
			people: {
				path: 'family',
				where: { relation: 'child' },
				title: '{name}',
				text: 'ouderlijk gezag',
			},
		},
		noor,
		'nl',
		now,
	)
	assert.deepEqual(
		section.people.map((item) => item.title),
		['Ava Lindqvist'],
	)
})

test('the head asks for the export, links, and draws a danger button', () => {
	const page = recordPage(
		{
			columns: 'even',
			actions: [
				{
					label: 'Exporteren als bestand',
					do: 'exportAll',
					tone: 'secondary',
				},
				{ label: 'Verwijdering vragen', route: '/privacy', tone: 'danger' },
				{ label: 'Zonder doel' },
			],
			main: [],
		},
		noor,
		'nl',
		now,
	)
	assert.equal(page.columns, 'even')
	assert.deepEqual(
		page.actions.map((action) => [
			action.label,
			action.do,
			action.tone,
			action.route,
		]),
		[
			['Exporteren als bestand', 'exportAll', 'secondary', ''],
			['Verwijdering vragen', '', 'danger', '/privacy'],
		],
	)
})

test('Mijn Lindenmark draws Noor after board frankendesk/PtMyData', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-lindenmark.json', import.meta.url),
			'utf8',
		),
	)
	const config = site.portal.detailsRecord
	assert.equal(config.person, true)
	const page = recordPage(config, noor, 'nl', now)
	assert.equal(page.title, 'Mijn gegevens')
	assert.deepEqual(
		page.actions.map((action) => action.label),
		['Exporteren als bestand', 'Verbetering vragen', 'Verwijdering vragen'],
	)
	const known = page.main[0]
	assert.equal(known.title, 'Wat wij van u weten')
	assert.deepEqual(
		known.rows.map((row) => [row.label, row.value, row.meta || row.link?.label]),
		[
			['Naam', 'Noor Elin Lindqvist', 'bevolkingsregister'],
			['Geboortedatum', '3 mei 1988', 'bevolkingsregister'],
			['Persoonsnummer', '•••• 3731', 'bevolkingsregister'],
			['Adres', 'Kastanjehof 4, 1017 KH Lindenstad', 'bevolkingsregister'],
			['Gezin', 'Ava Lindqvist, dochter (12)', 'bevolkingsregister'],
			['E-mail', 'noor@voorbeeld.example', 'wijzig'],
			['Taal', 'Nederlands', 'wijzig'],
		],
	)
	assert.equal(page.aside[0].title, 'Machtigingen')
	assert.equal(page.aside[0].rows[0].value, 'Ava Lindqvist, uw dochter')
	const english = recordPage(config, noor, 'en', now)
	assert.equal(english.main[0].title, 'What we know about you')
	assert.equal(english.main[0].rows[4].value, 'Ava Lindqvist, daughter (12)')
	assert.equal(english.main[0].rows[0].meta, 'population register')
})

// registered-details REQ-IRD-007 'An empty contact row is left out': without a
// confirmed telephone number and a message language, Telefoon and Taal are not drawn.
test('an account without a telephone number and a language draws neither row', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-lindenmark.json', import.meta.url),
			'utf8',
		),
	)
	const bare = {
		...noor,
		contact: { email: 'noor@voorbeeld.example', phone: '', language: '' },
	}
	const labels = recordPage(
		site.portal.detailsRecord,
		bare,
		'nl',
		now,
	).main[0].rows.map((row) => row.label)
	assert.ok(labels.includes('E-mail'))
	assert.ok(!labels.includes('Telefoon'), 'no telephone row')
	assert.ok(!labels.includes('Taal'), 'no language row')
})
