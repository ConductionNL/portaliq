#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// page-history.spec.mjs: the History dialog of the page designer
// (site-page-seo-history-and-media T04, T05, REQ-SPH-003). It lists a page's
// published versions from portaliq's history endpoint, and restoring one
// writes that version's body into the DRAFT, never into `body`, so the live
// page does not change until the editor publishes. It also pins that the
// designer opens the dialog and restores through its draft write.
//
// Usage:
//   node --test tests/page-history.spec.mjs

import assert from 'node:assert/strict'
import { existsSync, readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { createPageHistory, pageHistoryLoader, restoredDraft } from '../src/lib/pageHistory.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

const MONDAY = { type: 'grid', widgets: [{ id: 'w1', widgetKey: 'text', props: { text: 'Monday' } }] }
const FRIDAY = { type: 'grid', widgets: [{ id: 'w1', widgetKey: 'text', props: { text: 'Friday' } }] }

test('the versions come from the page history endpoint, newest first as served', async () => {
	const urls = []
	const history = createPageHistory({
		get: async (url) => {
			urls.push(url)
			return {
				data: {
					versions: [
						{ id: 12, publishedAt: '2026-09-25T10:00:00+00:00', by: 'Anna', restorable: true, body: FRIDAY },
						{ id: 7, publishedAt: '2026-09-21T09:00:00+00:00', by: 'Bram', restorable: true, body: MONDAY },
					],
				},
			}
		},
		url: (path, params) => '/apps/portaliq' + path.replace('{id}', params.id),
	})

	const result = await history.load('page-1')

	assert.deepEqual(urls, ['/apps/portaliq/api/pages/page-1/history'])
	assert.equal(result.state, 'ready')
	assert.deepEqual(result.versions.map((v) => v.id), [12, 7])
})

test('no versions reads as empty, a refusal as an error', async () => {
	const empty = await createPageHistory({ get: async () => ({ data: { versions: [] } }), url: (p) => p }).load('p')
	assert.equal(empty.state, 'empty')

	const refused = await createPageHistory({
		get: async () => {
			const error = new Error('HTTP 403')
			error.response = { status: 403, data: { error: 'not_an_editor' } }
			throw error
		},
		url: (p) => p,
	}).load('p')
	assert.equal(refused.state, 'error')
	assert.equal(refused.reason, 'not_an_editor')
})

test('restoring Monday puts Monday in the draft and leaves the published body alone', () => {
	const page = { title: 'Contact', route: '/contact', status: 'published', body: FRIDAY }

	const payload = restoredDraft(page, { id: 7, restorable: true, body: MONDAY })

	assert.deepEqual(payload.draftBody, MONDAY)
	assert.deepEqual(payload.body, FRIDAY)
	assert.equal(payload.status, 'published')
	assert.equal(page.draftBody, undefined, 'the loaded page is not mutated')
})

test('a version without its content cannot be restored', () => {
	assert.throws(() => restoredDraft({ body: FRIDAY }, { id: 9, restorable: false, body: null }))
})

test('the designer opens the History dialog and restores through a draft write', () => {
	const designer = readFileSync(join(ROOT, 'src/views/PageLayoutDesigner.vue'), 'utf8')
	// hydra shared-page-editor-kit 4.3: the kit's dialog, speaking of published versions.
	assert.match(designer, /import \{ CnPageHistoryDialog, CnPublishPageDialog \} from '@conduction\/nextcloud-vue'/)
	assert.match(designer, /<CnPageHistoryDialog[\s\S]*?:load="loadHistory"[\s\S]*?published/)
	assert.match(designer, /pageHistoryLoader\(/)
	assert.match(designer, /data-testid="designer-history"/)
	// The restore runs through the shared editor (portal-in-place-editing),
	// which writes it as a draft with the version check.
	assert.match(designer, /this\.editor\.restore\(version\)/)
	const editor = readFileSync(join(ROOT, 'src/editor/pageEditor.js'), 'utf8')
	assert.match(editor, /restoredDraft\(state\.page, version\)/)

})

test('the kit\'s dialog reads the versions through pageHistoryLoader, and a refusal rejects', async () => {
	const ok = pageHistoryLoader({ get: async () => ({ data: { versions: [{ id: 1, publishedAt: '2026-12-07T09:00:00Z' }] } }), url: (p) => p }, 'p')
	assert.deepEqual(await ok(), [{ id: 1, publishedAt: '2026-12-07T09:00:00Z' }])
	const refused = pageHistoryLoader({
		get: async () => {
			throw Object.assign(new Error('403'), { response: { data: { error: 'not_an_editor' } } })
		},
		url: (p) => p,
	}, 'p')
	await assert.rejects(refused, /not_an_editor/)
	assert.equal(existsSync(join(ROOT, 'src/dialogs/PageHistoryDialog.vue')), false)
})
