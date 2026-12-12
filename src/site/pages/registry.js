/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * WHICH COMPONENT RENDERS A SIGNED-IN SECTION OF THE SITE.
 *
 * The signed-in area (`/mijn/...`, see src/shared/portalNav.js) shows one
 * navigation entry at a time. This registry maps an entry to the component
 * that renders it; an entry nothing is registered for renders the placeholder
 * page, so a section shows up in the menu before its page is built.
 *
 * HOW A PAGE IS REGISTERED. Add one line to `BUILT_IN` below, a loader rather
 * than the component itself, so the page downloads only when a resident opens
 * it and the visitor's entry bundle stays inside its budget:
 *
 *     inbox: () => import('./InboxPage.vue'),
 *
 * or call `registerSitePage(key, loader)` from code that runs before the area
 * mounts. Keys, most specific first:
 *
 *   - the entry's own key, `<app>:<page id>` (for example `learniq:children`),
 *     for a page that needs its own component;
 *   - the section: `cases`, `tasks`, `messages`, `news`, `inbox`, `access`,
 *     `details` or `account`;
 *   - `contribution`, for every contribution page without its own key (the
 *     site's counterpart of the React portal's PageView).
 *
 * WHAT A PAGE RECEIVES. Props, each passed only when the page declares it:
 * `entry` (the navigation entry: `key`, `label`, `special`, and for a
 * contribution page `page` and `contribution`), `page`, `contribution`, `api`
 * (the shared portal API bound to the site's bearer, src/shared/portalApi.js),
 * `session`, `portal` (the portal record), `contributions` (the aggregate),
 * `nav` (every entry), `t` (the site translator), `locale`, `openRecord`,
 * `navigate(keyOrRoute)`, and for my cases `closedMarker`, `canOpen(target)`,
 * `openCase(target, row)` and `caseRoute(target)`. Events: `navigate` with an in-site route or a
 * section key, `unread` with the inbox's new unread count, `refresh` to read
 * the contributions again, and `removed` after the account is removed (the
 * shell signs out).
 *
 * Imports only loader maps and shared code, so tests/site-signed-in-shell.spec.mjs
 * runs it as node.
 *
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */

// Slice c registers its forms and actions in slice b's places on import.
import { pages as formPages } from './c/index.js'
import { registerBlockSlot } from './collections/blockSlots.js'
import { pages as collectionPages } from './collections/index.js'
import { pages as accountPages } from './e/index.js'
import { pages as inboxPages, components as inboxParts } from './inbox/index.js'

/** The key every contribution page falls back to. */
export const CONTRIBUTION_PAGE = 'contribution'

/**
 * The pages this site ships, by key. Later slices add their line here.
 *
 * @type {Record<string, () => Promise<object>>}
 */
const BUILT_IN = {
	// Slice b: collections, detail and timeline (the React portal's PageView).
	...collectionPages,
	// Slice c: no pages of its own; its forms and actions fill slice b's places.
	...formPages,
	// Slice e: my cases, access to cases, my details, my account.
	cases: accountPages.__cases__,
	access: accountPages.__access__,
	details: accountPages.__details__,
	account: accountPages.__account__,
	contacts: accountPages.__contacts__,
	samenwerken: accountPages.__plans__,
	acties: accountPages.__actions__,
	theme: accountPages.__theme__,
	// Slice d: inbox, my tasks, messages and news.
	inbox: inboxPages.inbox,
	tasks: inboxPages.tasks,
	messages: inboxPages.messages,
	news: inboxPages.news,
	// A published journey, run through the portal's proxy
	// (leges-step-in-the-portal-journey task 4); `page.journey` names it.
	journey: () => import('../journey/JourneyPage.vue'),
}

// Slice e's own case fills slice b's `citizenCase` place on a contribution page.
registerBlockSlot('citizenCase', () => import('../components/e/CitizenCase.vue'))
// Slice d's timed test fills slice b's `timedTask` place.
registerBlockSlot('timedTask', inboxParts.timedTask)

const loaders = new Map(Object.entries(BUILT_IN))

/**
 * Sections whose page shows its own title as the page's h1, so the shell
 * leaves its heading out and the page has one title, not the same one twice.
 */
const OWNS_HEADING = new Set([
	'cases',
	'access',
	'details',
	'contacts',
	'samenwerken',
	'acties',
	'account',
])

/**
 * Whether an entry's page is one form and nothing else: a start point whose
 * only block is an `action`. Such a page stands on a column of its own,
 * without the resident menu beside it, so the form has the resident's full
 * attention.
 *
 * @param {object|null} entry A navigation entry.
 * @return {boolean}
 * @spec exclude layout of a page that is only a form, as the Mijn form boards draw it
 */
export function isFormPage(entry) {
	const blocks = entry?.page?.blocks
	return (
		Array.isArray(blocks) && blocks.length === 1 && blocks[0]?.type === 'action'
	)
}

/**
 * Whether the page for an entry titles itself.
 *
 * @param {object|null} entry A navigation entry.
 * @return {boolean}
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */
export function pageOwnsHeading(entry) {
	return Boolean(
		entry
		&& ((OWNS_HEADING.has(entry.special) && sitePageLoader(entry))
			// A record page whose record's name is the h1
			// (zuiddrecht-resident-pages-match-the-boards).
			|| entry.page?.record?.heading === 'record'),
	)
}

/**
 * Register the component loader for a key.
 *
 * @param {string} key An entry key, a section name or `contribution`.
 * @param {() => Promise<object>} loader Loads the component, e.g. `() => import('./InboxPage.vue')`.
 * @return {void}
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */
export function registerSitePage(key, loader) {
	if (typeof key !== 'string' || key === '') {
		throw new TypeError('A site page needs a non-empty key')
	}
	if (typeof loader !== 'function') {
		throw new TypeError(`The site page "${key}" needs a loader function`)
	}
	loaders.set(key, loader)
}

/**
 * The keys an entry is looked up by, most specific first.
 *
 * @param {object} entry A navigation entry.
 * @return {Array<string>} The keys.
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */
export function sitePageKeys(entry) {
	if (!entry) {
		return []
	}
	return [
		entry.key,
		entry.theme ? 'theme' : '',
		entry.special || CONTRIBUTION_PAGE,
	].filter(Boolean)
}

/**
 * The loader registered for an entry, or null when its page is not built yet.
 *
 * @param {object} entry A navigation entry.
 * @return {(() => Promise<object>)|null} The loader.
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */
export function sitePageLoader(entry) {
	for (const key of sitePageKeys(entry)) {
		if (loaders.has(key)) {
			return loaders.get(key)
		}
	}
	return null
}
