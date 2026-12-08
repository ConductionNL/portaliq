/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The edit mode's view of a Mijn page (mijn-pages-on-grid task 6): what the
 * editing context handed over (`mijn: {app, page, grid, outline}`) turned
 * into the grid saver, the first grid and the names of its blocks.
 *
 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-mijn-page-must-be-editable-in-place-previewed-as-a-chosen-account-or-with-sample-content-req-mpg-006
 */

import { createGridSaver } from './gridSaver.js'
import { firstGrid } from './mijnGrid.js'
import { mijnWidgetEntry } from './mijnWidgetEntries.js'

/**
 * The page's title: its own, else its id.
 *
 * @param {{page: string, outline?: object}} mijn The editing context's `mijn`.
 * @return {string} The title.
 */
export function mijnTitle(mijn) {
	const page = mijn?.outline?.page || {}
	const title = [page.title, page.label].find(
		(value) => typeof value === 'string' && value !== '',
	)
	return title || String(mijn?.page || '')
}

/**
 * A block's name on its card and strip: its collection's label, else its
 * type's name.
 *
 * @param {{outline?: {collections?: Array<{id: string, label: string}>}}} mijn The editing context's `mijn`.
 * @return {(block: object) => string} Names a block.
 */
export function blockTitles(mijn) {
	const labels = new Map(
		(mijn?.outline?.collections || []).map((collection) => [
			collection.id,
			collection.label,
		]),
	)
	return (block) =>
		labels.get(block?.collection)
		|| mijnWidgetEntry(block?.type)?.displayName
		|| String(block?.type || '')
}

/**
 * The page's first grid from its blocks and the portal's blockLayout.
 *
 * @param {{app: string, outline?: {page?: object}}} mijn The editing context's `mijn`.
 * @param {Array<object>} blockLayout The portal's blockLayout.
 * @param {string} locale The page's language.
 * @return {{body: object, origins: object, hidden: Array<object>}} The first grid.
 */
export function mijnFirstGrid(mijn, blockLayout, locale) {
	return firstGrid(
		mijn?.outline?.page || { id: mijn?.page, blocks: [] },
		blockLayout || [],
		mijn?.app || '',
		locale,
	)
}

/**
 * The grid saver for a Mijn page: the grid read again through the editing
 * context, written through OpenRegister's object API.
 *
 * @param {object} deps The collaborators.
 * @param {{app: string, page: string, outline?: object}} deps.mijn The editing context's `mijn`.
 * @param {string} deps.portal The portal slug.
 * @param {() => object} deps.firstDraft The first grid's body.
 * @param {(url: string, config?: object) => Promise<{data: object}>} deps.get Reads.
 * @param {(url: string, payload: object) => Promise<unknown>} deps.post Creates.
 * @param {(url: string, payload: object, config: object) => Promise<unknown>} deps.put Replaces.
 * @param {(url: string, config: object) => Promise<unknown>} deps.del Deletes.
 * @param {(path: string) => string} deps.instanceUrl An instance path as a URL.
 * @return {object} The saver.
 */
export function createMijnGridSaver({
	mijn,
	portal,
	firstDraft,
	get,
	post,
	put,
	del,
	instanceUrl,
}) {
	const route = `/mijn/${encodeURIComponent(mijn.app)}/${encodeURIComponent(mijn.page)}`
	return createGridSaver({
		/**
		 * The grid as the editing context hands it; a refusal is an error,
		 * never "no grid", so a failed read never creates a second one.
		 *
		 * @return {Promise<object|null>} The grid.
		 */
		readGrid: async () => {
			const { data } = await get(
				instanceUrl('/apps/portaliq/api/cms/editing-context'),
				{
					params: { route, portal },
				},
			)
			if (data?.canEdit !== true || !data.mijn) {
				throw Object.assign(new Error('The editing context refused.'), {
					response: { status: 403 },
				})
			}
			return data.mijn.grid || null
		},
		firstDraft,
		target: { portal, app: mijn.app, page: mijn.page, title: mijnTitle(mijn) },
		post,
		put,
		del,
		url: (id) =>
			instanceUrl(
				`/apps/openregister/api/objects/portaliq/portalPageGrid${id ? '/' + encodeURIComponent(id) : ''}`,
			),
	})
}
