<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- SPDX-FileCopyrightText: 2026 Conduction B.V. -->

<!--
  TrafficKpi: one headline number of the Traffic page as its own KPI card
  (portal-traffic-kpi-cards). The four used to sit together inside the
  overview card.

  It reads the shared report store, so it follows the portal, period and
  segment chosen on the overview. It carries no period picker of its own:
  the page has one period, and a second control would read as a second
  period. An unmeasured portal reads "Not measured" and a measured portal
  without records reads "No traffic recorded yet", never a zero.

  The manifest supplies `metric` (a key of the summary totals), `label`,
  `variant` and `testId`.

  @spec openspec/specs/portal-traffic-kpi-cards/spec.md#requirement-the-traffic-page-must-show-its-four-headline-numbers-as-kpi-cards
-->
<template>
	<CnStatsBlock
		:title="title"
		:count="count"
		:countLabel="rangeLabel"
		:emptyLabel="emptyLabel"
		:showZeroCount="showZero"
		:loading="loading"
		:variant="content.variant || 'default'"
		:data-testid="content.testId || null" />
</template>

<script>
import { CnStatsBlock } from '@conduction/nextcloud-vue'
import trafficWidgetMixin from './trafficWidgetMixin.js'

export default {
	name: 'TrafficKpi',

	components: {
		CnStatsBlock,
	},

	mixins: [trafficWidgetMixin],

	props: {
		/** The widget's manifest content. */
		content: {
			type: Object,
			default: () => ({}),
		},
	},

	computed: {
		/**
		 * The manifest label in the reader's language.
		 *
		 * @spec openspec/specs/portal-traffic-kpi-cards/spec.md#requirement-the-traffic-page-must-show-its-four-headline-numbers-as-kpi-cards
		 * @return {string} The title.
		 */
		title() {
			return this.content.label ? this.t('portaliq', this.content.label) : ''
		},

		/**
		 * The metric's total for the selection, or 0 while there is none.
		 *
		 * @spec openspec/specs/portal-traffic-kpi-cards/spec.md#requirement-the-traffic-page-must-show-its-four-headline-numbers-as-kpi-cards
		 * @return {number} The total.
		 */
		count() {
			if (this.emptyState !== '') {
				return 0
			}
			return Number(this.summary.totals[this.content.metric]) || 0
		},

		/**
		 * Whether a total of 0 is drawn as a number: only once the report has
		 * loaded and has records. While it loads the card shows its loading
		 * state, because the library draws a 0 count before its loading state
		 * and a 0 that is not yet known is a wrong number, not an empty one.
		 *
		 * @spec openspec/specs/portal-traffic-kpi-cards/spec.md#requirement-the-traffic-page-must-show-its-four-headline-numbers-as-kpi-cards
		 * @return {boolean} True when a 0 total is a measured 0.
		 */
		showZero() {
			return !this.loading && this.emptyState === ''
		},

		/**
		 * What the card says instead of a number.
		 *
		 * @spec openspec/specs/portal-traffic-kpi-cards/spec.md#requirement-the-traffic-page-must-show-its-four-headline-numbers-as-kpi-cards
		 * @return {string} The label.
		 */
		emptyLabel() {
			if (this.emptyState === 'no-data') {
				return this.t('portaliq', 'No traffic recorded yet')
			}
			return this.t('portaliq', 'Not measured')
		},
	},
}
</script>
