/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The buildiq square's menu on the site (pages-on-shared-widget-gallery
 * REQ-PGW-004, board portaliq/PtSitePage). A plain module, so the menu per
 * edit state is tested without mounting anything.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-buildiq-squares-menu-must-follow-the-edit-state-req-pgw-004
 */

/**
 * The square's actions for the editing context and the edit state.
 *
 * Outside edit mode: Edit page (only for a route with a page), Add widget…
 * (disabled until editing), Pages…, Menu… and the admin environment. Pages…
 * and Menu… open their panel in edit mode on a page; on a route without a
 * page they are the app's own page list (where a new page is made) and the
 * app itself. In edit mode: Save draft, Add widget…, Pages…, Menu… and Cancel.
 *
 * The labels are English source strings, read through `t` in the editor's
 * language, so the menu and the edit bar speak the same language.
 *
 * @param {{pageId?: string, designerUrl?: string, pagesUrl?: string}|null} context The editing context, null when the visitor may not edit.
 * @param {boolean} editing Whether the page is in edit mode.
 * @param {(key: string) => string} [t] The translator; the source string itself by default.
 * @return {Array<{key: string, label: string, disabled?: boolean, href?: string}>} The actions, in order; none without a context.
 */
export function buildiqSquareActions(context, editing, t = (key) => key) {
	if (!context) {
		return []
	}
	if (editing) {
		return [
			{ key: 'save', label: t('Save draft') },
			{ key: 'add', label: t('Add widget…') },
			{ key: 'pages', label: t('Pages…') },
			{ key: 'menu', label: t('Menu…') },
			{ key: 'cancel', label: t('Cancel') },
		]
	}
	// A Mijn page is edited in place too (mijn-pages-on-grid REQ-MPG-006).
	const onPage = Boolean(context.pageId || context.mijn)
	const actions = []
	if (onPage) {
		actions.push({ key: 'edit', label: t('Edit page') })
	}
	actions.push({
		key: 'add',
		label: t('Add widget… (while editing)'),
		disabled: true,
	})
	actions.push(
		onPage
			? { key: 'pages', label: t('Pages…') }
			: linkOrNothing('pages', t('Pages…'), context.pagesUrl),
	)
	actions.push(
		onPage
			? { key: 'menu', label: t('Menu…') }
			: linkOrNothing('menu', t('Menu…'), context.pagesUrl),
	)
	actions.push(
		linkOrNothing(
			'designer',
			t('Open in the admin environment'),
			context.designerUrl,
		),
	)
	return actions.filter(Boolean)
}

/**
 * A link action, or nothing when the context carries no address for it.
 *
 * @param {string} key The action's key.
 * @param {string} label The action's label.
 * @param {string|null|undefined} href The address.
 * @return {{key: string, label: string, href: string}|null} The action.
 */
function linkOrNothing(key, label, href) {
	return href ? { key, label, href } : null
}

/** The query parameter that opens a page's edit mode once (REQ-PGW-005). */
export const EDIT_PARAMETER = 'cn_edit'

/**
 * Whether an address asks to open edit mode (`cn_edit=1`).
 *
 * @param {string} search The address's query string, such as `location.search`.
 * @return {boolean} True for `cn_edit=1`.
 */
export function asksForEditMode(search) {
	return new URLSearchParams(search || '').get(EDIT_PARAMETER) === '1'
}

/**
 * The address without `cn_edit`, so a reload does not open edit mode again.
 *
 * @param {string} href The full address.
 * @return {string} The same address without the parameter.
 */
export function withoutEditParameter(href) {
	const url = new URL(href)
	url.searchParams.delete(EDIT_PARAMETER)
	return url.toString()
}

/**
 * A site address that opens its page in edit mode (`cn_edit=1`).
 *
 * @param {string} href The page's address on the site.
 * @return {string} The address with the parameter.
 */
export function withEditParameter(href) {
	const [base, hash = ''] = String(href).split('#')
	const separator = base.includes('?') ? '&' : '?'
	return `${base}${separator}${EDIT_PARAMETER}=1${hash ? '#' + hash : ''}`
}
