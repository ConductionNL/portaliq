// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A collection block that declares `hideWhenEmpty` leaves the page while it
// has no rows to show, heading and empty text included: board
// wilgenboom/MijnOverzicht draws no "Wacht op de school" when the school
// decides nothing (site-school-blocks T12). While its rows load it stays, so
// the page does not jump.
//
// @spec openspec/changes/site-school-blocks/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-leave-the-page-while-it-is-empty

/**
 * Whether a block is left out of the page now.
 *
 * @param {object} item The page block (`kind`, `block`).
 * @param {{loading: boolean, rows: Array<object>}} state Whether its rows still load, and the rows it would show.
 * @return {boolean} True when it declares `hideWhenEmpty`, has loaded and shows no row.
 */
export function hiddenWhenEmpty(item, state) {
	return (
		item?.kind === 'table'
		&& item?.block?.hideWhenEmpty === true
		&& !state?.loading
		&& (Array.isArray(state?.rows) ? state.rows.length : 0) === 0
	)
}
