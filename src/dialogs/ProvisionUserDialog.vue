<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
  ProvisionUserDialog: an admin gives an existing Nextcloud user an active
  account on a portal that offers sign-in with a Nextcloud account.

  The HTTP twin of `occ portaliq:account:provision`, so nobody needs a shell
  on the server. Its own file per ADR-004's modal-isolation rule. Spawned by
  the "Give a Nextcloud user access" header action on the Accounts page
  (src/lib/staffAccountActions.js). A refusal is shown here; it closes with
  the success sentence, or with null when cancelled.

  @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
-->
<template>
	<CnDialog
		:look="look"
		:name="t('portaliq', 'Give a Nextcloud user access')"
		:eyebrow="t('portaliq', 'Accounts')"
		size="normal"
		data-testid="provision-user"
		@closing="$emit('close', null)">
		<div class="provision__select">
			<NcSelect
				v-model="userChoice"
				:options="userOptions"
				:inputLabel="t('portaliq', 'Nextcloud user')"
				:loading="searching"
				:filterable="false"
				:taggable="true"
				:clearable="true"
				data-testid="provision-user-uid"
				@search="search" />
			<p class="provision__help">
				{{ t('portaliq', 'Search by name, or type the user id.') }}
			</p>
		</div>
		<div class="provision__select">
			<NcSelect
				v-model="portalChoice"
				:options="portalOptions"
				:inputLabel="t('portaliq', 'Portal')"
				:taggable="true"
				:clearable="false"
				data-testid="provision-user-portal" />
			<p class="provision__help">
				{{
					t(
						'portaliq',
						'The portal must offer sign-in with a Nextcloud account.',
					)
				}}
			</p>
		</div>
		<NcTextField
			v-model="fields.email"
			type="email"
			:label="t('portaliq', 'E-mail address (optional)')"
			data-testid="provision-user-email" />
		<NcCheckboxRadioSwitch
			v-model="fields.verifiedEmail"
			data-testid="provision-user-verified">
			{{ t('portaliq', 'I checked this address with its owner') }}
		</NcCheckboxRadioSwitch>
		<p
			v-if="refusal"
			class="provision__refusal"
			role="alert"
			data-testid="provision-user-refusal">
			{{ refusal }}
		</p>

		<template #actions>
			<NcButton @click="$emit('close', null)">
				{{ t('portaliq', 'Cancel') }}
			</NcButton>
			<NcButton
				variant="primary"
				:disabled="busy"
				data-testid="provision-user-confirm"
				@click="confirm">
				<template #icon>
					<AccountKeyOutline :size="20" />
				</template>
				{{ t('portaliq', 'Give access') }}
			</NcButton>
		</template>
	</CnDialog>
</template>

<script>
import { CnDialog } from '@conduction/nextcloud-vue'
import { translate as t } from '@nextcloud/l10n'
import {
	NcButton,
	NcCheckboxRadioSwitch,
	NcSelect,
	NcTextField,
} from '@nextcloud/vue'
import AccountKeyOutline from 'vue-material-design-icons/AccountKeyOutline.vue'
import { optionFor, optionValue } from '../lib/provisionUserOptions.js'
import { closeOrRefuse } from './submitDialog.js'

export default {
	name: 'ProvisionUserDialog',

	components: {
		AccountKeyOutline,
		CnDialog,
		NcButton,
		NcCheckboxRadioSwitch,
		NcSelect,
		NcTextField,
	},

	props: {
		/** The look to draw in; a spawned dialog gets the app's (src/lib/dialogLook.js). */
		look: {
			type: String,
			default: undefined,
		},

		/** Posts the fields; answers `{ok, message}`. */
		submit: {
			type: Function,
			required: true,
		},

		/** Answers the published portals as `[{id, label}]`. */
		loadPortals: {
			type: Function,
			default: async () => [],
		},

		/** Answers the Nextcloud users matching a search as `[{id, label}]`. */
		searchUsers: {
			type: Function,
			default: async () => [],
		},
	},

	emits: ['close'],

	/**
	 * @return {object} The dialog's state.
	 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
	 */
	data() {
		return {
			fields: { uid: '', portal: '', email: '', verifiedEmail: false },
			portalOptions: [],
			userOptions: [],
			searching: false,
			refusal: '',
			busy: false,
		}
	},

	computed: {
		/** The user as a select option. */
		userChoice: {
			get() {
				return optionFor(this.fields.uid, this.userOptions)
			},

			set(option) {
				this.fields.uid = optionValue(option)
			},
		},

		/** The portal as a select option. */
		portalChoice: {
			get() {
				return optionFor(this.fields.portal, this.portalOptions)
			},

			set(option) {
				this.fields.portal = optionValue(option)
			},
		},
	},

	/**
	 * Load the portals; preselect the only one.
	 *
	 * @return {Promise<void>}
	 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
	 */
	async mounted() {
		this.portalOptions = await this.loadPortals().catch(() => [])
		if (this.portalOptions.length === 1) {
			this.fields.portal = this.portalOptions[0].id
		}
	},

	methods: {
		t,

		/**
		 * Look up users as the admin types.
		 *
		 * @param {string} query The typed text.
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
		 */
		async search(query) {
			if (String(query || '').trim().length < 2) {
				return
			}
			this.searching = true
			this.userOptions = await this.searchUsers(query).catch(() => [])
			this.searching = false
		},

		/**
		 * Submit, then close on success or show the refusal.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
		 */
		async confirm() {
			this.busy = true
			this.refusal = ''
			const outcome = await this.submit({ ...this.fields })
			closeOrRefuse(this, outcome)
		},
	},
}
</script>

<style scoped>
.provision__select {
	margin-bottom: 12px;
}

.provision__select :deep(.v-select.select) {
	width: 100%;
	margin-bottom: 0;
}

.provision__help {
	margin: 4px 0 0;
	color: var(--color-text-maxcontrast);
	font-size: 13px;
	line-height: 1.3;
}

.provision__refusal {
	margin-top: 8px;
	color: var(--color-error-text);
}
</style>
