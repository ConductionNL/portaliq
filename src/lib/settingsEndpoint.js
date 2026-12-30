/*!
 * SPDX-License-Identifier: EUPL-1.2
 * Copyright (C) 2026 Conduction B.V.
 */

/**
 * One admin settings route of a portal, read with GET and written with PUT,
 * shared by the settings widgets on the portal's page.
 *
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */

/**
 * The route's read and write over an injected transport.
 *
 * @param {object} deps The collaborators.
 * @param {(url: string) => Promise<{data: object}>} deps.get GETs JSON.
 * @param {(url: string, body: object) => Promise<{data: object}>} deps.put PUTs JSON.
 * @param {(path: string, params: object) => string} deps.url Builds an app url.
 * @param {object} route The route.
 * @param {string} route.path Its path, with `{slug}`.
 * @param {(error: string) => object} route.refused What a refused save answers, given the server's error code ('' when it named none).
 * @return {{read: (slug: string) => Promise<object>, write: (slug: string, body: object) => Promise<object>}} The route.
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
export function createSettingsEndpoint({ get, put, url }, { path, refused }) {
	return {
		/**
		 * @param {string} slug The portal slug.
		 * @return {Promise<{state: string, settings: object|null}>} `ready` with the settings, or `error` (no slug, or the read failed).
		 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
		 */
		async read(slug) {
			if (!slug) {
				return { state: 'error', settings: null }
			}
			try {
				const { data } = await get(url(path, { slug }))
				return { state: 'ready', settings: data }
			} catch {
				return { state: 'error', settings: null }
			}
		},

		/**
		 * @param {string} slug The portal slug.
		 * @param {object} body The body.
		 * @return {Promise<object>} `{outcome: 'saved', settings}`, or what `refused` makes of the error.
		 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
		 */
		async write(slug, body) {
			try {
				const { data } = await put(url(path, { slug }), body)
				return { outcome: 'saved', settings: data }
			} catch (error) {
				return refused(String(error?.response?.data?.error || ''))
			}
		},
	}
}
