#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// download-glyph.spec.mjs: the download arrow a details action with
// `icon: download` draws before its label, on the export button and on an
// action link alike (RegisteredDetailsPage, DownloadGlyph).
//
// Usage:
//   node --test tests/download-glyph.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

test('the download arrow is decorative and draws the arrow over a line', async () => {
	const html = await renderSfc('src/site/pages/e/DownloadGlyph.vue', {})
	assert.match(
		html,
		/^<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">/,
	)
	assert.match(html, /<path d="M5,20H19V18H5M19,9H15V3H9V9H5L12,16L19,9Z"/)
})

test('the export button and an action link both draw it before the label for a download', () => {
	const page = readFileSync(
		new URL('../src/site/pages/e/RegisteredDetailsPage.vue', import.meta.url),
		'utf8',
	)
	const drawn =
		page.match(
			/<DownloadGlyph v-if="action\.icon === 'download'" \/>\{\{\s*action\.label\s*\}\}/g,
		) || []
	assert.equal(drawn.length, 2)
})
