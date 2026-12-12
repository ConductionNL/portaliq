// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// traffic-kpi-loading.spec.mjs: a Traffic page KPI card never draws a 0 it
// does not know yet. The library's CnStatsBlock draws a 0 count before its
// loading state when showZeroCount is on, so the card turns it on only once
// the report has loaded and has records; while it loads the card shows the
// loading state, and "Not measured" / "No traffic recorded yet" stay as they
// were (portal-traffic-kpi-cards: never a zero for either).
//
// Usage:
//   node --test tests/traffic-kpi-loading.spec.mjs
//
// @spec openspec/specs/portal-traffic-kpi-cards/spec.md#requirement-the-traffic-page-must-show-its-four-headline-numbers-as-kpi-cards

import { compileScript, parse } from '@vue/compiler-sfc'
import assert from 'node:assert/strict'
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { dirname, join, resolve } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath, pathToFileURL } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const OUT = join(ROOT, 'node_modules', '.cache', 'traffic-kpi-loading', String(process.pid))
const SFC = 'src/widgets/TrafficKpi.vue'

// The library and the mixin (which reaches the pinia store) are stubbed: this
// spec reads the card's own computed values with a context it builds itself.
const STUBS = {
	'@conduction/nextcloud-vue': 'export const CnStatsBlock = { name: "CnStatsBlock" }',
	'./trafficWidgetMixin.js': 'export default {}',
}

/**
 * Compile the card's script into an importable module.
 *
 * @return {Promise<object>} The component options.
 */
async function card() {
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
	const out = join(OUT, 'TrafficKpi.mjs')
	writeFileSync(out, code)
	return (await import(pathToFileURL(out).href)).default
}

const component = await card()
const template = readFileSync(join(ROOT, SFC), 'utf8')

test('the card hands the library its own zero rule, next to its loading flag', () => {
	assert.match(template, /:showZeroCount="showZero"/)
	assert.match(template, /:loading="loading"/)
})

test('while the report loads, a 0 total is not drawn as a number', () => {
	assert.equal(component.computed.showZero.call({ loading: true, emptyState: '' }), false)
})

test('a loaded report with records draws its 0 as a measured 0', () => {
	assert.equal(component.computed.showZero.call({ loading: false, emptyState: '' }), true)
})

test('an unmeasured portal or a portal without records never draws a 0', () => {
	assert.equal(component.computed.showZero.call({ loading: false, emptyState: 'not-measured' }), false)
	assert.equal(component.computed.showZero.call({ loading: false, emptyState: 'no-data' }), false)
})

test('the count itself is unchanged: the metric total, or 0 under an empty state', () => {
	const count = component.computed.count
	assert.equal(count.call({ emptyState: '', summary: { totals: { pageViews: 8 } }, content: { metric: 'pageViews' } }), 8)
	assert.equal(count.call({ emptyState: 'no-data', summary: { totals: { pageViews: 8 } }, content: { metric: 'pageViews' } }), 0)
})
