// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The frame around a contribution page's parts: on a page with a published
// grid a 12-column CSS grid (no GridStack), otherwise nothing at all, so an
// unconverted page keeps exactly the markup it had (mijn-pages-on-grid
// REQ-MPG-003).
//
// @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-an-unconverted-page-must-render-through-blocklayout-a-converted-one-through-its-grid-req-mpg-003

import { h } from 'vue'

export default {
	name: 'PartsFrame',

	props: {
		/** Whether the page draws on its grid. */
		grid: { type: Boolean, default: false },
	},

	render() {
		const parts = this.$slots.default ? this.$slots.default() : []
		if (!this.grid) {
			return parts
		}
		return h('div', { class: 'pq-contribution-page__grid', 'data-testid': 'contribution-page-grid' }, parts)
	},
}
