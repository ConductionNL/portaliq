/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * What the page editor hands the registry forms inside the shared dialog.
 *
 * `CnAddWidgetModal` mounts a registry form with the placement only, so the
 * editor provides the rest: the choices it loaded for select fields, the
 * public kinds for the source picker, the client for a bound form row, and a
 * field type the palette asked to add to the form being configured. A form
 * mounted without the editor (a dashboard, a test) reads null and keeps its
 * own props (pages-on-shared-widget-gallery REQ-PGW-002, task 3).
 */

/** The provide/inject key. */
export const WIDGET_FORM_CONTEXT = 'portaliqWidgetFormContext'

/**
 * The choices a form uses: its own when it was handed any, else the editor's.
 *
 * @param {object} own The form's `choices` prop.
 * @param {object|null} context The injected context.
 * @return {object} `{blocks, recordLists, reportCaseTypes}` or a part of it.
 */
export function choicesFrom(own, context) {
	if (own && Object.keys(own).length > 0) {
		return own
	}
	return context?.choices || {}
}

/**
 * The public kinds a form uses: its own when it was handed any, else the editor's.
 *
 * @param {Array<object>} own The form's `kinds` prop.
 * @param {object|null} context The injected context.
 * @return {Array<object>} The kinds.
 */
export function kindsFrom(own, context) {
	if (Array.isArray(own) && own.length > 0) {
		return own
	}
	return Array.isArray(context?.kinds) ? context.kinds : []
}

/**
 * Whether a newly placed widget opens its dialog at once: it has a form and
 * its defaults leave a required field empty, or (a `form`) name nowhere to
 * send to (REQ-PGW-002, the cancel rule).
 *
 * @param {object} placement The new placement, `{widgetKey, props}`.
 * @param {object} lookups The lookups.
 * @param {(key: string) => object|null} lookups.formFor The key's registry form.
 * @param {(key: string) => Array<object>} lookups.fieldsFor The key's fields.
 * @param {(fields: Array<object>, content: object) => Array<string>} lookups.missingRequired The empty required fields.
 * @param {(key: string, content: object) => boolean} [lookups.lacksDestination] Whether the content names nowhere to send to.
 * @return {boolean} True when the dialog opens.
 */
export function configuresOnAdd(
	placement,
	{ formFor, fieldsFor, missingRequired, lacksDestination },
) {
	if (!placement || !formFor(placement.widgetKey)) {
		return false
	}
	const content = placement.props || {}
	return (
		hasMissingRequired(placement.widgetKey, content, {
			fieldsFor,
			missingRequired,
		}) || isMissingDestination(lacksDestination, placement.widgetKey, content)
	)
}

/**
 * @param {string} widgetKey The widget.
 * @param {object} content Its content.
 * @param {{fieldsFor: Function, missingRequired: Function}} lookups The field lookups.
 * @return {boolean} Whether a required field is empty.
 */
function hasMissingRequired(widgetKey, content, { fieldsFor, missingRequired }) {
	return missingRequired(fieldsFor(widgetKey) || [], content).length > 0
}

/**
 * @param {Function|undefined} lacksDestination Tells whether a widget lacks its destination.
 * @param {string} widgetKey The widget.
 * @param {object} content Its content.
 * @return {boolean} Whether the check exists and says it lacks one.
 */
function isMissingDestination(lacksDestination, widgetKey, content) {
	return (
		typeof lacksDestination === 'function'
		&& lacksDestination(widgetKey, content)
	)
}
