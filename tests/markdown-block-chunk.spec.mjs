#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// markdown-block-chunk.spec.mjs: the markdown block fetches its renderer
// (marked and DOMPurify) as a chunk of its own instead of carrying it in the
// visitor's entry (portal-theme-blocks-and-contributed-pages task 1). It
// renders nothing until the renderer has arrived, every block shares one
// fetch, and a server render waits for it.
//
// Usage:
//   node --test tests/markdown-block-chunk.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const CHUNK = '@conduction/nextcloud-vue/dist/esm/composables/cnRenderMarkdown.js'

/**
 * A fresh copy of the block, whose renderer module counts its loads.
 *
 * @return {Promise<object>} The component options.
 */
async function freshBlock() {
	globalThis.__markdownLoads = 0
	return loadSfc('src/site/components/MarkdownBlock.vue', {
		[CHUNK]: [
			'globalThis.__markdownLoads++',
			'export const cnRenderMarkdown = (source) => `<p>${source}</p>`',
			'',
		].join('\n'),
	})
}

// Node has no DOMParser; the stand-in hands the HTML back as it came.
globalThis.DOMParser = class {
	parseFromString(html) {
		return { body: { innerHTML: html, querySelectorAll: () => [] } }
	}
}

/**
 * The block's `html` getter, read with a stand-in `this`.
 *
 * @param {object} block  The component options.
 * @param {string} source The markdown.
 * @return {string} What the block would render.
 */
function htmlOf(block, source) {
	const self = { source }
	self.withDesignSystemClasses = block.methods.withDesignSystemClasses.bind(self)
	self.withSiteAddresses = (html) => html
	return block.computed.html.call(self)
}

test('renders nothing until the renderer arrives, then the markdown', async () => {
	const block = await freshBlock()
	assert.equal(htmlOf(block, '# Hallo'), '')
	assert.equal(globalThis.__markdownLoads, 0, 'nothing is fetched before anyone asks')
	await block.serverPrefetch.call({ source: '# Hallo' })
	assert.equal(htmlOf(block, '# Hallo'), '<p># Hallo</p>')
})

test('every block shares one fetch', async () => {
	const block = await freshBlock()
	await Promise.all([
		block.serverPrefetch.call({ source: 'a' }),
		block.serverPrefetch.call({ source: 'b' }),
		block.serverPrefetch.call({ source: 'c' }),
	])
	assert.equal(globalThis.__markdownLoads, 1)
})

test('a block without markdown asks for nothing', async () => {
	const block = await freshBlock()
	assert.equal(block.serverPrefetch.call({ source: '' }), undefined)
	assert.equal(htmlOf(block, ''), '')
	assert.equal(globalThis.__markdownLoads, 0)
})

test('a server render waits for the renderer and shows the markdown', async () => {
	const block = await freshBlock()
	const html = await renderComponent(block, { source: 'Openingstijden' })
	assert.match(html, /<div class="pq-markdown"><p>Openingstijden<\/p><\/div>/)
})

test('a block placed empty asks for the renderer once it gets markdown', async () => {
	const block = await freshBlock()
	const hadWindow = 'window' in globalThis
	globalThis.window = globalThis.window ?? {}
	try {
		const self = { source: '' }
		self.askForRenderer = block.methods.askForRenderer.bind(self)
		block.created.call(self)
		assert.equal(globalThis.__markdownLoads, 0, 'an empty block asks for nothing')
		self.source = '## Afval scheiden'
		block.watch.source.call(self)
		await new Promise((resolve) => setTimeout(resolve, 0))
		assert.equal(globalThis.__markdownLoads, 1)
	} finally {
		if (!hadWindow) {
			delete globalThis.window
		}
	}
})
