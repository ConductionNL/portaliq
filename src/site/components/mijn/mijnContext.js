/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * The signed-in visitor's data as the shell hands it to a Mijn omgeving
 * widget: `{api, contributions, nav, t, locale}`, or null signed out or
 * without the portal api, so a widget then reads nothing.
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-widget-block-on-the-overview-mounts-a-live-widget
 */

/**
 * What every contribution page drawn inside another page shares: the api,
 * the contributions as the server answered them, the menu, the translator
 * and the language.
 *
 * @param {object} page The page: `api`, `contributions`, `nav`, `t`, `locale`.
 * @return {{api: object, contributions: object, nav: Array<object>, t: Function, locale: string}} The context.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
 */
export function pageContextOf(page) {
	return {
		api: page.api,
		contributions: page.contributions,
		nav: page.nav,
		t: page.t,
		locale: page.locale,
	}
}

/**
 * @param {object} page The page: `session`, `api`, `contributions` (the
 *   server's answer, or its list), `nav`, `t` and `locale`.
 * @return {object|null} The context.
 */
export function mijnContextOf(page) {
	if (!page.session || !page.api) {
		return null
	}
	const all = page.contributions
	return {
		...pageContextOf(page),
		contributions: Array.isArray(all) ? all : all?.contributions || [],
	}
}
