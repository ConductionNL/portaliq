// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The language cards on the account page say what board conduction/PtAccount says
// (account-language-intro-board-text).
//
// @spec openspec/changes/account-language-intro-board-text/specs/site-own-account/spec.md#requirement-the-language-intro-follows-the-board-req-soa-002

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const site = JSON.parse(
	readFileSync(new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url), 'utf8'),
)

const expected = {
	nl: 'Geldt voor jou, op elk apparaat. De taalknop in de kop wisselt alleen deze sessie.',
	en: 'Applies to you, on every device. The language button in the header only changes this session.',
}

test('the language intro on the account page follows the board', () => {
	for (const [locale, text] of Object.entries(expected)) {
		const page = site.pages.find((p) => p.route === '/account' && p.locale === locale)
		const widget = page.body.widgets.find((w) => w.widgetKey === 'nlLanguageNav')
		assert.equal(widget.props.intro, text, locale)
	}
})
