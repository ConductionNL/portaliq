// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A detail card reads a field's label from the app's field config when the
// list shows the same field in a column that names no label: board
// conduction/PtEnvironment reads stackiq's "Adres" and "Pakket", not the
// field names "Host" and "Package name".
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-field-without-a-declared-column-must-read-its-value-labels

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { detailFields } from '../src/site/components/collections/cells.js'

const collection = {
	columns: [
		{ field: 'host' },
		{ field: 'packageName', label: 'Pakketnaam' },
		{ field: 'status', render: 'badge' },
	],
	detail: {
		layout: 'card',
		fields: ['host', 'packageName', 'status', 'usersTotal'],
	},
	fieldConfigs: {
		host: { label: 'Adres' },
		packageName: { label: 'Pakket' },
		status: { label: 'Status', valueLabels: { active: 'Actief' } },
	},
}
const row = {
	host: 'zuiddrecht.conduction.cloud',
	packageName: 'Common Ground+',
	status: 'active',
	usersTotal: 212,
}
/**
 * The detail card's labels by field.
 *
 * @return {Record<string, string>}
 */
function labels() {
	return Object.fromEntries(
		detailFields(collection, row).map((entry) => [entry.field, entry.label]),
	)
}

test('a column without a label leaves the field config label in the detail card', () => {
	assert.equal(labels().host, 'Adres')
})

test('a column that names a label keeps it in the detail card', () => {
	assert.equal(labels().packageName, 'Pakketnaam')
})

test('the column render and the config value labels still apply', () => {
	const status = detailFields(collection, row).find(
		(entry) => entry.field === 'status',
	)
	assert.equal(status.render, 'badge')
	assert.deepEqual(status.valueLabels, { active: 'Actief' })
})

test('a field with no column and no config reads as words', () => {
	assert.equal(labels().usersTotal, 'Users total')
})
