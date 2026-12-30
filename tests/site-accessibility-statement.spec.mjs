#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-accessibility-statement.spec.mjs: every portal serves its accessibility
// statement at /toegankelijkheid, linked from the footer's legal strip, with
// the status the server gives and never more (site-accessibility-statement
// REQ-SAS-002 and REQ-SAS-003).
//
// Usage:
//   node --test tests/site-accessibility-statement.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	authoredStatement,
	isStatementRoute,
	showsGeneratedStatement,
	signInFootLinks,
	STATEMENT_ROUTE,
	withStatementLink,
} from '../src/site/lib/accessibilityStatement.js'
import { statementLines } from '../src/site/lib/statementLines.js'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (path) => readFileSync(join(root, path), 'utf8')
const nl = JSON.parse(read('src/shared/i18n/nl.json'))
function t(key, vars = {}) {
	return Object.entries(vars).reduce(
		(text, [name, value]) => text.replace(`{${name}}`, String(value)),
		nl[key] || key,
	)
}

test('the statement lives at /toegankelijkheid on every portal', () => {
	assert.equal(STATEMENT_ROUTE, '/toegankelijkheid')
	assert.ok(isStatementRoute('/toegankelijkheid'))
	assert.ok(isStatementRoute('/toegankelijkheid/'))
	assert.equal(isStatementRoute('/toegankelijkheid-oud'), false)
	assert.equal(isStatementRoute('/'), false)
})

test('the statement is linked from the footer, once', () => {
	const portalLinks = [{ label: 'Privacy', href: '/privacy' }]
	assert.deepEqual(withStatementLink(portalLinks, 'Toegankelijkheid'), [
		{ label: 'Privacy', href: '/privacy' },
		{ label: 'Toegankelijkheid', href: '/toegankelijkheid' },
	])
	const already = [{ label: 'Toegankelijkheid', href: '/toegankelijkheid' }]
	assert.deepEqual(withStatementLink(already, 'Toegankelijkheid'), already)
	assert.deepEqual(withStatementLink(undefined, 'Toegankelijkheid'), [
		{ label: 'Toegankelijkheid', href: '/toegankelijkheid' },
	])
})

test('a footer column that links the statement keeps it out of the legal strip', () => {
	const columns = [
		{
			title: 'Over deze website',
			items: [
				{ name: 'Toegankelijkheid', link: '/toegankelijkheid' },
				{ name: 'Privacy', link: '/privacy' },
			],
		},
	]
	assert.deepEqual(withStatementLink([], 'Toegankelijkheid', columns), [])
	assert.deepEqual(
		withStatementLink([], 'Toegankelijkheid', [
			{ title: 'Snel naar', items: [{ name: 'Afval', link: '/afval' }] },
		]),
		[{ label: 'Toegankelijkheid', href: '/toegankelijkheid' }],
	)
})

test('the full-page sign-in keeps the legal links a footer column carries', () => {
	const about = {
		title: 'Over deze website',
		items: [
			{ name: 'Toegankelijkheid', link: '/toegankelijkheid' },
			{ name: 'Privacy', link: 'https://www.conduction.nl/privacy/' },
		],
	}
	const quick = {
		title: 'Snel naar',
		items: [{ name: 'Facturen', link: '/mijn/facturen' }],
	}
	assert.deepEqual(
		withStatementLink(signInFootLinks([], [quick, about]), 'Toegankelijkheid'),
		[
			{ label: 'Toegankelijkheid', href: '/toegankelijkheid' },
			{ label: 'Privacy', href: 'https://www.conduction.nl/privacy/' },
		],
	)
	// A legal link and the column naming the same page: once.
	assert.deepEqual(
		withStatementLink(
			signInFootLinks(
				[{ label: 'Privacy', href: 'https://www.conduction.nl/privacy/' }],
				[about],
			),
			'Toegankelijkheid',
		),
		[
			{ label: 'Privacy', href: 'https://www.conduction.nl/privacy/' },
			{ label: 'Toegankelijkheid', href: '/toegankelijkheid' },
		],
	)
	// No column links the statement: the legal links, statement last.
	assert.deepEqual(
		withStatementLink(signInFootLinks([], [quick]), 'Toegankelijkheid'),
		[{ label: 'Toegankelijkheid', href: '/toegankelijkheid' }],
	)
})

test("the shell's full-page sign-in row reads signInLegalLinks", () => {
	const app = readFileSync(join(root, 'src/site/App.vue'), 'utf8')
	assert.match(app, /v-for="item in signInLegalLinks"/)
	assert.match(
		app,
		/withStatementLink\(\s*signInFootLinks\(this\.legalLinks, this\.footerMenus\),\s*this\.t\('Accessibility'\),/,
	)
})

test('the statement follows the measurement and lists the measurement date', () => {
	const lines = statementLines(
		{
			status: 'C',
			automatedOnly: true,
			measurement: {
				measuredAt: '2026-10-01T09:00:00+00:00',
				axeVersion: '4.10.3',
				pagesMeasured: 4,
				pagesNotMeasured: 1,
			},
			issues: [
				{
					rule: 'color-contrast',
					sentence:
						'Sommige tekst heeft te weinig contrast met de achtergrond.',
					impact: 'serious',
					pages: 2,
					helpUrl:
						'https://dequeuniversity.com/rules/axe/4.10/color-contrast',
				},
			],
			notMeasured: [
				{ url: '/extern', reason: 'The page refused to load in a frame.' },
			],
		},
		t,
		() => '1 oktober 2026',
	)
	assert.match(lines.status, /^Status C/)
	assert.match(lines.automated, /automatische controle bewijst niet/)
	assert.match(lines.evidence, /1 oktober 2026/)
	assert.equal(
		lines.issues[0].sentence,
		'Sommige tekst heeft te weinig contrast met de achtergrond.',
	)
	assert.equal(lines.issues[0].detail, "Ernstig, op 2 pagina's")
	assert.deepEqual(lines.notMeasured, [
		{ url: '/extern', reason: 'The page refused to load in a frame.' },
	])
})

test('the page never shows a status the server did not give', () => {
	assert.match(
		statementLines({ status: null }, t, String).status,
		/nog niet gemeten/,
	)
	assert.match(
		statementLines({ status: 'A+' }, t, String).status,
		/nog niet gemeten/,
	)
	assert.match(statementLines(null, t, String).automated, /automatische meting/)
	const audited = statementLines(
		{
			status: 'B',
			automatedOnly: false,
			audit: {
				party: 'Stichting',
				date: '2026-06-01',
				reportUrl: 'https://x.nl/r.pdf',
			},
		},
		t,
		() => '1 juni 2026',
	)
	assert.match(audited.status, /^Status B/)
	assert.equal(audited.automated, '')
	assert.equal(audited.audit, 'Onderzocht door Stichting op 1 juni 2026.')
})

test('the audit report link and the contact are read, and are empty when missing', () => {
	const full = statementLines(
		{
			status: 'B',
			audit: {
				party: 'Stichting',
				date: '2026-06-01',
				reportUrl: 'https://x.nl/r.pdf',
			},
			contact: { email: 'toegankelijkheid@example.nl', phone: '0101234567' },
			registerUrl: 'https://www.toegankelijkheidsverklaring.nl/register/1',
		},
		t,
		String,
	)
	assert.equal(full.auditReport, 'https://x.nl/r.pdf')
	assert.deepEqual(full.contact, {
		email: 'toegankelijkheid@example.nl',
		phone: '0101234567',
	})
	assert.equal(
		full.registerUrl,
		'https://www.toegankelijkheidsverklaring.nl/register/1',
	)

	const empty = statementLines({ status: 'B' }, t, String)
	assert.equal(empty.audit, '')
	assert.equal(empty.auditReport, '')
	assert.deepEqual(empty.contact, { email: '', phone: '' })
	assert.deepEqual(empty.issues, [])
	assert.deepEqual(empty.notMeasured, [])
})

test('the shell renders the statement page on its route and puts the link in the legal strip', () => {
	const app = read('src/site/App.vue')
	assert.match(app, /<AccessibilityStatementPage\s+v-else-if="statementRoute"/)
	assert.match(
		app,
		/withStatementLink\(\s*legalLinksOf\(this\.site, this\.menus\),\s*this\.t\('Accessibility'\),\s*this\.footerMenus,/,
	)
	assert.match(app, /if \(isStatementRoute\(route\)\) \{/)
	assert.match(read('src/site/lib/contentApi.js'), /(get|read)\('\/accessibility'/)
})

test('every string of the statement page is in the Dutch bundle', () => {
	const sources =
		read('src/site/components/AccessibilityStatementPage.vue')
		+ read('src/site/lib/statementLines.js')
	const keys = [...sources.matchAll(/\bt\(\s*(['"])((?:(?!\1).)+)\1/gs)].map(
		(match) => match[2],
	)
	assert.ok(keys.length > 15)
	for (const key of keys) {
		assert.ok(nl[key], `nl.json translates "${key}"`)
	}
})

/**
 * The statement page as a visitor sees it once the statement arrived.
 *
 * @param {object} statement The server's statement.
 * @return {Promise<string>} The page's markup.
 */
async function statementPage(statement) {
	const page = await loadSfc('src/site/components/AccessibilityStatementPage.vue')
	return renderComponent(
		{ ...page, data: () => ({ loaded: true, failed: false, statement }) },
		{
			portalSlug: 'zuiddrecht',
			portalName: 'Gemeente Zuiddrecht',
			locale: 'nl',
			t,
		},
	)
}

test('the statement names the organisation, never its tenant key, and says "this website"', async () => {
	const html = await statementPage({
		organisation: 'zuiddrecht',
		website: 'Gemeente Zuiddrecht',
		status: 'C',
	})
	assert.match(
		html,
		/Gemeente Zuiddrecht wil dat iedereen deze website kan gebruiken\./,
	)
	assert.doesNotMatch(html, />\s*zuiddrecht wil/)
})

test('the status stands in a box of its own, coloured by how far the site is', async () => {
	const partly = await statementPage({
		website: 'Gemeente Zuiddrecht',
		status: 'C',
	})
	assert.match(
		partly,
		/<section class="utrecht-alert--warning utrecht-alert pq-accessibility-statement__status" aria-labelledby="pq-accessibility-status">/,
	)
	assert.match(
		partly,
		/<h2 id="pq-accessibility-status" class="utrecht-heading-3">\s*Status\s*<\/h2>/,
	)
	assert.match(await statementPage({ status: 'A' }), /utrecht-alert--ok/)
	assert.match(await statementPage({ status: null }), /utrecht-alert--info/)
})

test('an authored page at /toegankelijkheid takes the route; without one the statement shows', async () => {
	const page = { title: 'Toegankelijkheidsverklaring', body: { widgets: [] } }
	assert.equal(await authoredStatement(async () => page), page)
	const missing = Object.assign(new Error('Not found'), { status: 404 })
	assert.equal(
		await authoredStatement(async () => {
			throw missing
		}),
		null,
		'no authored page: the generated statement',
	)
	assert.equal(await authoredStatement(async () => null), null)

	assert.equal(
		showsGeneratedStatement('/toegankelijkheid', {
			loading: false,
			authored: false,
		}),
		true,
	)
	assert.equal(
		showsGeneratedStatement('/toegankelijkheid', {
			loading: false,
			authored: true,
		}),
		false,
		'the authored page renders as any page',
	)
	assert.equal(
		showsGeneratedStatement('/toegankelijkheid', {
			loading: true,
			authored: false,
		}),
		false,
		'no generated statement flashes while the page is read',
	)
	assert.equal(
		showsGeneratedStatement('/cookies', { loading: false, authored: false }),
		false,
	)
})

test('the shell reads the authored page first on the statement route', () => {
	const app = read('src/site/App.vue')
	assert.match(
		app,
		/statementRoute\(\) \{\s*return showsGeneratedStatement\(this\.route, \{\s*loading: this\.loading,\s*authored: this\.statementAuthored,\s*\}\)/,
	)
	const load = app.slice(app.indexOf('async loadRoute(route'))
	assert.match(
		load,
		/if \(isStatementRoute\(route\)\) \{[\s\S]*?authoredStatement\(\(\) =>\s*fetchPage\(route,/,
	)
})
