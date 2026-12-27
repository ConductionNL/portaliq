import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
import { test } from 'node:test'
import {
	figureCountsOf,
	figureShownOf,
	figuresIn,
} from '../src/site/components/mijn/figures.js'

const tickets = {
	key: 'tickets',
	label: 'Tickets',
	note: 'open tickets',
	notes: { en: 'open tickets' },
	noteCounted: 'open tickets, {waitingCount} wacht op jou',
	noteCounteds: { en: 'open tickets, {waitingCount} waiting on you' },
	counts: [{ field: 'status', values: ['awaiting_customer'], as: 'waitingCount' }],
	source: {
		app: 'pipelinq',
		collection: 'clientRequests',
		where: {
			field: 'status',
			in: ['new', 'open', 'in_progress', 'awaiting_customer'],
		},
	},
}

const rows = (statuses) => statuses.map((status) => ({ status }))

function shown(figure, statuses, locale = 'nl') {
	return figureShownOf(figuresIn([figure], locale)[0], {
		rowsBySource: { 'pipelinq:clientRequests': rows(statuses) },
		locale,
	})
}

test('the note names how many open tickets wait on the client', () => {
	const figure = shown(tickets, [
		'open',
		'in_progress',
		'new',
		'awaiting_customer',
		'closed',
	])
	assert.equal(figure.value, '4')
	assert.equal(figure.note, 'open tickets, 1 wacht op jou')
	assert.equal(
		shown(tickets, ['open', 'awaiting_customer'], 'en').note,
		'open tickets, 1 waiting on you',
	)
})

test('with nothing waiting the plain note stands', () => {
	assert.equal(shown(tickets, ['open', 'new']).note, 'open tickets')
})

test('a placeholder no count declares leaves the plain note', () => {
	const figure = { ...tickets, noteCounted: 'open tickets, {other} elders' }
	assert.equal(shown(figure, ['awaiting_customer']).note, 'open tickets')
})

test('a count that is not whole is left out, at most three are kept', () => {
	assert.deepEqual(figureCountsOf(null), [])
	assert.deepEqual(figureCountsOf([{ field: 'status', as: 'x' }]), [])
	const many = Array.from({ length: 5 }, (_, i) => ({
		field: 'status',
		values: ['a'],
		as: `c${i}`,
	}))
	assert.equal(figureCountsOf(many).length, 3)
})

test('mijn-commonground names the tickets that wait on the client', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const figures = JSON.stringify(site)
	assert.match(figures, /\{waitingCount\} wacht op jou/)
	assert.match(figures, /\{waitingCount\} waiting on you/)
})
