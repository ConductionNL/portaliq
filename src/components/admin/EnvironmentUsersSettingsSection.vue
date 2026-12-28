<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
 The staff settings behind the client environment users page
 (client-organisation-users REQ-COU-012): the platform API broker's
 address, token and timeout, the consent per environment (off until staff
 turn it on) and which environment belongs to which client organisation.
 The token is never shown back; the server says only whether one is stored.
-->
<template>
	<NcSettingsSection
		id="section-environment-users"
		class="cn-settings-section--wide"
		:name="t('portaliq', 'Client environment users')"
		:description="
			t(
				'portaliq',
				'A client administrator can see and manage the users of their own environment on the portal, read through the platform API broker. Nothing is read from an environment until you turn on its consent here.',
			)
		">
		<p v-if="loadError" class="portaliq-environment-users__hint" role="alert">
			{{ loadError }}
		</p>
		<form
			v-else
			class="portaliq-environment-users"
			data-testid="admin-environment-users"
			@submit.prevent="save">
			<NcTextField
				v-model="form.brokerUrl"
				:label="t('portaliq', 'Broker address')"
				:error="refused.includes('brokerUrl')"
				:helperText="
					refused.includes('brokerUrl')
						? t('portaliq', 'Use an http or https address.')
						: ''
				"
				:disabled="saving"
				data-testid="admin-environment-users-url" />
			<NcPasswordField
				v-model="form.token"
				:label="
					form.tokenSet
						? t('portaliq', 'New broker token (a token is stored)')
						: t('portaliq', 'Broker token')
				"
				:disabled="saving || form.clearToken"
				autocomplete="new-password"
				data-testid="admin-environment-users-token" />
			<NcCheckboxRadioSwitch
				v-if="form.tokenSet"
				v-model="form.clearToken"
				:disabled="saving">
				{{ t('portaliq', 'Remove the stored token') }}
			</NcCheckboxRadioSwitch>
			<NcTextField
				v-model="form.timeout"
				:label="t('portaliq', 'Timeout in seconds')"
				:error="refused.includes('timeout')"
				:helperText="
					refused.includes('timeout')
						? t('portaliq', 'Use a whole number from 1 to 60.')
						: ''
				"
				inputmode="numeric"
				:disabled="saving"
				data-testid="admin-environment-users-timeout" />

			<fieldset class="portaliq-environment-users__group">
				<legend>{{ t('portaliq', 'Consent per environment') }}</legend>
				<p
					v-if="refused.includes('environments')"
					class="portaliq-environment-users__error">
					{{
						t(
							'portaliq',
							'An environment name uses letters, digits, dots, dashes and underscores only.',
						)
					}}
				</p>
				<div
					v-for="(row, index) in form.environments"
					:key="'environment-' + index"
					class="portaliq-environment-users__row">
					<NcTextField
						v-model="row.environment"
						:label="t('portaliq', 'Environment')"
						:disabled="saving" />
					<NcCheckboxRadioSwitch
						v-model="row.consent"
						type="switch"
						:disabled="saving">
						{{ t('portaliq', 'The portal may read its users') }}
					</NcCheckboxRadioSwitch>
				</div>
				<NcButton
					variant="secondary"
					:disabled="saving"
					data-testid="admin-environment-users-add-environment"
					@click="
						form.environments.push({ environment: '', consent: false })
					">
					{{ t('portaliq', 'Add environment') }}
				</NcButton>
			</fieldset>

			<fieldset class="portaliq-environment-users__group">
				<legend>{{ t('portaliq', 'Environment of each client') }}</legend>
				<p
					v-if="refused.includes('clients')"
					class="portaliq-environment-users__error">
					{{
						t(
							'portaliq',
							'An organisation or environment name uses letters, digits, dots, dashes and underscores only.',
						)
					}}
				</p>
				<div
					v-for="(row, index) in form.clients"
					:key="'client-' + index"
					class="portaliq-environment-users__row">
					<NcTextField
						v-model="row.organisation"
						:label="t('portaliq', 'Client organisation')"
						:disabled="saving" />
					<NcTextField
						v-model="row.environment"
						:label="t('portaliq', 'Environment (empty removes it)')"
						:disabled="saving" />
				</div>
				<NcButton
					variant="secondary"
					:disabled="saving"
					data-testid="admin-environment-users-add-client"
					@click="
						form.clients.push({ organisation: '', environment: '' })
					">
					{{ t('portaliq', 'Add client') }}
				</NcButton>
			</fieldset>

			<NcButton
				variant="primary"
				:disabled="saving"
				type="submit"
				data-testid="admin-environment-users-save">
				{{ t('portaliq', 'Save environment users settings') }}
			</NcButton>
			<p class="portaliq-environment-users__hint" role="status">
				<span v-if="saveError">{{ saveError }}</span>
				<span v-else-if="saved">{{ t('portaliq', 'Saved.') }}</span>
			</p>
		</form>
	</NcSettingsSection>
</template>

<script>
import axios from '@nextcloud/axios'
import { translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import {
	NcButton,
	NcCheckboxRadioSwitch,
	NcPasswordField,
	NcSettingsSection,
	NcTextField,
} from '@nextcloud/vue'
import {
	loadEnvironmentUsersSettings,
	refusedFields,
	saveEnvironmentUsersSettings,
	settingsForm,
} from '../../lib/environmentUsersSettings.js'

const URL = '/apps/portaliq/api/settings/environment-users'

export default {
	name: 'EnvironmentUsersSettingsSection',
	components: {
		NcButton,
		NcCheckboxRadioSwitch,
		NcPasswordField,
		NcSettingsSection,
		NcTextField,
	},

	data() {
		return {
			form: settingsForm({}),
			refused: [],
			saving: false,
			saved: false,
			saveError: '',
			loadError: '',
		}
	},

	/**
	 * Load the stored settings; the token field stays empty.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
	 * @return {Promise<void>}
	 */
	async mounted() {
		try {
			this.form = await loadEnvironmentUsersSettings(axios, generateUrl(URL))
		} catch {
			this.loadError = t(
				'portaliq',
				'The environment users settings could not be loaded.',
			)
		}
	},

	methods: {
		t,

		/**
		 * Save the form; on a refusal, mark the refused fields and keep what was typed.
		 *
		 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-012
		 * @return {Promise<void>}
		 */
		async save() {
			this.saving = true
			this.saved = false
			this.saveError = ''
			this.refused = []
			try {
				this.form = await saveEnvironmentUsersSettings(
					axios,
					generateUrl(URL),
					this.form,
				)
				this.saved = true
			} catch (error) {
				this.refused = refusedFields(error)
				this.saveError =
					this.refused.length > 0
						? t(
								'portaliq',
								'Some values are not valid. Nothing was saved.',
							)
						: t(
								'portaliq',
								'Saving the environment users settings failed.',
							)
			} finally {
				this.saving = false
			}
		},
	},
}
</script>

<style scoped>
.portaliq-environment-users {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: 8px;
	margin-top: 12px;
	max-width: 560px;
}

.portaliq-environment-users__group {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: 8px;
	width: 100%;
	margin: 8px 0 0;
	padding: 0;
	border: 0;
}

.portaliq-environment-users__group legend {
	font-weight: bold;
	margin-block-end: 4px;
}

.portaliq-environment-users__row {
	display: flex;
	align-items: flex-end;
	gap: 8px;
	width: 100%;
}

.portaliq-environment-users__hint {
	margin: 0;
	color: var(--color-text-maxcontrast);
	line-height: 1.5;
}

.portaliq-environment-users__error {
	margin: 0;
	color: var(--color-error-text);
}
</style>
