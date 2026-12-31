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

test('download and share are icon buttons with an accessible name', () => {
	for (const testId of [
		'nl-own-record-list-download',
		'nl-own-record-list-share',
	]) {
		const at = actions.indexOf(`data-testid="${testId}"`)
		assert.ok(at > 0, `${testId} is drawn`)
		const anchor = actions.slice(at, actions.indexOf('</a', at))
		assert.match(
			anchor,
			/<ActionIcon\s+name="(download|share)"\s+:label="tr\('(Download|Share)'\)"/,
		)
	}
})

test('every icon action also carries a title', () => {
	const count = (
		actions
			.slice(0, actions.indexOf('</td>'))
			.match(/nl-own-record-list__icon-action/g) || []
	).length
	assert.equal(count, 3)
	assert.equal(
		(actions.slice(0, actions.indexOf('</td>')).match(/:title="tr\(/g) || [])
			.length,
		3,
	)
})

test('the icon is decorative and its label is visually hidden text', () => {
	const icon = readFileSync(
		new URL(
			'../src/site/widgets/nlOwnRecordList/ActionIcon.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(icon, /<svg[^>]*aria-hidden="true"/)
	assert.match(icon, /nl-own-record-list__sr/)
})
