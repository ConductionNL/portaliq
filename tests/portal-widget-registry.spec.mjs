#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// portal-widget-registry.spec.mjs: every widget the visitor mounts is
// described for the shared registry, and nothing else is
// (pages-on-shared-widget-gallery REQ-PGW-001, task 2).
//
// The visitor's allow-list is `PUBLIC_WIDGETS` in WidgetGrid.vue: its own
// keys, the nl* loaders and the library's site blocks. This reads that list
// from the source, runs every key through portalWidgetEntries.js, and checks
// the registration module stays out of the visitor's entry once built.
//
// Usage:
//   node --test tests/portal-widget-registry.spec.mjs

import assert from 'node:assert/strict'
import { existsSync, readdirSync, readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	KIND_ICONS,
	PORTAL_BLOCKS,
	portalWidgetEntries,
	portalWidgetEntry,
} from '../src/editor/portalWidgetEntries.js'
import { humanise, widgetLabel } from '../src/lib/widgetLabels.js'
import { loaders, metas, WIDGET_GROUPS } from '../src/site/widgets/index.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const GRID = readFileSync(join(ROOT, 'src/site/components/WidgetGrid.vue'), 'utf8')
const SITE_BLOCKS = readFileSync(
	join(ROOT, 'node_modules/@conduction/nextcloud-vue/src/public/index.js'),
	'utf8',
)
const REGISTER = readFileSync(
	join(ROOT, 'src/editor/registerPortalWidgets.js'),
	'utf8',
)

/**
 * The keys of an object literal that starts at `marker` in `source`.
 *
 * @param {string} source The file.
 * @param {string} marker The text before the opening brace.
 * @return {Array<string>} The keys, one level deep.
 */
function literalKeys(source, marker) {
	const start = source.indexOf(marker)
	assert.ok(start >= 0, `${marker} is in the source`)
	const body = source.slice(start + marker.length, source.indexOf('\n}', start))
	return [...body.matchAll(/^\t([a-zA-Z]+):/gm)].map((match) => match[1])
}

/** What the visitor mounts: WidgetGrid's own keys, the nl* loaders and the site blocks. */
const VISITOR_KEYS = [
	...new Set([
		...literalKeys(GRID, 'const PUBLIC_WIDGETS = {'),
		...Object.keys(loaders),
		...literalKeys(SITE_BLOCKS, 'export const siteBlockRegistry = {'),
	]),
]

const LOOKUPS = {
	metas,
	fieldsFor: (key) => metas[key]?.fields || [],
	defaultSizeFor: () => ({ gridWidth: 4, gridHeight: 3 }),
}

const KINDS = WIDGET_GROUPS.map((entry) => entry.group)

test('every key the visitor mounts is described, with all gallery fields', () => {
	assert.ok(VISITOR_KEYS.length > 70, `${VISITOR_KEYS.length} visitor keys`)
	const { entries, undescribed } = portalWidgetEntries(VISITOR_KEYS, LOOKUPS)
	assert.deepEqual(undescribed, [], 'keys the visitor mounts without an entry')
	for (const entry of entries) {
		assert.ok(KINDS.includes(entry.kind), `${entry.type}: kind ${entry.kind}`)
		assert.ok(entry.displayName.trim() !== '', `${entry.type}: displayName`)
		assert.ok(entry.description.trim() !== '', `${entry.type}: description`)
		assert.ok(!entry.description.includes('—'), `${entry.type}: no em-dash`)
		assert.ok(Array.isArray(entry.synonyms) && entry.synonyms.length > 0)
		// null: a block with nothing to draw shows its icon in the picker.
		assert.ok(
			entry.sampleContent === null || typeof entry.sampleContent === 'object',
			`${entry.type}: sampleContent`,
		)
		for (const side of ['gridWidth', 'gridHeight']) {
			const size = entry.defaultSize[side]
			assert.ok(
				Number.isInteger(size) && size >= 1 && size <= 12,
				`${entry.type}: ${side} ${size}`,
			)
		}
		assert.equal(entry.icon, KIND_ICONS[entry.kind])
	}
})

test('a widget the visitor mounts without a description fails, named', () => {
	const { undescribed } = portalWidgetEntries(
		[...VISITOR_KEYS, 'nlNieuw'],
		LOOKUPS,
	)
	assert.deepEqual(undescribed, ['nlNieuw'])
})

test('nothing is described that the visitor does not mount', () => {
	for (const key of [...Object.keys(PORTAL_BLOCKS), ...Object.keys(metas)]) {
		assert.ok(VISITOR_KEYS.includes(key), `${key} is described but not mounted`)
	}
})

test('the heading widget reads as the spec says', () => {
	const entry = portalWidgetEntry('nlHeading', LOOKUPS)
	assert.equal(entry.displayName, 'Heading')
	assert.equal(entry.kind, 'content')
	assert.deepEqual(entry.defaultSize, { gridWidth: 12, gridHeight: 1 })
	assert.ok(entry.synonyms.includes('Heading'), 'the NL Design System name')
	assert.equal(entry.fields, metas.nlHeading.fields)
})

test('a block is named in English, and a Dutch editor reads the board name', () => {
	const nl = JSON.parse(readFileSync(join(ROOT, 'src/shared/i18n/widgets/nl.json'), 'utf8'))
	assert.equal(portalWidgetEntry('report', LOOKUPS).displayName, 'Report a problem')
	for (const [key, block] of Object.entries(PORTAL_BLOCKS)) {
		const board = widgetLabel(key, {})
		if (board !== humanise(key)) {
			assert.equal(nl[block.displayName], board, `${key} reads as the board names it`)
		}
	}
})

test('the registration marks every widget public, on the portal page surface', () => {
	assert.match(REGISTER, /public: true,/)
	assert.match(REGISTER, /form: fieldListFormFor\(type, fields\)/)
	assert.match(
		REGISTER,
		/surfaces: library \? library\.surfaces : \[PORTAL_PAGE_SURFACE\]/,
	)
	// The keys are the public set, less those already registered (a key that
	// becomes public later, the assistant, is registered on a second call).
	assert.match(REGISTER, /const keys = publicWidgetKeys\(\)\.filter\(\(key\) => !registered\.has\(key\)\)/)
	assert.match(REGISTER, /portalWidgetEntries\(keys,/)
})

test('the registration is loaded by the editor and not by the visitor', () => {
	const editor = readFileSync(join(ROOT, 'src/editor/PageGridEditor.vue'), 'utf8')
	assert.match(editor, /import '\.\/registerPortalWidgets\.js'/)
	for (const file of ['src/site/main.js', 'src/site/App.vue']) {
		const path = join(ROOT, file)
		if (existsSync(path)) {
			assert.doesNotMatch(readFileSync(path, 'utf8'), /registerPortalWidgets/)
		}
	}

	const site = join(ROOT, 'js/portaliq-site.js')
	if (!existsSync(site)) {
		return
	}
	const marker = 'PortalWidgetForm-'
	assert.ok(
		!readFileSync(site, 'utf8').includes(marker),
		'the visitor entry holds the registration',
	)
	const editorChunks = readdirSync(join(ROOT, 'js')).filter(
		(name) => name.startsWith('portaliq-site-editor') && name.endsWith('.js'),
	)
	assert.ok(
		editorChunks.some((name) =>
			readFileSync(join(ROOT, 'js', name), 'utf8').includes(marker),
		),
		'the editor bundle holds the registration',
	)
})
