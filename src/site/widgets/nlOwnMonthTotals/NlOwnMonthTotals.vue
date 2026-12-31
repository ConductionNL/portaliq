<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The sum of an amount per month of one year over the visitor's own rows,
	as a bar chart with a table alternative (client-support-contract
	REQ-CSP-007, board commonground/PtInvoices "Kosten per maand"). Which
	date and which amount count is placement configuration. The chart is
	hidden from assistive technology; the table carries the same figures.
	Without a dated row the widget draws nothing, so the column closes up.
	A failed read says "Not available right now." Signed out the widget
	shows a sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div
		v-if="!signedIn || failed || sums"
		class="nl-own-month-totals"
		data-testid="nl-own-month-totals">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-month-totals-failed">
			{{ tr('Not available right now.') }}
		</p>
		<template v-else>
			<h2 v-if="heading" class="pq-months__heading">
				{{ heading }}
			</h2>
			<div class="pq-months__chart" aria-hidden="true">
				<div
					v-for="row in rowsShown"
					:key="row.month"
					class="pq-months__column">
					<span class="pq-months__track">
						<span
							class="pq-months__bar"
							:style="{ blockSize: `${row.share}%` }" />
					</span>
					<span class="pq-months__name">{{ row.name }}</span>
				</div>
			</div>
			<details class="pq-months__alternative">
				<summary>{{ tableLabel }}</summary>
				<table class="utrecht-table" data-testid="nl-own-month-totals-table">
					<caption class="pq-months__caption">
						{{
							heading || tableLabel
						}}
					</caption>
					<thead class="utrecht-table__header">
						<tr class="utrecht-table__row">
							<th scope="col" class="utrecht-table__header-cell">
								{{ tr('Month') }}
							</th>
							<th
								scope="col"
								class="utrecht-table__header-cell utrecht-table__header-cell--numeric">
								{{ tr('Amount') }}
							</th>
						</tr>
					</thead>
					<tbody class="utrecht-table__body">
						<tr
							v-for="row in rowsShown"
							:key="row.month"
							class="utrecht-table__row">
							<th scope="row" class="utrecht-table__header-cell">
								{{ row.name }}
							</th>
							<td
								class="utrecht-table__cell utrecht-table__cell--numeric">
								{{ row.amount }}
							</td>
						</tr>
					</tbody>
					<tfoot class="utrecht-table__footer">
						<tr class="utrecht-table__row">
							<th scope="row" class="utrecht-table__header-cell">
								{{ tableLabel }}
							</th>
							<td
								class="utrecht-table__cell utrecht-table__cell--numeric"
								data-testid="nl-own-month-totals-total">
								{{ totalText }}
							</td>
						</tr>
					</tfoot>
				</table>
			</details>
		</template>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { inLanguage, pageLanguage } from '../nlOwnBalance/balance.js'
import ownRowsMixin from '../ownRowsMixin.js'
import { moneyText, monthName, monthTotals } from './monthTotals.js'

import '@utrecht/paragraph-css/dist/index.css'
import '@utrecht/table-css/dist/index.css'

/**
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export default {
	name: 'NlOwnMonthTotals',

	components: { SignInPrompt },

	mixins: [ownRowsMixin],

	props: {
		/** The field with the row's date (`invoiceDate`); its month decides where the row counts. */
		dateField: { type: String, default: '' },
		/** The field with the amount that is summed (`amountExclVat`). */
		valueField: { type: String, default: '' },
		/** The year shown; without it, the latest year a row is dated in. */
		year: { type: [Number, String], default: null },
		/** The currency code of the amounts, EUR by default. */
		currency: { type: String, default: 'EUR' },
	},

	computed: {
		/**
		 * @return {string} The page language.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		language() {
			return pageLanguage(this.mijn, this.locale)
		},

		/**
		 * @return {string} The heading in the page language.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		heading() {
			return inLanguage({ plain: this.label, all: this.labels }, this.language)
		},

		/**
		 * @return {{locale: string, currency: string}} How amounts are written as money.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		moneyFormat() {
			return { locale: this.language, currency: this.currency }
		},

		/**
		 * @return {object|null} The sums per month, or null without a dated row.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		sums() {
			return monthTotals(this.rows, {
				dateField: this.dateField,
				valueField: this.valueField,
				year: this.year,
			})
		},

		/**
		 * @return {Array<{month: number, name: string, amount: string, share: number}>} One row per month.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		rowsShown() {
			if (!this.sums) {
				return []
			}
			const max = this.sums.max
			return this.sums.months.map((one) => ({
				month: one.month,
				name: monthName(one.month, this.language),
				amount: moneyText(one.total, this.moneyFormat),
				share:
					max > 0 ? Math.round((Math.max(0, one.total) / max) * 100) : 0,
			}))
		},

		/**
		 * @return {string} The label of the table and its total row ("Totaal 2026").
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		tableLabel() {
			return this.tr('Total {year}', { year: this.sums?.year ?? '' })
		},

		/**
		 * @return {string} The year's total as money.
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
		 */
		totalText() {
			return this.sums
				? moneyText(this.sums.total, this.moneyFormat)
				: ''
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
}
</script>

<style scoped>
.pq-months__heading {
	margin: 0 0 0.75rem;
	font-size: 1.125rem;
	font-weight: 700;
}

.pq-months__chart {
	display: grid;
	grid-template-columns: repeat(12, minmax(0, 1fr));
	gap: 0.25rem;
	align-items: end;
	block-size: 9rem;
}

.pq-months__column {
	display: flex;
	flex-direction: column;
	align-items: stretch;
	block-size: 100%;
}

.pq-months__track {
	display: flex;
	flex: 1;
	align-items: flex-end;
}

.pq-months__bar {
	display: block;
	inline-size: 100%;
	background: var(--utrecht-link-color, CanvasText);
}

.pq-months__name {
	margin-block-start: 0.25rem;
	font-size: 0.75rem;
	text-align: center;
	color: var(--utrecht-document-muted-color, inherit);
}

.pq-months__alternative {
	margin-block-start: 0.75rem;
}

.pq-months__caption {
	text-align: start;
	font-weight: 600;
}
</style>
