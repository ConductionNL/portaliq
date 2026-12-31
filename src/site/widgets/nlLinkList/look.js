/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * How a link list's heading and links look (board conduction/PtDocuments,
 * "Mappen": a small uppercase eyebrow over the list, a folder icon before each
 * folder and a note under the list after a rule). No Vue, so node tests it.
 *
 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-its-heading-as-an-eyebrow-an-icon-before-each-link-and-a-note-under-its-links
 */

/** The heading looks a list may ask for; the first is the default. */
export const HEADING_LOOKS = ['heading', 'eyebrow']

/** The icons a list may put before each link, as 24 by 24 paths. */
export const LINK_ICONS = {
	folder: 'M10,4H4C2.89,4 2,4.89 2,6V18A2,2 0 0,0 4,20H20A2,2 0 0,0 22,18V8C22,6.89 21.1,6 20,6H12L10,4Z',
}

/**
 * The heading look to draw: one of HEADING_LOOKS, else the plain heading.
 *
 * @param {unknown} look The widget's `headingLook`.
 * @return {string} 'heading' or 'eyebrow'.
 */
export function headingLook(look) {
	return HEADING_LOOKS.includes(look) ? look : HEADING_LOOKS[0]
}

/**
 * The path of the icon before each link, or '' for no icon.
 *
 * @param {unknown} name The widget's `linkIcon`, such as 'folder'.
 * @return {string} The SVG path, or '' when the name is not a known icon.
 */
export function linkIconPath(name) {
	if (typeof name !== 'string' || !Object.hasOwn(LINK_ICONS, name)) {
		return ''
	}
	return LINK_ICONS[name]
}
