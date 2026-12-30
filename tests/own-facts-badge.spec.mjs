/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-facts-may-open-with-a-badge-req-cdo-020
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import { factBadge } from '../src/site/widgets/nlOwnFacts/badge.js'

const BADGE = {
	field: 'paymentTermDays',
	title: '{value} dagen betaaltermijn',
	titles: { en: '{value}-day payment term' },
	text: 'Afgesproken in {contractNumber}. Standaard is 14 dagen.',
}
const ITEMS = [
	{ key: 'paymentTermDays', value: '30 dagen na de factuurdatum' },
	{ key: 'pipelinq:clientContracts:contractNumber', value: 'CON-2024-031' },
]

test('the badge holds the value and fills in the facts', () => {
	assert.deepEqual(factBadge({ badge: BADGE, record: { paymentTermDays: 30 }, items: ITEMS, language: 'nl' }), {
		value: '30',
		title: '30 dagen betaaltermijn',
		text: 'Afgesproken in CON-2024-031. Standaard is 14 dagen.',
	})
})

test('the badge takes the words of the page language', () => {
	assert.equal(
		factBadge({ badge: BADGE, record: { paymentTermDays: 30 }, items: ITEMS, language: 'en' }).title,
		'30-day payment term',
	)
})

test('an unknown placeholder stays as written', () => {
	const badge = { field: 'paymentTermDays', title: '{value} {nothere}' }
	assert.equal(
		factBadge({ badge: badge, record: { paymentTermDays: 14 }, items: [], language: 'nl' }).title,
		'14 {nothere}',
	)
})

test('no value, no record or no badge draws nothing', () => {
	assert.equal(factBadge({ badge: BADGE, record: { paymentTermDays: '' }, items: ITEMS, language: 'nl' }), null)
	assert.equal(factBadge({ badge: BADGE, record: { paymentTermDays: null }, items: ITEMS, language: 'nl' }), null)
	assert.equal(factBadge({ badge: BADGE, record: {}, items: ITEMS, language: 'nl' }), null)
	assert.equal(factBadge({ badge: BADGE, record: null, items: ITEMS, language: 'nl' }), null)
	assert.equal(factBadge({ badge: null, record: { paymentTermDays: 30 }, items: ITEMS, language: 'nl' }), null)
})

test('both invoices pages open Betaalafspraken with the term badge', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const pages = site.pages.filter((page) => page.route === '/documenten/facturen')
	assert.equal(pages.length, 2)
	for (const page of pages) {
		const terms = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlOwnFacts',
		)
		assert.equal(terms.props.badge.field, 'paymentTermDays')
		assert.match(terms.props.badge.title, /\{value\}/u)
		assert.match(terms.props.badge.text, /\{contractNumber\}/u)
	}
})
