#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-reload.spec.mjs: the portal detail page offers "Load the shipped
// design again". The handler posts to the reload route, keeps what staff
// changed, and replaces objects installed before changes were recorded only
// after the administrator confirms.
//
// Usage:
//   node --test tests/site-reload.spec.mjs

import { compileScript, parse } from '@vue/compiler-sfc'
import assert from 'node:assert/strict'
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath, pathToFileURL } from 'node:url'

const {
	chosenSettings,
	countOf,
	createSiteReloadHandlers,
	differingSettings,
	reloadFailure,
	reloadPath,
	settingFields,
} = await import(new URL('../src/lib/siteReload.js', import.meta.url))

const manifest = JSON.parse(
	readFileSync(new URL('../src/manifest.json', import.meta.url), 'utf8'),
)
const routes = readFileSync(
	new URL('../appinfo/routes.php', import.meta.url),
	'utf8',
)
const nl = JSON.parse(
	readFileSync(new URL('../l10n/source/nl.json', import.meta.url), 'utf8'),
).translations

/**
 * Handlers over recording stand-ins.
 *
 * @param {object} options Answers and the confirm choice.
 * @return {object} The handlers and what they did.
 */
function harness({ answers = [], confirm = false, fail = null } = {}) {
	const seen = { posts: [], notes: [], errors: [], confirms: [], reloads: 0 }
	const handlers = createSiteReloadHandlers({
		post: async (url) => {
			seen.posts.push(url)
			if (fail !== null) {
				throw fail
			}
			return { data: answers.shift() ?? {} }
		},
		generateUrl: (path) => path,
		confirmUnrecorded: async (count) => {
			seen.confirms.push(count)
			return confirm
		},
		notify: (text) => seen.notes.push(text),
		notifyError: (text) => seen.errors.push(text),
		translate: (text, vars = {}) =>
			text.replace(/\{(\w+)\}/g, (_, key) => String(vars[key])),
		reload: () => {
			seen.reloads++
		},
	})
	return { handlers, seen }
}

test('the portal detail page offers the action through the handler', () => {
	const page = manifest.pages.find((candidate) => candidate.id === 'PortalDetail')
	const action = page.config.headerActions.find(
		(candidate) => candidate.id === 'reload-design',
	)
	assert.equal(action.type, 'handler')
	assert.equal(action.handler, 'reloadPortalDesign')
	assert.equal(nl[action.label], 'Ontwerp opnieuw laden')
})

test('the route the handler posts to is declared', () => {
	assert.match(
		routes,
		/'siteReload#reload', 'url' => '\/api\/sites\/\{portal\}\/reload'/,
	)
	assert.equal(
		reloadPath('mijn-conduction'),
		'/apps/portaliq/api/sites/mijn-conduction/reload',
	)
})

test('a reload with nothing unrecorded posts once and says what it replaced and kept', async () => {
	const { handlers, seen } = harness({
		answers: [
			{
				replaced: { page: ['/', '/over'] },
				edited: { page: ['/contact'] },
				unrecorded: [],
			},
		],
	})

	assert.equal(
		await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } }),
		true,
	)
	assert.deepEqual(seen.posts, [
		'/apps/portaliq/api/sites/mijn-conduction/reload?unrecorded=keep',
	])
	assert.deepEqual(seen.confirms, [])
	assert.deepEqual(seen.notes, [
		'Design loaded again: 2 replaced, 1 kept because they were changed.',
	])
	assert.equal(seen.reloads, 1)
})

test('unrecorded objects are replaced only after the administrator confirms', async () => {
	const first = {
		replaced: {},
		edited: {},
		unrecorded: { page: ['/', '/over'], menu: ['main'] },
	}
	const confirmed = harness({
		answers: [
			first,
			{
				replaced: { page: ['/', '/over'], menu: ['main'] },
				edited: {},
				unrecorded: {},
			},
		],
		confirm: true,
	})
	await confirmed.handlers.reloadPortalDesign({
		item: { slug: 'mijn-conduction' },
	})
	assert.deepEqual(confirmed.seen.confirms, [3])
	assert.equal(
		confirmed.seen.posts[1],
		'/apps/portaliq/api/sites/mijn-conduction/reload?unrecorded=replace',
	)
	assert.deepEqual(confirmed.seen.notes, [
		'Design loaded again: 3 replaced, 0 kept because they were changed.',
	])

	const declined = harness({ answers: [first], confirm: false })
	await declined.handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } })
	assert.equal(declined.seen.posts.length, 1)
})

test('a failure names its cause and reloads nothing', async () => {
	const { handlers, seen } = harness({ fail: { response: { status: 403 } } })

	assert.equal(
		await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } }),
		false,
	)
	assert.deepEqual(seen.errors, [
		'Only an administrator may load the shipped design again.',
	])
	assert.equal(seen.reloads, 0)
	assert.equal(
		reloadFailure({ response: { status: 404 } }),
		'This portal has no shipped design.',
	)
	assert.equal(
		reloadFailure({ response: { status: 503 } }),
		'OpenRegister is not available. Try again later.',
	)
	assert.equal(
		reloadFailure({}),
		'The design could not be loaded again. Try again.',
	)
})

test('a portal without a slug posts nothing', async () => {
	const { handlers, seen } = harness()

	assert.equal(await handlers.reloadPortalDesign({ item: {} }), false)
	assert.deepEqual(seen.posts, [])
})

test('counts add up the keys of every schema', () => {
	assert.equal(countOf({ page: ['a', 'b'], menu: ['c'] }), 3)
	assert.equal(countOf([]), 0)
	assert.equal(countOf(undefined), 0)
})

test('a kept portal offers its differing fields and takes only the ticked ones', async () => {
	const kept = {
		replaced: {},
		edited: { portal: ['mijn-conduction'] },
		unrecorded: {},
		portal: {
			differs: [
				'closed',
				'residentMenu.onlyDeclared',
				'residentMenu.labels',
				'title',
			],
			applied: [],
			kept: [
				'closed',
				'residentMenu.onlyDeclared',
				'residentMenu.labels',
				'title',
			],
			skipped: [],
		},
	}
	const applied = {
		...kept,
		portal: {
			differs: kept.portal.differs,
			applied: ['closed', 'residentMenu.onlyDeclared', 'residentMenu.labels'],
			kept: ['title'],
			skipped: [],
		},
	}
	const bodies = []
	const asked = []
	const handlers = createSiteReloadHandlers({
		post: async (url, body) => {
			bodies.push({ url, body })
			return { data: bodies.length === 1 ? kept : applied }
		},
		generateUrl: (path) => path,
		confirmUnrecorded: async () => false,
		choosePortalSettings: async (fields) => {
			asked.push(fields)
			return ['closed', 'residentMenu']
		},
		notify: () => {},
		notifyError: () => {},
		translate: (text) => text,
		reload: () => {},
	})

	assert.equal(
		await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } }),
		true,
	)
	assert.deepEqual(asked, [
		[
			{ field: 'closed', paths: ['closed'] },
			{
				field: 'residentMenu',
				paths: ['residentMenu.onlyDeclared', 'residentMenu.labels'],
			},
			{ field: 'title', paths: ['title'] },
		],
	])
	assert.equal(bodies.length, 2)
	assert.deepEqual(bodies[0].body, {})
	assert.deepEqual(bodies[1].body, {
		apply: ['closed', 'residentMenu.onlyDeclared', 'residentMenu.labels'],
	})
	assert.match(bodies[1].url, /unrecorded=keep$/)
})

test('a closed or empty choice applies nothing', async () => {
	for (const choice of [null, [], ['nergens']]) {
		const bodies = []
		const handlers = createSiteReloadHandlers({
			post: async (url, body) => {
				bodies.push(body)
				return { data: { portal: { kept: ['closed'] } } }
			},
			generateUrl: (path) => path,
			confirmUnrecorded: async () => false,
			choosePortalSettings: async () => choice,
			notify: () => {},
			notifyError: () => {},
			translate: (text) => text,
			reload: () => {},
		})
		await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } })
		assert.equal(bodies.length, 1)
	}
})

test('nothing is asked when the portal took the shipped settings', async () => {
	let asked = 0
	const handlers = createSiteReloadHandlers({
		post: async () => ({
			data: {
				replaced: { portal: ['mijn-conduction'] },
				portal: { differs: ['closed'], applied: ['closed'], kept: [] },
			},
		}),
		generateUrl: (path) => path,
		confirmUnrecorded: async () => false,
		choosePortalSettings: async () => {
			asked++
			return ['closed']
		},
		notify: () => {},
		notifyError: () => {},
		translate: (text) => text,
		reload: () => {},
	})
	await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } })
	assert.equal(asked, 0)
})

test('the differing settings are the kept ones, or differs from an older server', () => {
	assert.deepEqual(
		differingSettings({ portal: { differs: ['a', 'b'], kept: ['b'] } }),
		['b'],
	)
	assert.deepEqual(differingSettings({ portal: { differs: ['a', '', 3] } }), ['a'])
	assert.deepEqual(differingSettings({}), [])
	assert.deepEqual(settingFields([]), [])
	assert.deepEqual(chosenSettings(['a.b', 'c'], 'a'), [])
	assert.deepEqual(chosenSettings(['a.b', 'a.c', 'c'], ['a']), ['a.b', 'a.c'])
})

test('a refused settings confirmation applies nothing', async () => {
	const kept = { portal: { differs: ['closed'] } }
	const bodies = []
	const handlers = createSiteReloadHandlers({
		post: async (url, body) => {
			bodies.push(body)
			return { data: kept }
		},
		generateUrl: (path) => path,
		confirmUnrecorded: async () => false,
		choosePortalSettings: async () => null,
		notify: () => {},
		notifyError: () => {},
		translate: (text) => text,
		reload: () => {},
	})

	await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } })
	assert.equal(bodies.length, 1)
})

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const OUT = join(ROOT, 'node_modules', '.cache', 'site-reload', String(process.pid))
const STUBS = {
	'@conduction/nextcloud-vue': 'export const CnDialog = { name: "CnDialog" }',
	'@nextcloud/vue':
		'export const NcButton = { name: "NcButton" }\nexport const NcCheckboxRadioSwitch = { name: "NcCheckboxRadioSwitch" }',
	'@nextcloud/l10n': 'export const translate = (app, text) => text',
}

/**
 * The options of PortalSettingsDialog, its script compiled with the component libraries stubbed.
 *
 * @return {Promise<object>} The component options.
 */
async function dialogOptions() {
	mkdirSync(OUT, { recursive: true })
	const file = join(ROOT, 'src/dialogs/PortalSettingsDialog.vue')
	const { descriptor } = parse(readFileSync(file, 'utf8'), { filename: file })
	const code = compileScript(descriptor, { id: 'x' }).content.replace(
		/from\s+['"]([^'"]+)['"]/g,
		(match, spec) => {
			if (!Object.hasOwn(STUBS, spec)) {
				return match
			}
			const stub = join(OUT, `${spec.replace(/[^a-z]/gi, '_')}.mjs`)
			writeFileSync(stub, STUBS[spec])
			return `from '${pathToFileURL(stub).href}'`
		},
	)
	const out = join(OUT, 'PortalSettingsDialog.mjs')
	writeFileSync(out, code)
	return (await import(pathToFileURL(out).href)).default
}

test('the settings dialog starts with nothing ticked and closes with the ticked fields', async () => {
	const dialog = await dialogOptions()
	assert.equal(dialog.name, 'PortalSettingsDialog')
	assert.deepEqual(dialog.emits, ['close'])
	assert.deepEqual(Object.keys(dialog.components).sort(), [
		'CnDialog',
		'NcButton',
		'NcCheckboxRadioSwitch',
	])
	assert.deepEqual(dialog.data(), { chosen: [], missing: false })

	const emitted = []
	const ctx = { ...dialog.data(), $emit: (...args) => emitted.push(args) }
	dialog.methods.confirm.call(ctx)
	assert.equal(ctx.missing, true)
	assert.deepEqual(emitted, [])

	dialog.methods.toggle.call(ctx, 'closed', true)
	dialog.methods.toggle.call(ctx, 'texts', true)
	dialog.methods.toggle.call(ctx, 'closed', false)
	dialog.methods.toggle.call(ctx, 'texts', true)
	assert.equal(ctx.missing, false)
	dialog.methods.confirm.call(ctx)
	assert.deepEqual(emitted, [['close', ['texts']]])
})

test('the settings dialog speaks Dutch', () => {
	const source = readFileSync(
		new URL('../src/dialogs/PortalSettingsDialog.vue', import.meta.url),
		'utf8',
	)
	const keys = [...source.matchAll(/t\(\s*'portaliq',\s*'([^']+)'/g)].map(
		(match) => match[1],
	)
	assert.ok(keys.length >= 4)
	for (const key of keys) {
		assert.ok(nl[key], `no Dutch for "${key}"`)
		assert.doesNotMatch(nl[key], /\u2014/)
	}
})
