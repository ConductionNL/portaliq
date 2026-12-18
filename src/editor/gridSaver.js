/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Load and save a Mijn page's grid (`portalPageGrid`), without overwriting
 * someone else's save.
 *
 * The same contract as `pageSaver.js`, so `createPageEditor()` edits a grid
 * as it edits a page: `load()` hands it `{page, version}` and `save()` writes
 * a payload checked against the version it loaded.
 *
 * THE GRID IS READ THROUGH THE EDITING CONTEXT, not the object API: `readGrid`
 * asks the context again, which reads the grid server-side after the editor
 * guard. The page editor groups also hold the grid's read rule (REQ-MPG-007),
 * because OpenRegister finds an object under it before a write. The check
 * is the page saver's: the marker is `@self.updated`; a save re-reads it
 * first and refuses when it moved, and sends it as `If-Match`, which
 * OpenRegister answers with 409 when the object changed in between.
 *
 * A page without a grid opens on its first grid, computed from its blocks
 * (`mijnGrid.js firstGrid`); the first save creates the object. A grid
 * created by someone else meanwhile is a conflict too, and so is a grid
 * removed by someone restoring the standard layout (`GridGoneError`).
 *
 * A page holds at most one grid: the schema's uniqueness constraint over
 * portal, app and page refuses a second one at the write, so a create the
 * editing context could not see coming is answered as `GridExistsError`,
 * never stored beside the first.
 *
 * The HTTP calls are handed in, so this module runs in node tests.
 *
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-mijn-page-must-be-editable-in-place-previewed-as-a-chosen-account-or-with-sample-content-req-mpg-006
 */

import { PageConflictError } from './pageSaver.js'

/** The error code OpenRegister names a write refused by a uniqueness constraint with. */
export const UNIQUE_BREACH = 'unique-constraint-breached'

/**
 * The page already has a grid, so this one was not stored as a second.
 * A conflict like any other: reloading opens the stored grid.
 *
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-mijn-page-must-hold-at-most-one-grid-req-mpg-010
 */
export class GridExistsError extends PageConflictError {
	/**
	 * @param {string} changedAt When the stored grid was saved, when known.
	 */
	constructor(changedAt = '') {
		super(changedAt)
		this.name = 'GridExistsError'
		this.message = 'The page already has a grid.'
	}
}

/**
 * Whether an error is a refused second grid.
 *
 * @param {unknown} error The error.
 * @return {boolean} True when the page already has a grid.
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-mijn-page-must-hold-at-most-one-grid-req-mpg-010
 */
export function isGridExists(error) {
	return error instanceof GridExistsError
}

/**
 * The grid this editor loaded was removed since, by someone restoring the
 * standard layout. A conflict like any other: reloading opens the page on the
 * standard layout.
 *
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-writes-to-a-mijn-pages-grid-must-be-governed-by-the-editor-groups-req-mpg-007
 */
export class GridGoneError extends PageConflictError {
	constructor() {
		super('')
		this.name = 'GridGoneError'
		this.message = 'The grid was removed.'
	}
}

/**
 * Whether an error is a grid removed since it was loaded.
 *
 * @param {unknown} error The error.
 * @return {boolean} True when the grid is gone.
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-writes-to-a-mijn-pages-grid-must-be-governed-by-the-editor-groups-req-mpg-007
 */
export function isGridGone(error) {
	return error instanceof GridGoneError
}

/** The fields a `portalPageGrid` object holds; nothing else is written. */
export const GRID_FIELDS = ['portal', 'app', 'page', 'body', 'draftBody']

/**
 * The object to write: the grid's own fields, without empty bodies.
 *
 * @param {object} payload What the editor core hands over (a page-shaped object).
 * @param {{portal: string, app: string, page: string}} target The grid's page.
 * @return {object} The object.
 */
export function gridObject(payload, target) {
	const object = {}
	for (const field of GRID_FIELDS) {
		const value = payload?.[field]
		if (value !== undefined && value !== null) {
			object[field] = value
		}
	}
	object.portal = target.portal
	object.app = target.app
	object.page = target.page
	return object
}

/**
 * A failed write as the editor reads it: a uniqueness refusal is a
 * `GridExistsError`, a 404 a `GridGoneError`, a 409 a version conflict.
 *
 * @param {object} error The write's failure.
 * @return {Error|object} The conflict, else the failure.
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-mijn-page-must-hold-at-most-one-grid-req-mpg-010
 */
function asConflict(error) {
	if (error?.response?.data?.errors?.code === UNIQUE_BREACH) {
		return new GridExistsError()
	}
	if (error?.response?.status === 404) {
		return new GridGoneError()
	}
	if (error?.response?.status === 409) {
		return new PageConflictError(
			String(error.response.data?.currentUpdated || ''),
		)
	}
	return error
}

/**
 * Refuse a stored grid that is not the one loaded.
 *
 * @param {object|null} stored The stored grid.
 * @param {string} gridId The id read at load; '' when there was no grid.
 * @param {string} version The marker read at load.
 * @return {void}
 * @throws {PageConflictError} When it was created, removed or saved since.
 */
function assertUnchanged(stored, gridId, version) {
	const storedId = textOf(stored, 'id')
	const updated = textOf(stored, 'updated')
	if ((gridId === '') !== (storedId === '')) {
		throw gridId === '' ? new GridExistsError(updated) : new GridGoneError()
	}
	if (isChanged(storedId, updated, gridId, version)) {
		throw new PageConflictError(updated)
	}
}

/**
 * @param {object|null} stored The stored grid.
 * @param {string} field The field.
 * @return {string} The field as text.
 */
function textOf(stored, field) {
	return String(stored?.[field] || '')
}

/**
 * Whether the stored grid differs from the one loaded.
 *
 * @param {string} storedId The stored id.
 * @param {string} updated The stored marker.
 * @param {string} gridId The id read at load.
 * @param {string} version The marker read at load.
 * @return {boolean}
 */
function isChanged(storedId, updated, gridId, version) {
	return storedId !== gridId || (storedId !== '' && updated !== version)
}

/**
 * The page with the stored grid's body and draft.
 *
 * @param {object} page The page so far.
 * @param {object} stored The stored grid.
 * @param {() => object} firstDraft The first grid's body.
 * @return {object} The page.
 */
function withStoredBody(page, stored, firstDraft) {
	const out = { ...page }
	if (stored.body) {
		out.body = stored.body
	}
	out.draftBody = stored.draftBody || (stored.body ? null : firstDraft())
	if (out.draftBody === null) {
		delete out.draftBody
	}
	return out
}

/**
 * A grid loader and saver over injected calls.
 *
 * @param {object} deps The collaborators.
 * @param {() => Promise<object|null>} deps.readGrid The grid as the editing context hands it (`{id, updated, body, draftBody}`), or null.
 * @param {() => object} deps.firstDraft The first grid's body for a page without one.
 * @param {{portal: string, app: string, page: string, title?: string}} deps.target The page the grid arranges, and its title.
 * @param {(url: string, payload: object) => Promise<unknown>} deps.post Creates the object.
 * @param {(url: string, payload: object, config: object) => Promise<unknown>} deps.put Replaces the object.
 * @param {(url: string, config: object) => Promise<unknown>} deps.del Deletes the object.
 * @param {(id: string) => string} deps.url The object URL; the collection for an empty id.
 * @return {object} The saver.
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-mijn-page-must-be-editable-in-place-previewed-as-a-chosen-account-or-with-sample-content-req-mpg-006
 */
export function createGridSaver({
	readGrid,
	firstDraft,
	target,
	post,
	put,
	del,
	url,
}) {
	let gridId = ''

	/**
	 * The stored grid, refused when it is not the one loaded.
	 *
	 * @param {string} version The marker read at load; '' when there was no grid.
	 * @return {Promise<object|null>} The stored grid.
	 * @throws {PageConflictError} When it was created (`GridExistsError`), removed (`GridGoneError`) or saved since.
	 */
	const checked = async (version) => {
		const stored = await readGrid()
		assertUnchanged(stored, gridId, version)
		return stored
	}

	return {
		/**
		 * Read the grid, or the first grid when the page has none.
		 *
		 * @return {Promise<{page: object, version: string}>} The grid as a page.
		 */
		async load() {
			const stored = await readGrid()
			gridId = String(stored?.id || '')
			const page = { ...target, title: target.title || target.page }
			if (gridId === '') {
				return { page: { ...page, draftBody: firstDraft() }, version: '' }
			}
			return {
				page: withStoredBody(page, stored, firstDraft),
				version: String(stored.updated || ''),
			}
		},

		/**
		 * Whether the page has no stored grid yet: it is being converted.
		 *
		 * @return {boolean} True before the first save.
		 */
		converting() {
			return gridId === ''
		},

		/**
		 * Write the grid, creating it on the first save.
		 *
		 * @param {string} _pageId Unused: the saver knows its grid.
		 * @param {object} payload The page-shaped payload from the editor core.
		 * @param {string} version The marker read at load.
		 * @return {Promise<void>} Resolves when written.
		 * @throws {PageConflictError} When someone else saved in between.
		 */
		async save(_pageId, payload, version) {
			await checked(version)
			const object = gridObject(payload, target)
			try {
				if (gridId === '') {
					await post(url(''), object)
				} else {
					await put(url(gridId), object, {
						headers: { 'If-Match': version },
					})
				}
			} catch (error) {
				throw asConflict(error)
			}
		},

		/**
		 * Delete the grid: the page draws through blockLayout again
		 * ("Standaardindeling herstellen", REQ-MPG-005). Nothing to delete
		 * without one.
		 *
		 * @param {string} version The marker read at load.
		 * @return {Promise<void>} Resolves when deleted.
		 * @throws {PageConflictError} When someone else saved in between.
		 */
		async remove(version) {
			await checked(version)
			if (gridId === '') {
				return
			}
			try {
				await del(url(gridId), { headers: { 'If-Match': version } })
			} catch (error) {
				throw asConflict(error)
			}
			gridId = ''
		},
	}
}
