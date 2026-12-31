#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// link-list-side-menu.spec.mjs: a link list may draw as a side menu, the
// "Instellingen" card of boards conduction/PtTeam and PtEnvironment. The link
// the author marks `current: true` is the page the menu sits on and carries
// aria-current="page".
//
// Usage:
//   node --test tests/link-list-side-menu.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { countsLinks } from '../src/site/lib/blockProps.js'
import { metaOf } from '../src/site/widgets/nlLinkList/meta.js'
import {
	countKey,
	currentLinkIndex,
	DISPLAYS,
	distinctCountSources,
	linkCount,
	linkCountSources,
	linkLabel,
	linkListDisplay,
} from '../src/site/widgets/nlLinkList/sideMenu.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const SFC = readFileSync(
	join(ROOT, 'src/site/widgets/nlLinkList/NlLinkList.vue'),
	'utf8',
)

test('side is a known display; an unknown one still draws plain', () => {
	assert.ok(DISPLAYS.includes('side'))
	assert.equal(linkListDisplay('side'), 'side')
	for (const known of ['plain', 'card', 'tinted', 'inverse', 'accent', 'grid']) {
		assert.equal(linkListDisplay(known), known)
	}
	assert.equal(linkListDisplay('sidebar'), 'plain')
	assert.equal(linkListDisplay(undefined), 'plain')
	assert.equal(linkListDisplay(''), 'plain')
})

test('the current link is the first one marked current: true, the boolean only', () => {
	assert.equal(
		currentLinkIndex([
			{ label: 'Mijn account', href: '/account' },
			{ label: 'Team', href: '/team', current: true },
			{ label: 'Meldingen', href: '/meldingen', current: true },
		]),
		1,
	)
	assert.equal(currentLinkIndex([{ href: '/a', current: 'true' }]), -1)
	assert.equal(currentLinkIndex([null, { href: '/a', current: 1 }]), -1)
	assert.equal(currentLinkIndex([]), -1)
	assert.equal(currentLinkIndex(undefined), -1)
	assert.equal(currentLinkIndex({ current: true }), -1)
})

test('the widget reads the display through linkListDisplay', () => {
	assert.match(SFC, /return linkListDisplay\(this\.display\)/)
	assert.doesNotMatch(
		SFC,
		/\['plain', 'card', 'tinted', 'inverse', 'accent', 'grid'\]/,
	)
})

test('the current link carries aria-current="page", the others none', () => {
	assert.match(SFC, /:aria-current="link\.current \? 'page' : undefined"/)
	assert.match(SFC, /current: isCurrent,/)
	assert.match(SFC, /current: link\.current,/)
})

test('the side menu draws as the board does: card, full-width rows, bar on the current page', () => {
	assert.match(SFC, /\.nl-link-list--side \{/)
	assert.match(SFC, /min-block-size: 2\.5rem;/)
	assert.match(
		SFC,
		/\.nl-link-list--side \.utrecht-link-list__link\[aria-current='page'\] \{[^}]*box-shadow: inset 3px 0 0 var\(--nldesign-color-primary/s,
	)
	assert.match(
		SFC,
		/\.nl-link-list--side \.utrecht-link-list__link\[aria-current='page'\] \{[^}]*font-weight: 700;/s,
	)
})

test('on a phone the side menu is one scrolling row of tabs, the bar under the current page', () => {
	const phone = SFC.match(
		/@media \(max-width: 48rem\) \{\s*\.nl-link-list--side \{[\s\S]*?\n\}\n/,
	)
	assert.ok(phone, 'a 48rem rule for the side menu')
	const rule = phone[0]
	assert.match(
		rule,
		/\.nl-link-list--side \.utrecht-link-list \{[^}]*display: flex;[^}]*overflow-x: auto;/s,
	)
	assert.match(
		rule,
		/\.nl-link-list--side \.utrecht-link-list__item \{[^}]*flex: none;/s,
	)
	assert.match(
		rule,
		/\.nl-link-list--side \.utrecht-link-list__link \{[^}]*white-space: nowrap;/s,
	)
	assert.match(
		rule,
		/\[aria-current='page'\]::after \{[^}]*border-block-end: 3px solid var\(--nldesign-color-primary/s,
	)
	assert.doesNotMatch(
		rule,
		/\[aria-current='page'\] \{[^}]*box-shadow/s,
		'a bar on a rounded tab is a straight bar, not a shadow that bends into the corner',
	)
})

test('the editor offers side and the current marker', () => {
	const display = metaOf.fields.find((field) => field.name === 'display')
	const links = metaOf.fields.find((field) => field.name === 'links')
	assert.match(display.label, /side/)
	assert.match(links.label, /current: true/)
})

test('a link reads its text in the page language, else its label, else its address', () => {
	const link = {
		label: 'Facturen',
		labels: { en: 'Invoices' },
		href: '/mijn/shillinq/salesInvoices',
	}
	assert.equal(linkLabel(link, 'en'), 'Invoices')
	assert.equal(linkLabel(link, 'nl'), 'Facturen')
	assert.equal(
		linkLabel({ label: 'Facturen', labels: { en: '  ' } }, 'en'),
		'Facturen',
	)
	assert.equal(
		linkLabel({ label: 'Facturen', labels: 'Invoices' }, 'en'),
		'Facturen',
	)
	assert.equal(linkLabel({ href: '/mijn' }, 'en'), '/mijn')
	assert.equal(linkLabel(null, 'en'), '')
	assert.match(SFC, /label: linkLabel\(link, pageLocale\(\)\)/)
})

// REQ-CDO-007, board conduction/PtDocuments "Mappen": a folder counts its documents.
const CONTRACTS = { app: 'pipelinq', collection: 'clientContracts' }
const INVOICES = { app: 'shillinq', collection: 'salesInvoices' }
const SIGNING = { app: 'filinq', collection: 'signerSigningRequests' }

test('a link counts one collection, a list of them, or nothing', () => {
	assert.deepEqual(linkCountSources({ count: CONTRACTS }), [CONTRACTS])
	assert.deepEqual(linkCountSources({ count: [CONTRACTS, INVOICES] }), [
		CONTRACTS,
		INVOICES,
	])
	assert.deepEqual(
		linkCountSources({ count: [{ app: 'pipelinq' }, 'x', null] }),
		[],
	)
	assert.deepEqual(linkCountSources({ label: 'Alles' }), [])
	assert.deepEqual(linkCountSources(null), [])
})

test('the count sums the rows read, and is null while a read is missing or failed', () => {
	const store = {
		'pipelinq:clientContracts': [{}, {}, {}, {}],
		'shillinq:salesInvoices': [{}, {}, {}, {}, {}],
	}
	assert.equal(linkCount([CONTRACTS], store), 4)
	assert.equal(linkCount([CONTRACTS, INVOICES], store), 9)
	assert.equal(linkCount([], store), null)
	const failed = { ...store, 'shillinq:salesInvoices': null }
	assert.equal(linkCount([CONTRACTS], failed), 4)
	assert.equal(linkCount([INVOICES], failed), null)
	assert.equal(linkCount([CONTRACTS, INVOICES], failed), null)
	assert.equal(linkCount([CONTRACTS], {}), null)
	assert.equal(linkCount([CONTRACTS], null), null)
	assert.equal(linkCount([CONTRACTS], { 'pipelinq:clientContracts': [] }), 0)
})

test('only a link list with a counting link gets the signed-in data', () => {
	assert.equal(
		countsLinks({
			widgetKey: 'nlLinkList',
			props: { links: [{ href: '/a', count: CONTRACTS }] },
		}),
		true,
	)
	assert.equal(
		countsLinks({ widgetKey: 'nlLinkList', props: { links: [{ href: '/a' }] } }),
		false,
	)
	assert.equal(
		countsLinks({
			widgetKey: 'nlParagraph',
			props: { links: [{ count: CONTRACTS }] },
		}),
		false,
	)
	assert.equal(countsLinks(null), false)
	const grid = readFileSync(
		join(ROOT, 'src/site/components/WidgetGrid.vue'),
		'utf8',
	)
	assert.match(grid, /handsMijn\(widget\)/)
	assert.match(
		readFileSync(join(ROOT, 'src/site/lib/blockProps.js'), 'utf8'),
		/return countsLinks\(widget\) \|\|/,
	)
	assert.match(SFC, /data-testid="nl-link-list-count"/)
	assert.match(
		SFC,
		/count: linkCount\(linkCountSources\(link\), this\.countStore\)/,
	)
	assert.match(
		SFC,
		/if \(load !== this\.countLoad\) \{\s*return\s*\}/,
		'a count read overtaken by a later one is dropped',
	)
})

test("mijn-conduction's Mappen cards count contracts, invoices, papers and all of them", () => {
	const site = JSON.parse(
		readFileSync(join(ROOT, 'lib/Settings/sites/mijn-conduction.json'), 'utf8'),
	)
	let cards = 0
	for (const page of site.pages) {
		for (const widget of page.body?.widgets || []) {
			const links = widget.props?.links || []
			if (
				widget.widgetKey !== 'nlLinkList'
				|| !links.some((l) => l.href === '/documenten/facturen')
			) {
				continue
			}
			cards += 1
			const byHref = Object.fromEntries(
				links.map((l) => [l.href, linkCountSources(l)]),
			)
			const papers = (group) => ({ ...CONTRACTS, documents: group })
			assert.deepEqual(byHref['/documenten'], [
				CONTRACTS,
				SIGNING,
				INVOICES,
				papers('SLA'),
				papers('Privacy'),
				papers('Rapportages'),
			])
			assert.deepEqual(byHref['/documenten/contracten'], [CONTRACTS, SIGNING])
			assert.deepEqual(byHref['/documenten/facturen'], [INVOICES])
			for (const group of ['SLA', 'Privacy', 'Rapportages']) {
				assert.deepEqual(
					byHref[`/documenten/${group.toLowerCase()}`],
					[papers(group)],
					'a paper folder counts its papers on the contracts (portaliq#5928)',
				)
			}
		}
	}
	// The invoices pages (nl, en) draw no folder rail, as board conduction/PtInvoices.
	assert.equal(cards, 12)
})

test('each counted collection is read once, in the order the links name it', () => {
	const links = [
		{ count: [CONTRACTS, INVOICES] },
		{ count: CONTRACTS },
		{ count: INVOICES },
		{ label: 'no count' },
	]
	assert.deepEqual(distinctCountSources(links), [CONTRACTS, INVOICES])
	assert.deepEqual(distinctCountSources(null), [])
	assert.equal(countKey(CONTRACTS), 'pipelinq:clientContracts')
})

// account-rail-heading-hidden: the boards draw the Instellingen card bare,
// with the menu's name only on the nav.
test('a hidden heading still names the nav, but is not drawn', () => {
	assert.match(SFC, /headingHidden: \{ type: Boolean, default: false \}/)
	assert.match(SFC, /'nl-link-list__hidden': headingHidden/)
	assert.match(SFC, /:aria-labelledby="heading \? headingId : undefined"/)
	assert.ok(
		metaOf.fields.some((f) => f.name === 'headingHidden' && f.kind === 'boolean'),
	)
})

test('mijn-conduction draws its account and team rails without a heading', () => {
	const site = JSON.parse(
		readFileSync(join(ROOT, 'lib/Settings/sites/mijn-conduction.json'), 'utf8'),
	)
	const ids = ['mc-team-rail', 'mc-team-en-rail', 'mc-account-rail', 'mc-account-en-rail']
	const rails = site.pages.flatMap((page) =>
		(page.body?.widgets || []).filter((w) => ids.includes(w.id)),
	)
	assert.equal(rails.length, 4)
	for (const rail of rails) {
		assert.ok(rail.props.heading, `${rail.id} keeps its name`)
		assert.equal(rail.props.headingHidden, true, rail.id)
	}
})

test('the side menu sits on a white card, as the Mappen card of board conduction/PtDocuments', () => {
	const rule = SFC.match(/\.nl-link-list--side \{[^}]*\}/)
	assert.ok(rule, 'the side rule exists')
	assert.match(
		rule[0],
		/background-color: var\(--nldesign-website-card-background-color, Canvas\)/,
	)
})

test('a count source may name a group of papers, counted under its own key', () => {
	const [papers, rows] = linkCountSources({
		count: [
			{ app: 'pipelinq', collection: 'clientContracts', documents: 'Privacy' },
			{ app: 'pipelinq', collection: 'clientContracts' },
		],
	})
	assert.equal(papers.documents, 'Privacy')
	assert.equal(rows.documents, undefined)
	assert.equal(countKey(papers), 'pipelinq:clientContracts:Privacy')
	assert.equal(countKey(rows), 'pipelinq:clientContracts')
	const store = { [countKey(papers)]: [{}], [countKey(rows)]: [{}, {}] }
	assert.equal(linkCount([papers, rows], store), 3)
})
