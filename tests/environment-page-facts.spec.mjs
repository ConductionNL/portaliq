// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The environment page's facts block and its scoping (client-environment-status,
// REQ-CES-001, REQ-CES-002), one test per scenario of the story.
//
// @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	authoredFacts,
	factItems,
	factsRecord,
} from '../src/site/widgets/nlOwnFacts/facts.js'

// The facts of the environment page as a site writes them.
const facts = authoredFacts(
	[
		{ field: 'host', label: 'Adres', link: 'Open de werkplek' },
		{ field: 'nextcloudVersion', label: 'Nextcloud' },
		{ field: 'packageName', label: 'Pakket' },
		{
			field: 'hostingLocation',
			label: 'Locatie',
			valueLabels: { NL: 'Nederland' },
		},
		{ field: 'testHost', label: 'Testomgeving', link: 'Open de testomgeving' },
	],
	'nl',
)

// The rows the shell's own-subject read answers: only the visitor's organisation.
const zuiddrecht = {
	id: 'env-zuiddrecht',
	host: 'zuiddrecht.conduction.cloud',
	nextcloudVersion: '33.0.1',
	packageName: 'Gemeente',
	hostingLocation: 'NL',
}
const noorderwaard = {
	id: 'env-noorderwaard',
	host: 'noorderwaard.commonground.nu',
	nextcloudVersion: '33.0.1',
	packageName: 'Gemeente',
	hostingLocation: 'NL',
	testHost: 'test.noorderwaard.commonground.nu',
}

test("A person sees their own organisation's environment", () => {
	const rows = [zuiddrecht]
	const row = factsRecord(rows, '')
	assert.equal(row, zuiddrecht)
	const items = factItems(row, facts, 'nl')
	assert.equal(
		items.find((item) => item.label === 'Adres').value,
		'zuiddrecht.conduction.cloud',
	)
	assert.ok(
		items.every((item) => !String(item.value).includes('noorderwaard')),
		'no other environment shows',
	)
})

test("Another organisation's environment is not found", () => {
	const rows = [zuiddrecht]
	// The route names Noorderwaard's environment by its id: it is not among the
	// visitor's rows, so the page finds nothing, as for an id that does not exist.
	assert.equal(factsRecord(rows, 'env-noorderwaard'), null)
	assert.equal(factsRecord(rows, 'env-does-not-exist'), null)
	assert.deepEqual(
		factItems(factsRecord(rows, 'env-noorderwaard'), facts, 'nl'),
		[],
	)
	assert.equal(factsRecord(rows, 'env-zuiddrecht'), zuiddrecht)
})

test('The facts are shown with a way in', () => {
	const items = factItems(factsRecord([noorderwaard], ''), facts, 'nl')
	const byLabel = Object.fromEntries(items.map((item) => [item.label, item]))
	assert.equal(byLabel.Adres.value, 'noorderwaard.commonground.nu')
	assert.equal(byLabel.Nextcloud.value, '33.0.1')
	assert.equal(byLabel.Pakket.value, 'Gemeente')
	assert.equal(byLabel.Locatie.value, 'Nederland')
	assert.equal(byLabel.Adres.href, 'https://noorderwaard.commonground.nu')
	assert.equal(byLabel.Adres.linkLabel, 'Open de werkplek')
	assert.equal(byLabel.Testomgeving.href, 'https://test.noorderwaard.commonground.nu')
	assert.equal(byLabel.Testomgeving.linkLabel, 'Open de testomgeving')
})
