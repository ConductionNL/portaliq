#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// portal-widget-miniatures.spec.mjs: a picker card draws its portal widget
// from the widget's sample, never a blank frame, a load error or "not found".
//
// Usage:
//   node --test tests/portal-widget-miniatures.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { defineComponent, h } from 'vue'
import { renderToString } from 'vue/server-renderer'
import { hasSample, PORTAL_BLOCKS, portalWidgetEntry } from '../src/editor/portalWidgetEntries.js'
import { contentProps, portalWidgetRenderer } from '../src/editor/portalWidgetRenderer.js'

const read = (file) => readFileSync(new URL(`../${file}`, import.meta.url), 'utf8')

/** A stand-in widget that takes its settings as props, as every portal widget does. */
const Tabs = defineComponent({
	props: { tabs: { type: Array, default: () => [] } },
	render() {
		return h('ul', this.tabs.map((tab) => h('li', tab.title)))
	},
})

const lookups = {
	metas: {},
	fieldsFor: () => [],
	defaultSizeFor: () => ({ gridWidth: 12, gridHeight: 4 }),
}

test('the registry content reaches a portal widget as its props', async () => {
	const Renderer = portalWidgetRenderer('nlTabs', Tabs)
	const html = await renderToString(h(Renderer, {
		content: { tabs: [{ title: 'Particulier' }, { title: 'Ondernemer' }] },
		preview: true,
	}))
	assert.match(html, /<li>Particulier<\/li><li>Ondernemer<\/li>/)
	assert.equal(await renderToString(h(Renderer, {})), '<ul></ul>')
})

test('content that is not an object gives no props, and a key without a component no renderer', () => {
	assert.deepEqual(contentProps({ a: 1 }), { a: 1 })
	assert.deepEqual(contentProps(null), {})
	assert.deepEqual(contentProps([1]), {})
	assert.equal(portalWidgetRenderer('assistant', null), null)
})

test('every portal widget is registered through the renderer, the library’s own renderers stay', () => {
	const register = read('src/editor/registerPortalWidgets.js')
	assert.match(register, /renderer: library\?\.renderer \|\| portalWidgetRenderer\(type, publicWidgetFor\(type\)\)/)
})

test('the widgets that read data carry a sample they draw without a request', () => {
	for (const key of ['siteNavigation', 'sharedBlock', 'contributions', 'federatedSearch', 'publicationDetail', 'glossary', 'cardGrid', 'search']) {
		assert.ok(hasSample(PORTAL_BLOCKS[key].sampleContent), key)
		assert.deepEqual(portalWidgetEntry(key, lookups).sampleContent, PORTAL_BLOCKS[key].sampleContent, key)
	}
	assert.ok(PORTAL_BLOCKS.federatedSearch.sampleContent.sampleAnswer.results.length > 0)
	assert.ok(PORTAL_BLOCKS.publicationDetail.sampleContent.samplePublication.title)
	assert.equal(PORTAL_BLOCKS.sharedBlock.sampleContent.widgets[0].widgetKey, 'markdown')
	assert.ok(PORTAL_BLOCKS.siteNavigation.sampleContent.groups[0].items.length > 0)
})

test('a portal block without a sample shows its icon, not a blank or failing widget', () => {
	assert.equal(hasSample({}), false)
	assert.equal(hasSample(null), false)
	for (const [key, block] of Object.entries(PORTAL_BLOCKS)) {
		const sample = portalWidgetEntry(key, lookups).sampleContent
		if (hasSample(block.sampleContent)) {
			assert.ok(sample, key)
		} else {
			assert.equal(sample, null, `${key} has no sample, so its card shows the icon`)
		}
	}
})

test('the search block draws a handed-in answer and reads nothing', () => {
	const block = read('src/site/components/FederatedSearchBlock.vue')
	const mounted = block.slice(block.indexOf('\tmounted() {'), block.indexOf('\tbeforeUnmount()'))
	const sample = mounted.indexOf('this.showSample(this.sampleAnswer)')
	assert.ok(sample > 0 && sample < mounted.indexOf('this.search()'), 'the sample returns before the search')
	assert.ok(sample < mounted.indexOf('this.readLocation()'), 'and before the address is read')
	const show = block.slice(block.indexOf('\t\tshowSample(answer) {'), block.indexOf('\t\t},', block.indexOf('\t\tshowSample(answer) {')))
	assert.doesNotMatch(show, /fetch|reportSearch|writeLocation/)
})

test('the publication block draws a handed-in publication and reads nothing', () => {
	const block = read('src/site/components/PublicationDetailBlock.vue')
	const load = block.slice(block.indexOf('\t\tasync load() {'))
	const sample = load.indexOf('this.publication = this.samplePublication')
	assert.ok(sample > 0 && sample < load.indexOf('fetch('), 'the sample returns before the request')
	assert.ok(sample < load.indexOf('this.error = true'), 'and before "not found"')
})
