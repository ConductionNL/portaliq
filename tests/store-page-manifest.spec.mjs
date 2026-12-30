#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// store-page-manifest.spec.mjs: the marketplace is a declared manifest page of
// type `store`, reached from an admin-only menu entry, and portaliq ships no
// store controller of its own (openspec/specs/portal-store-page/spec.md).
//
// Usage:
//   node --test tests/store-page-manifest.spec.mjs

import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const manifest = JSON.parse(readFileSync(join(root, 'src/manifest.json'), 'utf8'))

test('one manifest page of type store renders the marketplace for this app', () => {
	const pages = manifest.pages.filter((page) => page.type === 'store')
	assert.equal(pages.length, 1)
	assert.equal(pages[0].route, '/store')
	assert.equal(pages[0].config.app, 'portaliq')
})

test('the marketplace is in the menu for administrators only', () => {
	const storePage = manifest.pages.find((page) => page.type === 'store')
	const entries = manifest.menu.filter((entry) => entry.route === storePage.id)
	assert.equal(entries.length, 1)
	assert.deepEqual(entries[0].visibleIf, { 'access.admin': true })
})

test('portaliq ships no store controller of its own', () => {
	const controllers = readdirSync(join(root, 'lib/Controller'))
	assert.deepEqual(controllers.filter((file) => /^Store/i.test(file)), [])
})

test('the store page tells the admin what the marketplace offers', () => {
	const page = manifest.pages.find((candidate) => candidate.type === 'store')
	assert.ok(page.config.title.length > 0)
	assert.match(page.config.description, /theme/)
	assert.match(page.config.description, /pages/)
	assert.match(page.config.description, /flows/)
})
