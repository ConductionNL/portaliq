// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The month against the agreed service levels (client-support-contract
// REQ-CSP-004, board conduction/PtTickets "De maand tegen de afspraken"):
// the rows a `serviceLevels` block draws, and the read and wiring behind it.
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { blocks } from '../src/site/components/mijn/index.js'
import {
	durationLabel,
	durationMinutes,
	marginOf,
	serviceLevelRows,
} from '../src/site/components/mijn/serviceLevelRows.js'
import { serviceLevelsReader } from '../src/site/components/mijn/serviceLevelsApi.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import { collectionIdsFor } from '../src/site/pages/collections/collectionLoader.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const nl = mijnTranslator(null, 'nl')
const en = mijnTranslator(null, 'en')

test('a duration reads in whole minutes, signed, and days stay hours', () => {
	assert.equal(durationMinutes('PT4H'), 240)
	assert.equal(durationMinutes('PT1H40M'), 100)
	assert.equal(durationMinutes('-PT2H'), -120)
	assert.equal(durationMinutes('PT72H'), 4320)
	assert.equal(durationMinutes('P1DT2H'), 1560)
	assert.equal(durationMinutes('PT90S'), 2)
	for (const bad of [null, '', 'P', 'PT', '4 hours', 240, '--PT1H']) {
		assert.equal(durationMinutes(bad), null, String(bad))
	}
	assert.equal(durationLabel(100, nl), '1 uur 40 min')
	assert.equal(durationLabel(4320, nl), '72 uur')
	assert.equal(durationLabel(25, en), '25 min')
})

test('The month against the targets: she reads the target, the average and how far within it is', () => {
	const rows = serviceLevelRows(
		[
			{
				kind: 'firstResponse',
				label: 'Eerste reactie',
				month: '2026-12',
				target: 'PT4H',
				average: 'PT1H40M',
				measured: 12,
				margin: 'PT2H20M',
			},
		],
		nl,
	)
	assert.deepEqual(rows, [
		{
			key: 'firstResponse',
			label: 'Eerste reactie',
			target: 'Binnen 4 uur',
			average: 'Deze maand gemiddeld 1 uur 40 min',
			margin: { label: '2 uur 20 min binnen de afspraak', tone: 'success' },
		},
	])
})

test('a month over the target warns, nothing measured has no margin, and a row without a target is left out', () => {
	const rows = serviceLevelRows(
		[
			{
				kind: 'resolution',
				label: 'Oplossing',
				target: 'PT72H',
				average: 'PT74H',
				margin: '-PT2H',
			},
			{ kind: 'firstResponse', target: 'PT4H', average: null, margin: null },
			{ kind: 'broken', target: 'soon' },
			'not a row',
		],
		nl,
	)
	assert.equal(rows.length, 2)
	assert.deepEqual(rows[0].margin, {
		label: '2 uur over de afspraak',
		tone: 'warning',
	})
	assert.equal(rows[1].label, 'firstResponse')
	assert.equal(rows[1].average, 'Deze maand nog niets gemeten')
	assert.equal(rows[1].margin, null)
	assert.deepEqual(marginOf(0, en), {
		label: 'Exactly on the target',
		tone: 'success',
	})
	assert.deepEqual(serviceLevelRows(null, nl), [])
})

test("the reader asks for the record's service levels and a failed read is null", async () => {
	const asked = []
	const api = {
		request: async (method, path) => {
			asked.push([method, path])
			return {
				ok: true,
				status: 200,
				json: { label: 'De maand', serviceLevels: [] },
			}
		},
	}
	const collection = {
		id: 'clientOrganisation',
		register: 'pipelinq',
		schema: 'client',
	}
	const answer = await serviceLevelsReader(api).fetchServiceLevels(
		collection,
		'org 1',
	)
	assert.deepEqual(answer, { label: 'De maand', serviceLevels: [] })
	assert.deepEqual(asked, [
		[
			'GET',
			'/collections/pipelinq/client/org%201/service-levels?collection=clientOrganisation',
		],
	])

	const failing = {
		request: async () => ({
			ok: false,
			status: 502,
			json: { error: 'service_levels_unavailable' },
		}),
	}
	assert.equal(
		await serviceLevelsReader(failing).fetchServiceLevels(collection, 'x'),
		null,
	)
	const empty = {
		request: async () => ({ ok: true, status: 200, json: { label: 'x' } }),
	}
	assert.equal(
		await serviceLevelsReader(empty).fetchServiceLevels(collection, 'x'),
		null,
	)
	assert.equal(
		await serviceLevelsReader(null).fetchServiceLevels(collection, 'x'),
		null,
	)
})

test('the block is registered, drawn on a contribution page and translated in every language', () => {
	assert.equal(typeof blocks.serviceLevels, 'function')
	assert.match(
		read('src/site/pages/collections/pageBlocks.js'),
		/\['serviceLevels', resolveCollectionView\]/,
	)
	assert.match(
		read('src/site/pages/collections/ContributionPage.vue'),
		/item\.kind === 'serviceLevels'/,
	)
	for (const locale of ['nl', 'en', 'fr', 'de']) {
		const tr = mijnTranslator(null, locale)
		const text = tr('Nothing measured this month')
		assert.equal(text === 'Nothing measured this month', locale === 'en', locale)
	}
	assert.match(
		read('appinfo/routes.php'),
		/portalServiceLevels#show.*\/service-levels/,
	)
})

test('a block for each record loads its own collection, so a tickets page shows the organisation', () => {
	const page = {
		record: { collection: 'clientRequests' },
		blocks: [
			{
				type: 'serviceLevels',
				collection: 'clientOrganisation',
				eachRecord: true,
			},
			{ type: 'serviceLevels', collection: 'other' },
		],
	}
	assert.deepEqual(collectionIdsFor(page), [
		'clientRequests',
		'clientOrganisation',
	])
	assert.match(
		read('src/site/pages/collections/ContributionPage.vue'),
		/item\.kind === 'serviceLevels' && item\.block\.eachRecord/,
	)
})
