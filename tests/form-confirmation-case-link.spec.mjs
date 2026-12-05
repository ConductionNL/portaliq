#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// form-confirmation-case-link.spec.mjs: after a signed-in resident's
// submission becomes a case in their own collections, the confirmation page
// says "Naar uw zaak" (Mijn zaken opening that case) and "Naar het
// overzicht", as board frankendesk/PtCheck draws it (REQ-FCI-004).
//
// Usage:
//   node --test tests/form-confirmation-case-link.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

globalThis.window = {
	location: { href: 'https://example.test/apps/portaliq/site?portal=mijn-lindenmark', hash: '', pathname: '/', search: '' },
	localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	history: { replaceState() {} },
}

const { caseLinkOf } = await import('../src/site/lib/intakeApi.js')
const { caseAddress } = await import('../src/site/lib/myCasesAddress.js')
const { parseOpenFragment } = await import('../src/shared/openRecord.js')
const { formWords } = await import('../src/site/components/forms/fields.js')

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (rel) => readFileSync(join(ROOT, rel), 'utf8')

test('the answer names the case only in full', () => {
	assert.deepEqual(
		caseLinkOf({ app: 'dossiq', collection: 'mijnZaken', id: 'c-1' }),
		{ app: 'dossiq', collection: 'mijnZaken', id: 'c-1' },
	)
	assert.equal(caseLinkOf(null), null)
	assert.equal(caseLinkOf({ app: 'dossiq', collection: '', id: 'c-1' }), null)
	assert.equal(caseLinkOf({ app: 'dossiq', collection: 'mijnZaken', id: 7 }), null)
})

test('Naar uw zaak opens Mijn zaken on that case', () => {
	const href = caseAddress(
		'https://example.test/apps/portaliq/site?portal=mijn-lindenmark&route=%2Fmijn%2Fcases',
		{ app: 'dossiq', collection: 'mijnZaken', id: 'a b/c' },
	)
	const [base, hash] = href.split('#')
	assert.equal(base, 'https://example.test/apps/portaliq/site?portal=mijn-lindenmark&route=%2Fmijn%2Fcases')
	assert.deepEqual(parseOpenFragment(`#${hash}`), {
		app: 'dossiq',
		collection: 'mijnZaken',
		id: 'a b/c',
	})
	assert.equal(caseAddress('', { app: 'dossiq', collection: 'mijnZaken', id: 'x' }), '')
	assert.equal(caseAddress('https://example.test/mijn/cases', null), '')
})

test('the words, in Dutch and English, as the board', () => {
	assert.equal(formWords('nl').yourCase, 'Naar uw zaak')
	assert.equal(formWords('nl').overview, 'Naar het overzicht')
	assert.equal(formWords('en').yourCase, 'Go to your case')
	assert.equal(formWords('en').overview, 'Go to the overview')
})

test('the page shows the two buttons with a case, else Naar mijn zaken', () => {
	const vue = read('src/site/components/IntakeFormBlock.vue')
	assert.match(vue, /<template v-if="caseHref">[\s\S]*intake-form-your-case[\s\S]*intake-form-overview[\s\S]*<\/template>\s*<a\s+v-else-if="myCasesHref"/)
	assert.match(vue, /this\.caseLink = outcome\.caseLink \|\| null/)
	const php = read('lib/Controller/PortalIntakeController.php')
	assert.match(php, /\['caseLink' => \$caseLink\]/)
})
