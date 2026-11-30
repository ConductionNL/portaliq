<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="container pq-cosign"
		:aria-busy="busy ? 'true' : undefined"
		data-testid="cosign-page">
		<template v-if="step === 'review'">
			<h1 class="utrecht-heading-1">
				{{ t('Check and co-sign') }}
			</h1>
			<p class="utrecht-paragraph pq-cosign__lead">
				{{ t('You are signed in with DigiD. Read the request carefully.') }}
			</p>
			<h2 class="utrecht-heading-3">
				{{ t('The request') }}
			</h2>
			<dl class="pq-cosign__summary" data-testid="cosign-summary">
				<div
					v-for="line in request.lines"
					:key="line.label"
					class="pq-cosign__line">
					<dt>{{ line.label }}</dt>
					<dd>{{ line.value }}</dd>
				</div>
				<div
					v-if="request.reference"
					class="pq-cosign__line"
					data-testid="cosign-reference">
					<dt>{{ t('Reference') }}</dt>
					<dd>{{ request.reference }}</dd>
				</div>
			</dl>
			<p class="utrecht-paragraph pq-cosign__note" role="note">
				{{
					t(
						'You cannot change the request. Is something wrong? Then refuse, and let the applicant know what should be different.',
					)
				}}
			</p>
			<p class="pq-cosign__check">
				<input
					id="pq-cosign-confirm"
					v-model="confirmed"
					type="checkbox"
					data-testid="cosign-confirm" />
				<label for="pq-cosign-confirm">{{
					t('I have read the request and co-sign it.')
				}}</label>
			</p>
			<p
				v-if="problem"
				class="utrecht-paragraph pq-cosign__problem"
				role="alert"
				data-testid="cosign-problem">
				{{ problem }}
			</p>
			<div class="pq-cosign__actions">
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					:disabled="busy"
					data-testid="cosign-refuse"
					@click="answer('refuse')">
					{{ t('Refuse') }}
				</button>
				<button
					type="button"
					class="utrecht-button utrecht-button--primary-action"
					:disabled="busy"
					data-testid="cosign-sign"
					@click="answer('sign')">
					{{ t('Co-sign') }}
				</button>
			</div>
			<p class="utrecht-paragraph pq-cosign__aside">
				{{
					t(
						'If you refuse, we let the applicant know. We then do not handle the request.',
					)
				}}
			</p>
		</template>

		<div v-else-if="step === 'done'" role="status" data-testid="cosign-done">
			<h1 class="utrecht-heading-1">
				{{ t('Co-sign a request') }}
			</h1>
			<p class="utrecht-paragraph">
				{{
					outcome === 'signed'
						? t('Thank you. You co-signed the request.')
						: t('You refused to co-sign. The applicant is told.')
				}}
			</p>
		</div>

		<form v-else data-testid="cosign-start" @submit.prevent="start">
			<h1 class="utrecht-heading-1">
				{{ t('Co-sign a request') }}
			</h1>
			<p class="utrecht-paragraph pq-cosign__lead">
				{{
					t(
						'You are asked to co-sign a request. You sign in with your own DigiD. Then you see the request and decide.',
					)
				}}
			</p>
			<p class="utrecht-paragraph pq-cosign__aside">
				{{
					t(
						'You come here through the link in the e-mail we sent you. You do not need to enter a code.',
					)
				}}
			</p>
			<p
				v-if="problem"
				id="pq-cosign-problem"
				class="utrecht-paragraph pq-cosign__problem"
				role="alert"
				data-testid="cosign-problem">
				{{ problem }}
			</p>
			<button
				type="submit"
				class="utrecht-button utrecht-button--primary-action"
				:disabled="busy"
				:aria-describedby="problem ? 'pq-cosign-problem' : undefined"
				data-testid="cosign-start-button">
				{{ t('Log in with DigiD and check') }}
			</button>
		</form>
	</section>
</template>

<script>
import {
	answerCosign,
	digidHref,
	forgetCode,
	openCosign,
	recallCode,
	takeCodeFromLink,
} from '../lib/cosign.js'

/**
 * The co-signer's page (resident-identity-in-forms, board MedeOndertekenen):
 * the personal link from the invitation (its code rides in the fragment, so
 * nobody types one), the DigiD sign-in, the request read-only, and
 * "Mede-ondertekenen" or "Weigeren".
 *
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
export default {
	name: 'CosignPage',
	props: {
		/** The translator. */
		t: { type: Function, required: true },
		/** The co-signer's bearer, '' before they signed in. */
		token: { type: String, default: '' },
		/** The portal API base (`…/portal/api`). */
		authBase: { type: String, default: '' },
		/** The portal slug. */
		portal: { type: String, default: '' },
		/** `fetch`, or a stand-in in a test. */
		fetchImpl: { type: Function, default: null },
		/** The session storage, or a stand-in in a test. */
		storage: { type: Object, default: null },
		/** Where the page starts, for a server render or a test. */
		initialState: { type: Object, default: null },
	},

	data() {
		const initial = this.initialState || {}
		return {
			step: initial.step || 'code',
			code: initial.code || '',
			request: initial.request || { reference: '', deadline: '', lines: [] },
			confirmed: false,
			busy: false,
			problem: initial.problem || '',
			outcome: initial.outcome || '',
		}
	},

	computed: {
		/**
		 * The connection to the portal API.
		 *
		 * @return {object}
		 */
		conn() {
			return {
				base: this.authBase,
				portal: this.portal,
				token: this.token,
				fetchImpl: this.fetchImpl,
			}
		},
	},

	watch: {
		/**
		 * The session became known after the page mounted: open what the code names.
		 *
		 * @return {void}
		 */
		token() {
			this.resume()
		},
	},

	/**
	 * Take the code out of the address fragment into the tab and open what it names.
	 *
	 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	mounted() {
		if (this.initialState) {
			return
		}
		if (typeof window !== 'undefined') {
			takeCodeFromLink(window.location, window.history, this.storage)
		}
		this.resume()
	},

	methods: {
		/**
		 * Back from DigiD with a kept code: open the request.
		 *
		 * @return {void}
		 */
		resume() {
			const kept = recallCode(this.storage)
			if (kept && this.token && this.step === 'code' && !this.busy) {
				this.code = kept
				this.open()
			}
		},

		/**
		 * Sign in with DigiD, or open at once when signed in: the code came with the link.
		 *
		 * @return {void}
		 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
		 */
		start() {
			const code = recallCode(this.storage)
			if (!code) {
				this.problem = this.t(
					'Open the link in the e-mail to co-sign. The link is personal.',
				)
				return
			}
			this.code = code
			this.problem = ''
			if (this.token) {
				this.open()
				return
			}
			window.location.assign(digidHref(this.authBase, this.portal))
		},

		/**
		 * Open the request the code names.
		 *
		 * @return {Promise<void>}
		 */
		async open() {
			this.busy = true
			const opened = await openCosign(this.conn, this.code)
			this.busy = false
			if (opened.status === 'ok') {
				this.request = opened.submission
				this.step = 'review'
				return
			}
			this.step = 'code'
			this.problem = this.problemFor(opened.status)
		},

		/**
		 * Co-sign or refuse.
		 *
		 * @param {'sign'|'refuse'} action The choice.
		 * @return {Promise<void>}
		 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
		 */
		async answer(action) {
			if (action === 'sign' && this.confirmed !== true) {
				this.problem = this.problemFor('notConfirmed')
				return
			}
			this.busy = true
			const answered = await answerCosign(this.conn, {
				code: this.code,
				action,
				confirmed: this.confirmed,
			})
			this.busy = false
			if (answered.status === 'signed' || answered.status === 'refused') {
				forgetCode(this.storage)
				this.outcome = answered.status
				this.step = 'done'
				return
			}
			this.problem = this.problemFor(answered.status)
		},

		/**
		 * What a refusal tells the co-signer.
		 *
		 * @param {string} status The refusal.
		 * @return {string}
		 *
		 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
		 */
		problemFor(status) {
			const problems = {
				signIn: this.t('Log in with your own DigiD to co-sign.'),
				notFound: this.t(
					'This link is unknown or no longer valid. Open the link in the most recent e-mail.',
				),

				expired: this.t('The time to co-sign has passed.'),
				sameSubject: this.t('You cannot co-sign your own request.'),
				notConfirmed: this.t('Tick that you have read the request.'),
			}
			return (
				problems[status] || this.t('Something went wrong. Try again later.')
			)
		},
	},
}
</script>

<style scoped>
.pq-cosign__summary {
	display: grid;
	gap: var(--utrecht-space-row-sm, 8px);
	margin: var(--utrecht-space-block-md, 16px) 0;
}

.pq-cosign__line {
	display: grid;
	grid-template-columns: minmax(8rem, 1fr) 2fr;
	gap: var(--utrecht-space-column-md, 16px);
}

.pq-cosign__line dt {
	font-weight: var(--utrecht-typography-weight-scale-bold, 700);
}

.pq-cosign__line dd {
	margin: 0;
	overflow-wrap: anywhere;
}

.pq-cosign__check,
.pq-cosign__field {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-column-sm, 8px);
	align-items: center;
}

.pq-cosign__lead {
	font-size: var(--utrecht-paragraph-lead-font-size, 1.125rem);
}

.pq-cosign__aside {
	color: var(--utrecht-document-muted-color, var(--color-text-maxcontrast));
	font-size: var(--utrecht-paragraph-small-font-size, 0.875rem);
}

.pq-cosign__note {
	padding: var(--utrecht-space-block-sm, 12px) var(--utrecht-space-inline-md, 16px);
	border: 1px solid var(--utrecht-alert-info-border-color, currentColor);
	background: var(--utrecht-alert-info-background-color, transparent);
}

.pq-cosign__problem {
	color: var(--utrecht-feedback-danger-color, var(--color-error));
}

.pq-cosign__actions {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	gap: var(--utrecht-space-column-md, 16px);
	padding-block-start: var(--utrecht-space-block-md, 16px);
	border-block-start: 1px solid var(--utrecht-document-border-color, currentColor);
}
</style>
