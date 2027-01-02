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
 * One entry of a list field as a trimmed lower-case string: an object entry
 * contributes its `id`, `appId` or `value`. Empty when there is none.
 *
 * @param {*} entry One entry of the field.
 * @return {string} The value, or an empty string.
 */
function entryValue(entry) {
	const value = pickValue(entry)
	return typeof value === 'string' ? value.trim().toLowerCase() : ''
}

/**
 * The string an entry stands for: itself, or the `id`, `appId` or `value` of an object.
 *
 * @param {*} entry One entry of the field.
 * @return {*} The raw value.
 */
function pickValue(entry) {
	if (entry === null || typeof entry !== 'object') {
		return entry
	}
	return entry.id ?? entry.appId ?? entry.value
}

/**
 * The entries one row holds in a field: the items of a list, or the one value.
 *
 * @param {object|null} row One of the client's rows.
 * @param {string} field The row field naming what is installed.
 * @return {Array<*>} The entries.
 */
function entriesOf(row, field) {
	const raw = row !== null && typeof row === 'object' ? row[field] : undefined
	return Array.isArray(raw) ? raw : [raw]
}

/**
 * The values a row field holds, as strings: a list field contributes each
 * entry, a text field its one value, and an object entry its `id`, `appId` or `value`.
 *
 * @param {Array<object>|null} rows The client's own rows.
 * @param {string} field The row field naming what is installed.
 * @return {Set<string>} The installed values.
 */
export function installedValues(rows, field) {
	const list = Array.isArray(rows) ? rows : []
	const values = list.flatMap((row) => entriesOf(row, field)).map(entryValue)
	return new Set(values.filter((value) => value !== ''))
}

/**
 * The static options of one form field, or null when it has none.
 *
 * @param {object|null} action The contribution's action.
 * @param {string} field The form field.
 * @return {Array<object>|null} The options.
 */
function staticOptions(action, field) {
	const provider = action?.optionsProviders?.[field]
	if (provider?.type !== 'static') {
		return null
	}
	return Array.isArray(provider.options) ? provider.options : null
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
	const options = staticOptions(action, field)
	if (options === null || installed.size === 0) {
		return action
	}
	const marked = options.map((option) =>
		installed.has(String(option && option.value).toLowerCase())
			? { ...option, disabled: true }
			: option,
	)
	const provider = action.optionsProviders[field]
	return {
		...action,
		optionsProviders: {
			...action.optionsProviders,
			[field]: { ...provider, options: marked },
		},
	}
}
