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
 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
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
 * Whether a value names a placement: a string that is not empty.
 *
 * @param {unknown} widget The value.
 * @return {boolean} True for a placement id.
 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
 */
function isPlacementId(widget) {
	return typeof widget === 'string' && widget !== ''
}

/**
 * The target to use: the one given, else the window.
 *
 * @param {EventTarget|undefined} target The target given, or none.
 * @return {EventTarget|undefined} The target.
 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
 */
function eventTarget(target) {
	return target === undefined ? globalThis.window : target
}

/**
 * Announce a search field's query to the placement it narrows.
 *
 * @param {{widget: string, query: string, target?: EventTarget}} search The id of the placement to narrow, what the visitor typed, and where to announce it (the window by default).
 * @return {boolean} True when it was announced.
 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
 */
export function announceSearch({ widget, query, target }) {
	const on = eventTarget(target)
	if (!isPlacementId(widget) || !carriesEvents(on)) {
		return false
	}
	const text = typeof query === 'string' ? query : ''
	on.dispatchEvent(
		new CustomEvent(WIDGET_SEARCH_EVENT, { detail: { widget, query: text } }),
	)
	return true
}

/**
 * Listen for the queries addressed to one placement.
 *
 * @param {{widget: string, handler: (query: string) => void, target?: EventTarget}} listening The id of the placement that listens, the function called with each query for it, and where to listen (the window by default).
 * @return {() => void} Stops listening.
 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/client-documents-overview/spec.md#requirement-a-search-field-elsewhere-on-the-page-may-narrow-the-table-req-cdo-013
 */
export function listenForSearch({ widget, handler, target }) {
	const on = eventTarget(target)
	if (!isPlacementId(widget) || !carriesEvents(on)) {
		return () => {}
	}
	const listener = (event) => {
		if (event?.detail?.widget === widget) {
			handler(String(event.detail.query ?? ''))
		}
	}
	on.addEventListener(WIDGET_SEARCH_EVENT, listener)
	return () => on.removeEventListener(WIDGET_SEARCH_EVENT, listener)
}
