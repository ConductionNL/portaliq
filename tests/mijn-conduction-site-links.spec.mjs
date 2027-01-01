// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Every in-site link on Mijn Conduction opens the page it names. A route under
// /mijn that no contribution offers falls back to the default section, which
// on this portal is Mijn zaken ("Nog geen zaken."): measured on cloud, the
// Documenten folder Facturen opened ?route=/mijn/cases. So the folders link to
// the site's own Documenten pages, and every other in-site link names a page
// of the site, a section of the shell or a page the resident menu names.
//
// @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { ACCOUNT_ROUTE, NAV_KEYS } from '../src/shared/portalNav.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = JSON.parse(
	readFileSync(
		join(ROOT, 'lib', 'Settings', 'sites', 'mijn-conduction.json'),
		'utf8',
	),
)

// Mijn zaken, as src/site/lib/myCasesAddress.js names it (that module reads
// the page's runtime config, so a node test does not import it).
const MY_CASES_ROUTE = `${ACCOUNT_ROUTE}/cases`

const pageRoutes = new Set(site.pages.map((page) => page.route))
const sections = new Set(
	Object.keys(NAV_KEYS).map((key) => `${ACCOUNT_ROUTE}/${key}`),
)
const menuPages = new Set(
	site.portal.residentMenu.groups
		.flatMap((group) => group.items)
		// A renamed entry ({item, name, names}) places its item as a plain name does.
		.map((item) => (typeof item?.item === 'string' ? item.item : item))
		.filter((item) => typeof item === 'string' && item.includes(':'))
		.map((item) => `${ACCOUNT_ROUTE}/${item.replace(':', '/')}`),
)

/**
 * Every in-site address in a value: `href`, `link` and `route` strings that
 * start with a slash, with the object they sit in.
 *
 * @param {unknown} value A part of the site file.
 * @param {Array<{address: string, at: object}>} found The addresses so far.
 * @return {Array<{address: string, at: object}>} The addresses.
 */
function addresses(value, found = []) {
	if (Array.isArray(value)) {
		value.forEach((item) => addresses(item, found))
	} else if (value && typeof value === 'object') {
		for (const [key, item] of Object.entries(value)) {
			if (
				['href', 'link', 'route'].includes(key)
				&& typeof item === 'string'
				&& item.startsWith('/')
			) {
				found.push({ address: item.split(/[?#]/)[0], at: value })
			} else {
				addresses(item, found)
			}
		}
	}
	return found
}

/**
 * The side link lists that are the Documenten folders.
 *
 * @return {Array<object>} The lists' props.
 */
function folderLists() {
	const lists = []
	const walk = (value) => {
		if (Array.isArray(value)) {
			value.forEach(walk)
		} else if (value && typeof value === 'object') {
			if (
				value.widgetKey === 'nlLinkList'
				&& value.props?.display === 'side'
				&& value.props.links?.some((link) => link.href === '/documenten')
			) {
				lists.push(value.props)
			}
			Object.values(value).forEach(walk)
		}
	}
	walk(site)
	return lists
}

test('no link on Mijn Conduction opens Mijn zaken', () => {
	const cases = addresses(site).filter(({ address }) => address === MY_CASES_ROUTE)
	assert.deepEqual(cases, [])
})

test('every in-site link opens a page the portal renders as intended', () => {
	const stray = addresses(site)
		.map(({ address }) => address)
		.filter((address) => {
			if (pageRoutes.has(address) || sections.has(address)) {
				return false
			}
			if (address === ACCOUNT_ROUTE) {
				return false
			}
			return !menuPages.has(address)
		})
	assert.deepEqual([...new Set(stray)], [])
})

test('every Documenten folder opens a Documenten page of the site', () => {
	const lists = folderLists()
	assert.ok(
		lists.length >= 4,
		'the folders stand on Documenten and beside the lists',
	)
	for (const list of lists) {
		const hrefs = list.links.map((link) => link.href)
		assert.deepEqual(hrefs, [
			'/documenten',
			'/documenten/contracten',
			'/documenten/facturen',
			'/documenten/strippenkaarten',
			'/documenten/sla',
			'/documenten/privacy',
			'/documenten/rapportages',
		])
		for (const href of hrefs) {
			assert.ok(pageRoutes.has(href), `${href} is a page of the site`)
		}
		assert.equal(
			list.links.filter((link) => link.current === true).length,
			1,
			'one folder is marked as the one on screen',
		)
	}
})

test('each folder page lists exactly its own folder, in Dutch and English', () => {
	// The contracts folder also lists the quotes waiting for a signature: a
	// signed quote is the contract (contract-flow, 23 Dec 2026). Beside them
	// stand filinq's papers to sign (client-support-contract REQ-CSP-006).
	for (const [route, collections] of [
		[
			'/documenten/contracten',
			[
				'pipelinq:myQuotes,filinq:signerSigningRequests',
				'pipelinq:clientContracts',
			],
		],
		['/documenten/facturen', ['shillinq:salesInvoices']],
	]) {
		const pages = site.pages.filter((page) => page.route === route)
		assert.deepEqual(pages.map((page) => page.locale).sort(), ['en', 'nl'])
		for (const page of pages) {
			const lists = page.body.widgets.filter(
				(widget) => widget.widgetKey === 'nlOwnRecordList',
			)
			assert.deepEqual(
				lists.map((list) =>
					list.props.sources
						.map((source) => `${source.app}:${source.collection}`)
						.join(','),
				),
				collections,
			)
			const folders = page.body.widgets.find(
				(widget) => widget.widgetKey === 'nlLinkList',
			)
			if (route === '/documenten/facturen') {
				// Board conduction/PtInvoices draws no folder rail.
				assert.equal(folders, undefined)
				continue
			}
			assert.equal(
				folders.props.links.find((link) => link.current === true).href,
				route,
			)
		}
	}
})

test('the strip cards folder shows the strip cards of shillinq, in Dutch and English', () => {
	const pages = site.pages.filter(
		(page) => page.route === '/documenten/strippenkaarten',
	)
	assert.deepEqual(pages.map((page) => page.locale).sort(), ['en', 'nl'])
	for (const page of pages) {
		const cards = page.body.widgets.filter(
			(widget) => widget.widgetKey === 'nlOwnPrepaidHours',
		)
		assert.equal(cards.length, 1)
		assert.equal(cards[0].props.app, 'shillinq')
		assert.equal(cards[0].props.collection, 'myStripCards')
		const folders = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlLinkList',
		)
		assert.equal(
			folders.props.links.find((link) => link.current === true).href,
			'/documenten/strippenkaarten',
		)
	}
})

test('the account page (PtAccount) exists in Dutch and English and links to Team', () => {
	for (const locale of ['nl', 'en']) {
		const page = site.pages.find(
			(candidate) =>
				candidate.route === '/account' && candidate.locale === locale,
		)
		assert.ok(page, `no /account page in ${locale}`)
		const keys = page.body.widgets.map((widget) => widget.widgetKey)
		assert.ok(keys.includes('nlOwnAccount'), `${locale}: no own account card`)
		assert.ok(
			keys.includes('nlOwnNotices'),
			`${locale}: no notification preferences`,
		)
		const rail = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlLinkList',
		)
		const hrefs = rail.props.links.map((link) => link.href)
		// Board PtAccount links to Team from the menu's footer, under the organisation's name.
		assert.ok(
			[...hrefs, rail.props.footer?.link?.href].includes('/team'),
			`${locale}: the side menu does not link to Team`,
		)
		for (const href of hrefs.filter((href) => href.startsWith('#'))) {
			assert.ok(
				page.body.widgets.some((widget) => `#${widget.id}` === href),
				`${locale}: ${href} jumps to no widget on the page`,
			)
		}
	}
})

test('the strip card on the overview links to all bookings, as board conduction/PtHome draws it', () => {
	const card = site.portal.overview.find(
		(block) => block.widget?.props?.collection === 'myStripCards',
	)
	assert.deepEqual(card.widget.props.link, {
		label: 'Bekijk alle boekingen',
		labels: { en: 'See all bookings' },
		href: '/documenten/strippenkaarten',
	})
	const routes = site.pages.map((page) => page.route)
	assert.ok(routes.includes(card.widget.props.link.href))
})
