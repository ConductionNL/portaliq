// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtAccount draws "Taal en weergave" as a card, like the
// Beveiliging card beside it. The language switch in the header stays a plain
// link list.
//
// @spec openspec/changes/account-card-intros/specs/site-own-account/spec.md#requirement-account-cards-may-carry-a-line-under-their-heading-req-soa-001

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const SFC = 'src/site/widgets/nlLanguageNav/NlLanguageNav.vue'
const locales = [
	{ locale: 'nl', label: 'Nederlands', href: '?lang=nl' },
	{ locale: 'en', label: 'English', href: '?lang=en' },
]

test('the account page draws the language choice inside a card', async () => {
	const html = await renderSfc(SFC, {
		locales,
		current: 'nl',
		cards: true,
		heading: 'Taal en weergave',
	})
	assert.match(
		html,
		/<section[^>]*class="nl-language-nav__card"[^>]*data-testid="nl-language-cards"/,
	)
})

test('the header switch has no card around it', async () => {
	const html = await renderSfc(SFC, { locales, current: 'nl' })
	assert.doesNotMatch(html, /nl-language-nav__card/)
})

test('the card has a frame and padding from theme tokens', () => {
	const vue = readFileSync(new URL(`../${SFC}`, import.meta.url), 'utf8')
	const rule = vue.match(/\.nl-language-nav__card \{([^}]*)\}/)
	assert.ok(rule, 'the card rule exists')
	assert.match(
		rule[1],
		/border: 1px solid var\(--nldesign-color-border, currentcolor\);/,
	)
	assert.match(rule[1], /border-radius: 10px;/)
	assert.match(rule[1], /padding: 24px;/)
})
