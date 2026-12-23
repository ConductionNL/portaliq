// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What /mijn shows (design D4), without Vue, so tests/mijn-home.spec.mjs runs
// it as node: the pages a contribution marks `home: true`, and without one an
// overview of every app's running cases.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007

import { noteWidgetOf } from './blockNotes.js'

/**
 * The pages a contribution marks `home: true`, in contribution order.
 *
 * @param {Array<object>} nav The signed-in navigation.
 * @return {Array<object>} Their entries.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
 */
export function homeEntriesOf(nav) {
	return (Array.isArray(nav) ? nav : []).filter(
		(entry) => !entry.special && entry.page?.home === true,
	)
}

/**
 * The pages a contribution marks `homeSection: true`, in contribution order:
 * another app's part of the one overview (an installer's invoices under the
 * planner's project). Their blocks follow the home page on /mijn without a
 * heading of their own, so the home page keeps the greeting and the screen's
 * heading; each block names itself.
 *
 * @param {Array<object>} nav The signed-in navigation.
 * @return {Array<object>} Their entries.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-add-its-blocks-to-the-overview
 */
export function homeSectionsOf(nav) {
	return (Array.isArray(nav) ? nav : []).filter(
		(entry) =>
			!entry.special
			&& entry.page?.homeSection === true
			&& entry.page?.home !== true,
	)
}

/**
 * Without a home page: one overview page per contribution with `cases`
 * collections, a `cases` block per collection, open cases only, four each.
 *
 * @param {Array<object>} contributions The aggregate's contributions.
 * @param {string} label The blocks' heading, "Lopende zaken".
 * @return {Array<object>} Navigation-like entries `{key, page, contribution}`.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
 */
export function caseOverviewsOf(contributions, label) {
	return (Array.isArray(contributions) ? contributions : [])
		.map((contribution) => {
			const blocks = (contribution?.collections || [])
				.filter(
					(collection) => collection?.kind === 'cases' && collection.id,
				)
				.map((collection) => ({
					type: 'cases',
					collection: collection.id,
					open: true,
					limit: 4,
					label,
				}))
			return {
				key: `__home__:${contribution?.app || ''}`,
				page: { id: '__home__', blocks },
				contribution,
			}
		})
		.filter((overview) => overview.page.blocks.length > 0)
}

/**
 * Whether /mijn opens on exactly one home page whose blocks hold a greeting:
 * that greeting is then the screen's heading (site-school-blocks). With
 * several home pages each is titled by its app, so the shell's own heading
 * stays.
 *
 * @param {Array<object>} entries The home entries.
 * @return {boolean} True when the greeting takes the heading's place.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
 */
export function homeGreets(entries) {
	return (
		Array.isArray(entries)
		&& entries.length === 1
		&& (entries[0]?.page?.blocks || []).some(
			(block) => block?.type === 'greeting',
		)
	)
}

/**
 * Whether /mijn opens on exactly one home page whose blocks hold a `tasks`
 * block: the page then lists what the resident still has to do (the
 * highlight the Zuiddrecht board MyOverview draws under the greeting),
 * and the overview leaves its own "Wat u nog moet doen" out, so the heading
 * does not stand twice. With several home pages the overview keeps its list.
 *
 * @param {Array<object>} entries The home entries.
 * @return {boolean} True when the home page owns the task list.
 * @spec openspec/changes/archive/2026-12-03-zuiddrecht-resident-pages-match-the-boards/tasks.md
 */
export function homeListsTasks(entries) {
	return (
		Array.isArray(entries)
		&& entries.length === 1
		&& (entries[0]?.page?.blocks || []).some((block) => block?.type === 'tasks')
	)
}

/**
 * The pages a contribution marks `detailsSection: true`, in contribution
 * order: another app's part of the resident's details page (an installer's
 * address and installations under "Mijn gegevens", board zuidwaard/PtAccount).
 *
 * @param {Array<object>} nav The signed-in navigation.
 * @return {Array<object>} Their entries.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-add-its-blocks-to-the-details-page
 */
export function detailsSectionsOf(nav) {
	return (Array.isArray(nav) ? nav : []).filter(
		(entry) =>
			!entry.special
			&& entry.page?.detailsSection === true
			&& entry.page?.home !== true,
	)
}

/**
 * The details sections split into those that lead the page (`detailsLead:
 * true`, under its heading: "Klant sinds juni 2024 · klantnummer ...") and
 * the rest, each in contribution order.
 *
 * @param {Array<object>} sections The entries of `detailsSectionsOf`.
 * @return {{lead: Array<object>, rest: Array<object>}}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-details-section-may-lead-the-details-page
 */
export function detailsLeadsAndRest(sections) {
	const list = Array.isArray(sections) ? sections : []
	return {
		lead: list.filter((entry) => entry.page?.detailsLead === true),
		rest: list.filter((entry) => entry.page?.detailsLead !== true),
	}
}

/** The blocks a portal-declared overview draws itself, without an app. */
export const OVERVIEW_OWN_BLOCKS = [
	'greeting',
	'figures',
	'tasks',
	'inbox',
	'widget',
]

/**
 * The portal's own overview (`portal.overview`), resolved against the apps
 * that contribute: each block with the contribution it reads, in the order
 * the portal declares. A block of an app that does not contribute stays out;
 * a block the portal draws itself (greeting, figures, tasks, inbox) needs no
 * app. Null when the portal declares no overview, so /mijn stays as it is.
 *
 * @param {Array<object>|null} overview The portal's `overview`.
 * @param {Array<object>|null} contributions The contributions aggregate.
 * @return {Array<{key: string, block: object, contribution: object|null}>|null} The blocks, or null.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */
export function declaredOverviewOf(overview, contributions) {
	if (!Array.isArray(overview) || overview.length === 0) {
		return null
	}
	const byApp = new Map(
		(Array.isArray(contributions) ? contributions : [])
			.filter((contribution) => typeof contribution?.app === 'string')
			.map((contribution) => [contribution.app, contribution]),
	)
	return overview.map((block, i) => overviewItem(block, i, byApp)).filter(Boolean)
}

/**
 * The declared overview with every block's heading in the page language (see {@link blockIn});
 * anything but an array is handed back as it is.
 *
 * @param {Array<object>|null} overview The portal's `overview`.
 * @param {string} locale The page language (`nl`, `en-GB`).
 * @return {Array<object>|null} The overview, headings in that language.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */
export function overviewIn(overview, locale) {
	if (!Array.isArray(overview)) {
		return overview
	}
	return overview.map((block) => blockIn(block, locale))
}

/**
 * A block of the declared overview with its heading in the page language:
 * `labels[locale]` or `labels[lang]` when the portal wrote one, else its own `label` (board
 * conduction/PtHome in English: "Your environment", not "Je omgeving").
 *
 * @param {object} block One block as declared.
 * @param {string} locale The page language.
 * @return {object} The block, its `label` in that language.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */
export function blockIn(block, locale) {
	const own = labelIn(block?.labels, String(locale || ''))
	return own ? { ...block, label: own } : block
}

/**
 * The heading a block wrote for a language: `labels[locale]`, else `labels[lang]`, trimmed;
 * '' when it wrote none.
 *
 * @param {object|undefined} labels The block's `labels`.
 * @param {string} locale The page language.
 * @return {string} The heading, or ''.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */
function labelIn(labels, locale) {
	const all = labels || {}
	const value = all[locale] || all[locale.split('-')[0]]
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * @param {object} block A block without an app.
 * @param {number} i Its place.
 * @return {{key: string, block: object, contribution: null}|null} The item, null unless it is a block the portal draws itself.
 */
function ownOverviewItem(block, i) {
	if (!OVERVIEW_OWN_BLOCKS.includes(block.type)) {
		return null
	}
	if (block.type === 'widget' && overviewWidgetOf(block, i) === null) {
		return null
	}
	return { key: `__overview__:${i}`, block, contribution: null }
}

/**
 * The live widget a `widget` block of the declared overview mounts (board
 * commonground/PtStart "Opslag en gebruikers": nlOwnUsage), as a free
 * placement `{id, widgetKey, props}`, or null. Only a public site widget
 * (`nl` and a capital); the props are the widget's own fields.
 *
 * @param {object} block The block.
 * @param {number} i Its place in the overview.
 * @return {{id: string, widgetKey: string, props: object}|null} The placement.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-widget-block-on-the-overview-mounts-a-live-widget
 */
export function overviewWidgetOf(block, i = 0) {
	const placement = noteWidgetOf(block)
	return placement
		? { ...placement, id: `overview-${i}-${placement.widgetKey}` }
		: null
}

/**
 * @param {object} block One block of the declared overview.
 * @param {number} i Its place.
 * @param {Map<string, object>} byApp The contributions by app.
 * @return {{key: string, block: object, contribution: object|null}|null} The item, null when the block cannot be drawn.
 */
function overviewItem(block, i, byApp) {
	if (!block || typeof block.type !== 'string') {
		return null
	}
	const app = typeof block.app === 'string' ? block.app : ''
	return app === ''
		? ownOverviewItem(block, i)
		: appOverviewItem(block, i, byApp.get(app))
}

/**
 * A block that names an app. Without the app's contribution it stays out,
 * unless it wrote its own empty sentence: then its card keeps its frame and
 * says that sentence (`absent`), as board conduction/PtHome draws "Je
 * omgeving" and "Open tickets" before there is data (env-portal-match-1220 C).
 *
 * @param {object} block A block that names an app.
 * @param {number} i Its place.
 * @param {object|undefined} contribution The app's contribution.
 * @return {{key: string, block: object, contribution: (object|null), absent?: boolean}|null} The item, or null.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */
function appOverviewItem(block, i, contribution) {
	const key = `__overview__:${i}:${block.app}`
	if (contribution) {
		return { key, block, contribution }
	}
	return writesEmpty(block)
		? { key, block, contribution: null, absent: true }
		: null
}

/**
 * @param {object} block A block of the declared overview.
 * @return {boolean} Whether it wrote an empty sentence in any language.
 */
function writesEmpty(block) {
	const own = [block.empty, ...Object.values(block.empties || {})]
	return own.some((text) => typeof text === 'string' && text.trim() !== '')
}

/** The blocks of the declared overview that stand above the columns unless they say otherwise. */
const OVERVIEW_TOP_BLOCKS = ['greeting', 'figures']

/**
 * Where a resolved block of the declared overview stands: its own `place`
 * when it gives one, else `top` for the greeting band and the figures and
 * `main` for the rest.
 *
 * @param {{block?: object}} item A block of `declaredOverviewOf`.
 * @return {string} `top`, `main` or `aside`.
 */
function overviewPlaceOf(item) {
	const place = item?.block?.place
	if (['top', 'main', 'aside'].includes(place)) {
		return place
	}
	return OVERVIEW_TOP_BLOCKS.includes(item?.block?.type) ? 'top' : 'main'
}

/**
 * The declared overview laid out in its regions (board conduction/PtHome: the
 * greeting band and the figures across the page, "Je omgeving" and "Open
 * tickets" in the main column, "Volgende stap" and "Berichten" in the side
 * column). Only when a block stands in the `aside` does the overview split
 * into a top row and two columns; otherwise it is one flow in the portal's
 * order, exactly as before. Every item keeps its `index` in the portal's order.
 *
 * @param {Array<object>|null} items The blocks of `declaredOverviewOf`.
 * @return {{columns: boolean, flow: Array<object>, top: Array<object>, main: Array<object>, aside: Array<object>}} The regions.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-declared-overview-may-place-blocks-in-a-side-column
 */
export function overviewRegionsOf(items) {
	const list = (Array.isArray(items) ? items : []).map((item, index) => ({
		...item,
		index,
	}))
	const placed = list.map((item) => ({ item, place: overviewPlaceOf(item) }))
	const columns = placed.some(({ place }) => place === 'aside')
	const at = (where) =>
		columns
			? placed.filter(({ place }) => place === where).map(({ item }) => item)
			: []
	return {
		columns,
		flow: columns ? [] : list,
		top: at('top'),
		main: at('main'),
		aside: at('aside'),
	}
}

/**
 * One column of the overview: the side column draws as an `aside`, every
 * other one as a `div`.
 *
 * @param {string} key The column's key.
 * @param {Array<object>} items Its blocks.
 * @return {{key: string, tag: string, class: string, items: Array<object>}} The column.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-declared-overview-may-place-blocks-in-a-side-column
 */
function overviewColumn(key, items) {
	const kind = key === 'main' || key === 'aside' ? key : 'flow'
	const tag = key === 'aside' ? 'aside' : 'div'
	return { key, tag, class: `pq-mijn-home__overview-${kind}`, items }
}

/**
 * One row of the overview with its columns.
 *
 * @param {string} key The row's key: flow, top or columns.
 * @param {Array<object>} columns Its columns, from {@link overviewColumn}.
 * @return {{key: string, class: string, columns: Array<object>}} The row.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-declared-overview-may-place-blocks-in-a-side-column
 */
function overviewRow(key, columns) {
	return { key, class: `pq-mijn-home__overview-${key}`, columns }
}

/**
 * The wrappers the overview draws its regions in: one flow without a side
 * column, else the top row (when it holds a block) and the row of the main
 * and side columns.
 *
 * @param {{columns: boolean, flow: Array<object>, top: Array<object>, main: Array<object>, aside: Array<object>}} regions From {@link overviewRegionsOf}.
 * @return {Array<{key: string, class: string, columns: Array<object>}>} The rows.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-declared-overview-may-place-blocks-in-a-side-column
 */
export function overviewLayoutOf(regions) {
	if (!regions?.columns) {
		const flow = Array.isArray(regions?.flow) ? regions.flow : []
		return [overviewRow('flow', [overviewColumn('flow-items', flow)])]
	}
	const top =
		regions.top.length > 0
			? [overviewRow('top', [overviewColumn('top-items', regions.top)])]
			: []
	const sides = [
		overviewColumn('main', regions.main),
		overviewColumn('aside', regions.aside),
	]
	return [...top, overviewRow('columns', sides)]
}

/**
 * Whether a resolved block of the declared overview is the portal's own task
 * list: a `tasks` block without an app. The overview draws it from the open
 * tasks it reads itself; as an app block it needs a collection, has none, and
 * drew nothing (env-portal-data-r5).
 *
 * @param {{block?: object, contribution?: object|null}|null} item A block of `declaredOverviewOf`.
 * @return {boolean} True for the portal's own task list.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */
export function ownTasksBlock(item) {
	return (
		item?.block?.type === 'tasks' && !item?.contribution && item?.absent !== true
	)
}
