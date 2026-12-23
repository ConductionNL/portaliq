// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTicket 'Hoort bij': a detail block's apart link rows
// follow the page's own timeline block of the same collection.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-block-may-draw-link-rows-as-a-section-of-their-own

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	apartTargetId,
	apartTargetOf,
} from '../src/site/pages/collections/apartTarget.js'

const detail = { kind: 'detail', block: { collection: 'clientRequests' } }
const timeline = { kind: 'timeline', block: { collection: 'clientRequests' } }
const messages = { kind: 'messages', block: { collection: 'clientRequests' } }

test('a timeline block names the place after it', () => {
	assert.equal(apartTargetId(timeline), 'pq-apart-clientRequests')
	assert.equal(apartTargetId(detail), '')
	assert.equal(apartTargetId({ kind: 'timeline', block: {} }), '')
	assert.equal(
		apartTargetId({ kind: 'timeline', block: { collection: 'a"b' } }),
		'',
	)
})

test('Hoort bij follows the timeline block after the detail block', () => {
	assert.equal(
		apartTargetOf(detail, [messages, detail, timeline]),
		'#pq-apart-clientRequests',
	)
})

test('the card keeps the rows without a later timeline block of its collection', () => {
	assert.equal(apartTargetOf(detail, [detail, messages]), '')
	assert.equal(apartTargetOf(detail, [timeline, detail]), '')
	assert.equal(
		apartTargetOf(detail, [
			detail,
			{ kind: 'timeline', block: { collection: 'other' } },
		]),
		'',
	)
	assert.equal(apartTargetOf(timeline, [detail, timeline]), '')
	assert.equal(apartTargetOf(detail, null), '')
})
