<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="container pq-survey-answer"
		:aria-busy="answer === null ? 'true' : undefined"
		data-testid="survey-answer">
		<p v-if="answer === null" class="utrecht-paragraph" role="status">
			{{ t('Loading…') }}
		</p>
		<div
			v-else-if="answer.status === 'notFound'"
			role="alert"
			data-testid="survey-answer-not-found">
			<h1 class="utrecht-heading-1">
				{{ t('Survey') }}
			</h1>
			<p class="utrecht-paragraph">
				{{
					t(
						'This link does not open a survey. Check that you copied the whole link.',
					)
				}}
			</p>
		</div>
		<div
			v-else-if="answer.status === 'gone'"
			role="alert"
			data-testid="survey-answer-gone">
			<h1 class="utrecht-heading-1">
				{{ t('Survey') }}
			</h1>
			<p class="utrecht-paragraph">
				{{ goneText }}
			</p>
		</div>
		<div
			v-else-if="answer.status !== 'ok'"
			role="alert"
			data-testid="survey-answer-error">
			<h1 class="utrecht-heading-1">
				{{ t('Survey') }}
			</h1>
			<p class="utrecht-paragraph">
				{{ t('We cannot show this survey right now. Try again later.') }}
			</p>
		</div>
		<div v-else-if="sent" role="status" data-testid="survey-answer-sent">
			<h1 class="utrecht-heading-1">
				{{ t('Thank you for your answers') }}
			</h1>
			<p class="utrecht-paragraph">
				{{ t('We have received your answers. You can close this page.') }}
			</p>
		</div>
		<template v-else>
			<h1 class="utrecht-heading-1" data-testid="survey-answer-title">
				{{ form.survey.title || t('Survey') }}
			</h1>
			<p
				v-if="form.survey.introduction"
				class="utrecht-paragraph pq-survey-answer__intro"
				data-testid="survey-answer-introduction">
				{{ form.survey.introduction }}
			</p>
			<p
				class="utrecht-paragraph pq-survey-answer__identity"
				data-testid="survey-answer-identity">
				{{
					form.survey.anonymous
						? t(
								'Your answers are anonymous: they do not carry your name.',
							)
						: t('Your answers are kept with your name.')
				}}
			</p>
			<ErrorSummary
				:entries="summary"
				:heading="t('Something is still missing')"
				:intro="t('Answer these questions, then send again.')"
				:titlePrefix="t('Error: ')"
				idBase="pq-survey-answer-errors" />
			<p
				v-if="sendFailed"
				class="utrecht-paragraph pq-survey-answer__failed"
				role="alert"
				data-testid="survey-answer-send-failed">
				{{ t('Sending did not work. Try again later.') }}
			</p>
			<form
				class="pq-survey-answer__form"
				novalidate
				data-testid="survey-answer-form"
				@submit.prevent="send">
				<FieldShell
					v-for="question in form.questions"
					:id="fieldId(question)"
					:key="question.key"
					:label="question.text || question.key"
					:required="question.required"
					:optionalLabel="t('(optional)')"
					:error="errors[question.key] || ''"
					:group="question.kind !== 'text'">
					<template #default="{ describedBy, invalid }">
						<ChoiceCards
							v-if="question.kind !== 'text'"
							:id="fieldId(question)"
							:modelValue="values[question.key] || ''"
							:options="optionsOf(question)"
							:required="question.required"
							:invalid="invalid"
							:disabled="sending"
							@update:modelValue="choose(question, $event)" />
						<textarea
							v-else
							:id="fieldId(question)"
							v-model="values[question.key]"
							rows="4"
							class="utrecht-textarea"
							:disabled="sending"
							:aria-required="question.required ? 'true' : undefined"
							:aria-invalid="invalid ? 'true' : undefined"
							:aria-labelledby="`${fieldId(question)}-label`"
							:aria-describedby="describedBy"
							:data-testid="`survey-answer-text-${question.key}`" />
					</template>
				</FieldShell>
				<button
					type="submit"
					class="utrecht-button utrecht-button--primary-action"
					:disabled="sending"
					data-testid="survey-answer-send">
					{{ sending ? t('Sending…') : t('Send answers') }}
				</button>
			</form>
		</template>
	</section>
</template>

<script>
import ChoiceCards from './forms/ChoiceCards.vue'
import ErrorSummary from './forms/ErrorSummary.vue'
import FieldShell from './forms/FieldShell.vue'
import {
	fetchSurvey,
	submitSurvey,
	surveyAnswers,
	unansweredRequired,
} from '../lib/surveyAnswer.js'

/**
 * The public page behind a survey invitation link (openregister
 * `survey-object` 7.3, decision D5): the survey's title and introduction,
 * whether the answers carry a name, and its questions in order, each as
 * choice cards (a scale or a choice) or a text box. The respondent needs no
 * account: the link is their proof. A required question left open is named
 * in the error summary and at the question before anything is sent; a link
 * that has expired or was already used says so instead of showing the form.
 *
 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
 */
export default {
	name: 'SurveyAnswerPage',

	components: { ChoiceCards, ErrorSummary, FieldShell },

	props: {
		/** The link's anchor from the route, or '' for a malformed one. */
		anchor: { type: String, default: '' },
		/** The translator. */
		t: { type: Function, required: true },
		/** `fetch`, or a stand-in in a test. */
		fetchImpl: { type: Function, default: null },
		/** The Nextcloud instance root OpenRegister is reached under. */
		instanceRoot: { type: String, default: '/index.php' },
		/** The answer to start from, for a server render or a test. */
		initialAnswer: { type: Object, default: null },
	},

	emits: ['loaded'],

	data() {
		return {
			answer: this.initialAnswer,
			values: {},
			errors: {},
			sending: false,
			sent: false,
			sendFailed: false,
		}
	},

	computed: {
		/**
		 * The form on screen, or an empty one before it is read.
		 *
		 * @return {object}
		 */
		form() {
			return this.answer && this.answer.form
				? this.answer.form
				: {
						survey: { title: '', introduction: '', anonymous: false },
						questions: [],
					}
		},

		/**
		 * Why the link can no longer be answered, in the reader's language.
		 *
		 * @return {string}
		 */
		goneText() {
			const reason = this.answer && this.answer.reason
			if (reason === 'expired') {
				return this.t(
					'This invitation has expired, so the survey can no longer be answered.',
				)
			}
			if (reason === 'answered') {
				return this.t(
					'This survey has already been answered from this link. Thank you.',
				)
			}
			return this.t('This survey can no longer be answered from this link.')
		},

		/**
		 * The error summary's entries, in the survey's order.
		 *
		 * @return {Array<{field: string, target: string, message: string}>}
		 * @spec openspec/specs/site-survey-answer/spec.md#requirement-the-page-must-name-every-required-question-left-open-req-ssa-003
		 */
		summary() {
			return this.form.questions
				.filter((question) => this.errors[question.key])
				.map((question) => ({
					field: question.key,
					target: this.fieldId(question),
					message: this.errors[question.key],
				}))
		},
	},

	watch: {
		/**
		 * Read again when the link on screen changes.
		 *
		 * @return {void}
		 */
		anchor() {
			this.load()
		},
	},

	/**
	 * Read the survey unless an answer was handed in.
	 *
	 * @return {void}
	 */
	mounted() {
		if (this.answer === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * The fetch to use.
		 *
		 * @return {(url: string, init: object) => Promise<object>}
		 */
		fetcher() {
			return this.fetchImpl || ((url, init) => window.fetch(url, init))
		},

		/**
		 * Read the survey and tell the shell its title.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
		 */
		async load() {
			this.answer = null
			this.values = {}
			this.errors = {}
			this.sent = false
			const anchor = this.anchor
			const answer = await fetchSurvey(
				anchor,
				this.fetcher(),
				this.instanceRoot,
			)
			if (anchor !== this.anchor) {
				return
			}
			this.answer = answer
			this.$emit(
				'loaded',
				answer.status === 'ok' ? answer.form.survey.title : '',
			)
		},

		/**
		 * The element id of a question's input.
		 *
		 * @param {{key: string}} question The question.
		 * @return {string}
		 */
		fieldId(question) {
			return `pq-survey-${String(question.key).replace(/[^A-Za-z0-9_-]/g, '-')}`
		},

		/**
		 * A question's options as choice cards.
		 *
		 * @param {{options: string[]}} question The question.
		 * @return {Array<{value: string, label: string}>}
		 */
		optionsOf(question) {
			return question.options.map((option) => ({
				value: option,
				label: option,
			}))
		},

		/**
		 * Take a choice and clear the question's error.
		 *
		 * @param {{key: string}} question The question.
		 * @param {string} value The choice.
		 * @return {void}
		 */
		choose(question, value) {
			this.values = { ...this.values, [question.key]: value }
			if (this.errors[question.key]) {
				const rest = { ...this.errors }
				delete rest[question.key]
				this.errors = rest
			}
		},

		/**
		 * Check the required questions, then send the answers.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-survey-answer/spec.md#requirement-the-page-must-name-every-required-question-left-open-req-ssa-003
		 */
		async send() {
			this.sendFailed = false
			const open = unansweredRequired(this.form.questions, this.values)
			const errors = {}
			for (const question of this.form.questions) {
				if (open.includes(question.key)) {
					errors[question.key] = this.t(
						'Answer the question: {question}',
						{
							question: question.text || question.key,
						},
					)
				}
			}
			this.errors = errors
			if (open.length > 0) {
				return
			}
			this.sending = true
			const result = await submitSurvey(
				this.anchor,
				surveyAnswers(this.form.questions, this.values),
				this.fetcher(),
				this.instanceRoot,
			)
			this.sending = false
			if (result.status === 'sent') {
				this.sent = true
				return
			}
			if (result.status === 'incomplete') {
				const named = this.form.questions.find(
					(question) => question.text === result.question,
				)
				if (named) {
					this.errors = {
						[named.key]: this.t('Answer the question: {question}', {
							question: named.text,
						}),
					}
					return
				}
			}
			if (result.status === 'gone' || result.status === 'notFound') {
				this.answer = result
				return
			}
			this.sendFailed = true
		},
	},
}
</script>

<style scoped>
.pq-survey-answer__form {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-lg, 1.5rem);
	max-inline-size: 40rem;
}

.pq-survey-answer__form .utrecht-button {
	align-self: flex-start;
}

.pq-survey-answer__identity {
	color: var(--utrecht-form-field-description-color, inherit);
}
</style>
