<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The Beveiliging card of the account page (board conduction/PtAccount):
	how the visitor signs in, whether a second step is on with a link to
	manage it, and when this session signed in. Only the visitor's own
	sign-in is read (REQ-IPP-007); signed out the widget shows a sign-in
	prompt and reads nothing.
-->
<template>
	<section class="nl-own-security" data-testid="nl-own-security">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<div v-else-if="answer" class="nl-own-security__card">
			<h2 v-if="label" class="nl-own-security__head">
				{{ label }}
			</h2>
			<p class="nl-own-security__line" data-testid="nl-own-security-way-in">
				{{ tr(wayIn) }}
			</p>
			<div
				v-if="step"
				class="nl-own-security__row"
				data-testid="nl-own-security-step">
				<span class="nl-own-security__text">
					<strong>{{ tr('Second step') }}</strong>
					<span class="nl-own-security__line">{{ tr(step.value) }}</span>
				</span>
				<a
					v-if="step.manageUrl"
					class="utrecht-link"
					:href="step.manageUrl"
					data-testid="nl-own-security-manage">
					{{ tr('Manage') }}
				</a>
			</div>
			<div
				v-if="since"
				class="nl-own-security__row"
				data-testid="nl-own-security-session">
				<span class="nl-own-security__text">
					<strong>{{ tr('This session') }}</strong>
					<span class="nl-own-security__line">
						{{ tr('Signed in on {date}', { date: since }) }}
					</span>
				</span>
			</div>
		</div>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-security-failed">
			{{ tr('Not available right now.') }}
		</p>
	</section>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownShell } from '../ownData.js'
import { secondStepRow, signedInDate, wayInText } from './security.js'

import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * The sign-in protection card.
 *
 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
 */
export default {
	name: 'NlOwnSecurity',

	components: { SignInPrompt },

	props: {
		/** The card's heading. */
		label: { type: String, default: '' },
		/** The signed-in shell's data, handed down after the authored props. */
		mijn: { type: Object, default: null },
		/** The ways in a signed-out visitor is offered. */
		signInRoutes: { type: Array, default: () => [] },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	emits: ['navigate'],

	data() {
		return {
			answer: null,
			failed: false,
		}
	},

	computed: {
		/**
		 * @return {boolean} Whether the visitor is signed in.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		signedIn() {
			return ownShell(this.mijn) !== null
		},

		/**
		 * @return {object} The sign-in prompt's props.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		promptProps() {
			return {
				label: this.label,
				signInRoutes: this.signInRoutes,
				locale: this.locale,
			}
		},

		/**
		 * @return {string} The sentence naming the way in.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		wayIn() {
			return wayInText(this.answer?.wayIn)
		},

		/**
		 * @return {object|null} The second-step row.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		step() {
			return secondStepRow(this.answer)
		},

		/**
		 * @return {string} When this session signed in.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		since() {
			return signedInDate(
				this.answer?.signedInAt,
				this.mijn?.locale || this.locale,
			)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},

	mounted() {
		this.load()
	},

	methods: {
		/**
		 * Read the visitor's own sign-in protection once.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		async load() {
			const shell = ownShell(this.mijn)
			if (!shell || typeof shell.api.fetchOwnSecurity !== 'function') {
				return
			}
			const answer = await shell.api.fetchOwnSecurity()
			if (answer) {
				this.answer = answer
			} else {
				this.failed = true
			}
		},
	},
}
</script>

<style scoped>
.nl-own-security__card {
	display: flex;
	flex-direction: column;
	gap: 4px;
	padding: 24px;
	background: var(--utrecht-document-background-color, Canvas);
	border: 1px solid var(--nldesign-color-border, currentcolor);
	border-radius: 10px;
}

.nl-own-security__head {
	margin: 0 0 6px;
	font-size: 16px;
	font-weight: 700;
}

.nl-own-security__row {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 16px;
	padding: 14px 0;
	border-top: 1px solid var(--nldesign-color-border, currentcolor);
}

.nl-own-security__text {
	display: flex;
	flex-direction: column;
	gap: 2px;
	font-size: 14px;
}

.nl-own-security__line {
	margin: 0;
	font-size: 13px;
	color: var(--nldesign-color-text-muted, inherit);
}
</style>
