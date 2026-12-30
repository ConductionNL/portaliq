/*!
 * SPDX-License-Identifier: EUPL-1.2
 * Copyright (C) 2026 Conduction B.V.
 */

/**
 * The operator's client sign-in links: per client organisation its identity
 * provider, e-mail domain and since when, read by the client's team page
 * (portaliq#5772). Saved through ClientSignInSettingsController, which only
 * a portal administrator may call.
 *
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */

/** The errors the server answers for a field it refuses. */
export const FIELD_ERRORS = [
	'invalid_client',
	'invalid_provider',
	'invalid_domain',
	'invalid_since',
]

/**
 * The body of one save: the link, or with `remove` an empty provider.
 *
 * @param {{clientOrganisation?: string, provider?: string, domain?: string, since?: string}} link The link.
 * @param {boolean} [remove] Whether the link is removed.
 * @return {{clientOrganisation: string, provider: string, domain: string, since: string}} The body.
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
export function linkBody(link, remove = false) {
	return {
		clientOrganisation: trimmed(link?.clientOrganisation),
		provider: remove ? '' : trimmed(link?.provider),
		domain: remove ? '' : trimmed(link?.domain),
		since: remove ? '' : trimmed(link?.since),
	}
}

/**
 * @param {unknown} value A value.
 * @return {string} It as trimmed text.
 */
function trimmed(value) {
	return String(value || '').trim()
}

/**
 * The api over a transport.
 *
 * @param {{get: (url: string) => Promise<{data: object}>, put: (url: string, body: object) => Promise<{data: object}>, url: (path: string, params: object) => string}} transport The transport.
 * @return {{load: (slug: string) => Promise<object>, save: (slug: string, body: object) => Promise<object>}} The api.
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
export function createPortalClientSignin({ get, put, url }) {
	const path = (slug) => url('/api/portals/{slug}/client-signin', { slug })
	return {
		/**
		 * Every client organisation's link of the portal's operator.
		 *
		 * @param {string} slug The portal slug.
		 * @return {Promise<{state: string, settings: object|null}>} `ready` with the links, or `error`.
		 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
		 */
		async load(slug) {
			if (!slug) {
				return { state: 'error', settings: null }
			}
			try {
				const { data } = await get(path(slug))
				return { state: 'ready', settings: data }
			} catch {
				return { state: 'error', settings: null }
			}
		},

		/**
		 * Set or remove one client organisation's link.
		 *
		 * @param {string} slug The portal slug.
		 * @param {object} body The link, as `linkBody` makes it.
		 * @return {Promise<object>} `saved` with the links, `invalid` with the refused field, or `failed`.
		 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
		 */
		async save(slug, body) {
			try {
				const { data } = await put(path(slug), body)
				return { outcome: 'saved', settings: data }
			} catch (error) {
				const code = error?.response?.data?.error
				return FIELD_ERRORS.includes(code)
					? { outcome: 'invalid', field: code }
					: { outcome: 'failed' }
			}
		},
	}
}
