// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A page head may fill its eyebrow from the visitor's own rows, as board
// conduction/PtEnvironment names the environment's address above the title
// ("Omgeving · zuiddrecht.conduction.cloud").
//
// @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-eyebrow-from-the-visitors-own-rows

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { filledHead, pageHeadFor } from '../src/site/lib/pageHead.js'

const heads = {
	'stackiq:clientEnvironments': {
		eyebrow: 'Omgeving · {organisationName}',
		filledEyebrow: 'Omgeving · {host}',
		rows: [{ app: 'stackiq', collection: 'clientEnvironments' }],
		translations: { en: { filledEyebrow: 'Environment · {host}' } },
	},
}
const entry = { key: 'stackiq:clientEnvironments' }
const environment = { host: 'zuiddrecht.conduction.cloud' }

test('the eyebrow names the environment address, per language', () => {
	assert.equal(
		filledHead(pageHeadFor(heads, entry, 'nl'), [[environment]], 'nl').eyebrow,
		'Omgeving · zuiddrecht.conduction.cloud',
	)
	assert.equal(
		filledHead(pageHeadFor(heads, entry, 'en'), [[environment]], 'en').eyebrow,
		'Environment · zuiddrecht.conduction.cloud',
	)
})

test('without an environment the filled eyebrow is empty and the plain one stays', () => {
	const head = pageHeadFor(heads, entry, 'nl')
	assert.equal(filledHead(head, [[]], 'nl').eyebrow, '')
	assert.equal(filledHead(head, [[{ host: '' }]], 'nl').eyebrow, '')
	assert.equal(head.eyebrow, 'Omgeving · {organisationName}')
})

test('a head without a filled eyebrow fills none', () => {
	const plain = {
		'stackiq:clientEnvironments': {
			eyebrow: 'Omgeving',
			rows: heads['stackiq:clientEnvironments'].rows,
			filledLede: 'Op {host}.',
		},
	}
	const head = pageHeadFor(plain, entry, 'nl')
	assert.equal(filledHead(head, [[environment]], 'nl').eyebrow, undefined)
	assert.equal(
		filledHead(head, [[environment]], 'nl').lede,
		'Op zuiddrecht.conduction.cloud.',
	)
})

test('the account area shows the filled eyebrow before the plain one', () => {
	const vue = readFileSync(
		new URL('../src/site/components/AccountArea.vue', import.meta.url),
		'utf8',
	)
	assert.match(vue, /\{\{ headEyebrow \}\}/)
	assert.match(
		vue,
		/headEyebrow\(\) \{[\s\S]*?this\.headFilled\.eyebrow[\s\S]*?this\.pageHead\?\.eyebrow/,
	)
})
