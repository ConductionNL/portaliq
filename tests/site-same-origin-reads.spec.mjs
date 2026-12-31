#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-same-origin-reads.spec.mjs: the Woo search, its suggestions and the
// publication and document pages read publications from the site's own
// origin (woo-search-reads-same-origin).
//
// Usage:
//   node --test tests/site-same-origin-reads.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { PUBLICATION_ENDPOINT } from '../src/site/lib/documentRoute.js'
import {
	DEFAULT_ENDPOINT,
	suggestionUrl,
} from '../src/site/lib/searchSuggestions.js'
import { SEARCH_ENDPOINT } from '../src/site/lib/subjects.js'

const SAME_ORIGIN = '/index.php/apps/portaliq/portal/api/site/publications'

test('the endpoint constants point at the portal route, not at opencatalogi', () => {
	assert.equal(SEARCH_ENDPOINT, SAME_ORIGIN)
	assert.equal(DEFAULT_ENDPOINT, SAME_ORIGIN)
	assert.equal(PUBLICATION_ENDPOINT, SAME_ORIGIN)
})

test("a suggestion request goes to the site's own origin", () => {
	const url = new URL(
		suggestionUrl({
			endpoint: '',
			origin: 'https://zuiddrecht.nl',
			query: 'afval',
		}),
	)
	assert.equal(url.origin, 'https://zuiddrecht.nl')
	assert.equal(url.pathname, SAME_ORIGIN)
	assert.equal(url.searchParams.get('_search'), 'afval')
})

test('the search block and the publication page default to the portal route', () => {
	for (const file of ['FederatedSearchBlock.vue', 'PublicationDetailBlock.vue']) {
		const source = readFileSync(
			new URL(`../src/site/components/${file}`, import.meta.url),
			'utf8',
		)
		assert.ok(
			source.includes(`default: '${SAME_ORIGIN}'`),
			`${file} defaults to the same-origin route`,
		)
		assert.equal(
			source.includes("default: '/index.php/apps/opencatalogi/api/federation"),
			false,
			`${file} names no opencatalogi default`,
		)
	}
})

test('the zuiddrecht site names no opencatalogi endpoint', () => {
	const site = readFileSync(
		new URL('../lib/Settings/sites/zuiddrecht.json', import.meta.url),
		'utf8',
	)
	assert.equal(
		site.includes('/apps/opencatalogi/api/federation/publications'),
		false,
	)
	assert.ok(site.includes(SAME_ORIGIN))
})
