// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The account and language cards may carry a line under their heading
// (account-card-intros).
//
// @spec openspec/changes/account-card-intros/specs/site-own-account/spec.md#requirement-account-cards-may-carry-a-line-under-their-heading-req-soa-001

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { metaOf as languageMeta } from '../src/site/widgets/nlLanguageNav/meta.js'
import { metaOf as accountMeta } from '../src/site/widgets/nlOwnAccount/meta.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('both widgets show an intro only when it is set, and the editor offers it', () => {
	assert.match(read('src/site/widgets/nlOwnAccount/NlOwnAccount.vue'), /v-if="intro"\s+class="nl-own-account__intro"/)
	assert.match(read('src/site/widgets/nlLanguageNav/NlLanguageNav.vue'), /v-if="intro" class="nl-language-nav__intro"/)
	for (const meta of [accountMeta, languageMeta]) {
		assert.ok(meta.fields.some((f) => f.name === 'intro' && f.kind === 'string'))
	}
})

test('the Dutch and English account pages set both intros', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	for (const locale of ['nl', 'en']) {
		const page = site.pages.find((p) => p.route === '/account' && p.locale === locale)
		for (const key of ['nlOwnAccount', 'nlLanguageNav']) {
			const widget = page.body.widgets.find((w) => w.widgetKey === key)
			assert.ok(widget.props.intro && widget.props.intro.length > 0, `${locale} ${key}`)
		}
	}
})
