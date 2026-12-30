#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sign-in-card-follow-case.spec.mjs: the account card links to the case-number
// way in when the portal offers one, as board portaliq/SignIn draws it
// (signin-card-matches-board).
//
// @spec openspec/changes/signin-card-matches-board/specs/portal-sign-in-in-page/spec.md#scenario-the-account-card-of-mijn-zuiddrecht-holds-its-fields
//
// Usage:
//   node --test tests/sign-in-card-follow-case.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const page = readFileSync(join(ROOT, 'src/site/components/chrome/SignInPage.vue'), 'utf8')
const area = readFileSync(join(ROOT, 'src/site/components/AccountArea.vue'), 'utf8')
const waysIn = readFileSync(join(ROOT, 'src/site/components/WaysIn.vue'), 'utf8')

test('the link sits on the account card only, and only with a target', () => {
	assert.match(page, /v-if="followCaseHref && way\.mode === 'nextcloud'"/)
	assert.match(page, /:href="followCaseHref"\s+data-testid="site-signin-follow-case"/)
	assert.match(page, /followCaseHref: \{ type: String, default: '' \}/)
})

test('the target is the case-number way in, and only when the portal offers it', () => {
	assert.match(area, /:followCaseHref="ways\.reference \? '#pq-way-in-reference' : ''"/)
	assert.match(waysIn, /v-if="ways\.reference"[\s\S]*?<h2 id="pq-way-in-reference"/)
})

test('the label is the way in\'s own heading text', () => {
	assert.match(area, /:followCaseLabel="\(waysT \|\| t\)\('Follow a case with its case number'\)"/)
	assert.match(waysIn, /t\('Follow a case with its case number'\)/)
})
