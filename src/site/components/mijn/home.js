// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What /mijn shows (design D4), without Vue, so tests/mijn-home.spec.mjs runs
// it as node: the pages a contribution marks `home: true`, and without one an
// overview of every app's running cases.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007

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
