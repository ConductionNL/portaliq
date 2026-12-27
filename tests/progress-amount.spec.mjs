#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// progress-amount.spec.mjs: the progress widget keeps its value between zero
// and the maximum and reads it as a whole percentage.
//
// Usage:
//   node --test tests/progress-amount.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { progressAmount } from '../src/site/widgets/progressAmount.js'

function read(props) {
	const vm = { value: 0, max: 100, ...props }
	for (const [name, fn] of Object.entries(progressAmount.computed)) {
		Object.defineProperty(vm, name, { get: () => fn.call(vm) })
	}
	return vm
}

test('a value inside the range reads as its percentage', () => {
	assert.equal(read({ value: 25, max: 200 }).percentText, '13%')
	assert.equal(read({ value: '50', max: '100' }).percentText, '50%')
})

test('a value past the maximum is held at the maximum, a negative one at zero', () => {
	assert.equal(read({ value: 500, max: 100 }).safeValue, 100)
	assert.equal(read({ value: -5, max: 100 }).safeValue, 0)
	assert.equal(read({ value: 500, max: 100 }).percentText, '100%')
})

test('a missing or non-numeric maximum falls back to 100 and zero is held at 1', () => {
	assert.equal(read({ value: 40, max: 'abc' }).safeMax, 100)
	assert.equal(read({ value: 40, max: 0 }).safeMax, 100)
	assert.equal(read({ value: 40, max: -3 }).safeMax, 1)
})

test('a non-numeric value counts as zero', () => {
	assert.equal(read({ value: 'x', max: 100 }).percentText, '0%')
})
