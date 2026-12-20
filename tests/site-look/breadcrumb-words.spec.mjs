#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// breadcrumb-words.spec.mjs: a portal chooses whether the last crumb reads
// the menu's words or the page's title, the sign-in page is named
// "Inloggen", and a lone sign-in card reads as one row
// (site-breadcrumb-follows-the-school-boards).
//
// Usage:
//   node --test tests/site-look/breadcrumb-words.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { crumbLabel, signInCrumbs } from '../../src/site/lib/crumbWords.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..')
const read = (rel) => readFileSync(join(ROOT, rel), 'utf8')
const css = read('css/site-theme.css')
	.replace(/\/\*[\s\S]*?\*\//g, '')
	.replace(/\s+/g, ' ')

const zoeken = {
	fromRoute: 'Nieuws en documenten',
	fromMenu: 'Nieuws',
	isLast: true,
	pageTitle: 'Nieuws en documenten',
}

test('a portal that chooses page names the page on screen by its title', () => {
	assert.equal(crumbLabel({ ...zoeken, choice: 'page' }), 'Nieuws en documenten')
	// A crumb above the page keeps the menu's words: its title is not known.
	assert.equal(crumbLabel({ ...zoeken, isLast: false, choice: 'page' }), 'Nieuws')
	// A page without a title falls back to the menu's words.
	assert.equal(crumbLabel({ ...zoeken, pageTitle: '', choice: 'page' }), 'Nieuws')
})

test('every other portal keeps the menu words (Zuiddrecht, "Home › Afval")', () => {
	assert.equal(crumbLabel({ ...zoeken, choice: 'menu' }), 'Nieuws')
	assert.equal(crumbLabel({ ...zoeken, choice: undefined }), 'Nieuws')
	assert.equal(
		crumbLabel({ ...zoeken, fromMenu: '', choice: 'menu' }),
		'Nieuws en documenten',
	)
})

test('the sign-in page reads "Home › Inloggen"', () => {
	const words = { Home: 'Home', 'Log in': 'Inloggen' }
	const crumbs = signInCrumbs(
		'/mijn',
		(key) => words[key],
		(r) => `#${r}`,
	)
	assert.deepEqual(
		crumbs.map((crumb) => [crumb.label, crumb.href]),
		[
			['Home', '#/'],
			['Inloggen', '#/mijn'],
		],
	)
	assert.equal(JSON.parse(read('src/shared/i18n/nl.json'))['Log in'], 'Inloggen')
})

test('the page asks the portal choice and names the signed-out own area as sign-in', () => {
	const app = read('src/site/App.vue')
	assert.match(app, /choice: this\.site\.breadcrumb/)
	assert.match(
		app,
		/if \(!this\.session\) \{[\s\S]*?return signInCrumbs\(this\.route, this\.t, this\.hrefForRoute\)/,
	)
	// A sign-in page that says `breadcrumb: false` stands without a trail (board kvk/PtSignIn).
	assert.match(
		app,
		/if \(!this\.session\) \{[\s\S]*?signInPage\?\.breadcrumb === false\s*\) \{\s*return \[\]\s*\}\s*return signInCrumbs\(/,
	)
})

test('a lone sign-in card puts its line beside the mark, under the title', () => {
	assert.match(
		css,
		/\.pq-signin__card:only-child \.pq-signin__card-head > div \{ display: block; \}/,
	)
	assert.match(
		css,
		/\.pq-signin__card:only-child \.pq-signin__card-text\.utrecht-paragraph \{[^}]*--thematiq-website-text-muted/,
	)
})

test('the line for staff keeps its link in the sentence', () => {
	assert.match(
		css,
		/\.pq-site \.pq-signin__staff \.utrecht-link \{ display: inline; \}/,
	)
})

test('a crumb above the page no menu names reads its page title, not the slug', async () => {
	const { pageTitlesByRoute, unnamedParentRoutes } = await import(
		'../../src/site/lib/crumbWords.js'
	)
	const above = {
		fromRoute: 'Verhuizing-doorgeven',
		fromMenu: '',
		isLast: false,
		pageTitle: 'Aanvragen',
		choice: 'page',
	}
	assert.equal(
		crumbLabel({ ...above, fromPage: 'Verhuizing doorgeven' }),
		'Verhuizing doorgeven',
	)
	// No page published there: the segment stays.
	assert.equal(crumbLabel(above), 'Verhuizing-doorgeven')
	// The menu's words still win over the page title.
	assert.equal(
		crumbLabel({ ...above, fromMenu: 'Verhuizen', fromPage: 'Verhuizing doorgeven' }),
		'Verhuizen',
	)
	// The last crumb never reads a parent title.
	assert.equal(
		crumbLabel({ ...above, isLast: true, fromPage: 'Iets anders' }),
		'Aanvragen',
	)

	const menu = { '/diensten': 'Alle diensten' }
	assert.deepEqual(
		unnamedParentRoutes('/diensten/verhuizing-doorgeven/aanvragen', (r) => menu[r] || ''),
		['/diensten/verhuizing-doorgeven'],
	)
	assert.deepEqual(unnamedParentRoutes('/verhuizing-doorgeven', () => ''), [])
	assert.deepEqual(
		pageTitlesByRoute([
			{ route: '/verhuizing-doorgeven', title: ' Verhuizing doorgeven ' },
			{ route: '/leeg', title: '' },
			null,
		]),
		{ '/verhuizing-doorgeven': 'Verhuizing doorgeven' },
	)
})

test('the site reads parent page titles only for a route that needs them', () => {
	const app = read('src/site/App.vue')
	assert.match(app, /this\.readParentTitles\(route\)/)
	assert.match(app, /fromPage: isLast \? '' : this\.parentTitles\[route\]/)
	assert.match(app, /unnamedParentRoutes\(route/)
})
