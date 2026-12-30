// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// progress-amount.spec.mjs: the progress widgets keep their value between zero
// and the maximum and read it as a whole percentage, both through the shared
// amount module and as the bar and the circle draw it.
//
// @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
//
// Usage:
//   node --test tests/progress-amount.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { progressAmount } from '../src/site/widgets/progressAmount.js'
import { mountSfc } from './support/mount-sfc.mjs'

const BAR = 'src/site/widgets/nlProgressBar/NlProgressBar.vue'
const CIRCLE = 'src/site/widgets/nlProgressCircle/NlProgressCircle.vue'

function read(props) {
	const vm = { value: 0, max: 100, ...props }
	for (const [name, fn] of Object.entries(progressAmount.computed)) {
		Object.defineProperty(vm, name, { get: () => fn.call(vm) })
	}
	return vm
}

test('the bar reads a typed value against its maximum as a rounded share', async () => {
	const w = await mountSfc(BAR, { value: '3', max: '8', label: 'Stappen' })
	assert.equal(w.vm.safeMax, 8)
	assert.equal(w.vm.safeValue, 3)
	assert.equal(w.vm.percentText, '38%')
	assert.equal(w.vm.finished, false)
})

test('a value past the maximum is full, a negative one empty, a missing maximum 100', async () => {
	const full = await mountSfc(BAR, { value: 250, max: 200 })
	assert.equal(full.vm.percentText, '100%')
	assert.equal(full.vm.finished, true)
	const empty = await mountSfc(CIRCLE, { value: -4, max: 'x' })
	assert.equal(empty.vm.safeMax, 100)
	assert.equal(empty.vm.safeValue, 0)
	assert.equal(empty.vm.percentText, '0%')
})

test('the circle leaves the undone share of its ring undrawn', async () => {
	const w = await mountSfc(CIRCLE, { value: 1, max: 4 })
	assert.equal(w.vm.percentText, '25%')
	const ring = 2 * Math.PI * 18
	assert.equal(w.vm.dashOffset, (ring * 0.75).toFixed(2))
})

test('a value inside the range reads as its percentage', () => {
	assert.equal(read({ value: 25, max: 200 }).percentText, '13%')
	assert.equal(read({ value: '50', max: '100' }).percentText, '50%')
})

test('a value past the maximum is held at the maximum, a negative one at zero', () => {
	assert.equal(read({ value: 500, max: 100 }).safeValue, 100)
	assert.equal(read({ value: -5, max: 100 }).safeValue, 0)
	assert.equal(read({ value: 500, max: 100 }).percentText, '100%')
})

test('a missing or non-numeric maximum falls back to 100 and a negative one is held at 1', () => {
	assert.equal(read({ value: 40, max: 'abc' }).safeMax, 100)
	assert.equal(read({ value: 40, max: 0 }).safeMax, 100)
	assert.equal(read({ value: 40, max: -3 }).safeMax, 1)
})

test('a non-numeric value counts as zero', () => {
	assert.equal(read({ value: 'x', max: 100 }).percentText, '0%')
})
