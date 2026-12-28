<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The users of the client's environment, read through the platform API broker
	(client-organisation-users task 6, REQ-COU-007 to REQ-COU-012). Without the
	environment's consent, or for a member, it shows the authored ticket text and
	button as before. An environment that does not answer shows "cannot be read
	right now" with no list and no actions. Signed out it shows a sign-in prompt.
-->
<template>
	<div class="nl-env-users" data-testid="nl-environment-users">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="state.view === 'ticket'">
			<p class="utrecht-paragraph" data-testid="nl-environment-users-ticket">
				{{ ticketText }}
			</p>
			<a
				v-if="ticketHref"
				class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--primary-action"
				:href="ticketHref"
				>{{ ticketLabel }}</a
			>
		</template>
		<p
			v-else-if="state.view === 'unavailable'"
			class="utrecht-paragraph"
			role="status"
			data-testid="nl-environment-users-unavailable">
			{{ tr('The users of your environment cannot be read right now.') }}
		</p>
		<template v-else>
			<p class="utrecht-paragraph" data-testid="nl-environment-users-counts">
				{{ countsText }}
			</p>
			<div class="pq-env-users__filters">
				<label>
					{{ tr('Group') }}
					<input
						v-model="group"
						type="text"
						data-testid="nl-environment-users-group"
						@change="load" />
				</label>
				<label>
					{{ tr('Search by name') }}
					<input v-model="search" type="search" />
				</label>
				<label>
					<input v-model="inactiveOnly" type="checkbox" />
					{{ tr('Not signed in for 90 days') }}
				</label>
			</div>
			<table
				class="utrecht-table pq-env-users"
				data-testid="nl-environment-users-table">
				<thead>
					<tr>
						<th scope="col">{{ tr('User') }}</th>
						<th scope="col">{{ tr('E-mail address') }}</th>
						<th scope="col">{{ tr('Group') }}</th>
						<th scope="col">{{ tr('Last active') }}</th>
					</tr>
				</thead>
				<tbody>
					<tr
						v-for="user in shown"
						:key="user.id"
						data-testid="nl-environment-users-row">
						<td>{{ user.displayName || user.id }}</td>
						<td>{{ user.email || '' }}</td>
						<td>{{ (user.groups || []).join(', ') }}</td>
						<td>{{ statusLabel(user) }}</td>
					</tr>
				</tbody>
			</table>
			<p
				v-if="note"
				class="utrecht-paragraph"
				role="status"
				data-testid="nl-environment-users-note">
				{{ note }}
			</p>
			<div v-if="state.actions" class="pq-env-users__actions">
				<button type="button" class="utrecht-button" @click="download">
					{{ tr('Download as CSV') }}
				</button>
				<button
					type="button"
					class="utrecht-button"
					data-testid="nl-environment-users-revoke"
					@click="revokeInactive">
					{{
						tr('Revoke the licences of users not signed in for 90 days')
					}}
				</button>
				<form class="pq-env-users__invite" @submit.prevent="inviteGuest">
					<label>
						{{ tr('E-mail address') }}
						<input
							v-model="guestEmail"
							type="email"
							autocomplete="email"
							required />
					</label>
					<button type="submit" class="utrecht-button">
						{{ tr('Invite a guest') }}
					</button>
				</form>
			</div>
		</template>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownShell } from '../ownData.js'
import ownRowsMixin from '../ownRowsMixin.js'
import { filterUsers, notSignedIn, pageState } from './environmentUsers.js'

import '@utrecht/button-link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'
import '@utrecht/table-css/dist/index.css'

/**
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
 */
export default {
	name: 'NlEnvironmentUsers',

	components: { SignInPrompt },

	mixins: [ownRowsMixin],

	props: {
		/** The text shown without consent: where to ask instead. */
		ticketText: { type: String, default: '' },
		/** The ticket button's label. */
		ticketLabel: { type: String, default: '' },
		/** Where the ticket button leads. */
		ticketHref: { type: String, default: '' },
	},

	data() {
		return {
			answer: null,
			group: '',
			search: '',
			inactiveOnly: false,
			guestEmail: '',
			note: '',
		}
	},

	computed: {
		/**
		 * @return {{view: string, actions: boolean}} Which view the page shows.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-not-shown-when-the-environment-cannot-be-reached-req-cou-010
		 */
		state() {
			return this.answer
				? pageState(this.answer)
				: { view: 'unavailable', actions: false }
		},

		/**
		 * @return {object[]} The users after the filters.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
		 */
		shown() {
			return filterUsers(this.answer?.users, {
				inactiveOnly: this.inactiveOnly,
				search: this.search,
			})
		},

		/**
		 * @return {string} The counts line above the list.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
		 */
		countsText() {
			const counts = this.answer?.counts || {}
			return this.tr(
				'{active} active, {inactive} not signed in for 90 days, {invited} invited',
				{
					active: counts.active ?? 0,
					inactive: counts.notSignedIn ?? 0,
					invited: counts.invited ?? 0,
				},
			)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},

	watch: {
		/**
		 * Read again when the shell's data changes.
		 *
		 * @return {void}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
		 */
		mijn() {
			this.load()
		},
	},

	/**
	 * Read the environment's users once the block is on the page.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
	 * @return {void}
	 */
	mounted() {
		this.load()
	},

	methods: {
		/**
		 * Read the users of the chosen group.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
		 */
		async load() {
			const shell = ownShell(this.mijn)
			if (!shell || typeof shell.api.fetchEnvironmentUsers !== 'function') {
				return
			}
			this.answer = await shell.api
				.fetchEnvironmentUsers(this.group.trim())
				.catch(() => null)
		},

		/**
		 * @param {object} user The user.
		 * @return {string} Its status in words.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
		 */
		statusLabel(user) {
			const words = {
				active: 'Active',
				invited: 'Invited',
				inactive: 'Not active',
				guest: 'Guest',
			}
			if (
				user?.status !== 'invited'
				&& notSignedIn(user, Math.floor(Date.now() / 1000))
			) {
				return this.tr('Not signed in for 90 days')
			}
			return this.tr(words[user?.status] || 'Active')
		},

		/**
		 * Download the filtered users as CSV with the visible columns.
		 *
		 * @return {void}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-users-and-groups-of-the-environment-req-cou-007
		 */
		download() {
			const quote = (value) => {
				const text = String(value ?? '')
				const safe = /^[=+\-@\t\r]/.test(text) ? `'${text}` : text
				return `"${safe.replace(/"/g, '""')}"`
			}
			const header = [
				this.tr('User'),
				this.tr('E-mail address'),
				this.tr('Group'),
			]
			const rows = this.shown.map((user) => [
				user.displayName || user.id,
				user.email,
				(user.groups || []).join(', '),
			])
			const csv =
				[header, ...rows].map((row) => row.map(quote).join(',')).join('\r\n')
				+ '\r\n'
			const link = document.createElement('a')
			link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }))
			link.download = 'users.csv'
			link.click()
			URL.revokeObjectURL(link.href)
		},

		/**
		 * Revoke the licences of the users not signed in for 90 days, then read again.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-manages-licences-roles-storage-and-groups-req-cou-008
		 */
		async revokeInactive() {
			const shell = ownShell(this.mijn)
			const ids = filterUsers(this.answer?.users, { inactiveOnly: true }).map(
				(user) => user.id,
			)
			if (!shell || ids.length === 0) {
				return
			}
			const licensed = (this.answer?.users || []).filter(
				(user) => user.status !== 'invited',
			).length
			const result = await shell.api.revokeEnvironmentLicences(ids, licensed)
			this.note = result.ok
				? this.tr(
						'{count} licences revoked; their files stay. Next month counts {next}.',
						{
							count: result.revoked.length,
							next: result.nextMonth,
						},
					)
				: this.tr('The change could not be saved.')
			await this.load()
		},

		/**
		 * Invite a guest; the server checks the role and the address.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-user-or-a-guest-to-the-environment-req-cou-009
		 */
		async inviteGuest() {
			const shell = ownShell(this.mijn)
			if (!shell) {
				return
			}
			const result = await shell.api.inviteEnvironmentGuest(
				this.guestEmail.trim(),
				'',
			)
			this.note = result.ok
				? this.tr('Guest invited. Their sign-in asks for a second step.')
				: this.tr('The change could not be saved.')
			if (result.ok) {
				this.guestEmail = ''
				await this.load()
			}
		},
	},
}
</script>
