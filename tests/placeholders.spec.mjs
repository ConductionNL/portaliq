// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { fillPlaceholders } from '../src/site/lib/placeholders.js'

test('every occurrence of each placeholder is filled with its value as text', () => {
	assert.equal(
		fillPlaceholders('{n} of {n} from {who}', { n: 2, who: 'Vera' }),
		'2 of 2 from Vera',
	)
})

test('a text without values, or with an unknown name, stays as it is', () => {
	assert.equal(fillPlaceholders('Hello {name}'), 'Hello {name}')
	assert.equal(fillPlaceholders('Hello {name}', null), 'Hello {name}')
	assert.equal(fillPlaceholders('Hello {name}', { other: 'x' }), 'Hello {name}')
})
