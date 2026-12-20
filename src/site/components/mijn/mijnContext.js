/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The signed-in visitor's data as the shell hands it to a Mijn omgeving
 * widget: `{api, contributions, nav, t, locale}`, or null signed out or
 * without the portal api, so a widget then reads nothing.
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-widget-block-on-the-overview-mounts-a-live-widget
 */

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
		api: page.api,
		contributions: Array.isArray(all) ? all : all?.contributions || [],
		nav: page.nav,
		t: page.t,
		locale: page.locale,
	}
}
