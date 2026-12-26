<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The availability of one of the visitor's own environments, on a CMS page
	(client-environment-status task 2, REQ-CES-004): the percentage over the
	last `days` days, one mark per day and each incident in the period with
	its date and duration. The rows are the visitor's own
	`clientEnvironmentAvailability` (stackiq), so another organisation's
	environment never shows (REQ-CES-001). A period without any figure and a
	failed read say "Not available right now." (REQ-CES-011). `summaryOnly`
	gives the overview tile's percentage. Signed out the widget shows a
	sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-availability" data-testid="nl-own-availability">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="figure !== null">
			<h2 v-if="label && display !== 'card'" class="utrecht-heading-2">
				{{ tr(label) }}
			</h2>
			<AvailabilityMarks
				:figure="percent(figure)"
				:marks="summaryOnly ? [] : marks"
				:incidents="summaryOnly ? [] : incidentItems"
				:marksLabel="tr('Availability per day')"
				:card="display === 'card'"
				:range="range">
				<template #heading>
					<h2 v-if="label" class="utrecht-heading-3">
						{{ tr(label) }}
					</h2>
				</template>
			</AvailabilityMarks>
		</template>
		<p
			v-else-if="failed || rows.length > 0"
			class="utrecht-paragraph"
			data-testid="nl-own-availability-failed">
			{{ tr('Not available right now.') }}
		</p>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph"
			data-testid="nl-own-availability-none">
			{{ tr('There is nothing to show here yet.') }}
		</p>
	</div>
</template>

<script>
import AvailabilityMarks from '../../components/mijn/AvailabilityMarks.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { dateLocale, longDate } from '../../components/mijn/dates.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import {
	dayMarks,
	incidentLines,
	percentFormat,
	periodDays,
	periodUptime,
	rowsByDay,
} from './availability.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
 */
export default {
	name: 'NlOwnAvailability',

	components: { AvailabilityMarks, SignInPrompt },

	mixins: [ownRows],

	props: {
		/** How many days the period covers, today included: 30 on the environment page, 90 on the overview tile. */
		days: { type: [Number, String], default: 30 },
		/** Show the percentage only, as the overview tile does. */
		summaryOnly: { type: Boolean, default: false },
		/** `card` draws the heading as board conduction/PtEnvironment does, at card-heading size; '' keeps the page heading. */
		display: { type: String, default: '' },
	},

	computed: {
		/**
		 * @return {string} The page's language.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
		 */
		pageLocale() {
			return this.mijn?.locale || this.locale
		},

		/**
		 * @return {Array<string>} The period's days, oldest first.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
		 */
		period() {
			// Taken again whenever the rows are read again.
			void this.rows
			return periodDays(this.days, new Date())
		},

		/**
		 * @return {Map<string, object>} The environment's rows by day.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-client-sees-only-the-environments-of-the-organisation-they-act-for-req-ces-001
		 */
		byDay() {
			return rowsByDay(this.rows, this.routeParam)
		},

		/**
		 * @return {number|null} The availability over the period.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
		 */
		figure() {
			return periodUptime(this.period, this.byDay)
		},

		/**
		 * @return {(value: number) => string} Formats a percentage.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
		 */
		percent() {
			return percentFormat(dateLocale(this.pageLocale))
		},

		/**
		 * @return {Array<object>} One mark per day.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
		 */
		marks() {
			return dayMarks(
				this.period,
				this.byDay,
				this.percent,
				(day) => longDate(day, this.pageLocale),
				this.tr,
			)
		},

		/**
		 * @return {{from: string, to: string, fromText: string, toText: string}|null} The period's first and last day, for the card.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
		 */
		range() {
			const days = this.period
			if (days.length === 0) {
				return null
			}
			const from = days[0]
			const to = days[days.length - 1]
			return {
				from,
				to,
				fromText: longDate(from, this.pageLocale),
				toText: longDate(to, this.pageLocale),
			}
		},

		/**
		 * @return {Array<{key: string, day: string, text: string}>} Each incident as a line.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
		 */
		incidentItems() {
			return incidentLines(
				{ days: this.period, byDay: this.byDay },
				{ dayText: (day) => longDate(day, this.pageLocale), tr: this.tr },
			)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		tr() {
			return mijnTranslator(this.mijn?.t || null, this.pageLocale)
		},
	},
}
</script>
