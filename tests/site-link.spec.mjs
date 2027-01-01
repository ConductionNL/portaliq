#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-link.spec.mjs: the two shared helpers that turn an authored link into
// its address on this site (src/site/lib/siteLink.js): blockLinkAddress for
// the hero, the location map and the contact form, formLinkAddress for the
// links in a form's configuration (LinkedText, the intake form's back link).
//
// Usage:
//   node --test tests/site-link.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { blockLinkAddress, formLinkAddress } from '../src/site/lib/siteLink.js'

const HERE =
	'https://gemeente.example/apps/portaliq/site/nieuws?portal=zuiddrecht&lang=en'

test('without a page on screen both leave the authored link as it is', () => {
	assert.equal(globalThis.window, undefined)
	assert.equal(blockLinkAddress('/afspraak-maken'), '/afspraak-maken')
	assert.equal(formLinkAddress('/mijn/access'), '/mijn/access')
})

test('on a page a site route keeps the portal and the language; anything else stays', () => {
	globalThis.window = globalThis
	globalThis.location = { href: HERE }
	try {
		for (const address of [
			blockLinkAddress('/afspraak-maken'),
			formLinkAddress('/afspraak-maken'),
		]) {
			assert.notEqual(address, '/afspraak-maken')
			assert.match(address, /afspraak-maken/)
			assert.match(address, /portal=zuiddrecht/)
			assert.match(address, /lang=en/)
		}
		assert.equal(
			blockLinkAddress('https://elders.example/x'),
			'https://elders.example/x',
		)
		assert.equal(
			formLinkAddress('https://elders.example/x'),
			'https://elders.example/x',
		)
		assert.equal(formLinkAddress('//elders.example/x'), '//elders.example/x')
	} finally {
		delete globalThis.window
		delete globalThis.location
	}
})

test('the five users call the helpers instead of building the address themselves', () => {
	const uses = {
		'src/site/components/HeroBlock.vue': 'blockLinkAddress',
		'src/site/widgets/nlLocationMap/NlLocationMap.vue': 'blockLinkAddress',
		'src/site/components/ContactForm.vue': 'blockLinkAddress',
		'src/site/components/forms/LinkedText.vue': 'formLinkAddress',
		'src/site/components/IntakeFormBlock.vue': 'formLinkAddress',
	}
	for (const [file, helper] of Object.entries(uses)) {
		const source = readFileSync(new URL('../' + file, import.meta.url), 'utf8')
		// A call, or the helper handed on as a callback (IntakeFormBlock passes it to stepButtonWords).
		assert.match(source, new RegExp(`\\b${helper}\\s*[(,]`), file)
		assert.doesNotMatch(source, /addressOfRoute\(\s*route,/, file)
	}
})
