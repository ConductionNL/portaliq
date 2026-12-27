// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A key figure may open the page it summarises (boards conduction/PtHome and
// commonground/PtStart): one link around the card, a path in the site only.
//
// @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { figureLinkOf, figuresIn } from '../src/site/components/mijn/figures.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('A figure with a link opens its page', () => {
	const [figure] = figuresIn(
		[
			{
				key: 'tickets',
				label: 'Tickets',
				href: '/mijn/pipelinq/clientRequests',
			},
		],
		'nl',
	)
	assert.equal(figure.link.route, '/mijn/pipelinq/clientRequests')
	assert.match(figure.link.href, /\/mijn\/pipelinq\/clientRequests$/)

	// The card is one link whose name is the figure's label, stretched over the card.
	const block = read('src/site/components/mijn/FiguresBlock.vue')
	assert.match(
		block,
		/<a\s+v-if="figure\.link"[\s\S]*?>\{\{ figure\.label \}\}<\/a\s*>/,
	)
	assert.match(
		block,
		/\.pq-figures__link::after\s*\{[^}]*position: absolute;[^}]*inset: 0;/,
	)
	assert.match(block, /\.pq-figures__link:focus-visible::after/)
	assert.match(block, /this\.\$emit\('navigate', link\.route\)/)
})

test('A figure without a link stays plain text', () => {
	const [figure] = figuresIn([{ key: 'tickets', label: 'Tickets' }], 'nl')
	assert.equal(figure.link, null)
	assert.equal(figureLinkOf(undefined), null)
	assert.equal(figureLinkOf(''), null)
})

test('A link that leaves the site or is not a path is dropped', () => {
	for (const href of [
		'javascript:alert(1)',
		'https://elsewhere.example',
		'//elsewhere.example',
		'mijn/tickets',
		'/mijn/a b',
		{ path: '/mijn' },
		42,
	]) {
		assert.equal(figureLinkOf(href), null, JSON.stringify(href))
	}
	const [figure] = figuresIn(
		[{ key: 'tickets', label: 'Tickets', href: 'javascript:alert(1)' }],
		'nl',
	)
	assert.equal(figure.link, null)
	assert.equal(figure.label, 'Tickets')
})

test('Both client portals link their figures as the boards do', () => {
	const expected = {
		'mijn-conduction': {
			uptime: '/mijn/stackiq/clientEnvironments',
			tickets: '/mijn/pipelinq/organisationRequests',
			invoices: '/mijn/shillinq/salesInvoices',
			nextUpdate: '/mijn/stackiq/clientMaintenance',
		},
		'mijn-commonground': {
			availability: '/mijn/stackiq/clientEnvironments',
			users: '/mijn/stackiq/clientEnvironments',
			storage: '/mijn/stackiq/clientEnvironments',
			apps: '/mijn/stackiq/clientEnvironments',
			tickets: '/mijn/pipelinq/organisationRequests',
		},
	}
	for (const [site, links] of Object.entries(expected)) {
		const overview = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal
			.overview
		const figures = overview
			.filter((block) => block.type === 'figures')
			.flatMap((block) => block.figures)
		assert.deepEqual(
			Object.fromEntries(figures.map((figure) => [figure.key, figure.href])),
			links,
			site,
		)
		// Each linked page is a collection page the same site already links to.
		const text = read(`lib/Settings/sites/${site}.json`)
		for (const href of new Set(Object.values(links))) {
			assert.ok(
				text.split(`"${href}"`).length > 2,
				`${site} links ${href} elsewhere`,
			)
		}
	}
})
