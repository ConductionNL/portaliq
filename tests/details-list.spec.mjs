// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// @spec openspec/specs/registered-details/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { mountSfc } from './support/mount-sfc.mjs'

test('the details list draws one label and value row per detail', async () => {
	const w = await mountSfc('src/site/pages/e/DetailsList.vue', {
		rows: [
			{ label: 'Naam', value: 'Jan Jansen' },
			{ label: 'Geboortedatum', value: '1 januari 1980' },
		],
	})
	const rows = w.findAll((n) => n.props?.class === 'pq-details__row')
	assert.equal(rows.length, 2)
	assert.deepEqual(
		w.findAll((n) => n.tag === 'dt').map((n) => w.textOf(n)),
		['Naam', 'Geboortedatum'],
	)
	assert.deepEqual(
		w.findAll((n) => n.tag === 'dd').map((n) => w.textOf(n)),
		['Jan Jansen', '1 januari 1980'],
	)
})

test('the person and the company part both use the shared list and arrow', () => {
	const page = readFileSync('src/site/pages/e/RegisteredDetailsPage.vue', 'utf8')
	assert.match(page, /<DetailsList :rows="personRows" \/>/)
	assert.match(page, /<DetailsList :rows="companyRows" \/>/)
	assert.equal(page.match(/<DetailsChevron \/>/g).length, 2)
	const chevron = readFileSync('src/site/pages/e/DetailsChevron.vue', 'utf8')
	assert.match(
		chevron,
		/class="pq-details-card__chevron"[\s\S]*aria-hidden="true"/,
	)
})
