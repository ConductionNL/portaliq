#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// greeting-intro-and-organisation.spec.mjs: the greeting line's bold values
// and the organisation button under it (greeting-intro-and-organisation-chooser).
//
// Usage:
//   node --test tests/greeting-intro-and-organisation.spec.mjs
//
// @spec openspec/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { greetingCountsFor, greetingLinePartsFor, greetingOrganisationFor } from '../src/site/components/mijn/greeting.js'

const session = {
	organisationName: 'Bakkerij De Gouden Korst',
	organisationFacts: { kvkNumber: '90412736' },
}
const line = 'Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736.'

test('a named value is set apart in bold, the rest stays plain', () => {
	assert.deepEqual(greetingLinePartsFor(line, session, ['organisationName']), [
		{ text: 'Je bent ingelogd voor ', strong: false },
		{ text: 'Bakkerij De Gouden Korst', strong: true },
		{ text: ', KVK-nummer 90412736.', strong: false },
	])
})

test('two named values both turn bold, in line order', () => {
	const parts = greetingLinePartsFor(line, session, ['kvkNumber', 'organisationName'])
	assert.deepEqual(parts.filter((part) => part.strong).map((part) => part.text), ['Bakkerij De Gouden Korst', '90412736'])
	assert.equal(parts.map((part) => part.text).join(''), line)
})

test('without names, or with a name the session lacks, the line is one plain part', () => {
	assert.deepEqual(greetingLinePartsFor(line, session, []), [{ text: line, strong: false }])
	assert.deepEqual(greetingLinePartsFor(line, session, ['legalForm']), [{ text: line, strong: false }])
	assert.deepEqual(greetingLinePartsFor('', session, ['organisationName']), [])
})

test('the organisation button is filled from the session, in the page language', () => {
	const organisation = {
		label: 'Organisatie: {organisationName}, eigenaar',
		labels: { en: 'Organisation: {organisationName}, owner' },
		route: '/mijn/details',
	}
	assert.deepEqual(greetingOrganisationFor(organisation, session, 'nl'), {
		label: 'Organisatie: Bakkerij De Gouden Korst, eigenaar',
		route: '/mijn/details',
	})
	assert.equal(greetingOrganisationFor(organisation, session, 'en-GB').label, 'Organisation: Bakkerij De Gouden Korst, owner')
})

test('no button without a label, an in-site route or a value', () => {
	assert.equal(greetingOrganisationFor(null, session, 'nl'), null)
	assert.equal(greetingOrganisationFor({ label: 'Organisatie', route: 'https://example.org' }, session, 'nl'), null)
	assert.equal(greetingOrganisationFor({ label: 'Organisatie: {organisationName}', route: '/mijn' }, {}, 'nl'), null)
})

// The counted sentence after the line (greetingCounts, board kvk/PtHome).
const clauses = [
	{ count: 'closedToday', one: 'je inschrijving is vandaag afgerond', other: '{count} zaken zijn vandaag afgerond', labels: { en: { one: 'your registration was completed today', other: '{count} cases were completed today' } } },
	{ count: 'yourTurn', one: 'één zaak wacht op jou', other: '{count} zaken wachten op jou', labels: { en: { one: 'one case is waiting for you', other: '{count} cases are waiting for you' } } },
]
const today = new Date(2026, 11, 3, 9, 30)
const collection = { turnField: 'turn', closedField: 'closedAt' }
const yourTurn = ['applicant']
const boardRows = [
	{ id: 'HR-2026-0412', closedAt: '2026-12-03T08:10:00', endDate: '2026-12-03' },
	{ id: 'HR-2026-0431', turn: 'applicant' },
	{ id: 'B-2026-88102', turn: 'handler' },
]

test("the board's cases say: registration closed today and one case waits on you", () => {
	assert.equal(
		greetingCountsFor(clauses, { rows: boardRows, collection, yourTurn, today }, 'nl'),
		'Je inschrijving is vandaag afgerond en één zaak wacht op jou.',
	)
})

test('the sentence follows the page language and its list joining', () => {
	assert.equal(
		greetingCountsFor(clauses, { rows: boardRows, collection, yourTurn, today }, 'en-GB'),
		'Your registration was completed today and one case is waiting for you.',
	)
})

test('more than one takes the plural with the number', () => {
	const rows = [{ turn: 'applicant' }, { turn: 'applicant' }, { turn: 'applicant', closedAt: '2026-11-01' }]
	assert.equal(greetingCountsFor(clauses, { rows, collection, yourTurn, today }, 'nl'), '2 zaken wachten op jou.')
})

test('a count of zero leaves its clause out; none leaves no sentence', () => {
	const closedYesterday = [{ closedAt: '2026-12-02', endDate: '2026-12-02' }, { turn: 'handler' }]
	assert.equal(greetingCountsFor(clauses, { rows: closedYesterday, collection, yourTurn, today }, 'nl'), '')
	assert.equal(greetingCountsFor(clauses, { rows: [], collection, yourTurn, today }, 'nl'), '')
	assert.equal(greetingCountsFor([], { rows: boardRows, collection, yourTurn, today }, 'nl'), '')
	assert.equal(greetingCountsFor(null, { rows: boardRows, collection, yourTurn, today }, 'nl'), '')
})

test('a closed case never counts as waiting, and an unknown count says nothing', () => {
	const rows = [{ _closed: true, turn: 'applicant', endDate: '2026-12-01' }]
	assert.equal(greetingCountsFor(clauses, { rows, collection, yourTurn, today }, 'nl'), '')
	assert.equal(greetingCountsFor([{ count: 'everything', one: 'alles' }], { rows: boardRows, collection, yourTurn, today }, 'nl'), '')
})

// Board rijkshuisstijl/PtOverview: "U heeft 2 nieuwe berichten en 1 zaak die op u wacht."
const ministryClauses = [
	{ count: 'unread', one: 'u heeft {count} nieuw bericht', other: 'u heeft {count} nieuwe berichten', labels: { en: { one: 'you have {count} new message', other: 'you have {count} new messages' } } },
	{ count: 'yourTurn', one: '{count} zaak die op u wacht', other: '{count} zaken die op u wachten', labels: { en: { one: '{count} case waiting for you', other: '{count} cases waiting for you' } } },
]

test('unread counts the messages handed in, beside the cases that wait', () => {
	const rows = [{ turn: 'applicant' }, { turn: 'handler' }]
	assert.equal(
		greetingCountsFor(ministryClauses, { rows, collection, yourTurn, today, unread: 2 }, 'nl'),
		'U heeft 2 nieuwe berichten en 1 zaak die op u wacht.',
	)
	assert.equal(
		greetingCountsFor(ministryClauses, { rows, collection, yourTurn, today, unread: 1 }, 'en'),
		'You have 1 new message and 1 case waiting for you.',
	)
})

test('no unread messages, or none handed in, leaves the unread clause out', () => {
	const rows = [{ turn: 'applicant' }]
	assert.equal(greetingCountsFor(ministryClauses, { rows, collection, yourTurn, today, unread: 0 }, 'nl'), '1 zaak die op u wacht.')
	assert.equal(greetingCountsFor(ministryClauses, { rows, collection, yourTurn, today }, 'nl'), '1 zaak die op u wacht.')
	assert.equal(greetingCountsFor(ministryClauses.slice(0, 1), { rows: [], unread: 'x' }, 'nl'), '')
	assert.equal(greetingCountsFor(ministryClauses.slice(0, 1), { unread: 3 }, 'nl'), 'U heeft 3 nieuwe berichten.')
})
