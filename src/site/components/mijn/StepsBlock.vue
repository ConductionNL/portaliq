<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A `steps` block on a case's record page: where the open case stands, from
	its collection's steps provider, under the provider's label. Loading
	shows a skeleton, a failed read an alert with "Opnieuw proberen", and an
	answer without steps a sentence.
-->
<template>
	<section
		v-if="recordId"
		class="pq-steps-block"
		:aria-labelledby="heading ? headingId : undefined"
		data-testid="mijn-steps-block">
		<!-- The heading, with the count line beside it when the portal
		     gives one (steps-reached-and-count, board kvk/PtStatus). -->
		<div v-if="heading && !highlight && countLine" class="pq-steps-block__head">
			<component :is="`h${level}`" :id="headingId" class="utrecht-heading-3">
				{{ heading }}
			</component>
			<p class="pq-steps-block__count" data-testid="mijn-steps-count">
				{{ countLine }}
			</p>
		</div>
		<component
			:is="`h${level}`"
			v-else-if="heading && !highlight"
			:id="headingId"
			class="utrecht-heading-3">
			{{ heading }}
		</component>
		<Skeleton
			v-if="answer === null && !failed"
			:label="tr('Loading')"
			:rows="3" />
		<LoadError
			v-else-if="failed"
			:text="tr('Where your case stands could not be loaded.')"
			:retryLabel="tr('Try again')"
			@retry="load" />
		<EmptyState
			v-else-if="steps.length === 0"
			:text="tr('There are no steps to show yet.')" />
		<!-- The step that matters now as a card (steps-highlight). -->
		<div
			v-else-if="highlight"
			class="pq-steps-highlight"
			data-testid="mijn-steps-highlight">
			<template v-if="nowStep">
				<div class="pq-steps-highlight__text">
					<p v-if="block.eyebrow" class="pq-steps-highlight__eyebrow">
						{{ block.eyebrow }}
					</p>
					<p class="pq-steps-highlight__title">{{ highlightTitle }}</p>
					<p v-if="nowStep.description" class="pq-steps-highlight__line">
						{{ nowStep.description }}
					</p>
				</div>
				<a
					v-if="block.buttonLabel && route"
					class="utrecht-button utrecht-button--secondary-action pq-steps-highlight__button"
					:href="route"
					data-testid="mijn-steps-highlight-button"
					@click.prevent="$emit('navigate', route)">
					{{ block.buttonLabel }}
				</a>
			</template>
		</div>
		<ProcessSteps
			v-else
			:steps="shownSteps"
			:display="block.display === 'bars' ? 'bars' : 'list'"
			:action="stepAction"
			:tr="tr"
			:locale="locale"
			:today="today" />
	</section>
</template>

<script>
import EmptyState from './EmptyState.vue'
import LoadError from './LoadError.vue'
import ProcessSteps from './ProcessSteps.vue'
import Skeleton from './Skeleton.vue'
import { stepsCount, stepsShown } from '../../lib/blockLayout.js'
import {
	loadRecordAnswer,
	recordIdOf,
	recordRevisionOf,
	refreshRecordAnswer,
} from './recordAnswer.js'
import { stepMoment } from './stepMoment.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
 */
export default {
	name: 'StepsBlock',

	components: { EmptyState, LoadError, ProcessSteps, Skeleton },

	props: {
		/** The normalised block: `collection`, `label?`. */
		block: { type: Object, required: true },
		/** The collection, with its `steps` declaration. */
		collection: { type: Object, default: null },
		/** The open record (the case). */
		record: { type: Object, default: null },
		/** The shared portal api (`fetchSteps`). */
		api: { type: Object, default: null },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** Today; a test passes a fixed day. */
		today: { type: Date, default: null },
		/** An answer to start from, for a test. */
		initialAnswer: { type: Object, default: null },
		/** Where the highlight's button goes: the route of the block's page. */
		route: { type: String, default: '' },
		/** The case's button at the current step, `{label, run}`, from the case block on the same page. */
		stepAction: { type: Object, default: null },
	},

	emits: ['navigate'],

	data() {
		return { answer: this.initialAnswer, failed: false }
	},

	computed: {
		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {string} The open case's id, or ''.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		recordId() {
			return recordIdOf(this.record)
		},

		/**
		 * @return {string} The open case's revision; it changes when the
		 *   page reads the case again and the handler has moved it.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-an-open-record-page-follows-its-record-when-the-portal-asks-for-it
		 */
		recordRevision() {
			return recordRevisionOf(this.record)
		},

		/**
		 * @return {string} The block's label, else the provider's.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		heading() {
			return (
				this.block?.label
				|| this.answer?.label
				|| this.collection?.steps?.label
				|| ''
			)
		},

		/**
		 * @return {string} The heading's id.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		headingId() {
			return `pq-steps-${String(this.block?.collection || '').replace(/[^A-Za-z0-9_-]/g, '')}`
		},

		/**
		 * @return {Array<object>} The steps.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		steps() {
			return Array.isArray(this.answer?.steps) ? this.answer.steps : []
		},

		/**
		 * The steps the list draws: with the portal's `reached`, only those
		 * done or current; otherwise all of them.
		 *
		 * @return {Array<object>} The steps.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-only-the-steps-a-case-reached-with-a-count
		 */
		shownSteps() {
			return stepsShown(this.steps, this.block?.reached === true)
		},

		/**
		 * The count line beside the heading ("5 van 5 stappen klaar"), or ''.
		 *
		 * @return {string} The line.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-only-the-steps-a-case-reached-with-a-count
		 */
		countLine() {
			if (this.answer === null || this.failed) {
				return ''
			}
			return stepsCount(this.block?.count, this.shownSteps)
		},

		/**
		 * Whether the block draws only the step that matters now.
		 *
		 * @return {boolean} True for `display: highlight`.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-steps-may-draw-the-step-that-matters-now-as-a-highlight
		 */
		highlight() {
			return this.block?.display === 'highlight'
		},

		/**
		 * The step that matters now: the current one, else the first that is
		 * not done; null when every step is done.
		 *
		 * @return {object|null} The step.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-steps-may-draw-the-step-that-matters-now-as-a-highlight
		 */
		nowStep() {
			return (
				this.steps.find((step) => step?.state === 'current')
				|| this.steps.find((step) => step?.state !== 'done')
				|| null
			)
		},

		/**
		 * The card's title: the step's name, with its day (and time) when it
		 * has one ("Tussenbeoordeling op dinsdag 13 oktober, 10.00 uur").
		 *
		 * @return {string} The title.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-steps-may-draw-the-step-that-matters-now-as-a-highlight
		 */
		highlightTitle() {
			const step = this.nowStep
			if (!step) {
				return ''
			}
			const when = stepMoment(step.date, this.locale)
			return when
				? this.tr('{label} on {date}', { label: step.label, date: when })
				: String(step.label || '')
		},
	},

	watch: {
		/**
		 * Another case opened: read its steps.
		 *
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		recordId() {
			this.load()
		},

		/**
		 * The same case, saved again (the page follows it): read its steps
		 * again in place, without a loading state.
		 *
		 * @param {string} now The revision now.
		 * @param {string} before The revision before.
		 * @return {void}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-an-open-record-page-follows-its-record-when-the-portal-asks-for-it
		 */
		recordRevision(now, before) {
			const sameCase = this.revisedId === this.recordId
			this.revisedId = this.recordId
			if (sameCase && before && now !== before && this.answer !== null) {
				refreshRecordAnswer(this, {
					api: this.api,
					fetch: 'fetchSteps',
					list: 'steps',
				})
			}
		},
	},

	/**
	 * Read the open case's steps on arrival.
	 *
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
	 */
	created() {
		this.revisedId = this.recordId
		if (this.answer === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * Read the steps; a read that fails says so, it is not "no steps".
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		load() {
			return loadRecordAnswer(this, {
				api: this.api,
				fetch: 'fetchSteps',
				list: 'steps',
			})
		},
	},
}
</script>

<style scoped>
/* The step that matters now (steps-highlight). Tokens only. */
.pq-steps-highlight {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 1rem 1.5rem;
	padding: 1.25rem 1.5rem;
	border-radius: var(--nldesign-website-border-radius-large, 0);
	background-color: var(
		--nldesign-color-accent-light,
		var(--nldesign-color-primary-light, transparent)
	);
}

.pq-steps-highlight__text {
	flex: 1 1 20rem;
	min-inline-size: 0;
}

.pq-steps-highlight__eyebrow,
.pq-steps-highlight__title,
.pq-steps-highlight__line {
	margin: 0;
}

.pq-steps-highlight__eyebrow {
	margin-block-end: 0.375rem;
	color: var(--nldesign-color-accent-text, inherit);
	font-size: 0.8125rem;
	font-weight: 700;
	letter-spacing: 0.06em;
	text-transform: uppercase;
}

.pq-steps-highlight__title {
	font-size: 1.25rem;
	font-weight: 700;
	line-height: 1.3;
}

.pq-steps-highlight__line {
	margin-block-start: 0.375rem;
}

.pq-steps-block {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

/* The heading with its count line at the end of the row. */
.pq-steps-block__head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	justify-content: space-between;
	gap: 0.25rem 1rem;
}

.pq-steps-block__count {
	margin: 0;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--nldesign-color-text-subdued, inherit))
	);
	font-size: 0.875rem;
	font-weight: 300;
}
</style>
