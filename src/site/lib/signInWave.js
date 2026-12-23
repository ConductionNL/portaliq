// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.

/**
 * Where the sign-in's hex wave beats from and what its origin cell holds.
 *
 * In the full-bleed layout the set's light emblem IS the origin cell, the
 * way thematiq's workplace login draws it (change login-hex-wave): the wave
 * leaves that cell out and nextcloud-vue's mountHexWave puts the emblem in
 * its place, so size, position and margins follow the grid at every width.
 * The origin comes from the stylesheet (--pq-signin-wave-origin-x/-y on
 * .pq-signin--full-bleed), so the wordmark beside it and the cell share one
 * source; the emblem is the set's --nldesign-emblem-inverse-url.
 *
 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-split-sign-in-may-fill-the-page-with-its-panel
 */

/** Under this width the narrow origin applies, as on the workplace login. */
export const NARROW = '(max-width: 719px)'

/** The workplace login's origin cell (thematiq token set conduction-new, hex_wave). */
export const FULL_BLEED_ORIGIN = { originX: '100px', originY: '84px' }

/** The wave's origin in a half panel: high on the left. */
export const PANEL_ORIGIN = { originX: '18%', originY: '16%' }

/**
 * The address inside a CSS `url(...)` value, or '' for none.
 *
 * @param {string} value A custom property's value, such as `url("/a.svg")`.
 * @return {string} The address.
 */
export function cssUrl(value) {
	const match = /url\(\s*(['"]?)(.*?)\1\s*\)/.exec(String(value || ''))
	return match ? match[2].trim() : ''
}

/**
 * A custom property of an element, trimmed, or '' when it has none.
 *
 * @param {CSSStyleDeclaration|null} style The element's computed style.
 * @param {string} name The property.
 * @return {string} Its value.
 */
function prop(style, name) {
	return style && typeof style.getPropertyValue === 'function'
		? String(style.getPropertyValue(name) || '').trim()
		: ''
}

/**
 * The options for mountHexWave: origin, and in the full-bleed layout the
 * emblem in the origin cell.
 *
 * @param {CSSStyleDeclaration|null} style The sign-in's computed style.
 * @param {boolean} fullBleed Whether the page is the full-bleed layout.
 * @return {{originX: string, originY: string, emblem?: string}} The options.
 */
export function waveOptions(style, fullBleed) {
	if (!fullBleed) {
		return { ...PANEL_ORIGIN }
	}
	return {
		originX:
			prop(style, '--pq-signin-wave-origin-x') || FULL_BLEED_ORIGIN.originX,
		originY:
			prop(style, '--pq-signin-wave-origin-y') || FULL_BLEED_ORIGIN.originY,
		emblem: cssUrl(prop(style, '--nldesign-emblem-inverse-url')),
	}
}
