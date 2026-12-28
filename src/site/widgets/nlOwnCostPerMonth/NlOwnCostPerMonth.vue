<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The visitor's own invoices summed per month of a year, as bars with the
	same figures in a table, and the year's total (client-support-contract
	task 7, REQ-CSP-007). The rows come from the visitor's own collection
	through the shell's subject-scoped read; signed out the widget shows a
	sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-cost" data-testid="nl-own-cost-per-month">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="years.length > 0">
			<WidgetHeading :label="label" :labels="labels" :language="language" />
			<p class="utrecht-paragraph" data-testid="nl-own-cost-total">
				<strong>{{ year }}</strong
				>: {{ money(summary.total) }}
			</p>
			<ul v-if="years.length > 1" class="pq-cost__years">
				<li v-for="item in years" :key="item">
					<button
						type="button"
						class="utrecht-button utrecht-button--secondary-action"
						:aria-pressed="item === year ? 'true' : 'false'"
						@click="picked = item">
						{{ item }}
					</button>
				</li>
			</ul>
			<ol class="pq-cost__bars" aria-hidden="true">
				<li
					v-for="entry in summary.months"
					:key="entry.month"
					class="pq-cost__bar">
					<span
						class="pq-cost__fill"
						:style="{ blockSize: `${share(entry.total)}%` }" />
					<span class="pq-cost__month">{{
						monthName(entry.month, 'narrow')
					}}</span>
				</li>
			</ol>
			<table class="utrecht-table" data-testid="nl-own-cost-table">
				<caption class="utrecht-table__caption">
					{{
						year
					}}
				</caption>
				<thead>
					<tr>
						<th scope="col">{{ monthHeading }}</th>
						<th scope="col">{{ totalHeading }}</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="entry in summary.months" :key="entry.month">
						<th scope="row">{{ monthName(entry.month, 'long') }}</th>
						<td>{{ money(entry.total) }}</td>
					</tr>
				</tbody>
			</table>
		</template>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-cost-failed">
			{{ tr('Not available right now.') }}
		</p>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph"
			data-testid="nl-own-cost-none">
			{{ tr('There is nothing to show here yet.') }}
		</p>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import WidgetHeading from '../WidgetHeading.vue'
import { textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRowsMixin from '../ownRowsMixin.js'
import { costPerMonth, invoiceYears } from './costPerMonth.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export default {
	name: 'NlOwnCostPerMonth',

	components: { SignInPrompt, WidgetHeading },

	mixins: [ownRowsMixin],

	props: {
		/** The invoice field holding the date. */
		dateField: { type: String, default: 'invoiceDate' },
		/** The invoice field holding the amount without VAT. */
		amountField: { type: String, default: 'netAmount' },
		/** The currency code the amounts are shown in. */
		currency: { type: String, default: 'EUR' },
	},

	/**
	 * @return {{picked: number|null}} The year the visitor picked, none at first.
	 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
	 */
	data() {
		return { picked: null }
	},

	computed: {
		/**
		 * @return {string} The page language.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		language() {
			return textLanguage(this.mijn?.locale || this.locale, MIJN_LANGUAGES)
		},

		/**
		 * @return {Array<number>} The years the invoices fall in, newest first.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		years() {
			return invoiceYears(this.rows, this.dateField)
		},

		/**
		 * @return {number} The year shown: the one picked, else the newest.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		year() {
			return this.years.includes(this.picked) ? this.picked : this.years[0]
		},

		/**
		 * @return {{months: Array<object>, total: number}} The year's months.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		summary() {
			return costPerMonth(this.rows, {
				dateField: this.dateField,
				amountField: this.amountField,
				year: this.year,
			})
		},

		/**
		 * @return {string} The month column's heading.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		monthHeading() {
			return this.language === 'nl' ? 'Maand' : 'Month'
		},

		/**
		 * @return {string} The amount column's heading.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		totalHeading() {
			return this.language === 'nl' ? 'Bedrag zonder btw' : 'Amount excl. VAT'
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},

	methods: {
		/**
		 * @param {number} value An amount.
		 * @return {string} The amount in the page language and currency.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		money(value) {
			return new Intl.NumberFormat(this.language, {
				style: 'currency',
				currency: this.currency || 'EUR',
			}).format(value)
		},

		/**
		 * @param {number} month The month, 0 to 11.
		 * @param {string} width 'long' or 'narrow'.
		 * @return {string} The month's name in the page language.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		monthName(month, width) {
			return new Intl.DateTimeFormat(this.language, {
				month: width,
				timeZone: 'UTC',
			}).format(new Date(Date.UTC(2026, month, 1)))
		},

		/**
		 * @param {number} value A month's total.
		 * @return {number} Its bar height as a percentage of the highest month.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		share(value) {
			const top = Math.max(...this.summary.months.map((entry) => entry.total))
			return top > 0 ? Math.round((value / top) * 100) : 0
		},
	},
}
</script>

<style scoped>
.pq-cost__years {
	display: flex;
	gap: 0.5rem;
	margin: 0 0 1rem;
	padding: 0;
	list-style: none;
}

.pq-cost__bars {
	display: flex;
	align-items: flex-end;
	gap: 0.25rem;
	block-size: 8rem;
	margin: 0 0 1rem;
	padding: 0;
	list-style: none;
}

.pq-cost__bar {
	display: flex;
	flex: 1 1 0;
	flex-direction: column;
	justify-content: flex-end;
	align-items: stretch;
	block-size: 100%;
	text-align: center;
}

.pq-cost__fill {
	display: block;
	background: var(--utrecht-link-color, CanvasText);
}

.pq-cost__month {
	font-size: 0.75rem;
}
</style>
