/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A link list drawn as a side menu (boards conduction/PtTeam and
 * PtEnvironment: the "Instellingen" card left of the content). The author
 * marks the page the menu sits on with `current: true`; that link carries
 * aria-current="page" and the drawn bar. At most one link is current.
 */

/** The displays a link list knows; anything else draws `plain`. */
export const DISPLAYS = [
	'plain',
	'card',
	'tinted',
	'inverse',
	'accent',
	'grid',
	'side',
]

/**
 * @param {unknown} display The authored display.
 * @return {string} A known display, `plain` otherwise.
 */
export function linkListDisplay(display) {
	return DISPLAYS.includes(display) ? display : 'plain'
}

/**
 * Which of the links is the current page: the first one the author marked
 * with `current: true` (the boolean, not a string), -1 when none is.
 *
 * @param {unknown} links The authored links.
 * @return {number} The index of the current link, or -1.
 */
export function currentLinkIndex(links) {
	if (!Array.isArray(links)) {
		return -1
	}
	return links.findIndex((link) => Boolean(link) && link.current === true)
}
