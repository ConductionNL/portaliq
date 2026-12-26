<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The order page on the current package (client-plan-order task 3,
	REQ-CPO-003, board commonground/PtOrder): the signed-in administrator
	starts from the monthly sum of their own contract, picks a package, users
	and options from the catalogue, and sees each line, the sum now and after,
	the start, the part on the first invoice and the purchase number. Placing
	the order writes one ticket through the visitor's own create action; no
	sales order is made from the portal (design Q4). Without a contract sum,
	a catalogue price or the action the widget says so and draws no sum.
-->
<template>
	<div class="nl-plan-order" data-testid="nl-plan-order">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<p
			v-else-if="state === 'quoteSent'"
			class="utrecht-paragraph"
			role="status"
			data-testid="nl-plan-order-quote-sent">
			{{ ow('quoteSent') }}
		</p>
		<p
			v-else-if="state === 'sent'"
			class="utrecht-paragraph"
			role="status"
			data-testid="nl-plan-order-sent">
			{{ ow('sent') }}
		</p>
		<p
			v-else-if="ready && current === null"
			class="utrecht-paragraph"
			data-testid="nl-plan-order-no-current">
			{{ ow('noCurrent') }}
		</p>
		<p
			v-else-if="ready && !priced"
			class="utrecht-paragraph"
			data-testid="nl-plan-order-absent">
			{{ w('absent') }}
		</p>
		<p
			v-else-if="ready && action === null"
			class="utrecht-paragraph"
			data-testid="nl-plan-order-missing">
			{{ ow('missing') }}
		</p>
		<form v-else-if="ready" class="pq-plan-order" @submit.prevent="place">
			<div class="pq-plan-order__choice">
				<h2 v-if="label" class="utrecht-heading-2">
					{{ label }}
				</h2>
				<label class="pq-plan-order__field">
					<span>{{ w('plan') }}</span>
					<select v-model="plan" data-testid="nl-plan-order-plan">
						<option v-for="p in plans" :key="p.id" :value="p.id">
							{{ p.label }} ({{ money(p.cents) }})
						</option>
					</select>
				</label>
				<label class="pq-plan-order__field">
					<span>{{ w('users') }}</span>
					<input
						v-model.number="users"
						type="number"
						min="1"
						data-testid="nl-plan-order-users" />
				</label>
				<fieldset v-if="options.length > 0" class="pq-plan-order__field">
					<legend>{{ w('options') }}</legend>
					<label v-for="o in options" :key="o.id">
						<input v-model="picked" type="checkbox" :value="o.id" />
						{{ o.label }} ({{ money(o.cents) }})
					</label>
				</fieldset>
				<label class="pq-plan-order__field">
					<span>{{ ow('start') }}</span>
					<input
						v-model="start"
						type="date"
						data-testid="nl-plan-order-start" />
				</label>
				<label class="pq-plan-order__field">
					<span>{{ ow('purchaseNumber') }}</span>
					<input
						v-model="purchaseNumber"
						type="text"
						data-testid="nl-plan-order-purchase-number" />
				</label>
			</div>
			<aside
				class="pq-plan-order__summary"
				data-testid="nl-plan-order-summary">
				<h3 class="utrecht-heading-3">
					{{ ow('summary') }}
				</h3>
				<p
					v-if="summary === null"
					class="utrecht-paragraph"
					data-testid="nl-plan-order-unpriced">
					{{ w('unpriced') }}
				</p>
				<template v-else>
					<ul class="pq-plan-order__lines">
						<li v-for="line in quote.lines" :key="line.id">
							{{ line.label }}: {{ money(line.cents) }}
						</li>
					</ul>
					<dl class="pq-plan-order__rows">
						<template v-for="row in rowsOfSummary" :key="row.label">
							<dt>{{ row.label }}</dt>
							<dd>{{ row.value }}</dd>
						</template>
					</dl>
				</template>
				<p
					v-if="state === 'failed'"
					class="utrecht-paragraph"
					role="alert"
					data-testid="nl-plan-order-failed">
					{{ ow('failed') }}
				</p>
				<button
					type="submit"
					class="utrecht-button utrecht-button--primary-action"
					:disabled="summary === null || state === 'sending'"
					data-testid="nl-plan-order-confirm">
					{{ state === 'sending' ? ow('sending') : ow('confirm') }}
				</button>
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					:disabled="summary === null || state === 'sending'"
					data-testid="nl-plan-order-quote"
					@click="askQuote">
					{{ ow('quote') }}
				</button>
			</aside>
		</form>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { fetchCatalogue } from '../../lib/publicCatalogue.js'
import { sourceQuery } from '../nlCatalogue/catalogue.js'
import {
	catalogueOf,
	euros,
	hasPrices,
	quoteOf,
	word,
} from '../nlPlanCalculator/calculator.js'
import {
	currentOf,
	orderAction,
	orderSummary,
	orderWord,
	quoteRequestOf,
	summaryRows,
	ticketFields,
	ticketOf,
} from '../nlPlanCalculator/order.js'
import ownRowsMixin from '../ownRowsMixin.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export default {
	name: 'NlPlanOrder',

	components: { SignInPrompt },

	mixins: [ownRowsMixin],

	props: {
		/** The package catalogue: `{app, kind}`. */
		source: { type: Object, default: null },
		/** Where the order's ticket goes: `{app, action, category}`. */
		ticket: { type: Object, default: null },
		/** The contract field that names the organisation, if any. */
		organisationField: { type: String, default: '' },
		/** The portal slug the page belongs to. */
		portal: { type: String, default: '' },
	},

	data() {
		return {
			catalogue: { plans: {}, options: {} },
			catalogueRead: false,
			plan: '',
			users: 1,
			picked: [],
			start: new Date().toISOString().slice(0, 10),
			purchaseNumber: '',
			state: 'ready',
		}
	},

	computed: {
		/**
		 * @return {boolean} Whether the contract and the catalogue were read.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		ready() {
			return this.catalogueRead && !this.loading
		},

		/**
		 * @return {object|null} The current subscription from the visitor's contract.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		current() {
			return this.failed ? null : currentOf(this.rows[0] || null)
		},

		/**
		 * @return {object|null} The create action the ticket goes through.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		action() {
			return orderAction(
				this.mijn?.contributions,
				this.ticket?.app || '',
				this.ticket?.action || '',
			)
		},

		/**
		 * @return {boolean} Whether the catalogue priced any package.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		priced() {
			return hasPrices(this.catalogue)
		},

		/**
		 * @return {Array<object>} The packages on offer.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		plans() {
			return Object.values(this.catalogue.plans)
		},

		/**
		 * @return {Array<object>} The options on offer.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		options() {
			return Object.values(this.catalogue.options)
		},

		/**
		 * @return {object|null} The monthly quote of the choice.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		quote() {
			return quoteOf(this.catalogue, {
				plan: this.plan,
				users: this.users,
				options: this.picked,
				term: 'month',
			})
		},

		/**
		 * @return {object|null} The summary, or null when the sums or the start are not usable.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		summary() {
			if (this.quote === null) {
				return null
			}
			const row = this.rows[0] || {}
			return orderSummary(this.current, {
				monthlyCents: this.quote.totalCents,
				start: this.start,
				purchaseNumber: this.purchaseNumber,
				organisation: this.organisationField
					? String(row[this.organisationField] ?? '')
					: '',
			})
		},

		/**
		 * @return {Array<{label: string, value: string}>} The summary as rows.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		rowsOfSummary() {
			if (this.summary === null) {
				return []
			}
			return summaryRows(this.summary, this.locale).filter(
				(row) => row.value !== '',
			)
		},
	},

	mounted() {
		this.readCatalogue()
	},

	methods: {
		/**
		 * Read the catalogue; a failed read leaves no prices.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		async readCatalogue() {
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
			this.catalogueRead = true
		},

		/**
		 * Place the order: one ticket with the summary (REQ-CPO-003).
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		place() {
			return this.write(() => ticketOf(this.summary), 'sent')
		},

		/**
		 * Ask for a quote with the current choice instead of ordering (REQ-CPO-006).
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-client-asks-for-a-quote-instead-of-ordering-req-cpo-006
		 */
		askQuote() {
			return this.write(
				() => quoteRequestOf(this.summary, this.quote.lines),
				'quoteSent',
			)
		},

		/**
		 * Write one ticket through the visitor's own action.
		 *
		 * @param {() => {title: string, body: string}} ticketFor Makes the ticket from the current summary.
		 * @param {string} done The state once the ticket is written.
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		async write(ticketFor, done) {
			if (
				this.summary === null
				|| this.action === null
				|| this.state === 'sending'
			) {
				return
			}
			this.state = 'sending'
			const fields = ticketFields(
				this.action,
				ticketFor(),
				this.ticket?.category || '',
			)
			try {
				const answer = await this.mijn.api.createObject(this.action, fields)
				this.state = answer?.ok ? done : 'failed'
			} catch {
				this.state = 'failed'
			}
		},

		/**
		 * @param {string} key The word.
		 * @return {string} The calculator's word in the page language.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		w(key) {
			return word(this.locale, key)
		},

		/**
		 * @param {string} key The word.
		 * @return {string} The order page's word in the page language.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		ow(key) {
			return orderWord(this.locale, key)
		},

		/**
		 * @param {number} cents An amount.
		 * @return {string} The amount in euros.
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
		 */
		money(cents) {
			return euros(cents, this.locale)
		},
	},
}
</script>

<style scoped>
.pq-plan-order {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr));
	gap: 1.5rem;
}

.pq-plan-order__choice,
.pq-plan-order__summary {
	display: grid;
	gap: 1rem;
	align-content: start;
}

.pq-plan-order__field {
	display: grid;
	gap: 0.25rem;
}

.pq-plan-order__lines {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-plan-order__rows {
	display: grid;
	grid-template-columns: auto 1fr;
	gap: 0.25rem 1rem;
	margin: 0;
}

.pq-plan-order__rows dd {
	margin: 0;
}
</style>
