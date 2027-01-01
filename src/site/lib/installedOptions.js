// SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Options a client already has cannot be picked again (client-plan-order
// REQ-CPO-007): an app request form reads the apps in the client's
// environment and marks those options disabled, so nobody asks for
// something that is installed. Plain functions without Vue, so node tests them.
//
// @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-client-asks-for-an-app-an-extra-environment-or-more-room-req-cpo-007

/**
 * The values a row field holds, as strings: a list field contributes each
 * entry, a text field its one value, and an object entry its `id`, `appId` or `value`.
 *
 * @param {Array<object>|null} rows The client's own rows.
 * @param {string} field The row field naming what is installed.
 * @return {Set<string>} The installed values.
 */
export function installedValues(rows, field) {
	const found = new Set()
	for (const row of Array.isArray(rows) ? rows : []) {
		const raw = row && typeof row === 'object' ? row[field] : undefined
		for (const entry of Array.isArray(raw) ? raw : [raw]) {
			const value = entry && typeof entry === 'object' ? (entry.id ?? entry.appId ?? entry.value) : entry
			if (typeof value === 'string' && value.trim() !== '') {
				found.add(value.trim().toLowerCase())
			}
		}
	}
	return found
}

/**
 * The action with every static option of one field that is already installed
 * marked `disabled`. An option keeps its place and words; the action itself
 * is not changed when nothing is installed or the field has no static options.
 *
 * @param {object|null} action The contribution's action.
 * @param {{field: string, installed: Set<string>}} source The field and what is installed.
 * @return {object|null} The action to draw.
 */
export function withInstalledDisabled(action, source) {
	const { field, installed } = source
	const provider = action && action.optionsProviders ? action.optionsProviders[field] : null
	if (!provider || provider.type !== 'static' || !Array.isArray(provider.options) || installed.size === 0) {
		return action
	}
	const options = provider.options.map((option) =>
		installed.has(String(option && option.value).toLowerCase()) ? { ...option, disabled: true } : option,
	)
	return { ...action, optionsProviders: { ...action.optionsProviders, [field]: { ...provider, options } } }
}
