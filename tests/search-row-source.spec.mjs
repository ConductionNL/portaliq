// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// search-row-source.spec.mjs: in results drawn from this portal and from a
// federated peer, the peer's row shows the peer as its source and this
// portal's row shows none (portal-federated-search, scenario "A federated
// row names its peer"). The rows go through the same mapping (toResult) and
// the same chips (metaItems) the search block draws.
//
// @spec openspec/specs/portal-federated-search/spec.md
//
// Usage:
//   node --test tests/search-row-source.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { toResult } from '../src/site/lib/federatedSearch.js'
import { loadSfc } from './support/render-sfc.mjs'

const block = await loadSfc('src/site/components/FederatedSearchBlock.vue', {
	'@conduction/nextcloud-vue/public': 'export const CnSiteSearch = {}',
})
const labels = {
	typeLabel: '',
	publicationsLabel: 'publicaties',
	partOfLabel: 'Onderdeel van',
	sourceLabel: 'Bron:',
}
function sourceOf(row) {
	return block.methods.metaItems
		.call(labels, toResult(row))
		.find((chip) => chip.key === 'source')
}

test('the row from opencatalogi.nl shows opencatalogi.nl as its source', () => {
	const chip = sourceOf({
		name: 'GZAC',
		'@self': { id: 'abc', directory: 'opencatalogi.nl' },
	})

	assert.equal(chip.text, 'opencatalogi.nl')
	assert.equal(chip.prefix, 'Bron:')
})

test("this portal's row shows no source", () => {
	assert.equal(sourceOf({ name: 'Raadsbesluit', '@self': { id: '1' } }), undefined)
	assert.equal(
		sourceOf({ name: 'Raadsbesluit', '@self': { id: '2', directory: 'local' } }),
		undefined,
	)
})
