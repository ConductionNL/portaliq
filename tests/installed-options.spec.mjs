#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2027 Conduction B.V.
//
// installed-options.spec.mjs: an app request form disables the apps the client
// already has (client-plan-order REQ-CPO-007, "Ask for Decidiq").
//
// Usage:
//   node --test tests/installed-options.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { installedValues, withInstalledDisabled } from '../src/site/lib/installedOptions.js'

const action = {
	id: 'createRequest',
	fields: ['app'],
	optionsProviders: {
		app: {
			type: 'static',
			options: [
				{ value: 'dossiq', label: 'Dossiq' },
				{ value: 'decidiq', label: 'Decidiq' },
			],
		},
	},
}

test('a list field, a text field and object entries all count as installed', () => {
	const rows = [{ apps: ['Dossiq', { id: 'opencatalogi' }] }, { apps: 'keepiq' }, { apps: null }, null]
	assert.deepEqual([...installedValues(rows, 'apps')].sort(), ['dossiq', 'keepiq', 'opencatalogi'])
})

test('rows that cannot be read install nothing', () => {
	assert.equal(installedValues(null, 'apps').size, 0)
	assert.equal(installedValues([{ other: 1 }], 'apps').size, 0)
})

test('Dossiq cannot be picked when it is in the environment, Decidiq can', () => {
	const shaped = withInstalledDisabled(action, { field: 'app', installed: new Set(['dossiq']) })
	const options = shaped.optionsProviders.app.options
	assert.equal(options.find((o) => o.value === 'dossiq').disabled, true)
	assert.equal(options.find((o) => o.value === 'decidiq').disabled, undefined)
	assert.equal(action.optionsProviders.app.options[0].disabled, undefined, 'the action itself is not changed')
})

test('nothing installed or no static options leaves the action as it is', () => {
	assert.equal(withInstalledDisabled(action, { field: 'app', installed: new Set() }), action)
	assert.equal(withInstalledDisabled(action, { field: 'other', installed: new Set(['dossiq']) }), action)
	assert.equal(withInstalledDisabled(null, { field: 'app', installed: new Set(['a']) }), null)
})
