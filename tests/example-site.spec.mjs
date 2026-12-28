#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// example-site.spec.mjs: every shipped example site (lib/Settings/sites/*.json)
// held against what it is imported into and rendered by:
//
//   - the `portal`, `menu`, `page` and `newsItem` schemas of the register this
//     app ships. OpenRegister does not keep a key a schema does not declare,
//     and says nothing, so an unknown key here is content that never arrives;
//   - the widgets the public site renders and the props each one takes;
//   - the pages its own links point at.
//
// The install proves the same on a live instance (ExampleSiteInstaller reads
// back what it wrote). This check is the half that runs without one.
//
// Usage:
//   node --test tests/example-site.spec.mjs
//
// @spec openspec/specs/example-site/spec.md

import assert from 'node:assert/strict'
import { existsSync, readdirSync, readFileSync } from 'node:fs'
import { test } from 'node:test'

const root = new URL('../', import.meta.url)
const read = (path) => readFileSync(new URL(path, root), 'utf8')

/**
 * Whether a dotted version is at least the floor, compared part by part.
 *
 * @param {string} version The version found, e.g. `0.85.0`.
 * @param {string} floor   The lowest version that carries what a test reads.
 * @return {boolean} True when `version` is the floor or later.
 */
function atLeast(version, floor) {
	const have = String(version).split('.').map(Number)
	const need = floor.split('.').map(Number)
	for (let i = 0; i < need.length; i++) {
		if ((have[i] ?? 0) !== need[i]) {
			return (have[i] ?? 0) > need[i]
		}
	}
	return true
}

const register = JSON.parse(read('lib/Settings/portaliq_register.json'))
const schemas = register.components.schemas
const siteFiles = readdirSync(new URL('lib/Settings/sites/', root)).filter((f) =>
	f.endsWith('.json'),
)
/**
 * The declaration as installed on an instance that has every app a page or link
 * asks for: `requiresApp` is the catalogue's own key and never reaches the store.
 *
 * @param {*} value The declared value.
 * @return {*} The value without `requiresApp`.
 */
function withApps(value) {
	if (Array.isArray(value)) {
		return value.map(withApps)
	}
	if (value && typeof value === 'object') {
		return Object.fromEntries(
			Object.entries(value)
				.filter(([key]) => key !== 'requiresApp')
				.map(([key, item]) => [key, withApps(item)]),
		)
	}
	return value
}
/**
 * The portal as ExampleSitePortalBinding installs it: `bindsDefaultOrganisation`,
 * `logoAsset` and `logoInverseAsset` are install directives, never stored; the logo becomes the
 * image's address under the app's `img/` when the portal names no logo.
 *
 * @param {object} site The declaration.
 * @return {object} The declaration with its portal bound.
 */
function bound(site) {
	if (!site.portal || typeof site.portal !== 'object') {
		return site
	}
	const { bindsDefaultOrganisation, logoAsset, logoInverseAsset, ...portal } =
		site.portal
	if (
		typeof logoAsset === 'string'
		&& logoAsset.trim() !== ''
		&& !String(portal.logo || '').trim()
	) {
		portal.logo = `/apps/portaliq/img/${logoAsset.trim()}`
	}
	// The light logo for the dark footer band, the same way (mijn-kvk-footer).
	if (
		typeof logoInverseAsset === 'string'
		&& logoInverseAsset.trim() !== ''
		&& !String(portal.logoInverse || '').trim()
	) {
		portal.logoInverse = `/apps/portaliq/img/${logoInverseAsset.trim()}`
	}
	return { ...site, portal }
}
const sites = siteFiles.map((file) => ({
	file,
	site: bound(withApps(JSON.parse(read(`lib/Settings/sites/${file}`)))),
}))

/**
 * Hold a value against a schema node and collect what does not fit.
 *
 * Strict where OpenRegister is silent: a key the schema does not declare is
 * an error, unless the node says `additionalProperties: true`.
 *
 * @param {*} value The declared value.
 * @param {object} schema The schema node.
 * @param {string} path Where we are, for the message.
 * @param {string[]} problems Collected problems.
 */
function hold(value, schema, path, problems) {
	if (!schema || typeof schema !== 'object') {
		return
	}
	const type = schema.type
	if (type === 'object') {
		if (value === null || typeof value !== 'object' || Array.isArray(value)) {
			problems.push(`${path}: expected an object`)
			return
		}
		for (const key of schema.required || []) {
			if (!(key in value)) {
				problems.push(`${path}.${key}: required and missing`)
			}
		}
		if (!schema.properties) {
			return
		}
		for (const [key, child] of Object.entries(value)) {
			if (key in schema.properties) {
				hold(child, schema.properties[key], `${path}.${key}`, problems)
			} else if (schema.additionalProperties !== true) {
				problems.push(`${path}.${key}: the schema does not declare this key`)
			}
		}
		return
	}
	if (type === 'array') {
		if (!Array.isArray(value)) {
			problems.push(`${path}: expected a list`)
			return
		}
		value.forEach((item, index) =>
			hold(item, schema.items, `${path}[${index}]`, problems),
		)
		return
	}
	const fits = {
		string: typeof value === 'string',
		integer: Number.isInteger(value),
		number: typeof value === 'number',
		boolean: typeof value === 'boolean',
	}
	if (type in fits && !fits[type]) {
		problems.push(`${path}: expected ${type}, got ${JSON.stringify(value)}`)
		return
	}
	if (schema.enum && !schema.enum.includes(value)) {
		problems.push(
			`${path}: ${JSON.stringify(value)} is not one of ${schema.enum}`,
		)
	}
	if (
		schema.maxLength
		&& typeof value === 'string'
		&& value.length > schema.maxLength
	) {
		problems.push(`${path}: longer than ${schema.maxLength}`)
	}
	if (schema.format === 'date-time' && Number.isNaN(Date.parse(value))) {
		problems.push(`${path}: not a date and time`)
	}
}

/**
 * The prop names a Vue component declares, read from its source.
 *
 * @param {string} path The component, from the repository root.
 * @return {string[]} The prop names.
 */
function propsOfVue(path) {
	const source = read(path)
	const start = source.indexOf('\tprops: {')
	assert.ok(start > 0, `${path} declares props`)
	const end = source.indexOf('\n\t},', start)
	return [...source.slice(start, end).matchAll(/^\t\t([A-Za-z]+): [{[A-Z]/gm)].map(
		(match) => match[1],
	)
}

// The widgets the public site renders: the blocks WidgetGrid names itself and
// the NL Design System widgets, each with the props it takes.
const widgetGrid = read('src/site/components/WidgetGrid.vue')
const publicMap = widgetGrid.slice(
	widgetGrid.indexOf('const PUBLIC_WIDGETS = {'),
	widgetGrid.indexOf('\n}\n', widgetGrid.indexOf('const PUBLIC_WIDGETS = {')),
)
const blockComponents = {
	hero: 'src/site/components/HeroBlock.vue',
	federatedSearch: 'src/site/components/FederatedSearchBlock.vue',
	publicationDetail: 'src/site/components/PublicationDetailBlock.vue',
	contactForm: 'src/site/components/ContactForm.vue',
	publicRecords: 'src/site/components/PublicRecordsBlock.vue',
	form: 'src/site/components/FormBlock.vue',
	intakeForm: 'src/site/components/IntakeFormBlock.vue',
	sharedBlock: 'src/site/components/SharedBlock.vue',
}
const widgetProps = {}
// The widgets that need a signed-in visitor (`scope: signedIn`, the own-area
// widgets such as nlOwnTeam). WidgetGrid renders them like the public ones;
// a site may place them only when its portal signs visitors in.
const signedInWidgetProps = {}
for (const [key, path] of Object.entries(blockComponents)) {
	assert.match(
		publicMap,
		new RegExp(`\\n\\t${key}: `),
		`${key} is a public widget`,
	)
	widgetProps[key] = propsOfVue(path)
}
// A declared form block names its form by key; the installer writes the
// installed form's id as `formId` (site-organisation-registration-form).
widgetProps.form.push('formKey')
// A declared shared block placement names its block by title; the installer
// writes the installed block's id as `block` (site-matches-the-zuiddrecht-boards 16).
widgetProps.sharedBlock.push('blockKey')
// The blocks the shared library's public registry brings, which WidgetGrid
// spreads into its own map.
const libraryIndex = read(
	'node_modules/@conduction/nextcloud-vue/src/public/index.js',
)
const libraryBlocks = {
	glossary:
		'node_modules/@conduction/nextcloud-vue/src/public/components/CnSiteGlossary.vue',
}
assert.match(publicMap, /\.\.\.siteBlockRegistry/, 'the library blocks are public')
for (const [key, path] of Object.entries(libraryBlocks)) {
	assert.match(
		libraryIndex,
		new RegExp(`\\n\\t${key}: `),
		`${key} is a library block`,
	)
	widgetProps[key] = propsOfVue(path)
}
assert.match(
	publicMap,
	/\.\.\.nldsWidgets/,
	'the NL Design System widgets are public',
)
for (const dir of readdirSync(new URL('src/site/widgets/', root))) {
	if (existsSync(new URL(`src/site/widgets/${dir}/meta.js`, root))) {
		const { metaOf } = await import(
			new URL(`src/site/widgets/${dir}/meta.js`, root)
		)
		if (metaOf.scope === 'public') {
			widgetProps[metaOf.key] = metaOf.fields.map((field) => field.name)
		} else if (metaOf.scope === 'signedIn') {
			signedInWidgetProps[metaOf.key] = metaOf.fields.map(
				(field) => field.name,
			)
		}
	}
}
const { default: taskIcons } = await import(
	new URL('src/site/widgets/nlQuickTasks/icons.js', root)
)

/** The anchors a widget carries, for a fragment link on its page to jump to. */
const WIDGET_ANCHORS = { nlOwnTeam: 'nl-own-team-invite' }

/**
 * Every address a declaration links to, with where it stands.
 *
 * @param {object} site The declaration.
 * @return {Array<{href: string, where: string}>} The links.
 */
function linksOf(site) {
	return [
		...menuLinksOf(site),
		...footerLinksOf(site.portal.footer || {}),
		...headerLinksOf(site.portal),
		...residentMenuLinksOf(site.portal),
		...inboxEmptyLinksOf(site.portal),
		...site.pages.flatMap((page) =>
			(page.body.widgets || []).flatMap((widget) =>
				widgetLinksOf(page, widget).map((link) => ({ ...link, page })),
			),
		),
	]
}

/**
 * The buttons of the empty inbox (inbox-empty-state), each an in-site route.
 *
 * @param {object} portal The portal block.
 * @return {Array<{href: string, where: string}>} The links.
 */
function inboxEmptyLinksOf(portal) {
	return (portal?.inboxSplit?.empty?.actions || []).map((action) => ({
		href: action.route,
		where: `empty inbox button "${action.label}"`,
	}))
}

/**
 * The links in the declaration's menus, one level of children deep.
 *
 * @param {object} site The declaration.
 * @return {Array<{href: string, where: string}>} The links.
 */
function menuLinksOf(site) {
	const links = []
	for (const menu of site.menus) {
		for (const item of menu.items || []) {
			links.push({
				href: item.link,
				where: `menu "${menu.title}" item "${item.name}"`,
			})
			for (const child of item.items || []) {
				links.push({
					href: child.link,
					where: `menu "${menu.title}" item "${child.name}"`,
				})
			}
		}
	}
	return links
}

/**
 * The links in the portal footer.
 *
 * @param {object} footer The portal's footer declaration.
 * @return {Array<{href: string, where: string}>} The links.
 */
function footerLinksOf(footer) {
	const links = []
	if (footer.cta) {
		links.push({ href: footer.cta.href, where: 'footer button' })
	}
	for (const line of footer.contact?.lines || []) {
		if (line.href) {
			links.push({ href: line.href, where: `footer contact "${line.text}"` })
		}
	}
	for (const key of ['socials', 'legalLinks', 'badges']) {
		for (const entry of footer[key] || []) {
			links.push({ href: entry.href, where: `footer ${key} "${entry.label}"` })
		}
	}
	return links
}

/**
 * The link of the header search, when the portal has one.
 *
 * @param {object} portal The portal declaration.
 * @return {Array<{href: string, where: string}>} The links.
 */
function headerLinksOf(portal) {
	// The account menu's own entries (headerTools.menuItems), such as Team
	// (board conduction/PtChrome).
	const menuItems = (portal.headerTools?.menuItems || [])
		.filter((item) => item && typeof item.route === 'string')
		.map((item) => ({
			href: item.route,
			where: `account menu item "${item.route}"`,
		}))
	// The account menu's first entry, when the portal names its route
	// (headerTools.accountEntryRoute, board conduction/PtChrome: Account).
	if (typeof portal.headerTools?.accountEntryRoute === 'string') {
		menuItems.push({
			href: portal.headerTools.accountEntryRoute,
			where: 'account menu entry',
		})
	}
	if (!portal.headerSearch) {
		return menuItems
	}
	return [
		...menuItems,
		{
			href: portal.headerSearch.route || '/zoeken',
			where: 'header search',
		},
	]
}

/**
 * The in-site links of the resident menu's link items (`{name, link}`).
 *
 * @param {object} portal The portal.
 * @return {Array<{href: string, where: string}>} The links.
 */
function residentMenuLinksOf(portal) {
	return (portal.residentMenu?.groups || []).flatMap((group) =>
		(group.items || [])
			.filter(
				(item) =>
					item
					&& typeof item === 'object'
					&& typeof item.link === 'string',
			)
			.map((item) => ({
				href: item.link,
				where: `resident menu "${group.title}" item "${item.name}"`,
			})),
	)
}

/**
 * The links one page widget declares in its props.
 *
 * @param {object} page The page holding the widget.
 * @param {object} widget The widget.
 * @return {Array<{href: string, where: string}>} The links.
 */
function widgetLinksOf(page, widget) {
	const props = widget.props || {}
	const where = `page ${page.route} widget ${widget.id}`
	const links = []
	for (const key of [
		'href',
		'moreHref',
		'articleRoute',
		'signInHref',
		'linkHref',
	]) {
		if (props[key]) {
			links.push({ href: props[key], where: `${where} ${key}` })
		}
	}
	for (const key of ['items', 'links', 'actions', 'buttons', 'popularLinks']) {
		links.push(
			...entryLinksOf(
				props[key],
				(entry) => `${where} ${key} "${entry.label}"`,
			),
		)
	}
	// The link columns' links (site-matches-the-zuiddrecht-boards).
	for (const column of Array.isArray(props.columns) ? props.columns : []) {
		links.push(
			...entryLinksOf(
				column?.links,
				(entry) => `${where} column "${column.title}" "${entry.label}"`,
			),
		)
	}
	// A link list drawn as an index keeps its links in groups (board
	// frankendesk/PtCatalogue).
	for (const group of Array.isArray(props.groups) ? props.groups : []) {
		links.push(
			...entryLinksOf(
				group?.links,
				(entry) => `${where} group "${group.heading}" "${entry.label}"`,
			),
		)
	}
	return links
}

/**
 * The entries of a list that carry an href, as links.
 *
 * @param {*} list A list of entries, or anything else (read as empty).
 * @param {Function} whereOf Describes where an entry stands.
 * @return {Array<{href: string, where: string}>} The links.
 */
function entryLinksOf(list, whereOf) {
	return (Array.isArray(list) ? list : [])
		.filter((entry) => entry && entry.href)
		.map((entry) => ({ href: entry.href, where: whereOf(entry) }))
}

/**
 * Every string in a value, with its path.
 *
 * @param {*} value The value.
 * @param {string} path The path so far.
 * @return {Array<{text: string, path: string}>} The strings.
 */
function stringsOf(value, path = '') {
	if (typeof value === 'string') {
		return [{ text: value, path }]
	}
	if (value && typeof value === 'object') {
		return Object.entries(value).flatMap(([key, child]) =>
			stringsOf(child, `${path}.${key}`),
		)
	}
	return []
}

test('a site ships, and each file names itself', () => {
	assert.ok(sites.length > 0, 'at least one example site ships')
	for (const { file, site } of sites) {
		assert.equal(`${site.id}.json`, file, `${file} carries its own id`)
		assert.match(site.id, /^[a-z0-9][a-z0-9-]{0,39}$/)
		assert.ok(site.name && site.description, `${file} says what it is`)
	}
})

test('the Zuiddrecht site holds what the design shows', () => {
	const site = sites.find((entry) => entry.site.id === 'zuiddrecht').site
	assert.equal(site.portal.theme, 'zuiddrecht')
	assert.equal(site.portal.accountLabel, 'Mijn Zuiddrecht')
	assert.equal(site.portal.headerSearch.placeholder, 'Zoeken')
	// The main menu of the Kop board, in its order.
	const main = site.menus.find((menu) => menu.position === 0)
	assert.deepEqual(
		main.items.map((item) => item.name),
		[
			'Home',
			'Wonen en leven',
			'Afval',
			'Parkeren',
			'Ondernemen',
			'Woo-publicaties',
			'Bestuur en organisatie',
		],
	)
	// The footer of the Voet board: the two link columns and the bottom line.
	assert.deepEqual(
		site.menus.filter((menu) => menu.position === 1).map((menu) => menu.title),
		['Snel naar', 'Over deze website'],
	)
	assert.match(
		site.portal.footer.colophon,
		/^Gemeente Zuiddrecht is een voorbeeldgemeente\./,
	)
	// The home page of the Home board: the nine tasks under "Direct regelen".
	const home = site.pages.find((page) => page.route === '/')
	const tasks = home.body.widgets.find(
		(widget) => widget.widgetKey === 'nlQuickTasks',
	)
	assert.equal(tasks.props.heading, 'Direct regelen')
	assert.equal(tasks.props.items.length, 9)
	assert.equal(
		home.body.widgets.find((widget) => widget.widgetKey === 'hero').props.title,
		'Wat wilt u regelen?',
	)
	// Counts the installer's own test and the documentation name.
	assert.equal(site.menus.length, 3)
	assert.equal(site.pages.length, 58)
	assert.equal(site.news.length, 4)
})

/**
 * The news as the catalogue hands it out: ExampleSiteRelativeDates turns an
 * exact `{{date:N}}` or `{{datetime:N HH:MM}}` into a date N days from today,
 * so the schema sees a real date, never the placeholder.
 *
 * @param {*} value A news item or one of its values.
 * @return {*} The value with every exact placeholder resolved.
 */
function resolveRelativeDates(value) {
	if (Array.isArray(value)) {
		return value.map(resolveRelativeDates)
	}
	if (value && typeof value === 'object') {
		return Object.fromEntries(
			Object.entries(value).map(([key, item]) => [
				key,
				resolveRelativeDates(item),
			]),
		)
	}
	const match =
		typeof value === 'string'
		&& /^\{\{(date|datetime):([+-]?\d{1,4})(?: ([01]\d|2[0-3]):([0-5]\d))?\}\}$/.exec(
			value,
		)
	if (!match || (match[1] === 'datetime' && match[3] === undefined)) {
		return value
	}
	const day = new Date()
	day.setUTCHours(0, 0, 0, 0)
	day.setUTCDate(day.getUTCDate() + Number(match[2]))
	if (match[1] === 'date') {
		return day.toISOString().slice(0, 10)
	}
	day.setUTCHours(Number(match[3]), Number(match[4]))
	return day.toISOString()
}

test('the news placeholders resolve to dates relative to today', () => {
	assert.match(resolveRelativeDates('{{date:-3}}'), /^\d{4}-\d{2}-\d{2}$/)
	assert.ok(
		!Number.isNaN(Date.parse(resolveRelativeDates('{{datetime:-21 09:00}}'))),
	)
	assert.equal(resolveRelativeDates('Sinds {{date:-3}}'), 'Sinds {{date:-3}}')
	assert.equal(resolveRelativeDates('{{datetime:-3}}'), '{{datetime:-3}}')
})

for (const { file, site } of sites) {
	test(`${file}: every object fits the schema it is imported into`, () => {
		const problems = []
		hold(site.portal, schemas.portal, 'portal', problems)
		site.menus.forEach((menu, index) =>
			hold(
				{ ...menu, portal: site.portal.slug },
				schemas.menu,
				`menus[${index}]`,
				problems,
			),
		)
		site.pages.forEach((page) =>
			hold(
				{ ...page, portal: site.portal.slug },
				schemas.page,
				`page ${page.route}`,
				problems,
			),
		)
		site.news.forEach((item) =>
			hold(
				{ ...resolveRelativeDates(item), portal: site.portal.slug },
				schemas.newsItem,
				`news "${item.title}"`,
				problems,
			),
		)
		for (const form of site.forms || []) {
			hold(
				{ ...form, portal: site.portal.slug },
				schemas.form,
				`form ${form.externalReference}`,
				problems,
			)
		}
		for (const term of site.glossary || []) {
			hold(
				{ ...term, portal: site.portal.slug },
				schemas.glossaryTerm,
				`glossary "${term.term}"`,
				problems,
			)
		}
		assert.deepEqual(problems, [])
	})

	test(`${file}: the portal is one a visitor can open`, () => {
		assert.equal(site.portal.status, 'published')
		assert.ok(
			site.portal.authentication.modes.includes('public'),
			'without `public` the content API serves a visitor nothing',
		)
		// An install hook has no business claiming a hostname.
		assert.deepEqual(site.portal.domains, [])
		assert.ok(
			site.news.every(
				(item) => item.public === true && item.status === 'published',
			),
			'a news item that is not public and published never shows on the site',
		)
	})

	test(`${file}: what tells objects apart is unique`, () => {
		// A route may come back once per locale: the installer tells a page in
		// another language than the portal's first apart by its locale.
		const first = (site.portal.locales || [])[0] || ''
		const routes = site.pages.map((page) =>
			first && page.locale && page.locale !== first
				? `${page.route} ${page.locale}`
				: page.route,
		)
		assert.equal(new Set(routes).size, routes.length, 'two pages share a route')
		const menus = site.menus.map((menu) => `${menu.position} ${menu.title}`)
		assert.equal(
			new Set(menus).size,
			menus.length,
			'two menus share position and title',
		)
		const titles = site.news.map((item) => item.title)
		assert.equal(
			new Set(titles).size,
			titles.length,
			'two news items share a title',
		)
		for (const page of site.pages) {
			assert.match(
				page.route,
				/^\/(?!\/)[a-z0-9/-]*$/,
				`${page.route} is a plain path`,
			)
			const ids = page.body.widgets.map((widget) => widget.id)
			assert.equal(
				new Set(ids).size,
				ids.length,
				`${page.route}: two widgets share an id`,
			)
		}
	})

	test(`${file}: every widget is one the site renders, with props it takes`, () => {
		const problems = []
		for (const page of site.pages) {
			assert.equal(page.body.type, 'grid')
			const cells = new Set()
			for (const widget of page.body.widgets) {
				const where = `page ${page.route} widget ${widget.id}`
				const known =
					widgetProps[widget.widgetKey]
					|| (site.portal?.authentication
						? signedInWidgetProps[widget.widgetKey]
						: undefined)
				if (!known) {
					problems.push(
						`${where}: ${widget.widgetKey} is not a public widget`,
					)
					continue
				}
				// The schema refuses an empty props object and a null one.
				if (!widget.props || Object.keys(widget.props).length === 0) {
					problems.push(`${where}: props must hold at least one key`)
				}
				for (const prop of Object.keys(widget.props || {})) {
					if (!known.includes(prop)) {
						problems.push(
							`${where}: ${widget.widgetKey} takes no prop "${prop}"`,
						)
					}
				}
				if (widget.gridX + widget.gridWidth > 12) {
					problems.push(`${where}: runs past the twelfth column`)
				}
				for (
					let x = widget.gridX;
					x < widget.gridX + widget.gridWidth;
					x++
				) {
					for (
						let y = widget.gridY;
						y < widget.gridY + widget.gridHeight;
						y++
					) {
						if (cells.has(`${x},${y}`)) {
							problems.push(
								`${where}: overlaps another widget at ${x},${y}`,
							)
						}
						cells.add(`${x},${y}`)
					}
				}
				if (widget.widgetKey === 'nlQuickTasks') {
					for (const item of widget.props.items) {
						if (item.icon && !Object.hasOwn(taskIcons, item.icon)) {
							problems.push(`${where}: no task icon "${item.icon}"`)
						}
					}
				}
			}
		}
		assert.deepEqual([...new Set(problems)], [])
	})

	test(`${file}: every link leads to a page of the site or the own area`, () => {
		const routes = new Set(site.pages.map((page) => page.route))
		const dead = linksOf(site)
			.filter(({ href }) => !/^(https?:\/\/|mailto:|tel:)/.test(href))
			// A language link (`?lang=en`) opens the same page in a language
			// the portal offers.
			.filter(
				({ href }) =>
					!(site.portal?.locales || []).some(
						(locale) => href === `?lang=${locale}`,
					),
			)
			.filter(
				({ href }) =>
					!routes.has(href)
					&& href !== '/mijn'
					&& !href.startsWith('/mijn/')
					// Every portal serves its accessibility statement there
					// (site-accessibility-statement REQ-SAS-002).
					&& href !== '/toegankelijkheid',
			)
			// A fragment jumps to a place on its own page: only to a placement
			// that page has (its cell carries the id) or an anchor one of its
			// widgets carries (board conduction/PtTeam).
			.filter(
				({ href, page }) =>
					!(
						href.startsWith('#')
						&& page
						&& page.body.widgets.some(
							(w) =>
								w.id === href.slice(1)
								|| WIDGET_ANCHORS[w.widgetKey] === href.slice(1),
						)
					),
			)
			.map(({ href, where }) => `${where} -> ${href}`)
		assert.deepEqual(dead, [])

		// A news list opens its items on a page that holds the article block.
		for (const page of site.pages) {
			for (const widget of page.body.widgets) {
				if (widget.widgetKey !== 'nlNewsList') {
					continue
				}
				const target = site.pages.find(
					(candidate) =>
						candidate.route === (widget.props.articleRoute || '/nieuws'),
				)
				assert.ok(
					target?.body.widgets.some(
						(w) => w.widgetKey === 'nlNewsArticle',
					),
					`page ${page.route}: the news list opens items on a page without the article block`,
				)
			}
		}
		// Every page can be reached: a page no link names is dead weight,
		// except the detail pages a search result opens by id (a publication, a subject).
		const linked = new Set(linksOf(site).map(({ href }) => href))
		const orphans = site.pages
			.map((page) => page.route)
			.filter(
				(route) =>
					route !== '/'
					&& route !== '/publicatie'
					&& route !== '/onderwerp'
					&& !linked.has(route),
			)
		assert.deepEqual(orphans, [])
	})

	test(`${file}: the text follows the house style`, () => {
		const all = stringsOf({
			portal: site.portal,
			menus: site.menus,
			pages: site.pages,
			news: site.news,
		})
		// Token values are CSS (`var(--…)`), not text a resident reads.
		const dashes = all.filter(
			({ path, text }) =>
				!path.startsWith('.portal.tokens.') && /[—–]|--/.test(text),
		)
		assert.deepEqual(
			dashes.map(({ path }) => path),
			[],
			'no em-dash, en-dash or double hyphen',
		)
		const lorem = all.filter(({ text }) =>
			/lorem ipsum|voorbeeld titel|todo/i.test(text),
		)
		assert.deepEqual(
			lorem.map(({ path }) => path),
			[],
		)
		// Sentence case: a heading or label has one capital to start with,
		// and after that only names carry one.
		const names =
			/Zuiddrecht|DigiD|eHerkenning|Woo|ID-kaart|Lindelaan|Havenpark|Nextcloud|TenderNed|WCAG|AA|A tot Z|Mijn|PDF|KVK|UBO|Berichtenbox|Voorbeeldzaken|Voorbeeldregelingen|Zuidwaard|ISDE|Basis|Zeker|Lindenmark|Lindenstad|Burgerplein|Burgerzaken|Binnenland|Europese|EU ID|Frankendesk|Nederlands|English|Français|Deutsch|Ministry of Civil Affairs|Interior|Republic|WCAG|Conduction|DAWO|Entra ID|Entra/g
		// German writes every noun with a capital, so its rows are left out.
		const sentenceCase = (row) => row.locale !== 'de'
		const titled = []
		for (const page of site.pages.filter(sentenceCase)) {
			titled.push(page.title)
			for (const widget of page.body.widgets) {
				titled.push(
					widget.props.heading,
					widget.props.title,
					widget.props.label,
				)
				if (widget.widgetKey === 'nlHeading') {
					titled.push(widget.props.text)
				}
			}
		}
		for (const menu of site.menus.filter(sentenceCase)) {
			titled.push(menu.title, ...menu.items.map((item) => item.name))
		}
		const titleCase = titled
			.filter(Boolean)
			.filter((text) => /\s[A-Z]/.test(text.replace(names, 'x')))
		assert.deepEqual(titleCase, [])
	})
}

test("a link in a link list or a button link is the site's own address", async () => {
	// The address a visitor has when the portal is served through Nextcloud.
	globalThis.window = {
		location: {
			href: 'http://localhost/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2F',
		},
	}
	const { authoredLink, staysInSite } = await import(
		new URL('src/site/components/mijn/links.js', root)
	)
	const link = authoredLink('/afval')
	const address = new URL(link.href)
	assert.equal(address.pathname, '/index.php/apps/portaliq/site')
	assert.equal(address.searchParams.get('portal'), 'zuiddrecht')
	assert.equal(address.searchParams.get('route'), '/afval')
	assert.equal(link.route, '/afval')
	assert.equal(staysInSite({ button: 0 }, link), true)
	assert.equal(staysInSite({ button: 0, ctrlKey: true }, link), false)
	assert.equal(authoredLink('https://www.tenderned.nl').route, '')
	assert.equal(authoredLink('javascript:alert(1)'), null)
	delete globalThis.window

	// Both widgets use it, emit the route, and the group of buttons passes it on.
	for (const path of [
		'src/site/widgets/nlLinkList/NlLinkList.vue',
		'src/site/widgets/nlButtonLink/NlButtonLink.vue',
	]) {
		const source = read(path)
		assert.match(
			source,
			/import \{ authoredLink, staysInSite \} from '\.\.\/\.\.\/components\/mijn\/links\.js'/,
		)
		assert.match(source, /emits: \['navigate'\]/)
		assert.match(source, /this\.\$emit\('navigate', (this\.)?link\.route\)/)
		assert.doesNotMatch(source, /:href="(safeHref|link\.href \|\| )/)
	}
	assert.match(
		read('src/site/widgets/nlActionGroup/NlActionGroup.vue'),
		/@navigate="\$emit\('navigate', \$event\)"/,
	)
	// A list may name one page twice: the row's place is its key, not its address.
	assert.match(
		read('src/site/widgets/nlLinkList/NlLinkList.vue'),
		/v-for="\(link, index\) in safeLinks"\s+:key="index"/,
	)
})

test('the current menu item may sit in the line under the menu', () => {
	const css = read('css/site-theme.css')
	const start = css.indexOf('THE CURRENT ITEM IN THE LINE')
	assert.ok(start > 0, 'the rule is documented where it stands')
	const rule = css.slice(start, css.indexOf('}', css.indexOf('{', start)) + 1)
	// After the bar it moves, so it wins at equal specificity.
	assert.ok(start > css.indexOf("[aria-current='page']::after {"))
	assert.match(rule, /\[aria-current='page'\]::after \{/)
	// Without the tokens: no shift, four pixels, the accent.
	assert.match(
		rule,
		/--pq-nav-current-in-line: var\(--nldesign-website-nav-current-in-line, 0\)/,
	)
	assert.match(
		rule,
		/inset-block-end: calc\(\s*var\(--pq-nav-current-in-line\) \* -1 \* var\(--cn-brand-stripe-height, 0px\)\s*\)/,
	)
	assert.match(
		rule,
		/block-size: calc\(\s*var\(--nldesign-website-nav-current-bar-size, 4px\) \+\s*var\(--pq-nav-current-in-line\) \*\s*\(var\(--cn-brand-stripe-height, 4px\) - 4px\)\s*\)/,
	)
	assert.match(
		rule,
		/background-color: var\(\s*--nldesign-website-nav-current-color,\s*var\(--thematiq-accent-color, var\(--nldesign-color-primary\)\)\s*\)/,
	)
	// Token references only: this sheet carries no colour of its own.
	assert.doesNotMatch(
		rule.replace(/\/\*[\s\S]*?\*\//g, ''),
		/#[0-9a-f]{3,8}\b|rgb\(/i,
	)
})

test('the Zuiddrecht site offers its three ways in as the Inloggen board shows', () => {
	const site = sites.find((entry) => entry.site.id === 'zuiddrecht').site
	const auth = site.portal.authentication
	// A card for every way in the portal names, and for no other.
	assert.deepEqual(
		Object.keys(auth.modeLabels).sort(),
		auth.modes.filter((mode) => mode !== 'public').sort(),
	)
	assert.deepEqual(auth.modeLabels.digid, {
		title: 'Als inwoner',
		text: 'Voor uw eigen zaken, berichten en dossiers.',
		button: 'Inloggen met DigiD',
	})
	assert.equal(auth.modeLabels.eherkenning.title, 'Namens een bedrijf')
	assert.equal(auth.modeLabels.eherkenning.button, 'Inloggen met eHerkenning')
	// The third card, "Met een account", carries "Wachtwoord vergeten"
	// (password-reset-from-the-sign-in-page, live check T04).
	assert.ok(auth.modes.includes('nextcloud'))
	assert.equal(auth.modeLabels.nextcloud.title, 'Met een account')
	assert.match(auth.signInPage.intro, /een account gebruiken\.$/)
	assert.equal(auth.signInPage.title, 'Inloggen op Mijn Zuiddrecht')
	assert.match(auth.signInPage.intro, /^Kies hoe u inlogt\./)
	assert.match(auth.signInPage.notice.text, /^Geen DigiD\?/)
	// The shell serves a card only with a text; each has its three.
	for (const card of Object.values(auth.modeLabels)) {
		assert.ok(card.title && card.text && card.button)
	}
})

test('the own area carries the name the portal gives it', async () => {
	const { ownAreaLink, withAreaName } = await import(
		new URL('src/site/lib/residentMenu.js', root)
	)
	const { accountCrumbs } = await import(
		new URL('src/site/lib/accountArea.js', root)
	)
	const nl = (key) => ({ 'My area': 'Mijn omgeving', Home: 'Home' })[key] ?? key
	const named = withAreaName(nl, ' Mijn Zuiddrecht ')

	assert.equal(named('My area'), 'Mijn Zuiddrecht')
	assert.equal(named('Home'), 'Home', "every other string is the translator's")
	assert.deepEqual(
		accountCrumbs(null, named, (route) => route).map((crumb) => crumb.label),
		['Home', 'Mijn Zuiddrecht'],
	)
	assert.equal(
		ownAreaLink({ subjectRef: 'x' }, named, (route) => route).label,
		'Mijn Zuiddrecht',
	)

	// No name: the translator itself, so nothing changes for other portals.
	assert.equal(withAreaName(nl, ''), nl)
	assert.equal(withAreaName(nl, undefined), nl)
	assert.equal(withAreaName(nl, '   ')('My area'), 'Mijn omgeving')

	// The site's one translator is the named one.
	assert.match(
		read('src/site/App.vue'),
		/withAreaName\(\s*withPortalTexts\(\s*createTranslator\(this\.locale\),\s*this\.site\?\.texts,\s*this\.locale,?\s*\),\s*this\.accountLabel,?\s*\)/,
	)
	// That name in the page language: accountLabels, else accountLabel.
	assert.match(
		read('src/site/App.vue'),
		/accountLabel\(\s*,?\s*\)\s*\{\s*return\s*portalTextIn\(\s*this\.site\?\.accountLabel,\s*this\.site\?\.accountLabels,\s*this\.locale,?\s*\)/,
	)
})

test('a trail keeps its own room under the menu line', () => {
	const css = read('css/site-theme.css')
	const start = css.indexOf('A trail keeps the room the breadcrumb bar had')
	assert.ok(start > 0)
	const rule = css.slice(start, css.indexOf('}', css.indexOf('{', start)) + 1)
	// Only a bar that holds a trail: the home page keeps the motif's height.
	assert.match(
		rule,
		/\.ac-header__navigation-breadcrumb:not\(:has\(\.container:empty\)\) \{/,
	)
	// The motif's height plus the bar's own padding, each with a length to fall back on.
	assert.match(
		rule,
		/padding-block-start: calc\(\s*var\(--cn-brand-stripe-height, 0px\) \+\s*var\(\s*--utrecht-breadcrumb-nav-padding-block-start,\s*var\(--tilburg-space-block-mouse, 0px\)\s*\)\s*\)/,
	)
	// After the rule it adds to, so it wins at the same weight for a bar with a trail.
	assert.ok(start > css.indexOf('the breadcrumb starts under it. */'))
})

test('the Zuiddrecht site lays out its own area as the MyMenu and MyCases boards draw it', () => {
	const site = sites.find((entry) => entry.site.id === 'zuiddrecht').site
	// The menu groups of the MyMenu board, in order; Afspraken, Mijn
	// dossiers, Mijn zoekopdrachten, Mijn vragen and Mijn meldingen have no
	// page on this site, so they are not named (an item named here must exist).
	assert.deepEqual(
		site.portal.residentMenu.groups.map((group) => [group.title, group.items]),
		[
			['Mijn Zuiddrecht', ['overview', 'inbox']],
			['Mijn zaken en verzoeken', ['cases', 'tasks', 'access']],
			['Samenwerken', ['samenwerken', 'contacts']],
			['Vragen en contact', ['portaliq:meldingen']],
			['Uw gegevens', ['details', 'account']],
		],
	)
	// Mijn zaken as the board folders (the MyCases board).
	assert.equal(site.portal.myCases.display, 'folders')
	// Both keys are in the portal schema, so OpenRegister keeps them.
	const portal = schemas.portal
	assert.ok(
		portal.properties.residentMenu.properties.groups,
		'residentMenu.groups is in the schema',
	)
	assert.deepEqual(portal.properties.myCases.properties.display.enum, [
		'cards',
		'rows',
		'folders',
	])
	// A floor, not a pin: every schema change bumps the version, and this test
	// only needs the schema that carries the keys above.
	assert.ok(
		atLeast(portal.version, '0.69.0'),
		`portal ${portal.version} is 0.69.0 or later`,
	)
	// 0.111.0: a form binding's `availability` (form-governance-availability-retention-and-routing).
	// 0.112.0: a portal's `adminGroups` (operate-portals-per-organisation).
	// 0.113.0 and 0.114.0: the Yivi identity type and the portal's desk group (resident-identity-in-forms).
	// 0.115.0: marketing articles (marketing-articles-from-pipelinq) and a portal's `organisationType` and its label (portal-identity-from-the-admin).
	// 0.116.0: a portal's `organisationTypeSchemeId` (portal-identity-from-the-admin).
	// 0.117.0: a collection's `messages` provider and the `messages` block (capability-rows-said-and-planned T07).
	// 0.118.0: a portal's `traffic.excludedPaths` (intake-report-pages T07, development's 0.115.0), merged with the above; portal 0.34.0.
	// 0.119.0: a portal's `traffic.allowSlugFallback`; portal 0.35.0.
	// 0.119.0: a submission's `awaiting-cosign` and `not-cosigned` states (resident-identity-in-forms T04), moved past development's 0.118.0.
	// 0.120.0: `locale` on menu and glossaryTerm (content in the visitor's language, #703).
	// 0.121.0: a portal's `traffic.allowSlugFallback` moved past development's 0.120.0; portal 0.35.0.
	// 0.122.0: read-only x-openregister-mcp dialects on portalMessage, portalSubmission and portalNotification (portaliq-mcp-adoption, hermiq-ai-tooling), moved past development's 0.121.0.
	// 0.123.0: the case app's `termNote` and `resultLink` (woo-dossier-in-my-cases), moved past development's 0.122.0.
	// 0.127.0: a submission's `formBinding` (submission-row-actions), moved past development's 0.126.0.
	// 0.124.0: the publication features (publication-error-reports-and-withheld-notices),
	// written as 0.111.0 on its branch, moved past development's 0.123.0; portal 0.36.0.
	// 0.128.0: moved past development's 0.127.0 (submission-row-actions); portal 0.38.0.
	// 0.129.0: portalCase carries closedAt and its public outcome (case-outcome-on-the-case-page e2e).
	// 0.130.0: portalCase carries decisionSentAt and againstCaseId (case-page-objection-and-complaint e2e).
	// 0.132.0: portalPage 0.12.0, a rows block's statusNotes (rows-status-note-per-state).
	// 0.133.0: portalPage 0.13.0, a propose-change action and its proposable list.
	// 0.134.0: portalFormBinding 0.8.0 carries destinationRules (form-governance REQ-FGV-002).
	// 0.135.0: portalFormBinding 0.9.0 carries journeyRef (intake-conditional-questions-and-drafts T06).
	// 0.136.0: portalCaseType 0.5.0 carries portalFee.statusAction (pay-returns-to-the-form-page T04).
	// 0.137.0: form 0.5.0 carries destination.endpoint and bodyKey (landing-form-posts-to-an-app-endpoint T1).
	// 0.138.0: messageThread 0.3.0 carries recordUrl (staff-screen-for-record-messages).
	// 0.139.0: portalPage 0.14.0, a cta's groupHeading and groupLead (zuiddrecht-resident-pages-match-the-boards).
	// 0.140.0: portalPage 0.15.0, a cta's icon and iconPath (zuiddrecht-resident-pages-match-the-boards).
	// 0.141.0: portal 0.39.0, greetingActions (greeting-actions-from-the-portal).
	// 0.142.0: portal 0.40.0, a resident-menu group's titles per language.
	// 0.143.0: page 0.9.0, a grid body's row bands (rows-on-a-band).
	// 0.144.0: portal 0.41.0, authentication.translations (sign-in page per language).
	// 0.145.0: portal 0.42.0, footer.translations (footer per language).
	// 0.146.0: portal 0.43.0, texts (a portal's own words for the site's texts).
	// 0.147.0: portal 0.44.0, organisationCard (example-site-mijn-kvk T03).
	// 0.148.0: portal 0.45.0, greetingLines and residentMenu.cardLabels (greeting-line-in-the-page-language).
	// 0.149.0: portalMessage 0.9.0, senderRole (who sent a message, on the inbox block's line).
	// 0.150.0: portal 0.46.0, footer.ground and footer.brandColumn (board rijkshuisstijl/PtFooter).
	// 0.151.0: portal 0.47.0, header shape emblem (board rijkshuisstijl/PtHeader).
	// 0.152.0: portal 0.48.0, residentMenu.inHeader (board rijkshuisstijl/PtHeader's signed-in bar).
	// 0.153.0: portal 0.49.0, blockNotes (a portal's note under a contributed block).
	// 0.154.0: portal 0.50.0, blockLayout and a note's place (board rijkshuisstijl/PtCase).
	// 0.155.0: portal 0.51.0, a side-column note filled from the open record (term card, who sees the case).
	// 0.156.0: portal 0.52.0, recordHeads (board rijkshuisstijl/PtCase's head card).
	// 0.157.0: portal 0.53.0, recordHeads buttons (PtCase's 'Vraag stellen', 'Verzoek aanvullen').
	// 0.158.0: portalFormBinding 0.10.0, translations (a form's words per language).
	// 0.159.0: portal 0.54.0, blockLayout hidden, order, blockDisplay and cases displays; a note's terms display (board rijkshuisstijl/PtOverview).
	// 0.160.0: portal 0.55.0, blockLayout line and lines (one line under each item, board rijkshuisstijl/PtOverview's case rows).
	// 0.161.0: portal 0.56.0, a note's emptyText and emphasis ({mandates}, board rijkshuisstijl/PtOverview's Machtigingen).
	// 0.162.0: portal 0.57.0, blockLayout open (a cases block lists the closed cases too, board rijkshuisstijl/PtOverview).
	// 0.163.0: portal 0.58.0, residentMenu.actingForInHeader (the acting-for chooser beside the name, board rijkshuisstijl/PtOverview).
	// 0.164.0: portal 0.59.0, residentMenu.labels (a contributed page under the portal's own name, board zuidwaard/PtInvoices).
	// 0.165.0: portal 0.60.0, blockLayout drafts (a tasks block lists the unfinished forms, board frankendesk/PtOverview).
	// 0.166.0: portalSession 0.5.0, device (the sessions on Mijn gegevens, board zuidwaard/PtAccount).
	// 0.167.0: portalSession 0.6.0, way (how a session's login came in, board zuidwaard/PtAccount).
	// 0.168.0: portal 0.61.0, inboxFromLine (sender and record on one line, board warmtepompacademie/Berichten).
	// 0.169.0: portal 0.62.0, detailsIntro(s) (the sentence under My details, board zuidwaard/PtAccount).
	// 0.170.0: portal 0.63.0, detailsCards (the portal's own cards at the end of My details, board zuidwaard/PtAccount).
	// 0.171.0: portal 0.64.0, a block note's `place: action` (the closing line of a detailAction card, board zuidwaard/PtInvoices).
	// 0.172.0: portal 0.65.0, a detailsCards row's action exportAll (download everything as one zip, board zuidwaard/PtAccount).
	// 0.173.0: portal 0.66.0, blockLayout blockTogether (the paid invoices' papers aside, board zuidwaard/PtInvoices).
	// 0.174.0: portal 0.67.0, detailsNotices (the notice choices summed up on My details, board zuidwaard/PtAccount).
	// 0.175.0: portal 0.68.0, blockLayout opensRow (a detail opens on the open invoice, board zuidwaard/PtInvoices).
	// 0.176.0: portal 0.69.0, blockLayout rows (a collection table drawn as a list, board zuidwaard/PtInvoices).
	// 0.177.0: menu, glossaryTerm and a published page read across organisations (crossOrganisation).
	// 0.178.0: portal 0.70.0, ownAreaBreadcrumb (the own area without the trail, board kvk/PtHome).
	// 0.179.0: portal 0.71.0, factsCheck, overviewAside and organisationCard placement/intro/link (overview-facts-check-and-aside, board kvk/PtHome).
	assert.ok(
		atLeast(register.info.version, '0.179.0'),
		`register ${register.info.version} is 0.179.0 or later`,
	)
})

// zuiddrecht-site-details: the portal names the organisation of the example
// set's portal accounts, and no text is a bracketed placeholder.
test('the Zuiddrecht site names its organisation and no placeholder text', () => {
	const text = read('lib/Settings/sites/zuiddrecht.json')
	const site = JSON.parse(text)
	assert.equal(site.portal.organisation, 'zuiddrecht')
	for (const placeholder of ['[telefoonnummer]', '[e-mailadres]', '[adres]']) {
		assert.ok(!text.includes(placeholder), `${placeholder} is filled in`)
	}
	// No text of the declaration holds a bracketed placeholder, whatever it names
	// (a markdown link `[text](url)` is not one).
	const bracketed = []
	const visit = (value, path) => {
		if (typeof value === 'string') {
			for (const match of value.matchAll(/\[[^\]\n]{2,60}\](?!\()/g)) {
				bracketed.push(`${path}: ${match[0]}`)
			}
		} else if (value && typeof value === 'object') {
			for (const [key, child] of Object.entries(value)) {
				visit(child, `${path}/${key}`)
			}
		}
	}
	visit(site, '')
	assert.deepEqual(bracketed, [], 'no text holds a bracketed placeholder')
	assert.ok(
		text.includes('Is er direct gevaar? Bel dan 112.'),
		'direct danger names 112',
	)
})

test('a page opened for one record ends its trail on that record, as the menu names it', async () => {
	// Live on Wilgenboom: Fenna's page ended "Mijn Wilgenboom > Cijfers en
	// rapporten"; board wilgenboom/Detail ends on the child ("> Vera").
	const { accountCrumbs } = await import(
		new URL('src/site/lib/accountArea.js', root)
	)
	const t = (key) => key
	const entry = {
		key: 'learniq:parentChildren',
		label: 'Cijfers en rapporten',
		contribution: { app: 'learniq' },
		page: { id: 'parentChildren' },
	}
	const groups = [
		{
			items: [
				{
					link: '/mijn/learniq/parentChildren/f1',
					name: 'Fenna Berkenberg',
				},
				{ link: '/mijn/learniq/parentChildren/r1', name: 'Roos Berkenberg' },
			],
		},
	]
	const labels = (here) =>
		accountCrumbs(entry, t, (route) => route, here).map((crumb) => crumb.label)
	assert.deepEqual(labels({ route: '/mijn/learniq/parentChildren/f1', groups }), [
		'Home',
		'My area',
		'Fenna Berkenberg',
	])
	assert.equal(
		accountCrumbs(entry, t, (route) => route, {
			route: '/mijn/learniq/parentChildren/f1',
			groups,
		}).at(-1).route,
		'/mijn/learniq/parentChildren/f1',
	)
	assert.deepEqual(
		labels({ route: '/mijn/learniq/parentChildren', groups }),
		['Home', 'My area', 'Cijfers en rapporten'],
		'the page itself keeps its label',
	)
	assert.deepEqual(
		labels({ route: '/mijn/learniq/parentChildren/x9', groups }),
		['Home', 'My area', 'Cijfers en rapporten'],
		'a record the menu does not name',
	)
	assert.deepEqual(
		labels({ route: '/mijn/learniq/parentChildren/f1/more', groups }),
		['Home', 'My area', 'Cijfers en rapporten'],
		'deeper than one record',
	)
	assert.deepEqual(
		labels(undefined),
		['Home', 'My area', 'Cijfers en rapporten'],
		'without the menu, as before',
	)
})
