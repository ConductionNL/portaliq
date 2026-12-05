// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The lookup answer reads the reference and the postcode from the address
// (a-visitor-follows-a-job-by-reference-and-postcode).
//
// @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-3

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import { lookupQuery, paramName } from '../src/site/widgets/nlLookupAnswer/answer.js'
import { metaOf } from '../src/site/widgets/nlLookupAnswer/meta.js'

test('the address names the reference and the postcode', () => {
	assert.deepEqual(
		lookupQuery(
			'?reference=ZI-2026-0146&postcode=2999+DA',
			{ app: 'planninq' },
			'nl',
		),
		{
			app: 'planninq',
			reference: 'ZI-2026-0146',
			postcode: '2999 DA',
			locale: 'nl',
		},
	)
})

test('an author may name the fields', () => {
	assert.deepEqual(
		lookupQuery(
			'?klusnummer=ZI-2026-0146&pc=2999DA',
			{ app: 'planninq', referenceParam: 'klusnummer', postcodeParam: 'pc' },
			'en',
		),
		{
			app: 'planninq',
			reference: 'ZI-2026-0146',
			postcode: '2999DA',
			locale: 'en',
		},
	)
})

test('nothing is asked without a reference, a postcode or an app', () => {
	assert.equal(lookupQuery('?postcode=2999DA', { app: 'planninq' }, 'nl'), null)
	assert.equal(lookupQuery('?reference=ZI-1', { app: 'planninq' }, 'nl'), null)
	assert.equal(
		lookupQuery('?reference=ZI-1&postcode=2999DA', { app: '' }, 'nl'),
		null,
	)
	assert.equal(
		lookupQuery('?reference=ZI-1&postcode=2999DA', { app: '../x' }, 'nl'),
		null,
	)
})

test('a field name outside letters, digits, dash and underscore falls back', () => {
	assert.equal(paramName('a b', 'reference'), 'reference')
	assert.equal(paramName('', 'postcode'), 'postcode')
	assert.equal(paramName('klusnummer', 'reference'), 'klusnummer')
})

test('the page language is nl or en, anything else asks in English (REQ-SFG-001)', () => {
	assert.equal(
		lookupQuery('?reference=A1&postcode=2999DA', { app: 'planninq' }, 'de')
			.locale,
		'en',
	)
	assert.equal(
		lookupQuery('?reference=A1&postcode=2999DA', { app: 'planninq' }, 'nl')
			.locale,
		'nl',
	)
})

test('the widget is placeable on a public page', () => {
	assert.equal(metaOf.key, 'nlLookupAnswer')
	assert.equal(metaOf.scope, 'public')
})

test('the answer is fetched without a cache and the endpoint is routed', () => {
	const client = readFileSync(
		new URL('../src/site/lib/publicCatalogue.js', import.meta.url),
		'utf8',
	)
	assert.match(client, /catalogueUrl\('\/lookup'\)/)
	assert.match(client, /cache: 'no-store'/)
	const routes = readFileSync(
		new URL('../appinfo/routes.php', import.meta.url),
		'utf8',
	)
	assert.match(
		routes,
		/'contentLookup#show', 'url' => '\/api\/content\/lookup', 'verb' => 'GET'/,
	)
})
