<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="container pq-answer"
		data-testid="answer-link-page"
		:aria-busy="phase === 'loading' ? 'true' : 'false'">
		<h1 class="utrecht-heading-1">
			{{ heading }}
		</h1>

		<p v-if="phase === 'loading'" role="status" data-testid="answer-loading">
			{{ t('Loading…') }}
		</p>

		<template v-else>
			<dl
				v-if="state.rows.length > 0"
				class="pq-answer__rows"
				data-testid="answer-rows">
				<div v-for="row in state.rows" :key="row.field">
					<dt>{{ t(row.label) }}</dt>
					<dd>{{ row.value }}</dd>
				</div>
			</dl>

			<p
				v-if="state.kind === 'refused'"
				role="alert"
				data-testid="answer-refused">
				{{ t('This link is not yours, so you cannot answer with it.') }}
			</p>
			<p
				v-else-if="state.kind === 'failed'"
				role="alert"
				data-testid="answer-failed">
				{{ t('The answer page could not be loaded. Try again later.') }}
			</p>
			<p
				v-else-if="state.kind === 'closed'"
				role="status"
				data-testid="answer-closed">
				{{ t('This round has closed, so it takes no more answers.') }}
			</p>

			<p v-if="given" role="status" data-testid="answer-given">
				{{ t('Your answer: {answer}', { answer: givenLabel }) }}
			</p>

			<div
				v-if="state.options.length > 0 && !given"
				role="group"
				data-testid="answer-options">
				<button
					v-for="option in state.options"
					:key="option.value"
					type="button"
					class="utrecht-button utrecht-button--primary-action"
					:disabled="busy"
					:data-testid="`answer-option-${option.value}`"
					@click="answer(option.value)">
					{{ t(option.label) }}
				</button>
			</div>

			<p v-if="problem" role="alert" data-testid="answer-problem">
				{{ problem }}
			</p>
		</template>
	</section>
</template>

<script>
import { answerLinkState } from '../lib/answerLink.js'
import { submitAction } from '../lib/contributionApi.js'

/**
 * The page a mailed answer link opens: the contributing app's read action
 * fills it, its answer action takes the chosen answer. The app's own server
 * decides who may answer; a refusal is shown as such and offers no buttons.
 *
 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
 */
export default {
	name: 'AnswerLinkPage',

	props: {
		/** The match of `resolveAnswerLink`. */
		link: { type: Object, required: true },
		/** The portal API base. */
		apiBase: { type: String, required: true },
		/** The session bearer. */
		token: { type: String, default: '' },
		/** The site's translate function. */
		t: {
			type: Function,
			default: (text, vars) =>
				String(text).replace(/\{(\w+)\}/g, (m, k) =>
					vars && vars[k] !== undefined ? vars[k] : m,
				),
		},
	},

	data() {
		return {
			phase: 'loading',
			state: { kind: 'failed', rows: [], options: [], body: {} },
			given: '',
			busy: false,
			problem: '',
		}
	},

	computed: {
		/**
		 * @return {string} The label of the answer action.
		 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
		 */
		heading() {
			return (this.link.action && this.link.action.label) || ''
		},

		/**
		 * @return {string} The label of the given answer, else the value.
		 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
		 */
		givenLabel() {
			const option = this.state.options.find(
				(candidate) => candidate.value === this.given,
			)
			return this.t(option ? option.label : this.given)
		},
	},

	/**
	 * Read the record once, through the declared read action.
	 *
	 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
	 */
	async mounted() {
		this.state = answerLinkState(
			await this.call(this.link.readAction),
			this.link.action,
		)
		this.given = this.state.body.myAnswer ? String(this.state.body.myAnswer) : ''
		this.phase = 'ready'
	},

	methods: {
		/**
		 * Post one action with the link's values and return its status and body.
		 *
		 * @param {object|null} action The action; null answers 404.
		 * @param {object} extra More fields.
		 * @return {Promise<{status: number, body: object}>} The answer.
		 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
		 */
		async call(action, extra = {}) {
			if (!action) {
				return { status: 404, body: {} }
			}
			try {
				const body = await submitAction({
					apiBase: this.apiBase,
					appId: this.link.appId,
					action,
					payload: { ...this.link.values, ...extra },
					token: this.token,
				})
				return { status: 200, body }
			} catch (error) {
				return { status: Number(error && error.status) || 502, body: {} }
			}
		},

		/**
		 * Send the chosen answer, then read the round again for the tally.
		 *
		 * @param {string} option The answer.
		 * @return {Promise<void>}
		 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
		 */
		async answer(option) {
			this.busy = true
			this.problem = ''
			const sent = await this.call(this.link.action, {
				[this.state.valueField]: option,
			})
			if (sent.status === 403 || sent.status === 401) {
				this.state = answerLinkState(sent, this.link.action)
			} else if (sent.status >= 300) {
				this.problem = this.t('Your answer was not saved. Try again.')
			} else {
				this.given = option
				this.state = answerLinkState(
					await this.call(this.link.readAction),
					this.link.action,
				)
			}
			this.busy = false
		},
	},
}
</script>
