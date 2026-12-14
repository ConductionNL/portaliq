<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	"Signing in and security" on My details (board zuidwaard/PtAccount): the
	devices the resident is signed in on, this one marked, every other one with
	its own Sign out, and Sign out everywhere, which ends this session too (the
	page emits `removed`, the shell signs out).
-->
<template>
	<section
		class="pq-signin-security"
		aria-labelledby="pq-signin-security-title"
		data-testid="signin-security">
		<h2 id="pq-signin-security-title" class="utrecht-heading-3">
			{{ t('Signing in and security') }}
		</h2>
		<p v-if="devices === null" class="utrecht-paragraph" role="status">
			{{ t('Loading…') }}
		</p>
		<p
			v-else-if="devices === false"
			class="utrecht-paragraph"
			role="status"
			data-testid="signin-devices-unavailable">
			{{ t('Your devices could not be loaded.') }}
		</p>
		<template v-else>
			<p
				v-if="byEmailLink"
				class="utrecht-paragraph"
				data-testid="signin-email-link-intro">
				{{
					t(
						'You sign in with a link we send to your e-mail address. There is no password to forget or to steal. A link works for 15 minutes and once.',
					)
				}}
			</p>
			<p class="utrecht-paragraph">
				{{
					t(
						'These are the devices you are signed in on. Sign out on a device you no longer use.',
					)
				}}
			</p>
			<ul class="pq-signin-security__devices" data-testid="signin-devices">
				<li
					v-for="row in devices"
					:key="row.id"
					class="pq-signin-security__device"
					:data-current="row.current ? 'true' : null"
					data-testid="signin-device">
					<span class="pq-signin-security__text">
						<strong>{{ title(row) }}</strong>
						<span class="pq-signin-security__meta">{{ meta(row) }}</span>
					</span>
					<span
						v-if="row.current"
						class="pq-signin-security__this"
						data-testid="signin-device-this"
						>{{ t('This device') }}</span
					>
					<button
						v-else
						type="button"
						class="utrecht-button utrecht-button--subtle"
						:disabled="busy"
						:aria-label="
							t('Sign out on {device}', { device: title(row) })
						"
						data-testid="signin-device-signout"
						@click="signOut(row)">
						{{ t('Sign out') }}
					</button>
				</li>
			</ul>
			<p
				v-if="notice"
				class="utrecht-paragraph"
				:role="notice.role"
				data-testid="signin-security-notice">
				{{ notice.text }}
			</p>
			<p class="pq-signin-security__everywhere">
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					:disabled="busy"
					data-testid="signin-signout-everywhere"
					@click="signOutEverywhere">
					{{ t('Sign out everywhere') }}
				</button>
				<span class="pq-signin-security__meta">{{
					t(
						'Is there a device you do not recognise? Sign out everywhere and call us.',
					)
				}}</span>
			</p>
		</template>
	</section>
</template>

<script>
import { readerLocale } from './format.js'
import { deviceMeta, deviceTitle, signedInByEmailLink } from './signInDevices.js'

// Without it the buttons' classes name nothing (as in InboxBlock).
import '@utrecht/button-css/dist/index.css'

export default {
	name: 'SignInSecurity',

	props: {
		/** The portal API adapter (`fetchSignInDevices`, `signOutDevice`, `signOutEverywhere`). */
		api: { type: Object, required: true },
		/** The translator `t(key, vars)`. */
		t: { type: Function, required: true },
		/** The reader's locale; the page's `<html lang>` when empty. */
		locale: { type: String, default: '' },
		/** A list to show without fetching (test seam). */
		initialDevices: { type: Array, default: null },
	},

	emits: ['removed'],

	data() {
		return {
			devices: this.initialDevices,
			busy: false,
			notice: null,
			live: true,
		}
	},

	computed: {
		/** Whether this device came in by an e-mail link. */
		byEmailLink() {
			return signedInByEmailLink(this.devices)
		},
	},

	/**
	 * Read the devices when the card opens.
	 *
	 * @return {Promise<void>} Resolves when read.
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	async mounted() {
		if (this.initialDevices === null) {
			await this.load()
		}
	},

	beforeUnmount() {
		this.live = false
	},

	methods: {
		title(row) {
			return deviceTitle(row.device, this.t)
		},

		meta(row) {
			return deviceMeta(row, this.t, readerLocale(this.locale))
		},

		async load() {
			const devices = await this.api.fetchSignInDevices()
			if (this.live) {
				this.devices = Array.isArray(devices) ? devices : false
			}
		},

		/**
		 * Sign one other device out and read the list again.
		 *
		 * @param {object} row The device.
		 * @return {Promise<void>} Resolves when done.
		 *
		 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
		 */
		async signOut(row) {
			this.busy = true
			const device = this.title(row)
			const answer = await this.api.signOutDevice(row.id)
			this.notice = answer?.ok
				? {
						role: 'status',
						text: this.t('{device} is signed out.', { device }),
					}
				: {
						role: 'alert',
						text: this.t('The device could not be signed out.'),
					}
			await this.load()
			this.busy = false
		},

		/**
		 * Sign out on every device, this one included: the shell signs out.
		 *
		 * @return {Promise<void>} Resolves when done.
		 *
		 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
		 */
		async signOutEverywhere() {
			this.busy = true
			const answer = await this.api.signOutEverywhere()
			if (answer?.ok && answer.data?.complete === true) {
				this.$emit('removed')
				return
			}
			this.notice = {
				role: 'alert',
				text: this.t('Not every device could be signed out. Try again.'),
			}
			await this.load()
			this.busy = false
		},
	},
}
</script>

<style scoped>
.pq-signin-security > * + * {
	margin-block-start: var(--utrecht-space-block-md, 1rem);
}

.pq-signin-security__devices {
	list-style: none;
	margin-inline: 0;
	padding: 0;
}

.pq-signin-security__device {
	display: flex;
	align-items: center;
	gap: var(--utrecht-space-inline-md, 1rem);
	padding-block: var(--utrecht-space-block-sm, 0.75rem);
	border-block-end: 1px solid var(--utrecht-color-grey-90, #e6e6e6);
}

.pq-signin-security__text {
	display: flex;
	flex: 1;
	flex-direction: column;
	gap: 2px;
}

.pq-signin-security__meta {
	color: var(--utrecht-paragraph-small-color, #5c616b);
	font-size: 0.875rem;
}

.pq-signin-security__this {
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
	font-size: 0.875rem;
}

.pq-signin-security__everywhere {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: var(--utrecht-space-inline-md, 1rem);
}
</style>
