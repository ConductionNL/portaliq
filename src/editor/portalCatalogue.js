/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The cards and kinds of the shared widget picker on a portal page
 * (pages-on-shared-widget-gallery D4; REQ-SNW-001, board
 * portaliq/PtSiteWidgetGallery). One builder for both hosts, the admin
 * designer and the portal edit mode (REQ-PIE-002).
 *
 * The cards come from the shared registry through nextcloud-vue's
 * `widgetCatalogue`. Whether a card can be placed is the public renderer's
 * answer, `publicWidgetKeys()`, not the registry's surfaces: a library type
 * the visitor's page mounts is placeable even when the library lists it for
 * other surfaces. Every other card is shown greyed with "Niet op een
 * openbare pagina" after the available ones, never hidden. A card's name and
 * description are English source strings, read in the editor's language
 * through the translator the host hands in.
 */

import { translate as t } from '@nextcloud/l10n'
import { PALETTE_GROUPS } from '../lib/widgetPalette.js'

/** The surface portal pages register their widgets for. */
export const PORTAL_PAGE_SURFACE = 'portal-page'

/** The Mijn omgeving pages' surface: its blocks show greyed on a public page. */
export const PORTAL_MIJN_SURFACE = 'portal-mijn'

/**
 * The picker's kinds after Alles, in the board's order: Inhoud, Navigatie,
 * Formulieren, Terugkoppeling, Mijn omgeving, Opmaak.
 *
 * @return {Array<{id: string, label: string}>} The kinds.
 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-the-palette-must-group-widgets-and-let-an-editor-search-them-req-snw-001
 */
export function portalKinds() {
	// The board's Dutch group names, as the palette showed them.
	return PALETTE_GROUPS.map((group) => ({ id: group.group, label: group.label }))
}

/**
 * Every surface any registered type lists, so the library returns every type
 * with a form and this builder decides which can be placed.
 *
 * @param {Record<string, object>} registry The shared widget registry.
 * @return {Array<string>} The surfaces besides the portal page's.
 */
function otherSurfaces(registry) {
	const surfaces = new Set([PORTAL_MIJN_SURFACE])
	for (const entry of Object.values(registry || {})) {
		for (const surface of Array.isArray(entry?.surfaces) ? entry.surfaces : []) {
			surfaces.add(String(surface))
		}
	}
	surfaces.delete(PORTAL_PAGE_SURFACE)
	return [...surfaces]
}

/**
 * A picker card with its name and description in the editor's language.
 *
 * @param {object} card A card as `widgetCatalogue` builds it (`title`, `line`).
 * @param {(key: string) => string} translate The translator.
 * @return {object} The card, translated.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-widget-pickers-cards-read-in-the-editors-language
 */
export function translatedCard(card, translate) {
	return {
		...card,
		title: translate(String(card.title || '')),
		line: card.line ? translate(String(card.line)) : '',
	}
}

/**
 * The picker's cards for a public portal page.
 *
 * @param {object} input What to build from.
 * @param {function(object): Array<object>} input.catalogue nextcloud-vue's `widgetCatalogue`.
 * @param {Record<string, object>} input.registry The shared widget registry.
 * @param {Array<string>} input.publicKeys The keys the public renderer mounts.
 * @param {(key: string) => string} [input.translate] Reads a card's name and description in the editor's language; as written without one.
 * @return {Array<object>} The cards, placeable first, then the greyed ones.
 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-the-palette-must-mark-widgets-that-cannot-render-on-a-public-page
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-widget-pickers-cards-read-in-the-editors-language
 */
export function portalCatalogue({ catalogue, registry, publicKeys, translate = (key) => key }) {
	const mounted = new Set(publicKeys || [])
	const reason = t('portaliq', 'Not on a public page')
	const cards = catalogue({
		surface: PORTAL_PAGE_SURFACE,
		host: 'public',
		alsoFrom: otherSurfaces(registry),
	})
	const available = []
	const greyed = []
	for (const card of cards) {
		const rest = translatedCard(card, translate)
		delete rest.unavailable
		if (mounted.has(card.type)) {
			available.push(rest)
		} else {
			greyed.push({ ...rest, unavailable: { reason } })
		}
	}
	return [...available, ...greyed]
}
