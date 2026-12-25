<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The sum of one field of the visitor's own rows per month of one year, as
	twelve bars with the amount under each bar (board commonground/PtInvoices
	"Verbruik en kosten per maand", own-month-bars). Each month is a list item
	whose text says the month and the amount, so the bar itself is decoration.
	A failed read says "Not available right now."; signed out the block shows a
	sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-month-bars" data-testid="nl-own-month-bars">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="hasValues">
			<WidgetHeading :label="label" :language="language" />
			<p class="utrecht-paragraph pq-month-bars__caption">{{ captionLine }}</p>
			<ul class="pq-month-bars">
				<li
					v-for="bar in bars"
					:key="bar.key"
					class="pq-month-bars__month"
					data-testid="nl-own-month-bars-month">
					<span class="pq-month-bars__amount">{{ bar.amount }}</span>
					<span class="pq-month-bars__track" aria-hidden="true">
						<span
							class="pq-month-bars__fill"
							:style="{
								blockSize: `${Math.round(bar.share * 100)}%`,
							}" />
					</span>
					<span class="pq-month-bars__name">{{ bar.month }}</span>
				</li>
			</ul>
		</template>
		<p
			v-else-if="failed || !loading"
			class="utrecht-paragraph"
			:data-testid="`nl-own-month-bars-${failed ? 'failed' : 'none'}`">
			{{ emptyLine }}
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
import { barsYear, monthBars } from './monthBars.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
 */
export default {
	name: 'NlOwnMonthBars',

	components: { SignInPrompt, WidgetHeading },

	mixins: [ownRowsMixin],

	props: {
		/** The field with each row's date; its month places the row. */
		dateField: { type: String, default: '' },
		/** The field whose values are summed per month. */
		sumField: { type: String, default: '' },
		/** The line under the heading after the year, such as "zonder btw". */
		caption: { type: String, default: '' },
		/** The caption per page language other than Dutch, such as `{en: 'excl. VAT'}`. */
		captions: { type: Object, default: null },
	},

	computed: {
		/**
		 * @return {string} The page language.
		 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
		 */
		language() {
			return textLanguage(this.mijn?.locale || this.locale, MIJN_LANGUAGES)
		},

		/**
		 * @return {number} The year the bars cover.
		 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
		 */
		year() {
			return barsYear(this.rows, this.dateField)
		},

		/**
		 * @return {Array<object>} The twelve bars.
		 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
		 */
		bars() {
			return monthBars(this.rows, {
				dateField: this.dateField,
				sumField: this.sumField,
				year: this.year,
				locale: this.language,
			})
		},

		/**
		 * @return {boolean} Whether any month has a sum.
		 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
		 */
		hasValues() {
			return this.bars.some((bar) => bar.value !== 0)
		},

		/**
		 * @return {string} The year, then the caption in the page language when there is one.
		 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
		 */
		captionLine() {
			const words = this.captions?.[this.language] || this.caption
			return words ? `${this.year}, ${words}` : String(this.year)
		},

		/**
		 * @return {string} What the block says without bars: a failed read or nothing yet.
		 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
		 */
		emptyLine() {
			return this.failed
				? this.tr('Not available right now.')
				: this.tr('There is nothing to show here yet.')
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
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
.pq-month-bars__caption {
	margin: 0 0 0.75rem;
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}

.pq-month-bars {
	display: grid;
	grid-template-columns: repeat(12, minmax(0, 1fr));
	gap: 0.375rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-month-bars__month {
	display: flex;
	flex-direction: column;
	align-items: center;
	gap: 0.25rem;
	min-inline-size: 0;
}

.pq-month-bars__amount,
.pq-month-bars__name {
	font-size: 0.75rem;
	white-space: nowrap;
}

.pq-month-bars__amount {
	color: var(--utrecht-document-muted-color, inherit);
}

.pq-month-bars__track {
	display: flex;
	align-items: flex-end;
	inline-size: 100%;
	block-size: 7.5rem;
}

.pq-month-bars__fill {
	display: block;
	inline-size: 100%;
	background: var(
		--nldesign-website-month-bars-fill-color,
		var(--utrecht-link-color, CanvasText)
	);
}
</style>
