#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// scaffold-components.spec.mjs: the runtime behaviour of the three scaffold
// demo components (StatusBadge, ExampleModal, EmailField), asserted on the
// component definitions themselves. Browser tests cannot reach them, see the
// @e2e exclude lines in openspec/specs/scaffold-components/spec.md.
//
// Usage:
//   node --test tests/scaffold-components.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

const BADGE = 'src/cellRenderers/StatusBadge.vue'
const MODAL = 'src/modals/ExampleModal.vue'
const EMAIL = 'src/formFields/EmailField.vue'

// The modal imports the shared library and the Nextcloud components, which
// node cannot load; its methods do not touch them.
const MODAL_STUBS = {
	'@conduction/nextcloud-vue': 'export const CnDialog = { name: "CnDialog" }',
	'@nextcloud/vue': 'export const NcButton = { name: "NcButton" }',
}

test('a status value is normalised into a CSS-safe class (REQ-COMP-001)', async () => {
	const badge = await loadSfc(BADGE)
	assert.equal(badge.computed.normalised.call({ value: 'In Progress' }), 'in-progress')
	assert.equal(badge.computed.normalised.call({ value: 'Failed -- (retry)' }), 'failed-retry-')
	const html = await renderSfc(BADGE, { value: 'In Progress' })
	assert.match(html, /status-badge--in-progress/)
	assert.match(html, /In Progress/)
})

test('an empty status falls back to unknown (REQ-COMP-001)', async () => {
	const badge = await loadSfc(BADGE)
	assert.equal(badge.computed.normalised.call({ value: '' }), 'unknown')
	assert.match(await renderSfc(BADGE, { value: '' }), /status-badge--unknown/)
})

function emitter() {
	const events = []
	return { events, $emit: (...args) => events.push(args) }
}

test('confirming relays confirm and asks the parent to close (REQ-COMP-002)', async () => {
	const modal = await loadSfc(MODAL, MODAL_STUBS)
	const vm = emitter()
	modal.methods.onConfirm.call(vm)
	assert.deepEqual(vm.events, [['confirm'], ['update:open', false]])
})

test('cancelling relays cancel and asks the parent to close (REQ-COMP-002)', async () => {
	const modal = await loadSfc(MODAL, MODAL_STUBS)
	const vm = emitter()
	modal.methods.onCancel.call(vm)
	assert.deepEqual(vm.events, [['cancel'], ['update:open', false]])
})

test('the email field reports edits as update:modelValue and never writes the prop (REQ-COMP-003)', async () => {
	const html = await renderSfc(EMAIL, { modelValue: 'a@b.nl', label: 'Mail' })
	assert.match(html, /type="email"/)
	assert.match(html, /value="a@b\.nl"/)
	const field = await loadSfc(EMAIL)
	assert.deepEqual(field.emits, ['update:modelValue'])
	assert.ok(field.props.modelValue, 'v-model contract: the value arrives as modelValue')
	assert.equal(field.props.value, undefined, 'the Vue 2 value prop is not part of the contract')
})

test('two email fields in one form carry distinct ids that their labels point at (REQ-COMP-003)', async () => {
	const field = await loadSfc(EMAIL)
	const one = field.data.call({})
	const two = field.data.call({})
	assert.notEqual(one.fieldId, two.fieldId)
	const html = await renderSfc(EMAIL, { modelValue: '' })
	const id = html.match(/<input[^>]*id="([^"]+)"/)?.[1]
	assert.ok(id, 'the input has an id')
	assert.match(html, new RegExp(`<label for="${id}"`))
})
