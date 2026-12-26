#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-plain-click.spec.mjs: every mijn block link that the site follows
// itself takes a plain left click and leaves a click for a new tab or
// window to the browser (one shared guard, src/site/lib/plainClick.js).
//
// Usage:
//   node --test tests/mijn-plain-click.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { instance } from './support/page-instance.mjs'
import { loadSfc } from './support/render-sfc.mjs'

/** Each component, its props and how to click its link. */
const CASES = [
	[
		'src/site/components/mijn/EmptyState.vue',
		{ text: 'x', actionRoute: '/mijn' },
		(vm, e) => vm.onClick(e),
	],
	[
		'src/site/components/mijn/BlockNote.vue',
		{ note: { route: '/mijn/a' } },
		(vm, e) => vm.go(e),
	],
	[
		'src/site/components/mijn/GreetingBlock.vue',
		{ block: {} },
		(vm, e) => vm.go(e, '/mijn/b'),
	],
	['src/site/components/mijn/MijnHome.vue', {}, (vm, e) => vm.go(e, '/mijn/c')],
	[
		'src/site/components/mijn/NoteInlineParts.vue',
		{},
		(vm, e) => vm.goTo(e, '/mijn/d'),
	],
	[
		'src/site/components/mijn/InboxBlock.vue',
		{ block: {} },
		(vm, e) => vm.openAll(e),
	],
	[
		'src/site/components/mijn/QuickTiles.vue',
		{},
		(vm, e) => vm.open(e, { route: '/mijn/e' }),
	],
	['src/site/pages/e/ThemePage.vue', {}, (vm, e) => vm.openRoute(e, '/mijn/f')],
]

for (const [file, props, click] of CASES) {
	test(`${file.split('/').pop()}: a plain click stays in the site, a modified one is the browser's`, async () => {
		const component = await loadSfc(file)
		const plain = instance(component, props)
		plain.navigate = (route) => plain.$emit('navigate', route)
		let prevented = false
		click(plain, { button: 0, preventDefault: () => (prevented = true) })
		assert.equal(prevented, true, "a plain click is the site's")
		assert.equal(plain.emitted.length, 1, 'and it goes')

		for (const extra of [
			{ ctrlKey: true },
			{ metaKey: true },
			{ shiftKey: true },
		]) {
			const modified = instance(component, props)
			modified.navigate = () => assert.fail("a new tab is the browser's")
			click(modified, {
				...extra,
				preventDefault: () => assert.fail('left to the browser'),
			})
			assert.deepEqual(
				modified.emitted,
				[],
				`${Object.keys(extra)[0]} is left to the browser`,
			)
		}
	})
}
