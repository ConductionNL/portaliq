// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The admin settings' "Client environment users" section: the platform API
 * broker's address, token and timeout, the consent per environment and the
 * environment of each client organisation. Pure around an http client so a
 * plain node test can drive it.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
 */

/**
 * The form state from the server's answer. The token field starts empty: the
 * server says only whether one is stored.
 *
 * @param {object} data The server's answer.
 * @return {{brokerUrl: string, token: string, tokenSet: boolean, clearToken: boolean, timeout: string, environments: Array<{environment: string, consent: boolean}>, clients: Array<{organisation: string, environment: string}>}} The form.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
 */
export function settingsForm(data) {
	const rows = (list, map) => (Array.isArray(list) ? list.map(map) : [])

	return {
		brokerUrl: String(data?.brokerUrl || ''),
		token: '',
		tokenSet: data?.tokenSet === true,
		clearToken: false,
		timeout: String(data?.timeout || 10),
		environments: rows(data?.environments, (row) => ({
			environment: String(row.environment || ''),
			consent: row.consent === true,
		})),
		clients: rows(data?.clients, (row) => ({
			organisation: String(row.organisation || ''),
			environment: String(row.environment || ''),
		})),
	}
}

/**
 * The body of a save. An empty token is left out, so the stored one stays;
 * rows without a name are left out.
 *
 * @param {object} form The form state.
 * @return {object} The body.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
 */
export function settingsBody(form) {
	const body = {
		brokerUrl: form.brokerUrl.trim(),
		timeout: form.timeout.trim(),
		environments: form.environments
			.filter((row) => row.environment.trim() !== '')
			.map((row) => ({
				environment: row.environment.trim(),
				consent: row.consent === true,
			})),
		clients: form.clients
			.filter((row) => row.organisation.trim() !== '')
			.map((row) => ({
				organisation: row.organisation.trim(),
				environment: row.environment.trim(),
			})),
	}
	if (form.clearToken === true) {
		body.clearToken = true
	} else if (form.token.trim() !== '') {
		body.token = form.token.trim()
	}

	return body
}

/**
 * The fields the server refused, from a failed save; empty when it was not a refusal.
 *
 * @param {object} error The axios error.
 * @return {string[]} The refused field names.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
 */
export function refusedFields(error) {
	const refused =
		error?.response?.status === 400 ? error.response.data?.refused : null

	return Array.isArray(refused) ? refused.map(String) : []
}

/**
 * Load the settings.
 *
 * @param {{get: (url: string) => Promise<{data: object}>}} http The http client (axios).
 * @param {string} url The route.
 * @return {Promise<object>} The form.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
 */
export async function loadEnvironmentUsersSettings(http, url) {
	const { data } = await http.get(url)
	return settingsForm(data)
}

/**
 * Save the settings and answer the form as stored.
 *
 * @param {{put: (url: string, body: object) => Promise<{data: object}>}} http The http client (axios).
 * @param {string} url The route.
 * @param {object} form The form state.
 * @return {Promise<object>} The form as stored.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
 */
export async function saveEnvironmentUsersSettings(http, url, form) {
	const { data } = await http.put(url, settingsBody(form))
	return settingsForm(data)
}
