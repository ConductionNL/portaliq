// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The route of a survey answered by link (`/enquete/<anchor>`), apart from the
// rest of surveyAnswer.js (which re-exports it): the site's shell reads it on
// every route, the survey page and its form load only on this one
// (public-bundle-budget).
//
// Imports nothing, so tests/site-survey-answer.spec.mjs runs it as node.
//
// @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001

/** The in-site route prefix of a survey answered by link. */
export const SURVEY_ROUTE = '/enquete'

/** An anchor as OpenRegister makes it: 43 letters and digits; a little slack either way. */
export const SURVEY_ANCHOR = /^[A-Za-z0-9]{20,128}$/

/**
 * Whether a route is a survey route, with or without a valid anchor.
 *
 * @param {string} route The in-site route.
 * @return {boolean}
 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
 */
export function isSurveyRoute(route) {
	const value = String(route || '')
	return value === SURVEY_ROUTE || value.startsWith(`${SURVEY_ROUTE}/`)
}

/**
 * The anchor a survey route carries, or '' when it carries none OpenRegister
 * could have made.
 *
 * @param {string} route The in-site route.
 * @return {string}
 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
 */
export function surveyAnchor(route) {
	if (!isSurveyRoute(route)) {
		return ''
	}
	const anchor = String(route)
		.slice(SURVEY_ROUTE.length + 1)
		.replace(/\/$/, '')
	return SURVEY_ANCHOR.test(anchor) ? anchor : ''
}
