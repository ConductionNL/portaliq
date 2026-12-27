// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// @spec openspec/specs/portal-federated-search/spec.md#requirement-a-resident-must-be-able-to-save-the-current-search-req-wje-003

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { mountSfc } from './support/mount-sfc.mjs'

test('the save form submits with its first button, waits while busy, and closes with its second', async () => {
	const w = await mountSfc('src/site/components/SaveFormButtons.vue', {
		busy: true,
		submitTestid: 'save-to-dossier-submit',
	})
	const [submit, cancel] = w.findAll((n) => n.tag === 'button')
	assert.equal(submit.props.type, 'submit')
	assert.equal(submit.props['data-testid'], 'save-to-dossier-submit')
	assert.equal(submit.props.disabled, true)
	assert.match(String(submit.props.class), /primary-action/)
	assert.equal(cancel.props.type, 'button')
	assert.match(String(cancel.props.class), /subtle/)
	assert.equal(w.text(), 'Bewaren Annuleren')
	await w.fire(cancel, 'click')
	assert.equal(w.emitted.cancel.length, 1)
})

test('both save forms put the shared pair at their foot', async () => {
	const { readFileSync } = await import('node:fs')
	for (const [file, testid] of [
		['src/site/components/SaveSearch.vue', 'save-search-submit'],
		['src/site/components/SaveToDossier.vue', 'save-to-dossier-submit'],
	]) {
		const source = readFileSync(file, 'utf8')
		assert.match(
			source,
			new RegExp(
				`<SaveFormButtons[^>]*submitTestid="${testid}"[^>]*@cancel="open = false"`,
				's',
			),
		)
	}
})
