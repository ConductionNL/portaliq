/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A search field that narrows another widget on the same page (board
 * conduction/PtDocuments: 'Zoek op naam of factuurnummer' in the head band
 * narrows the Alle documenten table further down).
 *
 * The field and the list are two placements of the grid, so neither is the
 * other's parent. The field announces its query on the window, addressed to
 * the id of the placement it narrows; the list listens for its own id.
 */

/** The event a search field announces its query with. */
export const WIDGET_SEARCH_EVENT = 'portaliq:widget-search'

/**
 * Whether a target can carry events.
 *
 * @param {object|null|undefined} target The event target.
 * @return {boolean} True when it has the three event methods.
 * @spec openspec/changes/documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
 */
function carriesEvents(target) {
	return (
		Boolean(target)
		&& typeof target.addEventListener === 'function'
		&& typeof target.removeEventListener === 'function'
		&& typeof target.dispatchEvent === 'function'
		&& typeof CustomEvent === 'function'
	)
}

/**
 * Announce a search field's query to the placement it narrows.
 *
 * @param {string} widget The id of the placement to narrow.
 * @param {string} query What the visitor typed.
 * @param {EventTarget} [target] Where to announce it; the window by default.
 * @return {boolean} True when it was announced.
 * @spec openspec/changes/documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
 */
export function announceSearch(widget, query, target = globalThis.window) {
	if (typeof widget !== 'string' || widget === '' || !carriesEvents(target)) {
		return false
	}
	target.dispatchEvent(
		new CustomEvent(WIDGET_SEARCH_EVENT, {
			detail: { widget, query: typeof query === 'string' ? query : '' },
		}),
	)
	return true
}

/**
 * Listen for the queries addressed to one placement.
 *
 * @param {string} widget The id of the placement that listens.
 * @param {(query: string) => void} handler Called with each query for it.
 * @param {EventTarget} [target] Where to listen; the window by default.
 * @return {() => void} Stops listening.
 * @spec openspec/changes/documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
 */
export function listenForSearch(widget, handler, target = globalThis.window) {
	if (typeof widget !== 'string' || widget === '' || !carriesEvents(target)) {
		return () => {}
	}
	const listener = (event) => {
		if (event?.detail?.widget === widget) {
			handler(String(event.detail.query ?? ''))
		}
	}
	target.addEventListener(WIDGET_SEARCH_EVENT, listener)
	return () => target.removeEventListener(WIDGET_SEARCH_EVENT, listener)
}
