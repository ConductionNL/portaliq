#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// resident-area.spec.mjs: a portal can name the resident's own area, and the
// link to it shows only for a signed-in resident.
//
// Usage:
//   node --test tests/resident-area.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { ACCOUNT_ROUTE } from '../src/shared/portalNav.js'
import { ownAreaLink, withAreaName } from '../src/site/lib/residentArea.js'

const base = (key) => `base:${key}`

test('a blank area name leaves the translator as it was', () => {
	assert.equal(withAreaName(base, ''), base)
	assert.equal(withAreaName(base, '   '), base)
	assert.equal(withAreaName(base, null), base)
})

test('an area name replaces only the "My area" words', () => {
	const t = withAreaName(base, '  Mijn Baarn ')
	assert.equal(t('My area'), 'Mijn Baarn')
	assert.equal(t('Sign out'), 'base:Sign out')
})

test('the portal words of the translator survive the wrap', () => {
	const words = { 'My area': 'Mijn omgeving' }
	const translator = Object.assign((key) => key, { portalWords: words })
	assert.equal(withAreaName(translator, 'Thuis').portalWords, words)
	assert.equal(withAreaName(base, 'Thuis').portalWords, undefined)
})

test('the own-area link needs a session and points at the account route', () => {
	assert.equal(ownAreaLink(null, base, () => '/x'), null)
	const link = ownAreaLink({ user: 1 }, withAreaName(base, 'Thuis'), (route) => `#${route}`)
	assert.deepEqual(link, { route: ACCOUNT_ROUTE, href: `#${ACCOUNT_ROUTE}`, label: 'Thuis' })
})
