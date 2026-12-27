#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// proposal-queue-leaf-card.spec.mjs: what the proposal queue reports to a
// host that draws the library card around it. A record with no waiting
// proposals reports a 0 badge and the library empty state; a read that
// failed or is still running reports neither, so a zero never stands for
// "could not read".
//
// @spec openspec/specs/leaves-library-card/spec.md#requirement-the-proposal-queue-reports-to-the-library-card-and-the-linked-card
//
// Usage:
//   node --test tests/proposal-queue-leaf-card.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { loadSfc } from './support/render-sfc.mjs'

const stubs = {
	'@nextcloud/axios': 'export default { get: async () => ({}), post: async () => ({}) }',
	'@nextcloud/l10n': 'export const translate = (app, text) => text',
	'@nextcloud/router': 'export const generateUrl = (path) => path',
}

const widget = await loadSfc('src/integrations/ProposalQueueWidget.vue', stubs)

/**
 * A stand-in component instance whose computed values are the widget's own,
 * the mixin's included, over the given data.
 *
 * @param {object} data The data the widget would hold.
 * @return {object} The instance.
 */
function instance(data) {
	const self = { ...data }
	const computed = { ...widget.mixins[0].computed, ...widget.computed }
	for (const [name, getter] of Object.entries(computed)) {
		Object.defineProperty(self, name, { get: () => getter.call(self) })
	}
	self.t = (app, text) => text
	Object.assign(self, widget.methods, { t: self.t })
	self.onHeader = () => {}
	return self
}

const READ = { view: 'review', state: 'ok', proposals: [], mine: [], mineState: 'ok' }

test('a record with no waiting proposals reports a 0 badge and the library empty state', () => {
	const header = instance(READ).hostHeader
	assert.equal(header.count, 0)
	assert.deepEqual(header.empty, { name: 'No proposals are waiting on this record.' })
})

test('a record with waiting proposals reports its count and no empty state', () => {
	const header = instance({ ...READ, proposals: [{ id: 'p1', channel: 'portal' }] }).hostHeader
	assert.equal(header.count, 1)
	assert.equal(header.empty, undefined)
})

test('a read that is running or failed reports neither a count nor an empty state', () => {
	for (const state of ['loading', 'error']) {
		const header = instance({ ...READ, state }).hostHeader
		assert.equal(header.count, undefined, state)
		assert.equal(header.empty, undefined, state)
	}
})
