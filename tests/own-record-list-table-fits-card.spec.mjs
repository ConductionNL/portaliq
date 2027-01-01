// SPDX-License-Identifier: EUPL-1.2
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
//
// The documents table gaps its columns at the end only, so a theme that pads cells on both
// sides cannot make the table wider than the card it sits in (board conduction/PtDocuments).
//
// Usage:
//   node --test tests/own-record-list-table-fits-card.spec.mjs
//
// @spec openspec/specs/client-documents-overview/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const source = readFileSync(new URL('../src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue', import.meta.url), 'utf8')

test('table cells carry no start padding, only the end gap', () => {
	const rule = /\.nl-own-record-list__table \.utrecht-table__cell,\s*\.nl-own-record-list__table \.utrecht-table__header-cell \{\s*padding-inline-start: 0;/
	assert.match(source, rule)
})
