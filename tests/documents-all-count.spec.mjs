// SPDX-License-Identifier: EUPL-1.2
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
//
// On mijn-conduction the 'Alles' folder counts every source the 'Alle
// documenten' table lists, so the number beside the folder equals the count
// line of the table. Walk every page of the site, not one.
//
// Usage:
//   node --test tests/documents-all-count.spec.mjs
//
// @spec openspec/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url), 'utf8'))

const key = (s) => `${s.app}:${s.collection}:${s.documents || ''}`

/**
 * Collect every object in the tree that satisfies the predicate.
 */
function collect(node, predicate, found = []) {
	if (Array.isArray(node)) {
		node.forEach((child) => collect(child, predicate, found))
	} else if (node && typeof node === 'object') {
		if (predicate(node)) found.push(node)
		Object.values(node).forEach((child) => collect(child, predicate, found))
	}
	return found
}

const tables = collect(site, (n) => n.label === 'Alle documenten' && Array.isArray(n.sources))
const allLinks = collect(site, (n) => n.href === '/documenten' && n.label !== 'Alle documenten' && Array.isArray(n.count))

test('the site has the documents table and its Alles folder links', () => {
	assert.ok(tables.length > 0)
	assert.ok(allLinks.length > 0)
})

test('every Alles count names each source its page table lists', () => {
	const tableSources = new Set(tables.flatMap((t) => t.sources.map((s) => key({ app: s.app, collection: s.collection, documents: s.documents }))))
	for (const link of allLinks) {
		const counted = new Set(link.count.map(key))
		for (const wanted of tableSources) {
			assert.ok(counted.has(wanted), `Alles does not count ${wanted}`)
		}
	}
})

test('the Contracten folder counts the signing requests it lists', () => {
	const contractLinks = collect(site, (n) => n.href === '/documenten/contracten' && n.count)
	assert.ok(contractLinks.length > 0)
	for (const link of contractLinks) {
		const counted = [].concat(link.count).map(key)
		assert.ok(counted.includes('filinq:signerSigningRequests:'))
	}
})
