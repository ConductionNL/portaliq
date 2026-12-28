// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The read behind a `serviceLevels` block, built on the portal api's generic
 * `request` so the shared adapter does not grow (client-support-contract
 * REQ-CSP-004).
 *
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-one-records-service-levels-are-served-to-its-organisation
 */

/**
 * The address of one record's service levels.
 *
 * @param {{id: string, register: string, schema: string}} collection The manifest collection.
 * @param {string} id The record id.
 * @return {string} The path under the portal api.
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-one-records-service-levels-are-served-to-its-organisation
 */
export function serviceLevelsPath(collection, id) {
	const part = (value) => encodeURIComponent(String(value ?? ''))
	return `/collections/${part(collection.register)}/${part(collection.schema)}/${part(id)}/service-levels?collection=${part(collection.id)}`
}

/**
 * A reader in the shape the record blocks call: `fetchServiceLevels(collection, id)`
 * answers `{label, serviceLevels}`, or null when the collection declares none,
 * the record is not the subject's, or the figures could not be read.
 *
 * @param {{request?: Function}|null} api The portal api.
 * @return {{fetchServiceLevels: (collection: object, id: string) => Promise<object|null>}} The reader.
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-one-records-service-levels-are-served-to-its-organisation
 */
export function serviceLevelsReader(api) {
	return {
		async fetchServiceLevels(collection, id) {
			const answer = await api?.request?.(
				'GET',
				serviceLevelsPath(collection, id),
			)
			const body = answer?.ok ? answer.json : null
			return Array.isArray(body?.serviceLevels) ? body : null
		},
	}
}
