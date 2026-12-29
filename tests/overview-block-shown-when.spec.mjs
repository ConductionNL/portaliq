import assert from 'node:assert/strict'
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A declared overview block with `shownWhen` is drawn only when one of the
// visitor's rows meets its condition: a self-hosted client sees no hosting
// or back-up block (board conduction/PtHomeMkb).
//
// @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
import { test } from 'node:test'
import {
	blockShown,
	gateOf,
	gateSources,
	shownBlocks,
} from '../src/site/components/mijn/blockGate.js'

const runByOperator = {
	app: 'stackiq',
	collection: 'clientEnvironments',
	where: { field: 'kind', in: ['platform', 'instance'] },
}

const overview = [
	{ key: 'greeting', block: { type: 'greeting' } },
	{ key: 'health', block: { type: 'widget', shownWhen: runByOperator } },
	{ key: 'apps', block: { type: 'widget' } },
	{ key: 'backups', block: { type: 'widget', shownWhen: runByOperator } },
]

test('a self-hosted client sees no hosting or back-up block', () => {
	const rows = { 'stackiq:clientEnvironments': [{ kind: 'self-hosted' }] }
	assert.deepEqual(
		shownBlocks(overview, rows).map((item) => item.key),
		['greeting', 'apps'],
	)
})

test('a client whose Nextcloud the operator runs sees every block', () => {
	const rows = { 'stackiq:clientEnvironments': [{ kind: 'instance' }] }
	assert.deepEqual(
		shownBlocks(overview, rows).map((item) => item.key),
		['greeting', 'health', 'apps', 'backups'],
	)
})

test('a gated block waits while its rows are read', () => {
	assert.equal(blockShown(overview[1].block, {}), false)
})

test('a gated block shows as before when its rows cannot be read', () => {
	assert.equal(
		blockShown(overview[1].block, { 'stackiq:clientEnvironments': 'failed' }),
		true,
	)
})

test('the gates read each collection once', () => {
	assert.deepEqual(gateSources(overview), [
		{ app: 'stackiq', collection: 'clientEnvironments' },
	])
})

test('a malformed gate is no gate', () => {
	assert.equal(gateOf({ shownWhen: { app: 'stackiq' } }), null)
	assert.equal(
		gateOf({
			shownWhen: { ...runByOperator, where: { field: 'kind', in: [] } },
		}),
		null,
	)
	assert.equal(blockShown({ shownWhen: 'kind' }, {}), true)
	assert.equal(shownBlocks(null, {}), null)
})
