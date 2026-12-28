/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The edit mode's preview of a Mijn page as an offered account
 * (mijn-pages-on-grid REQ-MPG-006, REQ-MPG-009; board kvk/PtHomeEdit): the
 * accounts on offer, the page read as one of them, the "Bekeken als" line
 * and the rows a block widget draws in place of its sample.
 *
 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
 */

/**
 * The fields a row is named by, in order, when its collection names none. A
 * case is named by its `reference`, as the resident's case cards name it.
 */
const ROW_TITLE_FIELDS = ['title', 'name', 'subject', 'label', 'reference', 'omschrijving', 'id']

/**
 * The edit mode's line for the chosen account: "Bekeken als {name}, {role}",
 * or "Bekeken als {name}" without a role; '' without an account.
 *
 * @param {{name?: string, role?: string}|null} account The chosen account.
 * @param {(app: string, text: string, vars?: object) => string} t The translator.
 * @return {string} The line.
 */
export function previewLine(account, t) {
	const name = String(account?.name || '').trim()
	if (name === '') {
		return ''
	}
	const role = String(account?.role || '').trim()
	return role === ''
		? t('portaliq', 'Viewed as {name}', { name })
		: t('portaliq', 'Viewed as {name}, {role}', { name, role })
}

/**
 * A row's text: its collection's title field, else the first named field it
 * carries.
 *
 * @param {object} row The row.
 * @param {object} collection The collection.
 * @return {string} The text.
 */
function rowText(row, collection) {
	const fields = [collection?.titleField, ...ROW_TITLE_FIELDS].filter(Boolean)
	for (const field of fields) {
		const value = row?.[field]
		if (typeof value === 'string' && value !== '') {
			return value
		}
		if (typeof value === 'number') {
			return String(value)
		}
	}
	return ''
}

/**
 * The rows a block widget draws while the page is previewed: the preview's
 * rows of the block's collection as text, or null when the preview holds no
 * such collection (the widget then keeps its sample).
 *
 * @param {{collections?: object, rows?: object}|null} preview The page read as the chosen account.
 * @param {{collection?: string}} block The block the widget shows.
 * @return {Array<string>|null} The rows, possibly empty.
 */
export function previewRowsFor(preview, block) {
	const id = block?.collection
	if (!preview || typeof id !== 'string' || !Array.isArray(preview.rows?.[id])) {
		return null
	}
	const collection = preview.collections?.[id] || {}
	return preview.rows[id]
		.map((row) => rowText(row, collection))
		.filter((text) => text !== '')
}

/**
 * The preview endpoints, through the given fetcher.
 *
 * @param {(url: string) => Promise<object>} getJson Reads a JSON answer; throws on an error status.
 * @param {(path: string) => string} url Builds the app's URL for a path.
 * @param {string} portal The portal slug, '' to let the host decide.
 * @return {{accounts: () => Promise<Array<object>>, read: (account: string, app: string, page: string) => Promise<object|null>}} The reader.
 */
export function createPreviewReader(getJson, url, portal = '') {
	const withPortal = (params) =>
		new URLSearchParams(portal ? { ...params, portal } : params).toString()
	return {
		async accounts() {
			const query = withPortal({})
			const answer = await getJson(
				url('/api/cms/preview-accounts') + (query ? '?' + query : ''),
			)
			return Array.isArray(answer?.accounts) ? answer.accounts : []
		},
		async read(account, app, page) {
			try {
				return await getJson(
					url('/api/cms/preview')
						+ '?'
						+ withPortal({ account, app, page }),
				)
			} catch {
				return null
			}
		},
	}
}
