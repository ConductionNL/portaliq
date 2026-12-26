#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// native-dialog.spec.mjs: what the dialog and the drawer widget share
// (src/site/widgets/nativeDialog.js): the props they draw, focus on the way
// out once open, close from the button, focus back on the opening button
// however it was dismissed.
//
// Usage:
//   node --test tests/native-dialog.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { nativeDialog } from '../src/site/widgets/nativeDialog.js'
import { renderSfc } from './support/render-sfc.mjs'

/**
 * A stand-in instance with the refs the widgets set.
 *
 * @return {object} The instance and what happened to it.
 */
function instance() {
	const log = []
	const vm = {
		$nextTick: (fn) => fn(),
		$refs: {
			dialog: { close: () => log.push('close') },
			closeButton: { focus: () => log.push('focus close') },
			openButton: { focus: () => log.push('focus open') },
		},
	}
	for (const [name, fn] of Object.entries(nativeDialog.methods)) {
		vm[name] = fn.bind(vm)
	}
	return { vm, log }
}

test('focus goes to the way out, the button closes, and focus returns to the opener', () => {
	const { vm, log } = instance()
	vm.focusWayOut()
	vm.hide()
	vm.onClose()
	assert.deepEqual(log, ['focus close', 'close', 'focus open'])
})

test('without the refs (before mount) nothing throws', () => {
	const vm = { $nextTick: (fn) => fn(), $refs: {} }
	for (const fn of Object.values(nativeDialog.methods)) {
		assert.doesNotThrow(() => fn.call(vm))
	}
})

for (const [file, key] of [
	['src/site/widgets/nlDialog/NlDialog.vue', 'nl-dialog'],
	['src/site/widgets/nlDrawer/NlDrawer.vue', 'nl-drawer'],
]) {
	test(`${key} draws the shared props and a Dutch close label by default`, async () => {
		const html = await renderSfc(file, {
			buttonLabel: 'Meer uitleg',
			heading: 'Uitleg',
			text: 'Hier staat de uitleg.',
		})
		assert.match(
			html,
			new RegExp(`data-testid="${key}-open"[^>]*>\\s*Meer uitleg`),
		)
		assert.match(html, /<h2 class="utrecht-heading-3">Uitleg<\/h2>/)
		assert.match(
			html,
			/<p class="utrecht-paragraph">Hier staat de uitleg\.<\/p>/,
		)
		assert.match(html, new RegExp(`data-testid="${key}-close"[^>]*>\\s*Sluiten`))
	})
}
