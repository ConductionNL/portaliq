/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board conduction/PtHome: a head link ("Alles over je omgeving", "Alle
 * tickets") ends in an arrow. The site sheet draws it after every head link
 * when the set gives it a size; a set that gives none draws nothing.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const sheet = read('css/site-theme.css')
const rule = sheet.slice(sheet.indexOf('A head link may end in an arrow'))

test('every head link class gets the arrow, sized by the set and zero without it', () => {
	for (const link of [
		'.pq-widget-head__link',
		'.pq-date-rows__head-link',
		'.pq-contribution-page__table-head-link',
		'.pq-apps__link',
		'.pq-inbox-block__all-link',
	]) {
		assert.ok(rule.includes(link), `${link} is in the arrow rule`)
	}
	assert.match(
		rule,
		/inline-size: var\(--nldesign-website-head-link-arrow-size, 0\)/,
	)
	assert.match(
		rule,
		/margin-inline-start: var\(--nldesign-website-head-link-arrow-gap, 0\)/,
	)
	assert.match(rule, /background-color: currentcolor/)
})

test('each head link class the arrow rule names is a real head link', () => {
	for (const [file, link] of [
		['src/site/widgets/WidgetHeading.vue', 'pq-widget-head__link'],
		['src/site/components/mijn/DateRows.vue', 'pq-date-rows__head-link'],
		[
			'src/site/pages/collections/ContributionPage.vue',
			'pq-contribution-page__table-head-link',
		],
		['src/site/widgets/nlOwnApps/NlOwnApps.vue', 'pq-apps__link'],
		['src/site/components/mijn/InboxBlock.vue', 'pq-inbox-block__all-link'],
	]) {
		assert.match(
			read(file),
			new RegExp(`class="utrecht-link ${link}"`),
			`${file} draws ${link}`,
		)
	}
})

test('mijn-conduction turns the arrow on as PtHome draws it; mijn-commonground does not', () => {
	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
		.portal.tokens
	assert.equal(conduction['--nldesign-website-head-link-arrow-size'], '16px')
	assert.equal(conduction['--nldesign-website-head-link-arrow-gap'], '6px')
	const commonground = JSON.parse(
		read('lib/Settings/sites/mijn-commonground.json'),
	).portal.tokens
	assert.equal(commonground['--nldesign-website-head-link-arrow-size'], undefined)
})
