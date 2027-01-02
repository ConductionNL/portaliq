<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The Beveiliging card of the account page (board conduction/PtAccount):
	how the visitor signs in, whether a second step is on with a link to
	manage it, and when this session signed in. With `showDevices` it also
	lists where the visitor is signed in, this device marked and every other
	one with a sign-out button (REQ-IPP-008). Only the visitor's own sign-in
	is read (REQ-IPP-007); signed out the widget shows a sign-in prompt and
	reads nothing.
-->
<template>
	<section class="nl-own-security" data-testid="nl-own-security">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<p
			v-else-if="failed"
			role="status"
			class="utrecht-paragraph"
			data-testid="nl-own-security-failed">
			{{ tr('Not available right now.') }}
		</p>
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
			<!-- The devices list marks this device itself (board PtAccount). -->
			<div
				v-if="since && !showDevices"
				class="nl-own-security__row"
				data-testid="nl-own-security-session">
				<span class="nl-own-security__text">
					<strong>{{ tr('This session') }}</strong>
					<span class="nl-own-security__line">
						{{ tr('Signed in on {date}', { date: since }) }}
					</span>
				</span>
			</div>
			<div
				v-if="showDevices"
				class="nl-own-security__devices"
				data-testid="nl-own-security-devices">
				<h3 class="nl-own-security__subhead">
					{{ tr('Where you are signed in') }}
				</h3>
				<p
					v-if="deviceList === false"
					role="status"
					class="nl-own-security__line"
					data-testid="nl-own-security-devices-failed">
					{{ tr('Your devices could not be loaded.') }}
				</p>
				<ul v-else-if="rows.length" class="nl-own-security__list">
					<li
						v-for="row in rows"
						:key="row.id"
						class="nl-own-security__row"
						data-testid="nl-own-security-device">
						<span class="nl-own-security__text">
							<strong>{{ row.title }}</strong>
							<span v-if="row.meta" class="nl-own-security__line">{{
								row.meta
							}}</span>
						</span>
						<span
							v-if="row.current"
							class="nl-own-security__line"
							data-testid="nl-own-security-this-device">
							{{ tr('This device') }}
						</span>
						<button
							v-else
							type="button"
							class="utrecht-button utrecht-button--subtle"
							:disabled="busy === row.id"
							data-testid="nl-own-security-sign-out"
							@click="signOut(row)">
							{{ tr('Sign that device out') }}
						</button>
					</li>
				</ul>
			</div>
		</div>
	</section>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import ownCard from '../ownCardMixin.js'
import {
	deviceRows,
	fetchOwnDevices,
	fetchOwnSecurity,
	secondStepRow,
	signedInDate,
	signOutOwnDevice,
	wayInText,
} from './security.js'

import '@utrecht/button-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * The sign-in protection card. Its props (label, mijn, signInRoutes,
 * locale), the prompt's props and the translator come from ownCardMixin.
 *
 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
 */
export default {
	name: 'NlOwnSecurity',

	components: { SignInPrompt },

	mixins: [ownCard],

	props: {
		/** Also list where the visitor is signed in, with a sign-out per other device. */
		showDevices: { type: Boolean, default: false },
	},

	data() {
		return { answer: null, failed: false, deviceList: null, busy: '' }
	},

	computed: {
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
		 * @return {Array<object>} The signed-in devices as rows.
		 * @spec openspec/changes/account-signed-in-devices/specs/portal-profile/spec.md#requirement-the-account-page-lists-where-the-person-is-signed-in-req-ipp-008
		 */
		rows() {
			return deviceRows(this.deviceList, {
				t: this.tr,
				locale: this.mijn?.locale || this.locale,
			})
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
			if (!this.shell) {
				return
			}
			this.answer = await fetchOwnSecurity(this.shell.api)
			this.failed = this.answer === null
			if (this.showDevices && !this.failed) {
				await this.loadDevices()
			}
		},

		/**
		 * Read where the visitor is signed in.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/account-signed-in-devices/specs/portal-profile/spec.md#requirement-the-account-page-lists-where-the-person-is-signed-in-req-ipp-008
		 */
		async loadDevices() {
			const devices = await fetchOwnDevices(this.shell.api)
			this.deviceList = devices === null ? false : devices
		},

		/**
		 * Sign one other device out and read the list again.
		 *
		 * @param {{id: string}} row The device's row.
		 * @return {Promise<void>}
		 * @spec openspec/changes/account-signed-in-devices/specs/portal-profile/spec.md#requirement-the-account-page-lists-where-the-person-is-signed-in-req-ipp-008
		 */
		async signOut(row) {
			this.busy = row.id
			await signOutOwnDevice(this.shell.api, row.id)
			this.busy = ''
			await this.loadDevices()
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

.nl-own-security__subhead {
	margin: 14px 0 0;
	padding-top: 14px;
	border-top: 1px solid var(--nldesign-color-border, currentcolor);
	font-size: 14px;
	font-weight: 700;
}

.nl-own-security__list {
	margin: 0;
	padding: 0;
	list-style: none;
}

.nl-own-security__list .nl-own-security__row:first-child {
	border-top: 0;
}

.nl-own-security__line {
	margin: 0;
	font-size: 13px;
	color: var(--nldesign-color-text-muted, inherit);
}
</style>
