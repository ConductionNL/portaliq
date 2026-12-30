#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// portal-traffic-kpi-card.spec.mjs: a traffic KPI card on a portal's detail
// page asks the summary endpoint for its own portal and the page period, reads
// "Not measured" without asking anything when measurement is off, and opens
// the Traffic page with its portal selected (portal-traffic-kpi-cards).
//
// The card's computed values are read with a context this spec builds, so the
// library and the translation function are stubbed.
//
// Usage:
//   node --test tests/portal-traffic-kpi-card.spec.mjs
//
// @spec openspec/specs/portal-traffic-kpi-cards/spec.md#requirement-the-portal-page-must-open-with-four-traffic-kpi-cards

import { compileScript, parse } from '@vue/compiler-sfc'
import assert from 'node:assert/strict'
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { dirname, join, resolve } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath, pathToFileURL } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const OUT = join(ROOT, 'node_modules', '.cache', 'portal-traffic-kpi-card', String(process.pid))
const SFC = 'src/widgets/PortalTrafficKpi.vue'

const STUBS = {
	'@conduction/nextcloud-vue': 'export const CnStatWidget = { name: "CnStatWidget" }',
}

async function load() {
	mkdirSync(OUT, { recursive: true })
	const file = join(ROOT, SFC)
	const { descriptor } = parse(readFileSync(file, 'utf8'), { filename: file })
	let code = compileScript(descriptor, { id: 'x' }).content
	code = code.replace(/from\s+['"]([^'"]+)['"]/g, (match, spec) => {
		if (Object.hasOwn(STUBS, spec)) {
			const stub = join(OUT, `${spec.replace(/[^a-z]/gi, '_')}.mjs`)
			writeFileSync(stub, STUBS[spec])
			return `from '${pathToFileURL(stub).href}'`
		}
		if (spec.startsWith('.')) {
			return `from '${pathToFileURL(resolve(dirname(file), spec)).href}'`
		}
		return match
	})
	const out = join(OUT, 'PortalTrafficKpi.mjs')
	writeFileSync(out, code)
	return (await import(pathToFileURL(out).href)).default
}

const component = await load()
const { computed } = component

// The card as the portal page mounts it: the manifest's content and the portal
// being viewed. Computed values that read each other are wired through `this`.
function card(content, objectData) {
	const vm = { content, objectData, t: (app, text) => text }
	for (const name of ['testId', 'pageScope', 'slug', 'period']) {
		Object.defineProperty(vm, name, { get: () => computed[name].call(vm) })
	}
	vm.pageCard = (base) => component.methods.pageCard.call(vm, base)
	return computed.cardContent.call(vm)
}

const PAGE_VIEWS = {
	metric: 'pageViews',
	label: 'Page views',
	testId: 'portal-kpi-page-views',
	days: '@workspace.period',
}
const MEASURED = { slug: 'open-tilburg', traffic: { enabled: true } }

test('a measured portal asks the summary for its own figures over the page period', () => {
	const content = card(PAGE_VIEWS, MEASURED)
	assert.deepEqual(content.endpointSource, {
		url: '/apps/portaliq/api/traffic/summary',
		params: { portal: 'open-tilburg', days: '@workspace.period' },
	})
	assert.equal(content.valueField, 'pageViews')
	assert.equal(content.emptyText, undefined)
})

test('an unmeasured portal reads "Not measured" and gets no endpoint to ask', () => {
	for (const portal of [
		{ slug: 'open-breda' },
		{ slug: 'open-breda', traffic: {} },
		{ slug: 'open-breda', traffic: { enabled: false } },
		{ slug: 'open-breda', traffic: { enabled: 'true' } },
	]) {
		const content = card(PAGE_VIEWS, portal)
		assert.equal(content.emptyText, 'Not measured')
		assert.equal(content.endpointSource, undefined)
		assert.equal(content.valueField, undefined)
	}
})

test('every card opens the Traffic page with its own portal selected', () => {
	for (const portal of [MEASURED, { slug: 'open-breda' }]) {
		assert.deepEqual(card(PAGE_VIEWS, portal).route, {
			name: 'Traffic',
			query: { portal: portal.slug },
		})
	}
	// Without a portal there is nothing to select.
	assert.deepEqual(card(PAGE_VIEWS, null).route, { name: 'Traffic' })
})

// The Traffic page's overview, which reads `?portal=` when a card links here.
// Everything it imports besides the summary helpers is stubbed: only its
// selectFromQuery method is read.
async function loadOverview() {
	const file = join(ROOT, 'src/widgets/TrafficOverview.vue')
	const { descriptor } = parse(readFileSync(file, 'utf8'), { filename: file })
	let code = compileScript(descriptor, { id: 'x' }).content
	code = code.replace(/import\s+([\s\S]*?)\s+from\s+['"]([^'"]+)['"]/g, (match, names, spec) => {
		if (spec === '../lib/trafficSummary.js') {
			return `import ${names} from '${pathToFileURL(resolve(dirname(file), spec)).href}'`
		}
		const bound = names.replace(/[{}\s]/g, '').split(',').filter(Boolean)
		return bound.map((name) => `const ${name} = {}`).join('\n')
	})
	const out = join(OUT, 'TrafficOverview.mjs')
	writeFileSync(out, code)
	return (await import(pathToFileURL(out).href)).default
}

const overview = await loadOverview()

test('the Traffic page selects the portal named in ?portal=, and keeps its own otherwise', () => {
	const select = (query, report) => {
		overview.methods.selectFromQuery.call({ $route: { query }, report })
		return report
	}
	assert.deepEqual(
		select({ portal: 'open-breda' }, { portalSlug: 'open-tilburg', segment: 'mobile' }),
		{ portalSlug: 'open-breda', segment: '' },
	)
	for (const query of [{}, { portal: '' }, { portal: ['open-breda'] }, { portal: 'open-tilburg' }]) {
		assert.deepEqual(
			select(query, { portalSlug: 'open-tilburg', segment: 'mobile' }),
			{ portalSlug: 'open-tilburg', segment: 'mobile' },
		)
	}
})

// The Traffic page's widgets decide "not measured" and "no traffic recorded
// yet" in one mixin. Its store import is stubbed: the context below stands in.
async function loadMixin() {
	const file = join(ROOT, 'src/widgets/trafficWidgetMixin.js')
	const code = readFileSync(file, 'utf8')
		.replace("from '../lib/trafficSummary.js'", `from '${pathToFileURL(join(ROOT, 'src/lib/trafficSummary.js')).href}'`)
		.replace(/import \{ useTrafficReportStore \} from '..\/store\/traffic.js'/, 'const useTrafficReportStore = () => ({})')
	const out = join(OUT, 'trafficWidgetMixin.mjs')
	writeFileSync(out, code)
	return (await import(pathToFileURL(out).href)).default
}

const mixin = await loadMixin()

test('the Traffic page says "not measured" and "no traffic recorded yet" apart, and draws the numbers otherwise', () => {
	const state = ({ portal = MEASURED, loading = false, hasData = true } = {}) => {
		const vm = { loading, portal, summary: { hasData } }
		Object.defineProperty(vm, 'measured', { get: () => mixin.computed.measured.call(vm) })
		return mixin.computed.emptyState.call(vm)
	}
	assert.equal(state(), '')
	assert.equal(state({ hasData: false }), 'no-data')
	assert.equal(state({ portal: { slug: 'open-breda' } }), 'not-measured')
	assert.equal(state({ portal: { slug: 'open-breda' }, hasData: false }), 'not-measured')
	assert.equal(state({ portal: null }), 'not-measured')
	// While the report loads neither state is drawn yet.
	assert.equal(state({ loading: true, hasData: false }), '')

	const empty = readFileSync(join(ROOT, 'src/widgets/TrafficEmptyState.vue'), 'utf8')
	assert.match(empty, /data-testid="traffic-not-measured"/)
	assert.match(empty, /data-testid="traffic-empty"/)
})
