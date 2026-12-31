<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The cost per month of a year, under a table whose foot asks for it
	(blockLayout `foot.monthsLabel`, client-support-contract REQ-CSP-007, board
	commonground/PtInvoices "Kosten per maand"). The bars are a picture of the
	table beneath them, so screen readers skip the bars and read the table,
	which holds the same months and amounts.
-->
<template>
	<section
		class="pq-monthly-costs"
		:aria-labelledby="headingId"
		data-testid="contribution-page-monthly-costs">
		<h3 :id="headingId" class="utrecht-heading-3 pq-monthly-costs__heading">
			{{ months.label }}
		</h3>
		<ol class="pq-monthly-costs__bars" aria-hidden="true">
			<li
				v-for="month in months.months"
				:key="month.month"
				class="pq-monthly-costs__month">
				<span class="pq-monthly-costs__track">
					<span
						class="pq-monthly-costs__bar"
						:style="{ height: barHeight(month) }" />
				</span>
				<span class="pq-monthly-costs__name">{{ shortName(month) }}</span>
			</li>
		</ol>
		<details
			class="pq-monthly-costs__table"
			data-testid="contribution-page-monthly-costs-table">
			<summary>{{ words.asTable }}</summary>
			<table class="utrecht-table">
				<caption class="pq-monthly-costs__caption">
					{{
						months.label
					}}
				</caption>
				<thead class="utrecht-table__header">
					<tr class="utrecht-table__row">
						<th scope="col" class="utrecht-table__header-cell">
							{{ words.month }}
						</th>
						<th
							scope="col"
							class="utrecht-table__header-cell pq-monthly-costs__amount">
							{{ words.amount }}
						</th>
					</tr>
				</thead>
				<tbody class="utrecht-table__body">
					<tr
						v-for="month in months.months"
						:key="month.month"
						class="utrecht-table__row">
						<th scope="row" class="utrecht-table__header-cell">
							{{ month.name }}
						</th>
						<td class="utrecht-table__cell pq-monthly-costs__amount">
							{{ month.total }}
						</td>
					</tr>
				</tbody>
			</table>
		</details>
	</section>
</template>

<script>
import { readsEnglish } from '../../../shared/readingLanguage.js'

// This component loads on demand, so its words are its own rather than part of the
// site's shared bundle, which has a size budget.
const STRINGS = {
	nl: { asTable: 'Toon als tabel', month: 'Maand', amount: 'Bedrag zonder btw' },
	en: { asTable: 'Show as a table', month: 'Month', amount: 'Amount without VAT' },
}

/**
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
 */
export default {
	name: 'MonthlyCosts',
	props: {
		/** The months as footMonths gives them: `label`, `year` and `months`. */
		months: { type: Object, required: true },
		/** The language, `nl` or `en`. */
		locale: { type: String, default: 'nl' },
	},

	computed: {
		/**
		 * The component's own words in the page language.
		 *
		 * @return {{asTable: string, month: string, amount: string}}
		 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
		 */
		words() {
			return STRINGS[readsEnglish(this.locale) ? 'en' : 'nl']
		},

		/**
		 * The id of the heading the section is labelled by.
		 *
		 * @return {string}
		 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
		 */
		headingId() {
			return 'pq-monthly-costs-' + this.months.year
		},
	},

	methods: {
		/**
		 * A bar's height as a share of the largest month; a month with an amount
		 * keeps a sliver, so it never reads as empty.
		 *
		 * @param {{amount: number, share: number}} month The month.
		 * @return {string} Such as "50%".
		 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
		 */
		barHeight(month) {
			if (month.amount <= 0) {
				return '0%'
			}
			return Math.max(2, Math.round(month.share * 100)) + '%'
		},

		/**
		 * The first three letters of a month's name, under its bar.
		 *
		 * @param {{name: string}} month The month.
		 * @return {string} Such as "jan".
		 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
		 */
		shortName(month) {
			return String(month.name).slice(0, 3)
		},
	},
}
</script>

<style scoped>
.pq-monthly-costs {
	margin-block-start: 24px;
}

.pq-monthly-costs__heading {
	margin-block: 0 8px;
}

.pq-monthly-costs__bars {
	display: flex;
	align-items: flex-end;
	gap: 4px;
	height: 140px;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-monthly-costs__month {
	display: flex;
	flex: 1 1 0;
	flex-direction: column;
	align-items: stretch;
	height: 100%;
	min-width: 0;
}

.pq-monthly-costs__track {
	display: flex;
	flex: 1 1 auto;
	align-items: flex-end;
}

.pq-monthly-costs__bar {
	display: block;
	width: 100%;
	background: var(--nldesign-color-primary, #154273);
}

.pq-monthly-costs__name {
	margin-block-start: 4px;
	font-size: 0.875rem;
	text-align: center;
}

.pq-monthly-costs__table {
	margin-block-start: 8px;
}

.pq-monthly-costs__caption {
	position: absolute;
	width: 1px;
	height: 1px;
	overflow: hidden;
	clip-path: inset(50%);
	white-space: nowrap;
}

.pq-monthly-costs__amount {
	text-align: end;
}
</style>
