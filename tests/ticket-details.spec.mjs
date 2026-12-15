// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTicket 'Details': the ticket card under the heading
// Details, its facts in the board's order (Status, Prioriteit, App, Gemeld,
// Behandelaar, Volgers). Configuration over the generic detail block in both
// client portals; pipelinq projects priority, handlerName (pipelinq#5251,
// #5253) and followerNames (client-request-followers).
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-order-a-detail-blocks-facts-and-read-some-as-one

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { withBlockLayout } from '../src/site/lib/blockLayout.js'

const page = {
	id: 'organisationRequests',
	blocks: [
		{ type: 'collection', collection: 'clientRequests' },
		{ type: 'detail', collection: 'clientRequests' },
	],
}

for (const name of ['mijn-conduction', 'mijn-commonground']) {
	test(`${name} heads the ticket card Details, in the board's order`, () => {
		const site = JSON.parse(
			readFileSync(
				new URL(`../lib/Settings/sites/${name}.json`, import.meta.url),
				'utf8',
			),
		)
		for (const [locale, label] of [
			['nl', 'Details'],
			['en', 'Details'],
		]) {
			const laid = withBlockLayout(
				page,
				site.portal.blockLayout,
				'pipelinq',
				locale,
			)
			const card = laid.blocks.find((block) => block.type === 'detail')
			assert.equal(card.label, label)
			assert.deepEqual(card.fieldOrder, [
				'reference',
				'status',
				'priority',
				'category',
				'occurredAt',
				'handlerName',
				'followerNames',
				'relations',
			])
		}
	})
}
