// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The meter column on a ticket list and card (portal-contribution-contract,
// board conduction/PtTickets 'Afspraak'): a paused agreement draws its bar to
// its progress and reads its words; an empty agreement draws nothing in the
// cell and leaves the card's field out.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-column-may-draw-its-value-as-a-meter

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const collection = {
	id: 'clientRequests',
	columns: [
		{ field: 'title', label: 'Onderwerp' },
		{ field: 'agreement', label: 'Afspraak', render: 'meter' },
	],
	detail: { fields: ['title', 'agreement'] },
}

test('a paused agreement fills the cell bar to its progress and reads its words', async () => {
	const html = await renderSfc(
		'src/site/components/collections/CollectionTable.vue',
		{
			collection,
			objects: [
				{
					id: 'a',
					title: 'Wacht op klant',
					agreement: { progress: 55, paused: true },
				},
			],
			loading: false,
			t: (key) => key,
			locale: 'nl-NL',
		},
	)
	assert.match(html, /class="pq-meter__fill"[^>]*inline-size:\s*55%/)
	assert.match(html, /data-testid="meter-text">55%, gepauzeerd</)
})

test('an empty agreement leaves the cell empty and the card without the field', async () => {
	const table = await renderSfc(
		'src/site/components/collections/CollectionTable.vue',
		{
			collection,
			objects: [{ id: 'b', title: 'Zonder afspraak', agreement: {} }],
			loading: false,
			t: (key) => key,
			locale: 'nl-NL',
		},
	)
	assert.doesNotMatch(table, /data-testid="meter-value"/)
	const card = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection,
		row: { id: 'b', title: 'Zonder afspraak', agreement: {} },
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.doesNotMatch(card, /data-testid="meter-value"/)
	assert.doesNotMatch(card, /Afspraak/)
})
