// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-a-catalogue-block-searches-and-filters-the-portals-public-catalogue

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { mountSfc } from './support/mount-sfc.mjs'

const FILE = 'src/site/widgets/nlCatalogue/CatalogueSearch.vue'

test('the catalogue search hands up what is typed and searches on submit', async () => {
	const w = await mountSfc(FILE, {
		fieldId: 'c1-q',
		label: 'Zoek in het aanbod',
		button: 'Zoeken',
		modelValue: 'gas',
	})
	const input = w.findAll((n) => n.tag === 'input')[0]
	assert.equal(input.props.id, 'c1-q')
	assert.equal(input.props.value, 'gas')
	await w.fire(input, 'input', { value: 'gassen' })
	assert.deepEqual(w.emitted['update:modelValue'], [['gassen']])
	await w.fire(w.find('nl-catalogue-search'), 'submit')
	assert.equal(w.emitted.search.length, 1)
	assert.match(w.text(), /Zoek in het aanbod Zoeken/)
})

test('in the rail the button carries the magnifier and its word for screen readers only', async () => {
	const w = await mountSfc(FILE, {
		fieldId: 'c1-q',
		label: 'Zoek',
		button: 'Zoeken',
		rail: true,
		magnifier: 'M0,0Z',
		labelHidden: true,
	})
	const label = w.findAll((n) => n.tag === 'label')[0]
	assert.match(String(label.props.class), /nl-catalogue__hidden/)
	assert.equal(w.findAll((n) => n.tag === 'path')[0].props.d, 'M0,0Z')
	const word = w.findAll(
		(n) =>
			n.tag === 'span' && /nl-catalogue__hidden/.test(String(n.props.class)),
	)
	assert.equal(w.textOf(word[0]), 'Zoeken')
})
