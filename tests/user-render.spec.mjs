// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A `user` column shows the person's initials beside the name (board
// conduction/PtTickets 'Behandelaar': "JB Jules Bakker"). The mark is
// decorative; a row without a name draws nothing.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-user-column-may-show-the-persons-initials-beside-the-name

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const collection = {
	id: 'clientRequests',
	columns: [
		{ field: 'title', label: 'Onderwerp' },
		{ field: 'handlerName', label: 'Behandelaar', render: 'user' },
	],
}

test('a user cell draws the initials beside the name, hidden from assistive technology', async () => {
	const html = await renderSfc(
		'src/site/components/collections/CollectionTable.vue',
		{
			collection,
			objects: [
				{
					id: 'a',
					title: 'Koppeling geeft 502',
					handlerName: 'Jules Bakker',
				},
				{ id: 'b', title: 'Extra opslag', handlerName: 'Support' },
				{ id: 'c', title: 'Nog niet opgepakt', handlerName: '' },
			],
			loading: false,
			t: (key) => key,
			locale: 'nl-NL',
		},
	)
	assert.match(
		html,
		/class="pq-collection-table__initials" aria-hidden="true">JB<\/span>\s*Jules Bakker/,
	)
	assert.match(html, /aria-hidden="true">S<\/span>\s*Support/)
	assert.equal(
		(html.match(/data-testid="collection-table-person"/g) || []).length,
		2,
	)
})

test('a user cell without a handler is empty: no mark, no person', async () => {
	const html = await renderSfc(
		'src/site/components/collections/CollectionTable.vue',
		{
			collection,
			objects: [
				{ id: 'a', title: 'Nog niet opgepakt', handlerName: '' },
				{ id: 'b', title: 'Ook nog niet', handlerName: null },
				{ id: 'c', title: 'Nooit gezet' },
			],
			loading: false,
			t: (key) => key,
			locale: 'nl-NL',
		},
	)
	assert.match(html, /Nog niet opgepakt/, 'the rows themselves are drawn')
	assert.doesNotMatch(html, /pq-collection-table__initials/)
	assert.doesNotMatch(html, /data-testid="collection-table-person"/)
})

test('the PHP normaliser keeps the user render', () => {
	const php = readFileSync(
		new URL(
			'../lib/Contribution/CollectionColumnsNormaliser.php',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(php, /'user'/)
})
