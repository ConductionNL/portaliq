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
			<section class="pq-team__card" data-testid="nl-own-team-card">
				<div class="pq-team__head">
					<h2 v-if="label" class="utrecht-heading-2 pq-team__title">
						{{ label }}
					</h2>
					<span class="pq-team__chips">
						<span
							class="pq-team__chip pq-team__chip--admin"
							data-testid="nl-own-team-admin-only"
							>{{ tr('Only for administrators') }}</span
						>
						<span
							v-if="seats"
							class="pq-team__chip"
							data-testid="nl-own-team-seats"
							>{{ seats }}</span
						>
					</span>
				</div>
				<p
					v-if="lede"
					class="utrecht-paragraph pq-team__lede"
					data-testid="nl-own-team-lede">
					{{ lede }}
				</p>
				<p
					v-if="actionFailed"
					class="utrecht-paragraph"
					role="alert"
					data-testid="nl-own-team-action-failed">
					{{ tr('The change could not be saved.') }}
				</p>
				<div class="pq-team__scroll">
					<table class="pq-team" data-testid="nl-own-team-table">
						<thead>
							<tr>
								<th scope="col" class="pq-team__th">
									{{ tr('Name') }}
								</th>
								<th scope="col" class="pq-team__th">
									{{ tr('Role') }}
								</th>
								<th scope="col" class="pq-team__th">
									{{ tr('May') }}
								</th>
								<th scope="col" class="pq-team__th">
									{{ tr('Last active') }}
								</th>
								<th scope="col" class="pq-team__th pq-team__th--end">
									{{ tr('Action') }}
								</th>
							</tr>
						</thead>
						<tbody>
							<tr
								v-for="item in lines"
								:key="item.key"
								class="pq-team__row"
								data-testid="nl-own-team-row">
								<td class="pq-team__td">
									<span class="pq-team__who">
										<span
											v-if="item.initials"
											class="pq-team__initials"
											:class="{
												'pq-team__initials--self': item.self,
											}"
											aria-hidden="true"
											data-testid="nl-own-team-initials"
											>{{ item.initials }}</span
										>
										<span class="pq-team__person">
											<strong class="pq-team__name">{{
												item.name
											}}</strong>
											<span
												v-if="item.email"
												class="pq-team__email"
												data-testid="nl-own-team-email"
												>{{ item.email }}</span
											>
										</span>
									</span>
								</td>
								<td class="pq-team__td">
									<DataBadge :text="item.role" state="info" />
								</td>
								<td
									class="pq-team__td pq-team__meta"
									data-testid="nl-own-team-may">
									{{ item.may }}
								</td>
								<td class="pq-team__td pq-team__nowrap">
									{{ item.active || tr('Not signed in yet') }}
								</td>
								<td class="pq-team__td pq-team__td--end">
									<span
										v-if="item.self"
										class="pq-team__self"
										data-testid="nl-own-team-self"
										>{{ tr("That's you") }}</span
									>
									<button
										v-if="item.subjectRef && !item.self"
										type="button"
										class="pq-team__action"
										data-testid="nl-own-team-role"
										@click="changeRole(item)">
										{{
											item.roleKey === 'administrator'
												? tr('Make member')
												: tr('Make administrator')
										}}
									</button>
									<button
										v-if="item.subjectRef && !item.self"
										type="button"
										class="pq-team__action"
										data-testid="nl-own-team-withdraw"
										@click="withdraw(item)">
										{{ tr('Withdraw access') }}
									</button>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
			</section>
			<section
				v-if="lines.length > 0"
				class="pq-team__card pq-team__roles"
				aria-labelledby="nl-own-team-roles-title"
				data-testid="nl-own-team-roles">
				<h3 id="nl-own-team-roles-title" class="pq-team__roles-title">
					{{ tr('Roles') }}
				</h3>
				<p class="pq-team__meta">
					{{ tr('Everyone has one role. Change it in the table above.') }}
				</p>
				<ul class="pq-team__role-list">
					<li
						v-for="role in roles"
						:key="role.key"
						class="pq-team__role"
						data-testid="nl-own-team-role-line">
						<span class="pq-team__role-name">{{ role.label }}</span>
						<span class="pq-team__meta">{{ role.text }}</span>
						<span
							class="pq-team__role-count"
							data-testid="nl-own-team-role-count"
							>{{ role.count }}</span
						>
					</li>
				</ul>
			</section>
			<form
				id="nl-own-team-invite"
				class="pq-team__invite"
				data-testid="nl-own-team-invite"
				@submit.prevent="invite">
				<label class="pq-team__field">
					<span>{{ tr('E-mail address of your colleague') }}</span>
					<input
						v-model="inviteEmail"
						type="email"
						required
						autocomplete="off"
						data-testid="nl-own-team-invite-email" />
				</label>
				<label class="pq-team__field">
					<span>{{ tr('Role') }}</span>
					<select
						v-model="inviteRole"
						data-testid="nl-own-team-invite-role">
						<option value="member">{{ tr('Member') }}</option>
						<option value="administrator">
							{{ tr('Administrator') }}
						</option>
					</select>
				</label>
				<button
					type="submit"
					class="pq-team__action"
					:disabled="inviting"
					data-testid="nl-own-team-invite-submit">
					{{ tr('Invite') }}
				</button>
				<p
					v-if="inviteNote"
					class="utrecht-paragraph"
					:role="inviteNote.ok ? 'status' : 'alert'"
					data-testid="nl-own-team-invite-note">
					{{ inviteNote.text }}
				</p>
			</form>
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
import { mijnTranslator } from '../../components/mijn/translator.js'
import { ownShell } from '../ownData.js'
import ownRowsMixin from '../ownRowsMixin.js'
import {
	inviteMessage,
	roleSummary,
	seatsText,
	teamLede,
	teamLines,
} from './team.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
 */
export default {
	name: 'NlOwnTeam',

	components: { DataBadge, SignInPrompt },

	mixins: [ownRowsMixin],

	data() {
		return {
			team: null,
			forbidden: false,
			actionFailed: false,
			inviteEmail: '',
			inviteRole: 'member',
			inviting: false,
			inviteNote: null,
		}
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
		 * @return {string} The counted line under the heading.
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
		 */
		lede() {
			return teamLede(this.team, this.tr)
		},

		/**
		 * @return {Array<object>} The roles with what each may and how many hold it.
		 * @spec openspec/changes/team-roles-block/specs/client-portal-site/spec.md#requirement-the-team-page-lists-the-roles-with-their-counts
		 */
		roles() {
			return roleSummary(this.lines, this.tr)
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
			const next =
				item.roleKey === 'administrator' ? 'member' : 'administrator'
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
		 * Invite a colleague; the server checks the role, the seats and the address.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
		 */
		async invite() {
			const shell = ownShell(this.mijn)
			if (
				!shell
				|| typeof shell.api.inviteTeamMember !== 'function'
				|| this.inviting
			) {
				return
			}
			this.inviting = true
			const answer = await shell.api.inviteTeamMember(
				this.inviteEmail.trim(),
				this.inviteRole,
			)
			this.inviting = false
			this.inviteNote = inviteMessage(answer.result, this.tr)
			if (this.inviteNote.ok) {
				this.inviteEmail = ''
				await this.loadTeam()
			}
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
/* Board conduction/PtTeam draws the team table and the roles each as a card;
   layout and theme tokens only. */
.pq-team__card {
	padding: 24px;
	background: var(--utrecht-document-background-color, Canvas);
	border: 1px solid var(--nldesign-color-border, currentcolor);
	border-radius: 10px;
}

/* Board conduction/PtTeam: the card's heading with the seats in use as a
   chip on the right. */
.pq-team__head {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 0.5rem 1rem;
	margin-block-end: 0.75rem;
}

.pq-team__title {
	margin: 0;
}

.pq-team__chips {
	display: flex;
	flex-wrap: wrap;
	gap: 0.5rem;
}

.pq-team__chip--admin {
	background-color: transparent;
	border: 1px solid currentcolor;
}

/* Board conduction/PtTeam: the counted line under the heading, muted. */
.pq-team__lede {
	margin-block: 0 0.75rem;
	color: var(--utrecht-document-muted-color, inherit);
}

.pq-team__chip {
	padding: 0.25rem 0.75rem;
	border-radius: 999px;
	background-color: var(--utrecht-data-badge-background-color, Canvas);
	color: var(--utrecht-data-badge-color, CanvasText);
	font-size: 0.8125rem;
	font-weight: 600;
	white-space: nowrap;
}

/* Board conduction/PtTeam: a table with Name, Role, May, Last active and
   Action, mono capitals in the heads and a rule under every row. */
.pq-team__scroll {
	overflow-x: auto;
}

.pq-team {
	inline-size: 100%;
	border-collapse: collapse;
}

.pq-team__th {
	padding: 0.75rem 1rem;
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
	color: var(--utrecht-document-muted-color, inherit);
	font-family: var(--utrecht-code-font-family, inherit);
	font-size: 0.6875rem;
	font-weight: 500;
	letter-spacing: 0.08em;
	text-align: start;
	text-transform: uppercase;
	white-space: nowrap;
}

.pq-team__td {
	padding: 0.75rem 1rem;
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
	vertical-align: middle;
}

.pq-team__row:last-child > .pq-team__td {
	border-block-end: 0;
}

.pq-team__th--end,
.pq-team__td--end {
	text-align: end;
}

.pq-team__nowrap {
	white-space: nowrap;
}

.pq-team__who {
	display: flex;
	align-items: center;
	gap: 0.75rem;
}

.pq-team__person {
	display: flex;
	flex-direction: column;
}

.pq-team__email {
	color: var(--utrecht-document-muted-color, inherit);
	font-family: var(--utrecht-code-font-family, inherit);
	font-size: 0.75rem;
}

/* The mark of board conduction/PtTeam: the house mark with the initials,
   in the data badge's colours. */
.pq-team__initials {
	display: inline-flex;
	flex: 0 0 auto;
	align-items: center;
	justify-content: center;
	inline-size: 2.25rem;
	block-size: 2.5625rem;
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
	background-color: var(--utrecht-data-badge-background-color, Canvas);
	color: var(--utrecht-data-badge-color, CanvasText);
	font-size: 0.75rem;
	font-weight: var(--utrecht-heading-font-weight, 700);
}

/* Board conduction/PtTeam: the visitor's own row has the dark mark and
   "Dat ben jij" in place of the actions. */
.pq-team__initials--self {
	background-color: var(
		--utrecht-button-primary-action-background-color,
		CanvasText
	);
	color: var(--utrecht-button-primary-action-color, Canvas);
}

.pq-team__self {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
	font-weight: 600;
	white-space: nowrap;
}

.pq-team__action {
	min-block-size: 44px;
	padding-inline: 0.75rem;
}

.pq-team__invite {
	display: flex;
	flex-wrap: wrap;
	align-items: flex-end;
	gap: 0.5rem 0.75rem;
	margin-block-start: 1rem;
}

.pq-team__field {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
}

.pq-team__roles {
	margin-block-start: 1.5rem;
}

.pq-team__roles-title {
	margin-block: 0 0.25rem;
}

.pq-team__role-list {
	display: flex;
	flex-direction: column;
	margin: 0.75rem 0 0;
	padding: 0;
	list-style: none;
}

.pq-team__role {
	display: grid;
	grid-template-columns: 10rem 1fr auto;
	align-items: center;
	gap: 0.75rem;
	padding-block: 0.75rem;
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
}

.pq-team__role-name,
.pq-team__role-count {
	font-weight: 600;
}

.pq-team__meta {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}
</style>
