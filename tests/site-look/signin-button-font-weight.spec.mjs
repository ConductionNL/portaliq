#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// signin-button-font-weight.spec.mjs: on a designed site the outline sign-in
// card's button takes the set's weight, 600 without it. Board kvk/PtStart
// draws the "Mijn KVK" card's "Inloggen" in 500.
//
// Usage:
//   node --test tests/site-look/signin-button-font-weight.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

function read (path) {
	return readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8')
		.replace(/\/\*[\s\S]*?\*\//g, '')
		.replace(/\s+/g, ' ')
}

test('the outline sign-in button takes the set weight, 600 by default', () => {
	const css = read('css/site-theme.css')
	const rule = css.match(/\.pq-site:has\(\.pq-site__header--designed\) \.nl-signin-card--outline \.utrecht-button\.nl-signin-card__button \{[^}]*\}/)
	assert.ok(rule, 'the designed outline sign-in button rule exists')
	assert.ok(rule[0].includes('font-weight: var(--nldesign-website-signin-button-font-weight, 600);'), rule[0])
	assert.ok(rule[0].includes('min-block-size: 48px;'), rule[0])
})
