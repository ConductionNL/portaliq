#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// page-editor-draft-and-discard.spec.mjs: what the page editor writes for
// "Concept opslaan" and "Weggooien" (portal-in-place-editing). Saving a draft
// puts the edited body in `draftBody` and leaves the published `body` as it
// was; discarding removes `draftBody` and leaves the published `body`.
//
// Usage:
//   node --test tests/page-editor-draft-and-discard.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { createPageEditor, createPageSaver } from '../src/editor/index.js'

const t = (_app, text) => text
const WIDGET = {
	id: 'intro',
	widgetKey: 'markdown',
	gridX: 0,
	gridY: 0,
	gridWidth: 12,
	gridHeight: 2,
	props: {},
}
const PUBLISHED = { type: 'grid', widgets: [WIDGET] }
function page(extra = {}) {
	return {
		title: 'Over ons',
		route: '/over-ons',
		portal: 'p',
		status: 'published',
		'@self': { updated: '2026-09-29T10:00:00+00:00' },
		body: PUBLISHED,
		...extra,
	}
}

/**
 * An editor over a store that records what it is asked to write.
 *
 * @param {object} loaded The page the store holds.
 * @return {{editor: object, writes: object[]}} The editor and its writes.
 */
function editorOver(loaded) {
	const writes = []
	const saver = createPageSaver({
		get: async () => ({ data: JSON.parse(JSON.stringify(loaded)) }),
		put: async (url, payload) => {
			writes.push(payload)
			return { data: { ...payload, '@self': { updated: '2026-09-29T12:00:00+00:00' } } }
		},
		url: (id) => `/objects/page/${id}`,
	})
	return { editor: createPageEditor({ saver, pageId: 'p1', t }), writes }
}

test('Concept opslaan puts the edited body in draftBody and leaves the published body', async () => {
	const { editor, writes } = editorOver(page())
	await editor.load()
	editor.addWidget('markdown')
	await editor.saveDraft()
	assert.equal(writes.length, 1)
	assert.deepEqual(writes[0].body, PUBLISHED)
	const drafted = writes[0].draftBody.widgets
	assert.equal(drafted.length, 2, 'the draft holds the published widget and the added one')
	assert.equal(drafted[0].id, WIDGET.id)
	assert.equal(drafted[1].widgetKey, 'markdown')
	assert.notEqual(drafted[1].id, WIDGET.id)
	assert.equal(editor.state.notice, 'Draft saved. The published page is unchanged.')
})

test('Weggooien removes the draft and keeps the published body', async () => {
	const draft = { type: 'grid', widgets: [] }
	const { editor, writes } = editorOver(page({ draftBody: draft }))
	await editor.load()
	await editor.discard()
	assert.equal(writes.length, 1)
	assert.ok(!('draftBody' in writes[0]), 'the draft is gone from the write')
	assert.deepEqual(writes[0].body, PUBLISHED)
	assert.equal(editor.state.notice, 'Draft discarded.')
})
