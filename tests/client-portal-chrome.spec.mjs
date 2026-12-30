// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The client portals Mijn Conduction and Mijn commonground.nu address the
// reader as "je" (Conduction voice). portaliq's own overview and inbox words use the
// formal "u" that residents read, so both sites word them again in
// `portal.texts.nl` (site-level copy overrides). Municipal portals keep "u".

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import mijnStrings from '../src/site/components/mijn/strings.js'
import inboxStrings from '../src/site/pages/inbox/strings.js'

const read = (path) => JSON.parse(readFileSync(new URL(`../${path}`, import.meta.url), 'utf8'))
const formal = /(^|[^\p{L}])(u|uw|U|Uw)(?=[^\p{L}]|$)/u

for (const site of ['mijn-conduction', 'mijn-commonground']) {
	test(`${site} words every formal overview and inbox default with "je"`, () => {
		const texts = read(`lib/Settings/sites/${site}.json`).portal.texts?.nl ?? {}
		// The inbox's school-only lines (AI translation notices) never show on these sites.
		const shown = { ...mijnStrings.nl, ...inboxStrings.nl }
		for (const [key, value] of Object.entries(shown)) {
			if (!formal.test(value) || /school/i.test(key)) {
				continue
			}
			assert.ok(key in texts, `${site} does not word "${key}" (default "${value}")`)
			assert.doesNotMatch(texts[key], formal, `${site} still says "u" for "${key}"`)
		}
		for (const value of Object.values(texts)) {
			assert.doesNotMatch(value, formal)
		}
	})
}

test('the municipal defaults keep the formal "u"', () => {
	assert.equal(mijnStrings.nl['What you still have to do'], 'Wat u nog moet doen')
})

// Boards conduction/PtHeader and commonground/PtHeader draw no trail above the
// signed-in pages, and the white commonground bar keeps its ink legible.
test('the client portals draw their signed-in pages without a breadcrumb', () => {
	for (const site of ['mijn-conduction', 'mijn-commonground']) {
		assert.equal(read(`lib/Settings/sites/${site}.json`).portal.ownAreaBreadcrumb, false, site)
	}
})

test('mijn-commonground draws its header white with its on-light logo', () => {
	const portal = read('lib/Settings/sites/mijn-commonground.json').portal
	assert.equal(portal.tokens['--nldesign-color-header-background'], '#ffffff')
	assert.equal(portal.tokens['--nldesign-color-header-text'], '#262d30')
	assert.equal(portal.logoAsset, 'example-sites/commonground-logo.svg')
	assert.ok(readFileSync(new URL('../img/example-sites/commonground-logo.svg', import.meta.url), 'utf8').includes('<svg'))
})

// The page ground under the signed-in pages is the boards' own: cobalt-50 on
// conduction/PtHome, #f5f7fa on commonground/PtStart (REQ-PTB-001 reads it).
test('the client portals lay their pages on the boards\' ground', () => {
	const ground = { 'mijn-conduction': '#eef2f8', 'mijn-commonground': '#f5f7fa' }
	for (const [site, colour] of Object.entries(ground)) {
		assert.equal(read(`lib/Settings/sites/${site}.json`).portal.tokens['--nldesign-color-page-background'], colour, site)
	}
})
// Board commonground/PtStart: the figure cards are flat (no shadow), 24px in on
// every side and edged #e3e3e3; the portal default draws a shadow and 16/20.
test('mijn-commonground draws its figure cards as board PtStart', () => {
	const tokens = read('lib/Settings/sites/mijn-commonground.json').portal.tokens
	assert.equal(tokens['--nldesign-website-account-figure-box-shadow'], 'none')
	assert.equal(tokens['--nldesign-website-account-figure-padding-block'], '24px')
	assert.equal(tokens['--nldesign-website-account-figure-padding-inline'], '24px')
	assert.equal(tokens['--nldesign-website-account-figure-border-color'], '#e3e3e3')
})
// Board conduction/PtTickets (and commonground/PtTickets): the ticket list is
// the first thing on the page and the new-ticket form comes after it, worded
// with "je". pipelinq contributes intro text, the form, then the list, in the
// formal "u" every tenant shares, so these sites lay that page out themselves.
const organisationRequests = {
	id: 'organisationRequests',
	blocks: [
		{ type: 'richText', markdown: 'Dien een verzoek in namens uw organisatie of bekijk de status van haar lopende verzoeken.' },
		{ type: 'action', action: 'createRequest' },
		{ type: 'collection', collection: 'clientRequests' },
	],
}

for (const site of ['mijn-conduction', 'mijn-commonground']) {
	test(`${site} puts the ticket list first and the new-ticket form after it`, async () => {
		const { withBlockLayout } = await import('../src/site/lib/blockLayout.js')
		const layout = read(`lib/Settings/sites/${site}.json`).portal.blockLayout
		const page = withBlockLayout(organisationRequests, layout, 'pipelinq', 'nl')
		assert.deepEqual(page.blocks.map((block) => block.type), ['collection', 'action'])
		// Both portals draw their tabs under the page title, so the table
		// carries no heading of its own (boards conduction/PtTickets and
		// commonground/PtTickets, heading: false).
		const untitled = page.blocks[0].heading === false
		assert.equal(untitled, true)
		assert.equal(page.blocks[0].label, untitled ? '' : 'Je tickets')
		assert.equal(page.blocks[1].label, 'Nieuw ticket')
		assert.equal(withBlockLayout(organisationRequests, layout, 'pipelinq', 'en').blocks[1].label, 'New ticket')
		for (const block of page.blocks) {
			assert.doesNotMatch(block.label, formal)
		}
	})
}

for (const site of ['mijn-conduction', 'mijn-commonground']) {
	test(`${site} puts its agreements and outage card beside the ticket list`, async () => {
		const { notesAt } = await import('../src/site/components/mijn/blockNotes.js')
		const notes = read(`lib/Settings/sites/${site}.json`).portal.blockNotes
		const where = { app: 'pipelinq', blocks: [{ type: 'collection', collection: 'clientRequests' }, { type: 'action', collection: '' }] }
		// mijn-commonground stands its cards in a row under the list (board
		// commonground/PtTickets, notes-in-a-row-under-the-page).
		const place = site === 'mijn-commonground' ? 'foot' : 'aside'
		for (const locale of ['nl', 'en']) {
			const aside = notesAt(notes, { ...where, locale, place }).sort((a, b) => (b.display === 'rows') - (a.display === 'rows'))
			// mijn-conduction adds 'Deze maand' (aside-note-counts); mijn-commonground adds
			// 'Storingen en onderhoud' with the live state and board commonground/PtTickets' 'Zelf oplossen' note,
			// and reports an outage from the page head instead of an outage card (the board draws none).
			assert.equal(aside.length, 3)
			assert.equal(
				aside.some((note) => note.action === 'createRequest' && /Storing|Outage/.test(note.title)),
				site === 'mijn-conduction',
			)
			assert.equal(aside[0].display, 'rows')
			assert.ok(aside[0].lines.length >= 2)
			for (const line of aside[0].lines) {
				assert.match(line, / \| /)
			}
		}
		for (const note of notesAt(notes, { ...where, locale: 'nl', place })) {
			assert.doesNotMatch(`${note.title} ${note.text}`, formal)
		}
		assert.deepEqual(notesAt(notes, { app: 'pipelinq', blocks: [{ type: 'collection', collection: 'other' }], locale: 'nl', place }), [])
	})
}

test('mijn-conduction shows its document folders beside contracts and invoices, and asks for a missing document (board conduction/PtDocuments)', async () => {
	const { asideNotesFor } = await import('../src/site/components/mijn/blockNotes.js')
	const notes = read('lib/Settings/sites/mijn-conduction.json').portal.blockNotes
	const pages = [
		['shillinq', 'salesInvoices', '/documenten/facturen'],
		['pipelinq', 'contracts', '/documenten/contracten'],
	]
	for (const [app, collection, route] of pages) {
		const where = { app, blocks: [{ type: 'collection', collection }] }
		const [nl] = asideNotesFor(notes, where, 'nl')
		assert.equal(nl.title, 'Mappen')
		assert.equal(nl.at, 'top')
		assert.match(nl.text, /^Mis je een document\?/)
		assert.doesNotMatch(`${nl.title} ${nl.text}`, formal)
		assert.equal(nl.widget.widgetKey, 'nlLinkList')
		assert.equal(nl.widget.props.display, 'side')
		const links = nl.widget.props.links
		// client-documents-overview REQ-CDO-001: 'Alles' opens the documents page,
		// each folder its own Documenten page (a /mijn route no contribution
		// offers falls back to Mijn zaken).
		assert.deepEqual(links.map((link) => link.href), ['/documenten', '/documenten/contracten', '/documenten/facturen', '/documenten/strippenkaarten', '/documenten/sla', '/documenten/privacy', '/documenten/rapportages'])
		assert.deepEqual(links.filter((link) => link.current === true).map((link) => link.href), [route])
		assert.deepEqual(links.map((link) => link.labels.en), ['All', 'Contracts', 'Invoices', 'Strip cards', 'SLA', 'Privacy', 'Reports'])
		const [en] = asideNotesFor(notes, where, 'en')
		assert.equal(en.title, 'Folders')
		assert.match(en.text, /^Missing a document\?/)
	}
	assert.deepEqual(asideNotesFor(notes, { app: 'pipelinq', blocks: [{ type: 'collection', collection: 'salesInvoices' }] }, 'nl'), [])
})

// Board conduction/PtHome: the greeting carries "Vraag een app aan" as the
// main action and "Nieuw ticket" beside it, each with its English label.
// Nieuw ticket opens the site's own new-ticket page (board PtTicketNew).
test('mijn-conduction places the board PtHome buttons beside the greeting', async () => {
	const { greetingActionsFor } = await import('../src/site/components/mijn/greeting.js')
	const actions = read('lib/Settings/sites/mijn-conduction.json').portal.greetingActions
	assert.deepEqual(
		greetingActionsFor(actions, 'nl').map((action) => [action.label, action.route]),
		[
			['Vraag een app aan', '/aanvragen'],
			['Nieuw ticket', '/tickets/nieuw'],
		],
	)
	assert.deepEqual(
		greetingActionsFor(actions, 'en').map((action) => action.label),
		['Ask for an app', 'New ticket'],
	)
})

// Board conduction/PtSignIn stands at the portal's root: signed out, `/` is the
// split sign-in page, signed in the overview (site-navigation, "A portal may
// start in its own area").
test('mijn-conduction starts in its own area', async () => {
	const { startRedirect } = await import('../src/site/lib/accountArea.js')
	const portal = read('lib/Settings/sites/mijn-conduction.json').portal
	assert.equal(portal.startsInOwnArea, true)
	assert.equal(portal.authentication.signInPage.layout, 'split')
	assert.equal(startRedirect({ startsInOwnArea: true }, '/'), '/mijn')
	assert.equal(startRedirect({ startsInOwnArea: true }, '/aanvragen'), '')
	assert.equal(startRedirect({ startsInOwnArea: 'yes' }, '/'), '')
	assert.equal(startRedirect(null, '/'), '')
})

// Ruben, 20 Dec 2026: the bare address of a portal without a public start
// stays `/`, signed out (the sign-in) and signed in (the overview); only a
// move out of the own area, or an address that names a route, writes one.
test('a portal without a public start keeps its bare address for the own area', async () => {
	const { keepsStartAddress } = await import('../src/site/lib/accountArea.js')
	assert.equal(keepsStartAddress({ closed: true }, { bareAddress: true, route: '/mijn' }), true)
	assert.equal(keepsStartAddress({ closed: true }, { bareAddress: true, route: '/mijn/tickets' }), true)
	assert.equal(keepsStartAddress({ startsInOwnArea: true }, { bareAddress: true, route: '/mijn' }), true)
	assert.equal(keepsStartAddress({ closed: true }, { bareAddress: false, route: '/mijn' }), false)
	assert.equal(keepsStartAddress({ closed: true }, { bareAddress: true, route: '/toegankelijkheid' }), false)
	assert.equal(keepsStartAddress({}, { bareAddress: true, route: '/mijn' }), false)
	assert.equal(keepsStartAddress(null, { bareAddress: true, route: '/mijn' }), false)
	const app = readFileSync(new URL('../src/site/App.vue', import.meta.url), 'utf8')
	const start = app.indexOf('replaceRoute(route) {')
	const replace = app.slice(start, app.indexOf('replaceState', start))
	assert.match(replace, /keepsStartAddress\(/, 'replaceRoute asks keepsStartAddress before it writes the address')
})

// A closed portal (closed-portal) has no public start: `/` opens the sign-in, and
// both client portals are closed.
test('a closed portal starts in its own area, and both client portals are closed', async () => {
	const { startRedirect } = await import('../src/site/lib/accountArea.js')
	assert.equal(startRedirect({ closed: true }, '/'), '/mijn')
	assert.equal(startRedirect({ closed: true }, '/team'), '')
	assert.equal(startRedirect({ closed: 1 }, '/'), '')
	for (const site of ['mijn-conduction', 'mijn-commonground']) {
		assert.equal(read(`lib/Settings/sites/${site}.json`).portal.closed, true, `${site} is not closed`)
	}
})

// Board commonground/PtFooter fills the footer's call to action (yellow, a
// navy label, 700, 44px high); the designed footer reads that from the set's
// tokens and, unset, keeps the outline in the footer's text colour.
test('the designed footer button reads its fill from tokens, and mijn-commonground fills it', () => {
	const css = readFileSync(new URL('../css/site-theme.css', import.meta.url), 'utf8')
	for (const name of ['background', 'border-color', 'border-width', 'color', 'font-size', 'padding-inline', 'hover-background', 'hover-color']) {
		assert.match(css, new RegExp(`var\\(\\s*--nldesign-website-footer-cta-${name},`), `the footer button does not read --nldesign-website-footer-cta-${name}`)
	}
	assert.match(css, /--nldesign-website-footer-cta-background, transparent\)/)
	const tokens = read('lib/Settings/sites/mijn-commonground.json').portal.tokens
	assert.equal(tokens['--nldesign-website-footer-cta-background'], '#f6ad00')
	assert.equal(tokens['--nldesign-website-footer-cta-color'], '#143462')
	assert.equal(tokens['--nldesign-website-footer-cta-font-weight'], '700')
	assert.equal(tokens['--nldesign-website-footer-cta-min-height'], '44px')
	// The column titles stand 52px under the footer's top (a 4px seam, then 48px), as on the board.
	assert.equal(tokens['--nldesign-website-footer-padding-block-start'], '48px')
})
