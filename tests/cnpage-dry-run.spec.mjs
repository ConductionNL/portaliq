#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// cnpage-dry-run.spec.mjs: every page portaliq ships (site pages, shared
// blocks, example sets) reads as the one page JSON, cnPage v1, and writes
// back unchanged (hydra change shared-page-editor-kit; WIDGET-KIT "never
// break a stored page"). A dry run through the kit's migrateCnPages on the
// manifest-v2 shape `{ id, widgetKey, slot, gridX, ..., props }`: nothing is
// written. A page here is any object whose `widgets` holds widgetKey entries.
//
// Usage:
//   node --test tests/cnpage-dry-run.spec.mjs

import { fromCnPage, migrateCnPages, toCnPage } from '@conduction/nextcloud-vue/dist/esm/utils/cnPage.js'
import assert from 'node:assert/strict'
import { readdirSync, readFileSync, statSync } from 'node:fs'
import { dirname, join, relative } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const settings = join(root, 'lib', 'Settings')

function jsonFiles(dir) {
	return readdirSync(dir).flatMap((name) => {
		const path = join(dir, name)
		if (statSync(path).isDirectory()) {
			return jsonFiles(path)
		}
		return name.endsWith('.json') ? [path] : []
	}).sort()
}

function pagesIn(document) {
	const found = []
	const walk = (node) => {
		if (Array.isArray(node)) {
			node.forEach(walk)
			return
		}
		if (!node || typeof node !== 'object') {
			return
		}
		if (Array.isArray(node.widgets) && node.widgets.some((entry) => entry && typeof entry === 'object' && 'widgetKey' in entry)) {
			found.push(node)
			return
		}
		Object.values(node).forEach(walk)
	}
	walk(document)
	return found
}

// Key order is not content: compare with sorted object keys.
function canonical(value) {
	return JSON.stringify(value, (key, item) => (item && typeof item === 'object' && !Array.isArray(item)
		? Object.fromEntries(Object.entries(item).sort(([a], [b]) => (a < b ? -1 : a > b ? 1 : 0)))
		: item))
}

const files = jsonFiles(settings).map((path) => ({ path, pages: pagesIn(JSON.parse(readFileSync(path, 'utf8'))) })).filter((file) => file.pages.length > 0)

test('the shipped pages are found (not an empty pass)', () => {
	const total = files.reduce((sum, file) => sum + file.pages.length, 0)
	assert.ok(total >= 10, `only ${total} pages found under lib/Settings`)
})

for (const file of files) {
	test(`${relative(root, file.path)}: every page reads as cnPage v1 and writes back unchanged`, () => {
		const pages = file.pages.map((page, index) => ({ id: String(page.id || page.slug || page.title || index), widgets: page.widgets }))
		const report = migrateCnPages(pages, 'manifest-v2', { dryRun: true })
		assert.deepEqual(report.pages.filter((page) => !page.ok).map((page) => ({ id: page.id, problems: page.problems })), [])
		for (const page of pages) {
			const back = fromCnPage(toCnPage(page, 'manifest-v2'), 'manifest-v2')
			assert.equal(canonical(back), canonical(page.widgets), `${page.id} does not write back unchanged`)
		}
	})
}
