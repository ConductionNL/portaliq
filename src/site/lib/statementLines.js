// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The lines of the accessibility statement page, turned from the server's
// answer. Kept apart from accessibilityStatement.js so that it loads with the
// lazy page and not in the site entry (the entry has a size budget).
//
// Imports nothing, so tests/site-accessibility-statement.spec.mjs runs it as node.
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002

/** The national model's words per status. */
const STATUS_WORDS = {
	A: 'Status A: this website fully meets the requirements.',
	B: 'Status B: this website partly meets the requirements.',
	C: 'Status C: first measures have been taken to meet the requirements.',
	D: 'Status D: no measures have been taken yet to meet the requirements.',
}

/**
 * The lines of the page, in the visitor's language.
 *
 * @param {object|null} statement The server's statement.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @param {(iso: string) => string} formatDate Writes a date for the visitor.
 * @return {object} `{status, automated, evidence, audit, issues, notMeasured, registerUrl, contact}`.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-status-never-goes-beyond-the-evidence-req-sas-003
 */
export function statementLines(statement, t, formatDate) {
	const value = statement || {}
	return {
		status: statusLine(value, t),
		automated: automatedLine(value, t),
		auditExpired: value.auditExpired
			? t('The last audit is older than three years and no longer counts.')
			: '',
		evidence: evidenceLine(value.measurement || null, t, formatDate),
		...auditLines(value.audit || null, { t, formatDate }),
		issues: (value.issues || []).map((issue) => issueLine(issue, t)),
		notMeasured: (value.notMeasured || []).map((page) => ({
			url: String(page.url || ''),
			reason: String(page.reason || ''),
		})),
		registerUrl: String(value.registerUrl || ''),
		contact: contactLine(value.contact),
	}
}

/**
 * The status in the national model's words, or that there is none yet.
 *
 * @param {object} value The server's statement.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {string}
 */
function statusLine(value, t) {
	return STATUS_WORDS[value.status]
		? t(STATUS_WORDS[value.status])
		: t('This website has not been measured yet, so it has no status.')
}

/**
 * Who audited the site and when, and the link to the report; both '' without an audit.
 *
 * @param {object|null} audit The server's audit.
 * @param {{t: (key: string, vars?: object) => string, formatDate: (iso: string) => string}} words The translator and the date writer for the visitor.
 * @return {{audit: string, auditReport: string}}
 */
function auditLines(audit, words) {
	if (!audit) {
		return { audit: '', auditReport: '' }
	}
	return {
		audit: words.t('Audited by {party} on {date}.', {
			party: audit.party,
			date: words.formatDate(audit.date),
		}),
		auditReport: String(audit.reportUrl || ''),
	}
}

/**
 * The contact address and phone number, each '' when missing.
 *
 * @param {object|undefined} contact The server's contact.
 * @return {{email: string, phone: string}}
 */
function contactLine(contact) {
	return {
		email: String(contact?.email || ''),
		phone: String(contact?.phone || ''),
	}
}

/**
 * The warning that the status rests on an automated measurement only, or ''.
 *
 * @param {object} value The server's statement.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {string}
 */
function automatedLine(value, t) {
	return value.automatedOnly !== false
		? t(
				"This status rests on the portal's own automated measurement. An automated check does not prove that the website meets the requirements. Only an independent audit can.",
			)
		: ''
}

/**
 * The sentence describing the automated measurement, or ''.
 *
 * @param {object|null} measurement The measurement.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @param {(iso: string) => string} formatDate Writes a date for the visitor.
 * @return {string}
 */
function evidenceLine(measurement, t, formatDate) {
	if (!measurement) {
		return ''
	}
	return t(
		'Measured on {date} with axe-core {version}: {measured} pages measured, {skipped} pages could not be measured.',
		{
			date: formatDate(measurement.measuredAt),
			version: measurement.axeVersion || '',
			measured: measurement.pagesMeasured || 0,
			skipped: measurement.pagesNotMeasured || 0,
		},
	)
}

/**
 * One open issue as the page lists it.
 *
 * @param {object} issue The issue.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {{rule: string, sentence: string, detail: string, helpUrl: string}}
 */
function issueLine(issue, t) {
	return {
		rule: textOf(issue.rule),
		sentence: textOf(issue.sentence || issue.rule),
		detail: t('{impact}, on {pages} pages', {
			impact: t(impactWord(issue.impact)),
			pages: issue.pages || 0,
		}),
		helpUrl: textOf(issue.helpUrl),
	}
}

/**
 * @param {unknown} value A value.
 * @return {string} The value as text, '' when it is falsy.
 */
function textOf(value) {
	return String(value || '')
}

/**
 * The word for an impact, as a translation key.
 *
 * @param {string} impact axe-core's impact.
 * @return {string}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002
 */
function impactWord(impact) {
	return (
		{
			critical: 'Critical',
			serious: 'Serious',
			moderate: 'Moderate',
			minor: 'Minor',
		}[impact] || 'Unknown impact'
	)
}
