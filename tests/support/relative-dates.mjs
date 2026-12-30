// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// relative-dates.mjs: the example-site news as ExampleSiteCatalogue hands it
// out, for the schema checks that read the raw site files.

/**
 * The news as the catalogue hands it out: ExampleSiteRelativeDates turns an
 * exact `{{date:N}}` or `{{datetime:N HH:MM}}` into a date N days from today,
 * so the schema sees a real date, never the placeholder.
 *
 * @param {*} value A news item or one of its values.
 * @return {*} The value with every exact placeholder resolved.
 */
export function resolveRelativeDates(value) {
	if (Array.isArray(value)) {
		return value.map(resolveRelativeDates)
	}
	if (value && typeof value === 'object') {
		return Object.fromEntries(
			Object.entries(value).map(([key, item]) => [
				key,
				resolveRelativeDates(item),
			]),
		)
	}
	const match =
		typeof value === 'string'
		&& /^\{\{(date|datetime):([+-]?\d{1,4})(?: ([01]\d|2[0-3]):([0-5]\d))?\}\}$/.exec(
			value,
		)
	if (!match || (match[1] === 'datetime' && match[3] === undefined)) {
		return value
	}
	const day = new Date()
	day.setUTCHours(0, 0, 0, 0)
	day.setUTCDate(day.getUTCDate() + Number(match[2]))
	if (match[1] === 'date') {
		return day.toISOString().slice(0, 10)
	}
	day.setUTCHours(Number(match[3]), Number(match[4]))
	return day.toISOString()
}
