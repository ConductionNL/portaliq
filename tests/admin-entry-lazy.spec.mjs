// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// admin-entry-lazy.spec.mjs: the admin entry (portaliq-main.js) loads on every
// admin page, so what only one page draws, or only a click needs, loads when
// it is first used (speed budget, tests/performance/budget.json):
//   - the registry's widgets and custom pages are nextcloud-vue lazyComponent
//     wrappers; the page designer among them pulled the whole public site
//     renderer into the entry;
//   - the toasts and the confirmation dialog of @nextcloud/dialogs come from
//     src/lib/lazyDialogs.js, which imports the package on first use.
//
// Usage:
//   node --test tests/admin-entry-lazy.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { loadDialogs } from '../src/lib/lazyDialogs.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const registry = read('src/registry.js')
const customComponents = read('src/customComponents.js')

// Small, drawn in lists and forms on many pages, or opened by an action: kept in the entry.
const EAGER = ['StatusBadge', 'EmailField', 'ExampleModal', 'FlowDetailSidebar']

test('every registry widget and custom page outside the small eager set is a lazyComponent', () => {
	const components = [...registry.matchAll(/^\t\tcomponent: (\w+),$/gm)].map(([, name]) => name)
	assert.ok(components.length > 30, 'the registry entries are found')
	for (const name of components) {
		if (EAGER.includes(name)) {
			assert.match(registry, new RegExp(`^import ${name} from '\\./[^']+\\.vue'$`, 'm'), `${name} stays a static import`)
			continue
		}
		assert.match(
			registry,
			new RegExp(`^const ${name} = lazyComponent\\(\\s*\\(\\) => import\\('\\./[^']+\\.vue'\\),\\s*'${name}',?\\s*\\)$`, 'm'),
			`${name} loads when first drawn`,
		)
	}
})

test('the registry imports no view or widget statically beyond the eager set', () => {
	const statics = [...registry.matchAll(/^import (\w+) from '\.\/[^']+\.vue'$/gm)].map(([, name]) => name)
	assert.deepEqual(statics.sort(), [...EAGER].sort())
	assert.doesNotMatch(registry, /^import .* from '\.\/views\/PageLayoutDesigner\.vue'/m)
})

test('the action handlers take their toasts from the lazy module, not from @nextcloud/dialogs', () => {
	assert.doesNotMatch(customComponents, /from '@nextcloud\/dialogs'/)
	assert.match(customComponents, /from '\.\/lib\/lazyDialogs\.js'/)
})

test('loadDialogs imports the module once and hands every caller the same namespace', async () => {
	// A fresh module instance, so the cached promise of another test does not leak in.
	const { loadDialogs: load } = await import(`../src/lib/lazyDialogs.js?once=${Date.now()}`)
	let imports = 0
	const namespace = { showError: () => 'toast' }
	const importer = async () => {
		imports++
		return namespace
	}
	const [first, second] = await Promise.all([load(importer), load(importer)])
	assert.equal(imports, 1)
	assert.equal(first, namespace)
	assert.equal(second, namespace)
	assert.equal(await load(importer), namespace)
	assert.equal(imports, 1)
})

test('a failed import is not cached: the next call tries again', async () => {
	const { loadDialogs: load } = await import(`../src/lib/lazyDialogs.js?retry=${Date.now()}`)
	let imports = 0
	const failing = async () => {
		imports++
		throw new Error('chunk failed')
	}
	await assert.rejects(load(failing), /chunk failed/)
	const namespace = { showInfo: () => null }
	assert.equal(await load(async () => {
		imports++
		return namespace
	}), namespace)
	assert.equal(imports, 2)
})

test('the lazy chunk gets the dialogs stylesheet from the package entry, so a toast is not drawn as bare text', () => {
	const lazy = read('src/lib/lazyDialogs.js')
	assert.match(lazy, /import\(\/\* webpackChunkName: "nextcloud-dialogs" \*\/ '\.\/nextcloudDialogs\.js'\)/)
	const chunk = read('src/lib/nextcloudDialogs.js')
	// Version 8 imports its own stylesheets and no longer exports style.css:
	// importing it would fail the build, so the chunk only re-exports the package.
	assert.doesNotMatch(chunk, /@nextcloud\/dialogs\/style\.css/)
	assert.match(chunk, /^export \* from '@nextcloud\/dialogs'$/m)
})

test('loadDialogs is exported for the deferred toasts', () => {
	assert.equal(typeof loadDialogs, 'function')
})
