#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// widget-names-language.spec.mjs: the widget picker's card names and
// descriptions are English source strings, translated through the site
// catalogue's widget strings (nl, en, fr, de) in the editor's language.
//
// Usage:
//   node --test tests/widget-names-language.spec.mjs

import assert from 'node:assert/strict'
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath, pathToFileURL } from 'node:url'
import { portalCatalogue, translatedCard } from '../src/editor/portalCatalogue.js'
import { PORTAL_BLOCKS, portalWidgetEntry } from '../src/editor/portalWidgetEntries.js'
import { metas } from '../src/site/widgets/index.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (path) => readFileSync(join(ROOT, path), 'utf8')
const LANGUAGES = ['en', 'nl', 'fr', 'de']
const widgets = Object.fromEntries(LANGUAGES.map((language) => [language, JSON.parse(read(`src/shared/i18n/widgets/${language}.json`))]))

/** Every name and description a picker card shows, as written in the source. */
const SOURCE = [
	...Object.values(PORTAL_BLOCKS).flatMap((block) => [block.displayName, block.description]),
	...Object.values(metas).flatMap((meta) => [meta.label, meta.description]),
]

/**
 * Load a module that imports JSON, with each JSON import written inline, so
 * plain node runs it as the bundler does.
 *
 * @param {string} file The module, relative to the repository.
 * @param {Record<string, string>} replace More specifiers to point elsewhere.
 * @return {Promise<object>} The module.
 */
async function loadWithJson(file, replace = {}) {
	const dir = join(ROOT, 'node_modules', '.cache', 'widget-names', String(process.pid))
	mkdirSync(dir, { recursive: true })
	let code = read(file).replace(/^import (\w+) from '(\.[^']+\.json)'$/gm, (line, name, spec) =>
		`const ${name} = ${read(join(dirname(file), spec))}`,
	)
	for (const [from, to] of Object.entries(replace)) {
		code = code.split(`'${from}'`).join(`'${to}'`)
	}
	code = code.replace(/from '(\.[^']+)'/g, (match, spec) => `from '${pathToFileURL(join(ROOT, dirname(file), spec)).href}'`)
	const out = join(dir, file.replace(/[/\\]/g, '_'))
	writeFileSync(out, code)
	return import(pathToFileURL(out).href)
}

test('every widget string is present in all four languages', () => {
	const keys = Object.keys(widgets.en).sort()
	for (const language of LANGUAGES) {
		assert.deepEqual(Object.keys(widgets[language]).sort(), keys, `${language}.json has the same keys as en.json`)
		for (const [key, value] of Object.entries(widgets[language])) {
			assert.ok(String(value).trim() !== '', `${language}: "${key}" is translated`)
			assert.doesNotMatch(value, /—|--/, `${language}: "${key}" has no dash for a pause`)
		}
	}
})

test('the default is English: en.json maps every key to itself', () => {
	assert.deepEqual(Object.entries(widgets.en).filter(([key, value]) => key !== value), [])
})

test('every card name and description is an English key of the catalogue', () => {
	for (const text of SOURCE) {
		assert.ok(Object.hasOwn(widgets.en, text), `"${text}" is in src/shared/i18n/widgets/en.json`)
	}
	assert.deepEqual(Object.keys(widgets.en).filter((key) => !SOURCE.includes(key)), [], 'no widget string is left over')
})

test('a card is named in English in the source and in Dutch in the catalogue', () => {
	assert.equal(metas.nlTabs.label, 'Tabs')
	assert.equal(widgets.nl.Tabs, 'Tabbladen')
	assert.equal(portalWidgetEntry('report', { metas, fieldsFor: () => [], defaultSizeFor: () => ({ gridWidth: 12, gridHeight: 4 }) }).displayName, 'Report a problem')
})

test('a widget string the site catalogue also holds reads the same there', () => {
	for (const language of ['nl', 'fr', 'de']) {
		const site = JSON.parse(read(`src/shared/i18n/${language}.json`))
		for (const [key, value] of Object.entries(widgets[language])) {
			if (Object.hasOwn(site, key)) {
				assert.equal(value, site[key], `${language}: "${key}"`)
			}
		}
	}
})

test('the visitor entry never imports the widget strings', () => {
	assert.doesNotMatch(read('src/shared/i18n/index.js'), /widgets\//)
	assert.match(read('src/editor/widgetNames.js'), /extendCatalogue\(\{ nl, fr, de \}\)/)
	assert.match(read('src/editor/PageGridEditor.vue'), /translate: widgetWords\(this\.language \|\| getLanguage\(\)\)/)
	assert.match(read('src/editor/SiteEditMode.vue'), /:language="editorLanguage"/)
})

test('the picker cards read in the editor language, and English for any other', async () => {
	const i18n = await loadWithJson('src/shared/i18n/index.js')
	const names = await loadWithJson('src/editor/widgetNames.js', {
		'../shared/i18n/index.js': pathToFileURL(join(ROOT, 'node_modules', '.cache', 'widget-names', String(process.pid), 'src_shared_i18n_index.js')).href,
	})
	assert.equal(typeof i18n.extendCatalogue, 'function')
	const catalogue = () => [
		{ type: 'nlTabs', title: 'Tabs', line: metas.nlTabs.description },
		{ type: 'report', title: 'Report a problem', line: PORTAL_BLOCKS.report.description },
	]
	const titles = (language) =>
		portalCatalogue({ catalogue, registry: {}, publicKeys: ['nlTabs', 'report'], translate: names.widgetWords(language) }).map((card) => card.title)
	assert.deepEqual(titles('nl'), ['Tabbladen', 'Misstand melden'])
	assert.deepEqual(titles('nl_NL'), ['Tabbladen', 'Misstand melden'])
	assert.deepEqual(titles('de'), ['Registerkarten', 'Problem melden'])
	assert.deepEqual(titles('fr'), ['Onglets', 'Signaler un problème'])
	assert.deepEqual(titles('en'), ['Tabs', 'Report a problem'])
	assert.deepEqual(titles('es'), ['Tabs', 'Report a problem'])
	assert.deepEqual(titles(''), ['Tabs', 'Report a problem'])
	assert.equal(
		portalCatalogue({ catalogue, registry: {}, publicKeys: ['nlTabs'], translate: names.widgetWords('nl') })[0].line,
		'Teksten onder tabbladen, één tegelijk zichtbaar.',
	)
})

test('a card is translated without losing its other fields, and without a translator stays as written', () => {
	const card = { type: 'x', title: 'Tabs', line: '', kind: 'layout', size: { w: 4, h: 2 } }
	assert.deepEqual(translatedCard(card, () => 'Z'), { ...card, title: 'Z', line: '' })
	const cards = portalCatalogue({ catalogue: () => [card], registry: {}, publicKeys: ['x'] })
	assert.equal(cards[0].title, 'Tabs')
})
