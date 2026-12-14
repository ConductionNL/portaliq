<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The people of the visitor's organisation with access to the portal, with
	role, last activity and the seats in use (client-organisation-users task
	2, REQ-COU-002). The reader answers the client administrator only; anyone
	else sees "Only an administrator sees the team." A failed read says "Not
	available right now.". Signed out the widget shows a sign-in prompt and
	reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-team" data-testid="nl-own-team">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="lines.length > 0">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<p v-if="seats" class="utrecht-paragraph" data-testid="nl-own-team-seats">
				{{ seats }}
			</p>
			<p
				v-if="actionFailed"
				class="utrecht-paragraph"
				role="alert"
				data-testid="nl-own-team-action-failed">
				{{ tr('The change could not be saved.') }}
			</p>
			<ul class="pq-team">
				<li
					v-for="item in lines"
					:key="item.key"
					class="pq-team__row"
					data-testid="nl-own-team-row">
					<span class="pq-team__name">{{ item.name }}</span>
					<DataBadge :text="item.role" state="info" />
					<span v-if="item.active" class="pq-team__meta">{{ tr('Last active {date}', { date: item.active }) }}</span>
					<button
						v-if="item.subjectRef"
						type="button"
						class="pq-team__action"
						data-testid="nl-own-team-role"
						@click="changeRole(item)">
						{{ item.roleKey === 'administrator' ? tr('Make member') : tr('Make administrator') }}
					</button>
					<button
						v-if="item.subjectRef"
						type="button"
						class="pq-team__action"
						data-testid="nl-own-team-withdraw"
						@click="withdraw(item)">
						{{ tr('Withdraw access') }}
					</button>
				</li>
			</ul>
		</template>
		<p
			v-else-if="forbidden"
			class="utrecht-paragraph"
			data-testid="nl-own-team-forbidden">
			{{ tr('Only an administrator sees the team.') }}
		</p>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-team-failed">
			{{ tr('Not available right now.') }}
		</p>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph"
			data-testid="nl-own-team-none">
			{{ tr('There is nothing to show here yet.') }}
		</p>
	</div>
</template>

<script>
import DataBadge from '../../components/mijn/DataBadge.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/rows.js'
import { ownShell } from '../ownData.js'
import ownRowsMixin from '../ownRowsMixin.js'
import { seatsText, teamLines } from './team.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
 */
export default {
	name: 'NlOwnTeam',

	components: { DataBadge, SignInPrompt },

	mixins: [ownRowsMixin],

	data() {
		return { team: null, forbidden: false, actionFailed: false }
	},

	computed: {
		/**
		 * @return {Array<object>} One line per person.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
		 */
		lines() {
			return teamLines(this.team, this.tr, this.mijn?.locale || this.locale)
		},

		/**
		 * @return {string} The seats in use against the limit.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
		 */
		seats() {
			return seatsText(this.team, this.tr)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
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
		 * Read the team again when the shell's data changes.
		 *
		 * @return {void}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
		 */
		mijn() {
			this.loadTeam()
		},
	},

	mounted() {
		this.loadTeam()
	},

	methods: {
		/**
		 * Flip a colleague between administrator and member, then read the team again.
		 *
		 * @param {{subjectRef: string, roleKey: string}} item The team line.
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
		 */
		async changeRole(item) {
			const shell = ownShell(this.mijn)
			if (!shell || typeof shell.api.changeTeamRole !== 'function') {
				return
			}
			const next = item.roleKey === 'administrator' ? 'member' : 'administrator'
			const answer = await shell.api.changeTeamRole(item.subjectRef, next)
			this.actionFailed = answer.ok !== true
			await this.loadTeam()
		},

		/**
		 * Withdraw a colleague's access, then read the team again.
		 *
		 * @param {{subjectRef: string}} item The team line.
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
		 */
		async withdraw(item) {
			const shell = ownShell(this.mijn)
			if (!shell || typeof shell.api.withdrawTeamMember !== 'function') {
				return
			}
			const answer = await shell.api.withdrawTeamMember(item.subjectRef)
			this.actionFailed = answer.ok !== true
			await this.loadTeam()
		},

		/**
		 * Read the team through the shell's api; 403 means the visitor is no administrator.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
		 */
		async loadTeam() {
			const shell = ownShell(this.mijn)
			if (!shell || typeof shell.api.fetchTeam !== 'function') {
				return
			}
			this.loading = true
			this.failed = false
			this.forbidden = false
			const answer = await shell.api.fetchTeam().catch(() => null)
			this.loading = false
			if (answer?.status === 403) {
				this.forbidden = true
				this.team = null
			} else if (answer?.ok === true) {
				this.team = answer.team
			} else {
				this.failed = true
				this.team = null
			}
		},
	},
}
</script>

<style scoped>
.pq-team {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-team__row {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.25rem 0.75rem;
	padding-block: 0.5rem;
	border-block-end: 1px solid var(--nldesign-website-record-pairs-rule-color, currentcolor);
}

.pq-team__name {
	flex: 1 1 8rem;
}

.pq-team__action {
	min-block-size: 44px;
	padding-inline: 0.75rem;
}

.pq-team__meta {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}
</style>
