// SPDX-License-Identifier: EUPL-1.2
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
//
// The documents table's columns keep a narrow gap, so the seven columns of
// the signed-in documents page (board conduction/PtDocuments) fit the card at
// 1440 px instead of running past its right edge (measured on the sandbox
// stack: 903 px of table in an 860 px card with 16 px either side of a cell).
//
// Usage:
//   node --test tests/own-record-list-table-fits.spec.mjs
//
// @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const source = readFileSync(
	new URL(
		'../src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
		import.meta.url,
	),
	'utf8',
)

test('a cell keeps at most half a rem of padding on each side', () => {
	assert.match(source, /--utrecht-table-cell-padding-inline-start,\s*0\.5rem/)
	assert.match(source, /--utrecht-table-cell-padding-inline-end,\s*0\.5rem/)
	assert.match(source, /--utrecht-table-header-cell-padding-inline-end,\s*0\.5rem/)
	assert.doesNotMatch(source, /padding-inline-end,\s*1rem/)
})
