#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// portal-store-page.spec.mjs: portaliq declares the marketplace as a manifest
// page of type `store` for its own app, with a title and a description for
// the admin.
//
// The shared marketplace page (nextcloud-vue) builds `/apps/<app>/api/store/items`
// from the page's `app`, and the engine answers it. The two routes and the
// absence of a store controller are pinned by StoreRouteWiringTest (phpunit).
//
// Usage:
//   node --test tests/portal-store-page.spec.mjs
//
// @spec openspec/specs/portal-store-page/spec.md#requirement-the-store-page-lists-and-installs-published-portal-configurations

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const manifest = JSON.parse(readFileSync(join(ROOT, 'src/manifest.json'), 'utf8'))

test('the manifest declares one store page for portaliq at /store', () => {
	const pages = manifest.pages.filter((page) => page.type === 'store')
	assert.equal(pages.length, 1)
	assert.equal(pages[0].route, '/store')
	assert.equal(pages[0].config.app, 'portaliq')
})

test('the store page tells the admin what the marketplace offers', () => {
	const page = manifest.pages.find((candidate) => candidate.type === 'store')
	assert.ok(page.config.title.length > 0)
	assert.match(page.config.description, /theme/)
	assert.match(page.config.description, /pages/)
	assert.match(page.config.description, /flows/)
})
