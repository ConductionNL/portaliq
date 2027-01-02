<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->
<!--
  PortalClientSignin: how each client organisation of the portal's operator
  signs in (its identity provider, e-mail domain and since when), as the
  client's team page reads it (portaliq#5772). Saves through
  ClientSignInSettingsController, which only a portal administrator may call.

  @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
-->
<template>
	<div class="portal-client-signin" data-testid="portal-client-signin">
		<NcLoadingIcon v-if="state === 'loading'" />
		<NcNoteCard v-else-if="state === 'error'" type="error">
			{{
				t(
					'portaliq',
					'The client sign-in links could not be loaded. The portal needs an organisation.',
				)
			}}
		</NcNoteCard>
		<template v-else>
			<NcNoteCard
				v-if="notice"
				:type="noticeType"
				data-testid="portal-client-signin-notice">
				{{ notice }}
			</NcNoteCard>
			<p v-if="links.length === 0" data-testid="portal-client-signin-none">
				{{
					t(
						'portaliq',
						'Every client organisation signs in with portal accounts.',
					)
				}}
			</p>
			<table v-else class="portal-client-signin__table">
				<thead>
					<tr>
						<th scope="col">
							{{ t('portaliq', 'Client organisation') }}
						</th>
						<th scope="col">
							{{ t('portaliq', 'Identity provider') }}
						</th>
						<th scope="col">
							{{ t('portaliq', 'E-mail domain') }}
						</th>
						<th scope="col">
							{{ t('portaliq', 'Since') }}
						</th>
						<th scope="col">
							<span class="hidden-visually">{{
								t('portaliq', 'Actions')
							}}</span>
						</th>
					</tr>
				</thead>
				<tbody>
					<tr
						v-for="link in links"
						:key="link.clientOrganisation"
						data-testid="portal-client-signin-row">
						<td>{{ link.clientOrganisation }}</td>
						<td>{{ link.provider }}</td>
						<td>{{ link.domain }}</td>
						<td>{{ link.since }}</td>
						<td>
							<NcButton
								variant="tertiary"
								:disabled="saving"
								:aria-label="
									t(
										'portaliq',
										'Remove the sign-in link of {client}',
										{
											client: link.clientOrganisation,
										},
									)
								"
								data-testid="portal-client-signin-remove"
								@click="remove(link)">
								{{ t('portaliq', 'Remove') }}
							</NcButton>
						</td>
					</tr>
				</tbody>
			</table>
			<form
				class="portal-client-signin__form"
				data-testid="portal-client-signin-form"
				@submit.prevent="save">
				<fieldset class="portal-client-signin__fields">
					<legend>{{ t('portaliq', 'Set a sign-in link') }}</legend>
					<NcTextField
						v-model="draft.clientOrganisation"
						:label="t('portaliq', 'Client organisation')"
						data-testid="portal-client-signin-client" />
					<NcTextField
						v-model="draft.provider"
						:label="t('portaliq', 'Identity provider')"
						data-testid="portal-client-signin-provider" />
					<NcTextField
						v-model="draft.domain"
						:label="t('portaliq', 'E-mail domain')"
						data-testid="portal-client-signin-domain" />
					<NcTextField
						v-model="draft.since"
						type="date"
						:label="t('portaliq', 'Since')"
						data-testid="portal-client-signin-since" />
				</fieldset>
				<NcButton
					type="submit"
					variant="primary"
					:disabled="saving"
					data-testid="portal-client-signin-save">
					{{ t('portaliq', 'Save') }}
				</NcButton>
			</form>
		</template>
	</div>
</template>

<script>
import { NcButton, NcLoadingIcon, NcNoteCard, NcTextField } from '@nextcloud/vue'
import { appHttpTransport } from '../lib/appHttpTransport.js'
import { createPortalClientSignin, linkBody } from '../lib/portalClientSignin.js'
import portalWidgetMixin from './portalWidgetMixin.js'

/**
 * @return {{clientOrganisation: string, provider: string, domain: string, since: string}} An empty link.
 */
function emptyLink() {
	return { clientOrganisation: '', provider: '', domain: '', since: '' }
}

export default {
	name: 'PortalClientSignin',

	components: { NcButton, NcLoadingIcon, NcNoteCard, NcTextField },

	mixins: [portalWidgetMixin],

	data() {
		return {
			state: 'loading',
			links: [],
			draft: emptyLink(),
			saving: false,
			notice: '',
			noticeType: 'success',
		}
	},

	/**
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	created() {
		this.api = createPortalClientSignin(appHttpTransport())
		this.load()
	},

	methods: {
		/**
		 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
		 */
		async load() {
			const result = await this.api.load(this.slug)
			this.state = result.state
			this.links = result.settings?.links || []
		},

		/**
		 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
		 */
		async save() {
			if (await this.send(linkBody(this.draft))) {
				this.draft = emptyLink()
			}
		},

		/**
		 * @param {object} link The link to remove.
		 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
		 */
		async remove(link) {
			await this.send(linkBody(link, true))
		},

		/**
		 * @param {object} body The save body.
		 * @return {Promise<boolean>} Whether it was saved.
		 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
		 */
		async send(body) {
			this.saving = true
			const result = await this.api.save(this.slug, body)
			this.saving = false
			if (result.outcome === 'saved') {
				this.links = result.settings?.links || []
			}
			this.showOutcome(result.outcome)
			return result.outcome === 'saved'
		},

		/**
		 * Say how the save went.
		 *
		 * @param {string} outcome `saved`, `invalid` or `failed`.
		 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
		 */
		showOutcome(outcome) {
			const notices = {
				saved: t('portaliq', 'The client sign-in links are saved.'),
				invalid: t(
					'portaliq',
					'Check the client organisation, the identity provider, the e-mail domain and the date.',
				),
			}
			this.noticeType = outcome === 'saved' ? 'success' : 'error'
			this.notice =
				notices[outcome]
				|| t('portaliq', 'The client sign-in links could not be saved.')
		},
	},
}
</script>

<style scoped>
.portal-client-signin__table {
	inline-size: 100%;
	margin-block: 8px;
}

.portal-client-signin__table th,
.portal-client-signin__table td {
	padding: 4px 8px;
	text-align: start;
}

.portal-client-signin__fields {
	display: flex;
	flex-direction: column;
	gap: 4px;
	margin-block: 8px;
}
</style>
