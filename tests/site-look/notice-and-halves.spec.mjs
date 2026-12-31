#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// notice-and-halves.spec.mjs: board Zuiddrecht Home draws "Online melden" and
// "Liever bellen?" as two equal halves across the page, the second an amber
// card with a text link (site-matches-the-zuiddrecht-boards task 14).
//
// Usage:
//   node --test tests/site-look/notice-and-halves.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideOf,
	isAsideRun,
	isHalvesRow,
	liftHalvesRows,
	runsFor,
} from '../../src/site/lib/gridPlacement.js'
import { alertAction, alertKind } from '../../src/site/widgets/nlAlert/alert.js'
import { renderSfc } from '../support/render-sfc.mjs'

const strip = (html) => html.replace(/<!--[\s\S]*?-->/g, '')
const ALERT = 'src/site/widgets/nlAlert/NlAlert.vue'

test('notice is a kind of its own, and an action may be a text link', () => {
	assert.equal(alertKind('notice'), 'notice')
	assert.equal(
		alertAction({ label: 'Alle manieren', href: '/contact', look: 'link' }).look,
		'link',
	)
	assert.equal(
		alertAction({ label: 'Melding doen', href: '/melden' }).look,
		'button',
	)
	assert.equal(
		alertAction({ label: 'X', href: '/x', look: 'shout' }).look,
		'button',
	)
})

test('"Liever bellen?" is an amber notice with no mark, polite, and a text link', async () => {
	const html = strip(
		await renderSfc(ALERT, {
			kind: 'notice',
			heading: 'Liever bellen?',
			text: 'Bel 14 0999 op werkdagen.',
			action: {
				label: 'Alle manieren om contact op te nemen',
				href: '/contact',
				look: 'link',
			},
		}),
	)
	assert.match(html, /utrecht-alert--notice/)
	assert.doesNotMatch(html, /nl-alert__mark/)
	assert.match(html, /role="status"/)
	assert.match(
		html,
		/class="utrecht-link nl-alert__link"[^>]*>Alle manieren om contact op te nemen<\/a>/,
	)
	assert.doesNotMatch(html, /utrecht-button-link/)

	const css = readFileSync(
		new URL('../../css/site-theme.css', import.meta.url),
		'utf8',
	).replace(/\s+/g, ' ')
	assert.match(
		css,
		/\.pq-site \.utrecht-alert--notice \{[^}]*--nldesign-component-status-badge-warning-background-color/,
	)
	// The line along its start is a straight bar that stops where the corner starts.
	assert.match(
		css,
		/\.pq-site \.utrecht-alert--notice::before \{[^}]*inset-block: var\( ?--nldesign-website-border-radius[^}]*border-inline-start: [^}]*var\( ?--nldesign-color-warning, currentColor/,
	)
})

test('a button action still renders as a button', async () => {
	const html = strip(
		await renderSfc(ALERT, {
			heading: 'Online melden',
			text: 'Meld het.',
			action: { label: 'Melding doen', href: '/melden' },
		}),
	)
	assert.match(html, /utrecht-button-link/)
	assert.doesNotMatch(html, /nl-alert__link/)
})

test('two equal halves are a row of two, not a main column and an aside', () => {
	const halves = [
		{ gridX: 0, gridY: 9, gridWidth: 6, gridHeight: 1 },
		{ gridX: 6, gridY: 9, gridWidth: 6, gridHeight: 1 },
	]
	assert.equal(isHalvesRow(halves), true)
	assert.equal(isAsideRun(halves), false)
	assert.equal(isHalvesRow([halves[0]]), false)
	assert.equal(
		isHalvesRow([
			{ gridX: 0, gridWidth: 7 },
			{ gridX: 8, gridWidth: 4 },
		]),
		false,
	)
})

test('a row of halves lifts out of its run; a widget crossing the row keeps the run whole', () => {
	const run = {
		band: false,
		rowOffset: 9,
		widgets: [
			{ id: 'a', gridX: 0, gridY: 9, gridWidth: 6, gridHeight: 1 },
			{ id: 'b', gridX: 6, gridY: 9, gridWidth: 6, gridHeight: 1 },
			{ id: 'news', gridX: 0, gridY: 11, gridWidth: 7, gridHeight: 3 },
			{ id: 'side', gridX: 8, gridY: 11, gridWidth: 4, gridHeight: 1 },
		],
	}
	const lifted = liftHalvesRows([run])
	assert.deepEqual(
		lifted.map((entry) => [entry.rowOffset, entry.widgets.map((w) => w.id)]),
		[
			[9, ['a', 'b']],
			[11, ['news', 'side']],
		],
	)
	assert.equal(isAsideRun(lifted[1].widgets), true)

	const crossed = {
		band: false,
		rowOffset: 0,
		widgets: [
			{ id: 'tall', gridX: 0, gridY: 0, gridWidth: 6, gridHeight: 3 },
			{ id: 'b', gridX: 6, gridY: 1, gridWidth: 6, gridHeight: 1 },
		],
	}
	assert.deepEqual(liftHalvesRows([crossed]), [crossed])
	const band = { band: true, widget: { id: 'band' } }
	assert.deepEqual(liftHalvesRows([band]), [band])
})

test('the Zuiddrecht Home draws "Online melden" and "Liever bellen?" as the board does', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../../lib/Settings/sites/zuiddrecht.json', import.meta.url),
			'utf8',
		),
	)
	const home = site.pages.find((entry) => entry.route === '/')
	const call = home.body.widgets.find((w) => w.props?.heading === 'Liever bellen?')
	assert.equal(call.props.kind, 'notice')
	assert.equal(call.props.action.look, 'link')
	assert.ok(asideOf(home.body))

	const runs = liftHalvesRows(
		runsFor(
			home.body.widgets,
			(key, w) =>
				key === 'nlLinkColumns'
				|| (key === 'nlBanner' && w?.props?.band === true)
				|| key === 'hero'
				|| key === 'nlQuickTasks',
		),
	)
	const melden = runs.find(
		(entry) => !entry.band && entry.widgets.some((w) => w === call),
	)
	assert.deepEqual(
		melden.widgets.map((w) => w.props?.heading),
		['Online melden', 'Liever bellen?'],
	)
	assert.equal(isAsideRun(melden.widgets), false)
})

// @spec openspec/changes/archive/2026-12-03-site-matches-the-zuiddrecht-boards/tasks.md
test('on a designed site a notice closes with a small underlined "× ..." control, still a button', () => {
	const css = readFileSync(new URL('../../css/site-theme.css', import.meta.url), 'utf8')
	const rule = css.match(/\.pq-site:has\(\.pq-site__header--designed\) \.nl-banner \[data-testid=['"]nl-banner-close['"]\] \{([^}]*)\}/)
	assert.ok(rule, 'the close control has its own rule on a designed site')
	assert.match(rule[1], /border: 0;/)
	assert.match(rule[1], /background: none;/)
	assert.match(rule[1], /text-decoration: underline;/)
	assert.match(css, /\[data-testid=['"]nl-banner-close['"]\]::before \{[^}]*content: (['"])\\00d7\1 \/ (['"])\2;/, 'the cross is decoration with empty alternative text')
})
