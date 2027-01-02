<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The package calculator (client-plan-order task 1, REQ-CPO-001): the visitor
	picks a package, a number of users and options and sees the lines, the
	sum without VAT and the price per user, per month or, when the catalogue has
	yearly prices, per year. Every price comes from the
	catalogue the source names; when it cannot be read the widget says prices
	cannot be shown and draws no price.
-->
<template>
	<div class="nl-plan-calculator" data-testid="nl-plan-calculator">
		<p
			v-if="loaded && !priced"
			class="utrecht-paragraph"
			data-testid="nl-plan-calculator-absent">
			{{ w('absent') }}
		</p>
		<form v-else-if="priced" class="pq-plan-calculator" @submit.prevent>
			<label class="pq-plan-calculator__field">
				<span>{{ w('plan') }}</span>
				<select v-model="plan" data-testid="nl-plan-calculator-plan">
					<option v-for="p in plans" :key="p.id" :value="p.id">
						{{ p.label }} ({{ money(p.cents) }})
					</option>
				</select>
			</label>
			<label class="pq-plan-calculator__field">
				<span>{{ w('users') }}</span>
				<input
					v-model.number="users"
					type="number"
					min="1"
					data-testid="nl-plan-calculator-users" />
			</label>
			<fieldset
				v-if="yearly"
				class="pq-plan-calculator__field"
				data-testid="nl-plan-calculator-term">
				<legend>{{ w('term') }}</legend>
				<label>
					<input v-model="term" type="radio" value="month" />
					{{ w('termMonth') }}
				</label>
				<label>
					<input v-model="term" type="radio" value="year" />
					{{ w('termYear') }}
				</label>
			</fieldset>
			<fieldset v-if="options.length > 0" class="pq-plan-calculator__field">
				<legend>{{ w('options') }}</legend>
				<label v-for="o in options" :key="o.id">
					<input v-model="picked" type="checkbox" :value="o.id" />
					{{ o.label }} ({{ money(o.cents) }})
				</label>
			</fieldset>
			<p
				v-if="quote === null"
				class="utrecht-paragraph"
				data-testid="nl-plan-calculator-unpriced">
				{{ term === 'year' ? w('noYearly') : w('unpriced') }}
			</p>
			<template v-else>
				<ul class="pq-plan-calculator__lines">
					<li v-for="line in quote.lines" :key="line.id">
						{{ line.label }}: {{ money(line.cents) }}
					</li>
				</ul>
				<p class="utrecht-paragraph" data-testid="nl-plan-calculator-sum">
					{{ term === 'year' ? w('sumYear') : w('sum') }}:
					{{ money(quote.totalCents) }}
				</p>
				<p
					class="utrecht-paragraph"
					data-testid="nl-plan-calculator-per-user">
					{{ w('perUser') }}: {{ money(quote.perUserCents) }}
				</p>
			</template>
		</form>
	</div>
</template>

<script>
import { fetchCatalogue } from '../../lib/publicCatalogue.js'
import { sourceQuery } from '../nlCatalogue/catalogue.js'
import {
	catalogueOf,
	euros,
	hasPrices,
	hasYearly,
	quoteOf,
	word,
} from './calculator.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
 */
export default {
	name: 'NlPlanCalculator',

	props: {
		/** The catalogue's source: `{app, kind}`. */
		source: { type: Object, default: null },
		/** The page language, nl or en. */
		locale: { type: String, default: 'nl' },
		/** The portal slug the page belongs to. */
		portal: { type: String, default: '' },
	},

	data() {
		return {
			catalogue: { plans: {}, options: {} },
			loaded: false,
			plan: '',
			users: 1,
			picked: [],
			term: 'month',
		}
	},

	computed: {
		/**
		 * @return {boolean} Whether the catalogue priced any package.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
		 */
		priced() {
			return hasPrices(this.catalogue)
		},

		/**
		 * @return {boolean} Whether the catalogue has yearly prices, so the yearly term is offered.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
		 */
		yearly() {
			return hasYearly(this.catalogue)
		},

		/**
		 * @return {Array<object>} The packages on offer.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
		 */
		plans() {
			return Object.values(this.catalogue.plans)
		},

		/**
		 * @return {Array<object>} The options on offer.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
		 */
		options() {
			return Object.values(this.catalogue.options)
		},

		/**
		 * @return {object|null} The quote of the choice, or null when it has no price.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
		 */
		quote() {
			return quoteOf(this.catalogue, {
				plan: this.plan,
				users: this.users,
				options: this.picked,
				term: this.yearly ? this.term : 'month',
			})
		},
	},

	mounted() {
		this.load()
	},

	methods: {
		/**
		 * Read the catalogue; a failed read leaves no prices.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
		 */
		async load() {
			const query = sourceQuery(this.source)
			if (query !== null) {
				try {
					const page = await fetchCatalogue(this.portal, {
						...query,
						limit: 50,
					})
					this.catalogue = catalogueOf(page.items)
				} catch {
					this.catalogue = { plans: {}, options: {} }
				}
			}
			this.plan = this.plans[0]?.id || ''
			this.loaded = true
		},

		/**
		 * @param {string} key The word.
		 * @return {string} The word in the page language.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
		 */
		w(key) {
			return word(this.locale, key)
		},

		/**
		 * @param {number} cents An amount.
		 * @return {string} The amount in euros.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
		 */
		money(cents) {
			return euros(cents, this.locale)
		},
	},
}
</script>

<style scoped>
.pq-plan-calculator {
	display: grid;
	gap: 1rem;
}

.pq-plan-calculator__field {
	display: grid;
	gap: 0.25rem;
}

.pq-plan-calculator__lines {
	margin: 0;
	padding: 0;
	list-style: none;
}
</style>
