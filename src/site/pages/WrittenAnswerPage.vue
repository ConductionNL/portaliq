<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->
<template>
	<article class="utrecht-article" data-testid="written-answer-page">
		<div class="container">
			<p v-if="loading" class="utrecht-paragraph" role="status">
				{{ t('Loading…') }}
			</p>
			<template v-else-if="view.state === 'refused'">
				<h1 class="utrecht-heading-1">
					{{ t('This link is not for you') }}
				</h1>
				<p class="utrecht-paragraph" data-testid="written-answer-refused">
					{{ t('This answer link belongs to another member. Sign in with the account the link was sent to.') }}
				</p>
			</template>
			<template v-else-if="view.state === 'unavailable'">
				<h1 class="utrecht-heading-1">
					{{ t('The decision could not be loaded') }}
				</h1>
				<p class="utrecht-paragraph" data-testid="written-answer-unavailable">
					{{ t('Try again later.') }}
				</p>
			</template>
			<template v-else>
				<h1 class="utrecht-heading-1">
					{{ round.decisionTitle }}
				</h1>
				<p v-if="round.body" class="utrecht-paragraph">
					{{ round.body }}
				</p>
				<p v-if="round.decisionText" class="utrecht-paragraph pq-written-answer__text">
					{{ round.decisionText }}
				</p>
				<dl class="pq-written-answer__facts">
					<dt>{{ t('Deadline') }}</dt>
					<dd>{{ round.deadline || t('None') }}</dd>
					<dt>{{ t('Answered') }}</dt>
					<dd data-testid="written-answer-tally">
						{{ t('{answered} of {electorate} answered', { answered: view.answered, electorate: view.electorate }) }}
					</dd>
				</dl>
				<p
					v-if="view.state === 'closed'"
					class="utrecht-paragraph"
					data-testid="written-answer-closed">
					{{ t('This round has closed; answers are no longer taken.') }}
				</p>
				<p
					v-if="round.myAnswer"
					class="utrecht-paragraph"
					data-testid="written-answer-mine">
					{{ t('Your answer: {answer}', { answer: answerLabel(round.myAnswer) }) }}
				</p>
				<fieldset
					v-if="view.canAnswer"
					class="pq-written-answer__answers"
					:disabled="busy">
					<legend>{{ t('Your answer') }}</legend>
					<button
						v-for="answer in answers"
						:key="answer"
						type="button"
						:data-testid="`written-answer-${answer}`"
						@click="submitAnswer(answer)">
						{{ answerLabel(answer) }}
					</button>
				</fieldset>
				<p
					v-if="message"
					class="utrecht-paragraph"
					role="status"
					data-testid="written-answer-message">
					{{ message }}
				</p>
			</template>
		</div>
	</article>
</template>

<script>
import { adoptSessionToken } from '../lib/authApi.js'
import { ANSWERS, answerRound, readRound, roundView } from '../lib/writtenAnswer.js'

/**
 * A member answers a written decision through their answer link: the page
 * reads the round, shows the decision and the tally, and offers the four
 * answers while the round is open. A link for another member or a closed
 * round is said so in plain words, without answer buttons.
 *
 * @spec openspec/changes/written-round-answer-links
 */
export default {
	name: 'WrittenAnswerPage',

	props: {
		/** The answer link, from parseAnswerLink(). */
		link: {
			type: Object,
			required: true,
		},
		/** The contributing app that declares the member actions. */
		appId: {
			type: String,
			default: 'decidiq',
		},
		/** The portal auth/API base. */
		apiBase: {
			type: String,
			required: true,
		},
		/** The site translator. */
		t: {
			type: Function,
			default: (text, vars = {}) => String(text).replace(/\{(\w+)\}/g, (m, k) => (k in vars ? String(vars[k]) : m)),
		},
	},

	data() {
		return { loading: true, round: {}, error: null, busy: false, message: '', answers: ANSWERS }
	},

	computed: {
		view() {
			return roundView(this.error ? null : this.round, this.error)
		},
	},

	mounted() {
		this.load()
	},

	methods: {
		async load() {
			this.loading = true
			try {
				this.round = await readRound({ apiBase: this.apiBase, appId: this.appId, link: this.link, bearer: adoptSessionToken() })
				this.error = null
			} catch (error) {
				this.error = error
			} finally {
				this.loading = false
			}
		},

		async submitAnswer(value) {
			this.busy = true
			this.message = ''
			try {
				await answerRound({ apiBase: this.apiBase, appId: this.appId, link: this.link, value, bearer: adoptSessionToken() })
				this.message = this.t('Your answer is saved.')
				await this.load()
			} catch (error) {
				this.message = error?.status === 403
					? this.t('This answer link belongs to another member.')
					: this.t('Your answer could not be saved. The round may have closed.')
			} finally {
				this.busy = false
			}
		},

		answerLabel(value) {
			return {
				for: this.t('For'),
				against: this.t('Against'),
				abstain: this.t('Abstain'),
				objection: this.t('Ask for a meeting'),
			}[value] || String(value)
		},
	},
}
</script>

<style scoped>
.pq-written-answer__facts {
	display: grid;
	grid-template-columns: max-content 1fr;
	gap: var(--utrecht-space-block-xs, 0.25rem) var(--utrecht-space-inline-md, 1rem);
}

.pq-written-answer__answers {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	border: none;
	padding: 0;
}

.pq-written-answer__text {
	white-space: pre-line;
}
</style>
