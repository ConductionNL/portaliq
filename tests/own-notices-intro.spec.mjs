// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The notices card may carry a line under its heading (own-notices-intro):
// board conduction/PtAccount draws "Waarover we je een e-mail of sms sturen.
// De bel in de kop toont alles, wat je hier ook kiest." under "Meldingen".
//
// @spec openspec/changes/own-notices-intro/specs/site-own-notices/spec.md#requirement-the-notices-card-may-carry-a-line-under-its-heading-req-son-001

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { metaOf } from '../src/site/widgets/nlOwnNotices/meta.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const vue = read('src/site/widgets/nlOwnNotices/NlOwnNotices.vue')

test('the card shows its intro under the heading, and only when it is set', () => {
	assert.match(vue, /intro: \{ type: String, default: '' \}/)
	assert.match(
		vue,
		/<\/h2>\s*<p\s+v-if="intro"\s+class="nl-own-notices__intro"\s+data-testid="nl-own-notices-intro">\s*\{\{ intro \}\}\s*<\/p>/,
	)
	assert.ok(
		metaOf.fields.some(
			(field) => field.name === 'intro' && field.kind === 'string',
		),
	)
})

test('the account page explains the notices as PtAccount words it', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const intro = (locale) => {
		const page = site.pages.find(
			(p) => p.route === '/account' && p.locale === locale,
		)
		return page.body.widgets.find((w) => w.widgetKey === 'nlOwnNotices').props
			.intro
	}
	assert.equal(
		intro('nl'),
		'Waarover we je een e-mail of sms sturen. De bel in de kop toont alles, wat je hier ook kiest.',
	)
	assert.equal(
		intro('en'),
		'What we send you an e-mail or text message about. The bell in the header shows everything, whatever you choose here.',
	)
})

test('a card without an intro adds no line', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const team = site.pages.filter((p) => p.route === '/team')
	for (const page of team) {
		for (const w of page.body.widgets.filter(
			(x) => x.widgetKey === 'nlOwnNotices',
		)) {
			assert.equal(w.props.intro, undefined, page.locale)
		}
	}
	assert.doesNotMatch(vue, /nl-own-notices__intro"[^>]*v-else/)
})
