<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The signed-in person's own account card (board conduction/PtTeam): a
	hexagon with the initials, the name as the card's heading, the
	organisation they act for, and the e-mail address their account carries,
	read-only because it comes from the organisation's account. Only the
	visitor's own details are read (REQ-IPP-001); signed out the widget shows
	a sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<section
		class="nl-own-account"
		data-testid="nl-own-account"
		:aria-label="label || null">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<div v-else-if="card" class="nl-own-account__card">
			<span class="nl-own-account__hex" aria-hidden="true">{{
				card.initials
			}}</span>
			<div class="nl-own-account__body">
				<div class="nl-own-account__head">
					<h2
						class="nl-own-account__name"
						data-testid="nl-own-account-name">
						{{ card.name }}
					</h2>
					<span
						v-if="card.subline"
						class="nl-own-account__subline"
						data-testid="nl-own-account-subline"
						>{{ card.subline }}</span
					>
				</div>
				<p
					v-if="intro"
					class="nl-own-account__intro"
					data-testid="nl-own-account-intro">
					{{ intro }}
				</p>
				<label v-if="card.email" class="nl-own-account__label">
					{{ tr('E-mail address') }}
					<input
						type="email"
						class="nl-own-account__field"
						data-testid="nl-own-account-email"
						:value="card.email"
						readonly />
					<span class="nl-own-account__help">{{
						tr("Comes from your organisation's account.")
					}}</span>
				</label>
				<label
					v-for="field in contact"
					:key="field.key"
					class="nl-own-account__label">
					{{ field.key === 'job' ? tr('Job') : tr('Phone for outages') }}
					<input
						:type="field.key === 'outagePhone' ? 'tel' : 'text'"
						class="nl-own-account__field"
						:data-testid="`nl-own-account-${field.key}`"
						:value="field.value"
						readonly />
					<span class="nl-own-account__help">{{
						tr(
							'Kept by your contact at the operator. Ask them to change it.',
						)
					}}</span>
				</label>
			</div>
		</div>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-account-failed">
			{{ tr('Not available right now.') }}
		</p>
	</section>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownShell } from '../ownData.js'
import { accountCard, contactFields } from './account.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * The own account card.
 *
 * @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001
 */
export default {
	name: 'NlOwnAccount',

	components: { SignInPrompt },

	inject: {
		siteOrganisationName: { default: () => () => '' },
	},

	props: {
		/** The card's name for a screen reader. */
		label: { type: String, default: '' },
		/** One line above the fields, in the portal's own words (board conduction/PtAccount). */
		intro: { type: String, default: '' },
		/** The signed-in shell's data, handed down after the authored props. */
		mijn: { type: Object, default: null },
		/** The ways in a signed-out visitor is offered. */
		signInRoutes: { type: Array, default: () => [] },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	emits: ['navigate'],

	data() {
		return { details: null, ownCard: null, failed: false }
	},

	computed: {
		/**
		 * @return {boolean} Whether the visitor is signed in.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001
		 */
		signedIn() {
			return ownShell(this.mijn) !== null
		},

		/**
		 * @return {object} The sign-in prompt's props.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001
		 */
		promptProps() {
			return {
				label: this.label,
				signInRoutes: this.signInRoutes,
				locale: this.locale,
			}
		},

		/**
		 * @return {object|null} The card's content.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001
		 */
		card() {
			if (!this.details) {
				return null
			}
			return accountCard(this.details, {
				organisationName: this.siteOrganisationName(),
			})
		},

		/**
		 * @return {Array<{key: string, value: string}>} Job and outage phone from the operator's contact.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
		 */
		contact() {
			return contactFields(this.ownCard)
		},

		/**
		 * @return {Function} The translator.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},

	/**
	 * Read the own details and the operator's fields once.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
	 */
	mounted() {
		this.load()
		this.loadOwnCard()
	},

	methods: {
		/**
		 * Read the visitor's own details once.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001
		 */
		async load() {
			const shell = ownShell(this.mijn)
			if (!shell || typeof shell.api.getDetails !== 'function') {
				return
			}
			try {
				this.details = await shell.api.getDetails()
				this.failed = !this.details
			} catch {
				this.failed = true
			}
		},

		/**
		 * Read the job and outage phone the operator keeps; a failure only leaves them out.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
		 */
		async loadOwnCard() {
			const shell = ownShell(this.mijn)
			if (!shell || typeof shell.api.fetchOwnCard !== 'function') {
				return
			}
			try {
				this.ownCard = await shell.api.fetchOwnCard()
			} catch {
				this.ownCard = null
			}
		},
	},
}
</script>

<style scoped>
.nl-own-account__card {
	display: grid;
	grid-template-columns: 96px 1fr;
	gap: 24px;
	padding: 24px;
	background: var(--utrecht-document-background-color, Canvas);
	border: 1px solid var(--nldesign-color-border, currentcolor);
	border-radius: 10px;
}

.nl-own-account__hex {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 96px;
	height: 111px;
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
	background: var(--nldesign-color-primary, CanvasText);
	color: var(--nldesign-color-primary-text, Canvas);
	font-size: 30px;
	font-weight: 700;
}

.nl-own-account__intro {
	margin: 0;
	font-size: 14px;
}

.nl-own-account__body {
	display: flex;
	flex-direction: column;
	gap: 18px;
	min-width: 0;
}

.nl-own-account__head {
	display: flex;
	flex-direction: column;
	gap: 4px;
}

.nl-own-account__name {
	margin: 0;
	font-size: 22px;
	font-weight: 700;
	line-height: 1.15;
	letter-spacing: -0.02em;
}

.nl-own-account__subline,
.nl-own-account__help {
	font-size: 14px;
	color: var(--nldesign-color-text-muted, inherit);
}

.nl-own-account__help {
	font-size: 13px;
	font-weight: 400;
}

.nl-own-account__label {
	display: flex;
	flex-direction: column;
	gap: 6px;
	max-width: 50%;
	font-size: 14px;
	font-weight: 600;
}

.nl-own-account__field {
	box-sizing: border-box;
	width: 100%;
	height: 44px;
	padding: 0 14px;
	border: 1px solid
		var(--nldesign-color-border-dark, var(--utrecht-color-grey-80, currentcolor));
	border-radius: 6px;
	background: var(--nldesign-color-primary-light, transparent);
	font: inherit;
	font-weight: 400;
}

@media (max-width: 640px) {
	.nl-own-account__card {
		grid-template-columns: 1fr;
	}

	.nl-own-account__label {
		max-width: none;
	}
}
</style>
