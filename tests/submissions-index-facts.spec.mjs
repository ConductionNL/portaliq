// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// portaliq-leaf-integrations: the submissions index lists facts, and the
// copy of what the visitor sent shows on the detail page only.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const manifest = JSON.parse(
	readFileSync(new URL('../src/manifest.json', import.meta.url), 'utf8'),
)
const page = (id) => manifest.pages.find((entry) => entry.id === id)

test('the submissions index draws its columns from the facts, and the payload only on the detail page', () => {
	const index = page('PortalSubmissions')
	assert.equal(index.type, 'index')
	assert.deepEqual(
		index.config.columns.map((column) => column.key),
		['actionId', 'appId', 'submittedAt', 'deliveryStatus'],
	)
	assert.doesNotMatch(
		JSON.stringify(index),
		/payloadCopy/,
		'the index never shows the payload',
	)
	assert.match(
		JSON.stringify(page('PortalSubmissionDetail')),
		/payloadCopy/,
		'the detail page shows it',
	)
})
