// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtStart "Contract en facturen": the facts block may carry
// one link beside its heading, a path in the site.
//
// @spec openspec/changes/own-facts-head-link/specs/client-environment-status/spec.md#requirement-the-facts-block-may-carry-a-link-beside-its-heading

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { cardLink } from '../src/site/widgets/nlOwnApps/apps.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const widget = read('src/site/widgets/nlOwnFacts/NlOwnFacts.vue')

test('the facts widget draws the link beside its heading and follows it inside the site', () => {
	assert.match(widget, /<div v-if="headLink" class="pq-facts__head">/)
	assert.match(widget, /<h2 v-else-if="label" class="utrecht-heading-2">/)
	assert.match(widget, /@click="follow\(\$event, headLink\)"/)
	assert.match(widget, /return cardLink\(\s*this\.link,/)
	assert.match(widget, /link: \{ type: Object, default: null \}/)
})

test('the link is a path in the site in the page language, else none', () => {
	const link = {
		label: 'Bekijken',
		labels: { en: 'View' },
		href: '/mijn/pipelinq/contracts',
	}
	assert.equal(cardLink(link, 'en').label, 'View')
	assert.equal(cardLink(link, 'nl').label, 'Bekijken')
	assert.equal(
		cardLink({ ...link, href: 'https://elsewhere.example/x' }, 'nl'),
		null,
	)
	assert.equal(cardLink({ ...link, label: '', labels: {} }, 'nl'), null)
	assert.equal(cardLink(null, 'nl'), null)
})

test('mijn-commonground links its contract card to the contract page', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const facts = site.portal.overview.find(
		(block) => block.widget?.widgetKey === 'nlOwnFacts',
	)
	assert.deepEqual(facts.widget.props.link, {
		label: 'Bekijken',
		labels: { en: 'View' },
		href: '/mijn/pipelinq/contracts',
	})
})
