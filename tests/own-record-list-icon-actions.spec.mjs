// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The Acties column of the documents table draws download and share as icon
// buttons, each with an accessible name, as board conduction/PtDocuments does.
//
// @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md#requirement-a-document-row-may-download-and-share-req-cdo-011

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

const source = readFileSync(
	new URL(
		'../src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
		import.meta.url,
	),
	'utf8',
)
const actions = source.slice(
	source.indexOf(
		'<span class="nl-own-record-list__actions">',
		source.indexOf('v-if="withActions"'),
	),
)

const iconAnchors = actions
	.slice(0, actions.indexOf('</td>'))
	.split('<a')
	.filter((anchor) => anchor.includes('nl-own-record-list__icon-action'))

test('download, paper download and share are icon buttons', () => {
	assert.equal(iconAnchors.length, 3)
	for (const anchor of iconAnchors) {
		assert.match(anchor, /<ActionIcon\s+name="(download|share)"\s*\/>/)
	}
})

test('every icon action carries its accessible name and a title', () => {
	for (const anchor of iconAnchors) {
		assert.match(anchor, /:aria-label="tr\('(Download|Share)'\)"/)
		assert.match(anchor, /:title="tr\('(Download|Share)'\)"/)
	}
})

test('the icon itself is decorative', () => {
	const icon = readFileSync(
		new URL(
			'../src/site/widgets/nlOwnRecordList/ActionIcon.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(icon, /<svg[^>]*aria-hidden="true"/)
})
