// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Whether a page draws its "for whom" switcher. A page listed once per
// record in the resident menu (`perRecord`) has its switcher there already:
// board wilgenboom/Detail opens Vera's page under "Mijn kinderen" with no
// second list of the children above it (site-school-blocks T12).
//
// @spec openspec/changes/site-school-blocks/specs/portal-contribution-contract/spec.md#requirement-a-per-record-page-draws-no-switcher-of-its-own

/**
 * Whether the page shows the record switcher.
 *
 * @param {object|null} page The page on screen.
 * @param {Array<object>} rows The records it switches between.
 * @return {boolean}
 */
export function showsRecordSwitcher(page, rows) {
	return (
		Boolean(page?.records)
		&& !page?.perRecord
		&& Array.isArray(rows)
		&& rows.length > 0
	)
}
