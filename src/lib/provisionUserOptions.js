/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The options of ProvisionUserDialog: the published portals and the
 * Nextcloud users an admin picks from. Imports nothing, so
 * tests/provision-user.spec.mjs runs it as a plain node script.
 *
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */

/**
 * The option for a value: the listed one, else a typed one, else null.
 *
 * @param {string} value The stored id.
 * @param {Array<{id: string, label: string}>} options The listed options.
 * @return {{id: string, label: string}|null}
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
export function optionFor(value, options) {
	if (!value) {
		return null
	}
	return (
		(options || []).find((option) => option.id === value) || {
			id: value,
			label: value,
		}
	)
}

/**
 * The id an option stands for: a listed option's id, or a typed string.
 *
 * @param {object|string|null} option The chosen option.
 * @return {string}
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
export function optionValue(option) {
	const value =
		typeof option === 'object' && option !== null
			? (option.id ?? option.label)
			: option
	return String(value ?? '').trim()
}

/**
 * The published portals as options, from OpenRegister's portal list.
 *
 * @param {Array<object>} rows The portal objects.
 * @return {Array<{id: string, label: string}>}
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
export function portalOptionsOf(rows) {
	return (rows || [])
		.filter(
			(row) =>
				row
				&& row.slug
				&& (row.status === undefined || row.status === 'published'),
		)
		.map((row) => ({
			id: String(row.slug),
			label: String(row.title || row.slug),
		}))
}

/**
 * Nextcloud users as options, from the core autocomplete answer.
 *
 * @param {object} answer The OCS answer of /core/autocomplete/get.
 * @return {Array<{id: string, label: string}>}
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
export function userOptionsOf(answer) {
	const rows = answer?.ocs?.data || []
	return rows
		.filter(
			(row) =>
				row
				&& row.id
				&& (row.source === undefined || row.source === 'users'),
		)
		.map((row) => ({
			id: String(row.id),
			label:
				row.label && row.label !== row.id
					? `${row.label} (${row.id})`
					: String(row.id),
		}))
}
