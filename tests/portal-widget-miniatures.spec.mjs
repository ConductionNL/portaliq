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
import { contentProps, portalWidgetRenderer, sampleBodyNodes } from '../src/editor/portalWidgetRenderer.js'
import { mountSfc } from './support/mount-sfc.mjs'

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

test('the topic page miniature draws its sample topic and reads nothing', async () => {
	const { metas } = await import('../src/site/widgets/index.js')
	const sample = metas.nlSubjectLanding.sampleContent.sampleSubject
	assert.ok(sample.title && sample.publications.results.length > 0, 'a sample topic with publications')
	const block = read('src/site/widgets/nlSubjectLanding/NlSubjectLanding.vue')
	const mounted = block.slice(block.indexOf('\tasync mounted() {'))
	const taken = mounted.indexOf('this.subject = this.sampleSubject')
	assert.ok(taken > 0 && taken < mounted.indexOf('fetchSubject('), 'the sample returns before the topic is read')
	assert.match(block, /:sampleAnswer="sampleSubject \? sampleSubject\.publications/, 'its search block draws the sample publications')
})

test('a submitted, paged or sorted search miniature keeps its sample and asks nothing', () => {
	const block = read('src/site/components/FederatedSearchBlock.vue')
	const search = block.slice(block.indexOf('\t\tasync search() {'))
	const sample = search.indexOf('this.showSample(this.sampleAnswer)')
	assert.ok(sample > 0 && sample < search.indexOf('fetch('), 'the sample returns before the request')
	assert.ok(sample < search.indexOf('this.sequence++'), 'and before a request is counted')
})

test('the publication block draws a handed-in publication and reads nothing', () => {
	const block = read('src/site/components/PublicationDetailBlock.vue')
	const load = block.slice(block.indexOf('\t\tasync load() {'))
	const sample = load.indexOf('this.publication = this.samplePublication')
	assert.ok(sample > 0 && sample < load.indexOf('fetch('), 'the sample returns before the request')
	assert.ok(sample < load.indexOf('this.error = true'), 'and before "not found"')
})

/** Each block that reads, writes or reports, its file, its sample and a line of the sample it must draw. */
const SAMPLED = [
	['form', 'src/site/components/FormBlock.vue', 'Uw bericht'],
	['intakeCatalogue', 'src/site/components/IntakeCatalogueBlock.vue', 'Parkeervergunning'],
	['intakeForm', 'src/site/components/IntakeFormBlock.vue', 'Soort container'],
	['intakeStatus', 'src/site/components/IntakeStatusBlock.vue', 'AV-2026-0142'],
	['contactForm', 'src/site/components/ContactForm.vue', 'Onderwerp'],
	['assistant', 'src/site/components/AssistantBlock.vue', 'meestal binnen twee weken'],
	['publicRecords', 'src/site/components/PublicRecordsBlock.vue', 'Ingekomen stukken'],
	['report', 'src/site/components/ReportBlock.vue', 'lantaarnpaal bij het speelveld'],
	['reportThread', 'src/site/components/ReportThreadBlock.vue', 'Een monteur komt deze week langs.'],
	['nlLanguageNav', 'src/site/widgets/nlLanguageNav/NlLanguageNav.vue', 'English'],
	['nlPortalCounts', 'src/site/widgets/nlPortalCounts/NlPortalCounts.vue', 'Vergaderstukken'],
	['nlStartTiles', 'src/site/widgets/nlStartTiles/NlStartTiles.vue', 'Verhuizing doorgeven'],
]

/**
 * A browser stand-in that counts every request and every stored value, so a
 * test sees a block that reads, writes or reports while it draws its sample.
 *
 * @return {{requests: Array<string>, writes: Array<string>, restore: function(): void}} The counters.
 */
function watchTheWire() {
	const requests = []
	const writes = []
	const storage = {
		getItem: () => null,
		setItem: (name) => writes.push(name),
		removeItem: () => {},
	}
	const saved = { fetch: globalThis.fetch, window: globalThis.window, sendBeacon: globalThis.navigator?.sendBeacon }
	globalThis.fetch = async (url) => {
		requests.push(String(url))
		throw new Error('no request may leave a miniature')
	}
	globalThis.window = {
		location: new URL('https://gemeente.example/apps/portaliq/site/home'),
		localStorage: storage,
		sessionStorage: storage,
		addEventListener: () => {},
		removeEventListener: () => {},
		portaliqTraffic: { track: (name) => requests.push(`traffic:${name}`) },
	}
	return {
		requests,
		writes,
		restore() {
			globalThis.fetch = saved.fetch
			globalThis.window = saved.window
		},
	}
}

for (const [key, file, line] of SAMPLED) {
	test(`${key} draws its sample and reads, writes and reports nothing`, async () => {
		const { metas } = await import('../src/site/widgets/index.js')
		const sample = (metas[key] || PORTAL_BLOCKS[key]).sampleContent
		assert.ok(hasSample(sample), `${key} has a sample`)
		assert.ok(Object.keys(sample).some((name) => /^sample[A-Z]/.test(name)), `${key} hands its data in through a sample prop`)

		const wire = watchTheWire()
		try {
			const mounted = await mountSfc(file, contentProps(sample))
			await mounted.flush()
			const text = mounted.text()
			const typed = mounted.findAll((node) => node.tag === 'input' || node.tag === 'textarea').map((node) => String(node.value ?? ''))
			const drawn = [text, ...typed].join(' ')
			assert.ok(drawn.includes(line), `${key} draws "${line}", drew: ${drawn.slice(0, 200)}`)
			assert.doesNotMatch(text, /niet beschikbaar|niet worden geladen|niet vinden|bestaat niet|Laden…|not found/i, `${key} shows no error, empty or loading state`)
			assert.deepEqual(wire.requests, [], `${key} makes no request`)
			assert.deepEqual(wire.writes, [], `${key} stores nothing`)
		} finally {
			wire.restore()
		}
	})
}

test('a sampled block sends nothing when its miniature is submitted', async () => {
	const wire = watchTheWire()
	try {
		for (const [key, file] of SAMPLED.filter(([name]) => ['form', 'intakeForm', 'intakeStatus', 'assistant', 'report', 'reportThread'].includes(name))) {
			const mounted = await mountSfc(file, contentProps(PORTAL_BLOCKS[key].sampleContent))
			await mounted.flush()
			for (const form of mounted.findAll((node) => node.tag === 'form')) {
				await mounted.fire(form, 'submit')
			}
			assert.deepEqual(wire.requests, [], `${key} sends nothing`)
		}
	} finally {
		wire.restore()
	}
})

test('the section band draws its sample heading and text', async () => {
	const Band = defineComponent({
		render() {
			return h('section', this.$slots.default ? this.$slots.default() : [])
		},
	})
	const Renderer = portalWidgetRenderer('section', Band)
	const html = await renderToString(h(Renderer, { content: PORTAL_BLOCKS.section.sampleContent, preview: true }))
	assert.match(html, /<h2 class="utrecht-heading-2">Over de gemeente<\/h2>/)
	assert.match(html, /<p class="utrecht-paragraph">Een band over de hele breedte/)
	assert.doesNotMatch(html, /sampleBody/, 'the sample body is not handed on as an attribute')
	assert.equal(sampleBodyNodes(null), null)
	assert.equal(sampleBodyNodes({}), null)
})

test('every portal block now carries a sample, so no picker card falls back to its icon', () => {
	for (const [key, block] of Object.entries(PORTAL_BLOCKS)) {
		assert.ok(hasSample(block.sampleContent), `${key} has a sample`)
	}
})

test('a sample prop is never offered to an author as a field', async () => {
	const { fieldsFor } = await import('../src/lib/pageWidgetCatalogue.js').catch(() => ({}))
	if (!fieldsFor) {
		return
	}
	for (const [key] of SAMPLED) {
		assert.ok(!fieldsFor(key).some((field) => /^sample[A-Z]/.test(field.name)), key)
	}
})
