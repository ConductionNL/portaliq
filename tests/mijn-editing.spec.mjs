/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Editing a /mijn page from the portal: the title the editor shows, the
 * label of each block, and the grid saver that reads the grid through the
 * editing context and refuses when the context says the user cannot edit.
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	blockTitles,
	createMijnGridSaver,
	mijnTitle,
} from '../src/editor/mijnEditing.js'

test('the title is the page title, then its label, then the page id', () => {
	assert.equal(
		mijnTitle({ page: 'p', outline: { page: { title: 'Zaken', label: 'L' } } }),
		'Zaken',
	)
	assert.equal(
		mijnTitle({ page: 'p', outline: { page: { title: '', label: 'L' } } }),
		'L',
	)
	assert.equal(
		mijnTitle({ page: 'p', outline: { page: { title: 5, label: null } } }),
		'p',
	)
	assert.equal(mijnTitle({ page: 'p' }), 'p')
	assert.equal(mijnTitle(undefined), '')
})

test('a collection block is named by its collection label', () => {
	const titles = blockTitles({
		outline: { collections: [{ id: 'grades', label: 'Cijfers' }] },
	})
	assert.equal(titles({ type: 'collection', collection: 'grades' }), 'Cijfers')
})

test('a block without a known collection falls back to its widget name, then its type', () => {
	const titles = blockTitles({})
	assert.equal(
		titles({ type: 'collection', collection: 'unknown' }),
		titles({ type: 'collection' }),
	)
	assert.equal(titles({ type: 'no-such-widget' }), 'no-such-widget')
	assert.equal(titles(undefined), '')
	assert.notEqual(titles({ type: 'richText' }), '')
})

function deps(data, calls = []) {
	return {
		mijn: {
			app: 'my app',
			page: 'zaken/open',
			outline: { page: { title: 'Zaken' } },
		},
		portal: 'zuid',
		firstDraft: () => ({ blocks: [] }),
		get: async (url, options) => {
			calls.push({ url, options })
			return { data }
		},
		post: async (url, object) => calls.push({ post: url, object }),
		put: async (url, object, options) =>
			calls.push({ put: url, object, options }),
		del: async () => {},
		instanceUrl: (path) => `https://nc.test${path}`,
	}
}

test('the saver reads the grid through the editing context of the encoded route', async () => {
	const calls = []
	const saver = createMijnGridSaver(
		deps(
			{
				canEdit: true,
				mijn: { grid: { id: 'g1', updated: 'v1', body: { blocks: [1] } } },
			},
			calls,
		),
	)
	const { page, version } = await saver.load()
	assert.equal(
		calls[0].url,
		'https://nc.test/apps/portaliq/api/cms/editing-context',
	)
	assert.deepEqual(calls[0].options, {
		params: { route: '/mijn/my%20app/zaken%2Fopen', portal: 'zuid' },
	})
	assert.equal(version, 'v1')
	assert.equal(page.title, 'Zaken')
	assert.equal(saver.converting(), false)
})

test('a page without a grid starts from the first draft and is converting', async () => {
	const saver = createMijnGridSaver(deps({ canEdit: true, mijn: { grid: null } }))
	const { page, version } = await saver.load()
	assert.deepEqual(page.draftBody, { blocks: [] })
	assert.equal(version, '')
	assert.equal(saver.converting(), true)
})

test('an editing context that says no, or has no mijn, refuses with a 403', async () => {
	for (const data of [
		{ canEdit: false, mijn: { grid: null } },
		{ canEdit: true },
		null,
	]) {
		const saver = createMijnGridSaver(deps(data))
		await assert.rejects(
			saver.load(),
			(error) =>
				error.response?.status === 403 && /refused/.test(error.message),
		)
	}
})
