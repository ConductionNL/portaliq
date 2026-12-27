<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
 Nextcloud admin app-settings panel.

 Mounted into `#portaliq-settings` by `src/settings.js` (which
 itself is loaded from `templates/settings/admin.php` via
 `Util::addScript`). This is the panel users reach via Nextcloud's
 "Administration settings" → "Portaliq" (the section label comes from
 `lib/Sections/SettingsSection.php::getName()`).

 In a manifest-driven app this surface is mostly redundant — the
 SPA's `type: "settings"` page (declared in `src/manifest.json`)
 covers admin/user settings inside the app's own UI. The Nextcloud
 admin panel below stays as a placeholder for "before the app
 boots" wiring (e.g. choosing the OpenRegister register before the
 manifest renders).
-->
<template>
	<CnAdminSettingsShell
		appId="portaliq"
		appName="Portaliq"
		look="board"
		title="Portaliq"
		:breadcrumbs="breadcrumbs"
		:breadcrumbNote="
			t(
				'portaliq',
				'What the app needs before it starts; the other settings live in the app itself, per portal',
			)
		"
		docUrl="https://portaliq.conduction.nl"
		:appVersion="appVersion"
		:showSupport="false"
		:tabs="adminTabs"
		tabsVariant="underline"
		lazyTabs
		tabInFragment>
		<!-- Board PtAdminSettings draws every section as a full-width card:
		     the wide class spans the row of the board grid. The tabs follow the
		     board's strip (hydra admin-settings-tabs, ADR-004 Settings): General
		     holds the version card, Organisation and Page editors; the other
		     tabs one part each. The open tab is the address fragment. -->
		<div class="portaliq-admin-settings">
			<NcSettingsSection
				class="cn-settings-section--wide"
				:name="t('portaliq', 'Organisation')"
				:description="
					t(
						'portaliq',
						'Revoke all portal sessions of one organisation at once. Anyone who wants to continue signs in again.',
					)
				">
				<form
					class="portaliq-admin-settings__revoke"
					@submit.prevent="revokeOrganisation">
					<NcTextField
						v-model="organisationInput"
						:label="t('portaliq', 'Organisation UUID')"
						:disabled="revoking" />
					<!--
					@nextcloud/vue 9 repurposed NcButton's `type` prop: it is now
					the NATIVE button type (default "button"), and the visual
					style moved to `variant`. `native-type` no longer exists.
					The Vue-2 spelling (`type="error" native-type="submit"`)
					still renders — as <button type="error">, which is invalid
					and does NOT submit the form — with no console warning and
					no lint error.
				-->
					<NcButton
						variant="error"
						:disabled="revoking || organisationInput === ''"
						type="submit">
						{{
							t(
								'portaliq',
								'Revoke all sessions for this organisation',
							)
						}}
					</NcButton>
				</form>
				<NcNoteCard
					v-if="revokeFailed"
					type="error"
					data-testid="revoke-failed">
					{{
						n(
							'portaliq',
							'Not every session could be revoked. %n session was revoked; the rest may still be active. Try again, and check that OpenRegister is running.',
							'Not every session could be revoked. %n sessions were revoked; the rest may still be active. Try again, and check that OpenRegister is running.',
							revokeResult ?? 0,
						)
					}}
				</NcNoteCard>
				<p
					v-else-if="revokeResult !== null"
					class="portaliq-admin-settings__hint"
					role="status">
					{{
						n(
							'portaliq',
							'Revoked %n session.',
							'Revoked %n sessions.',
							revokeResult,
						)
					}}
				</p>
			</NcSettingsSection>

			<NcSettingsSection
				class="cn-settings-section--wide"
				:name="t('portaliq', 'Page editors')"
				:description="
					t(
						'portaliq',
						'Members of these groups may create, change and delete portal pages, and are offered the editing control on the portal itself. Administrators always may.',
					)
				">
				<!--
				THE SETTING IS NOT A UI TOGGLE. Saving it writes these groups
				into the page schema's authorization block in OpenRegister,
				which is where a write is actually refused — the designer sends
				its saves straight there, with no Portaliq endpoint in between.
			-->
				<NcSelect
					v-model="editorGroups"
					:inputLabel="t('portaliq', 'Groups that may edit pages')"
					:options="groupOptions"
					:multiple="true"
					:keepOpen="true"
					:disabled="savingGroups"
					label="label"
					data-testid="admin-editor-groups"
					@update:modelValue="saveEditorGroups" />

				<p class="portaliq-admin-settings__hint" role="status">
					<span
						v-if="groupsError"
						data-testid="admin-editor-groups-error"
						>{{ groupsError }}</span
					>
					<span
						v-else-if="groupsSaved"
						data-testid="admin-editor-groups-saved"
						>{{ t('portaliq', 'Saved.') }}</span
					>
					<span v-else-if="editorGroups.length === 0">{{
						t(
							'portaliq',
							'No groups configured — only administrators may edit pages.',
						)
					}}</span>
				</p>
			</NcSettingsSection>
		</div>

		<template #tab-access>
			<div class="portaliq-admin-settings">
				<!-- `section-portal-auth-edge` is the anchor lib/Settings/connections.json
				links the Login brokers row to (adopt-connection-registry). Keep it stable. -->
				<NcSettingsSection
					id="section-portal-auth-edge"
					class="cn-settings-section--wide"
					:name="t('portaliq', 'Portal auth edge')"
					:description="
						t(
							'portaliq',
							'The public portal signs supplier/client sessions with a secret dedicated to this app, never the Nextcloud instance secret.',
						)
					">
					<NcNoteCard v-if="jwtSigningSecretConfigured" type="success">
						{{
							t(
								'portaliq',
								'A dedicated signing secret is configured. The portal auth edge is safe to use.',
							)
						}}
					</NcNoteCard>
					<NcNoteCard v-else type="warning">
						{{
							t(
								'portaliq',
								'No dedicated signing secret is configured yet. The portal cannot issue or accept sessions until the next install/upgrade repair step runs.',
							)
						}}
					</NcNoteCard>
				</NcSettingsSection>

				<!--
				The e-mail link sign-in (sign-in-with-an-email-link, decision 127).
				OFF by default; the help text says the security review comes first.
			-->
				<NcSettingsSection
					id="section-email-link"
					class="cn-settings-section--wide"
					:name="t('portaliq', 'Sign-in with an e-mail link')"
					:description="
						t(
							'portaliq',
							'Lets a participant with an e-mail account sign in with a one-time link that works for 15 minutes. A portal offers it only when it also lists the sign-in mode email-link.',
						)
					">
					<NcNoteCard type="warning">
						{{
							t(
								'portaliq',
								'Do not turn this on before the security review of this sign-in has been accepted. Anyone who can read the mailbox can sign in while the link works.',
							)
						}}
					</NcNoteCard>
					<NcCheckboxRadioSwitch
						v-model="emailLinkEnabled"
						type="switch"
						:disabled="savingEmailLink"
						data-testid="admin-email-link"
						@update:modelValue="saveEmailLink">
						{{ t('portaliq', 'Allow sign-in with an e-mail link') }}
					</NcCheckboxRadioSwitch>
					<p class="portaliq-admin-settings__hint" role="status">
						<span v-if="emailLinkError">{{ emailLinkError }}</span>
						<span v-else-if="emailLinkSaved">{{
							t('portaliq', 'Saved.')
						}}</span>
					</p>
				</NcSettingsSection>

				<!--
				The internal address for calls to this server
				(instance-loopback-self-calls). Portaliq calls its own Nextcloud
				for a resident's tasks and actions. Empty means the public
				address, with one retry on 127.0.0.1 when that does not answer
				from inside the server. The server validates the address.
			-->
				<NcSettingsSection
					id="section-internal-address"
					class="cn-settings-section--wide"
					:name="t('portaliq', 'Calls to this server')"
					:description="
						t(
							'portaliq',
							'Portaliq calls this Nextcloud server itself, for example to load a resident\'s tasks. Leave the address empty to use the public address. When that does not answer from inside the server, Portaliq tries 127.0.0.1 once.',
						)
					">
					<form
						class="portaliq-admin-settings__geo"
						@submit.prevent="saveInternalBaseUrl">
						<NcTextField
							v-model="internalBaseUrl"
							:label="t('portaliq', 'Internal address')"
							placeholder="http://nextcloud"
							:disabled="savingInternalBaseUrl"
							data-testid="admin-internal-base-url" />
						<NcButton
							variant="primary"
							:disabled="savingInternalBaseUrl"
							type="submit"
							data-testid="admin-internal-base-url-save">
							{{ t('portaliq', 'Save address') }}
						</NcButton>
					</form>

					<p class="portaliq-admin-settings__hint" role="status">
						<span
							v-if="internalBaseUrlError"
							data-testid="admin-internal-base-url-error"
							>{{ internalBaseUrlError }}</span
						>
						<span
							v-else-if="internalBaseUrlSaved"
							data-testid="admin-internal-base-url-saved"
							>{{ t('portaliq', 'Saved.') }}</span
						>
					</p>
				</NcSettingsSection>

				<!-- The users of a client's environment, read through the platform
				API broker (client-organisation-users REQ-COU-011). -->
				<EnvironmentUsersSettingsSection />
			</div>
		</template>

		<template #tab-visitors>
			<div class="portaliq-admin-settings">
				<!--
				Visitor geography (portal-traffic-visitors-and-geo, Ruben's
				decision 7): DB-IP Lite by default, MaxMind with an account. The
				licence key is write-only here: the server says whether one is
				stored and never hands it back. `section-visitor-geography` is the
				anchor lib/Settings/connections.json links the Visitor geography
				database row to (adopt-connection-registry). Keep it stable.
			-->
				<NcSettingsSection
					id="section-visitor-geography"
					class="cn-settings-section--wide"
					:name="t('portaliq', 'Visitor geography')"
					:description="
						t(
							'portaliq',
							'Which offline database turns a visitor\'s address into a country or region. The address itself is never stored and never sent to a third party.',
						)
					">
					<form
						class="portaliq-admin-settings__geo"
						@submit.prevent="saveGeo">
						<NcSelect
							v-model="geoProvider"
							:inputLabel="t('portaliq', 'Provider')"
							:options="geoProviderOptions"
							:clearable="false"
							:disabled="savingGeo"
							label="label"
							data-testid="admin-geo-provider" />

						<template v-if="geoProvider && geoProvider.id === 'maxmind'">
							<NcTextField
								v-model="geoAccountId"
								:label="t('portaliq', 'MaxMind account id')"
								:disabled="savingGeo"
								data-testid="admin-geo-account-id" />
							<NcPasswordField
								v-model="geoLicenseKey"
								:label="t('portaliq', 'MaxMind licence key')"
								:disabled="savingGeo"
								autocomplete="off"
								data-testid="admin-geo-license-key" />
							<p
								v-if="geoLicenseKeySet"
								class="portaliq-admin-settings__hint"
								data-testid="admin-geo-license-key-set">
								{{
									t(
										'portaliq',
										'A licence key is stored. Leave this empty to keep it, or enter a new one to replace it.',
									)
								}}
							</p>
							<NcSelect
								v-model="geoEdition"
								:inputLabel="t('portaliq', 'Edition')"
								:options="geoEditionOptions"
								:clearable="false"
								:disabled="savingGeo"
								label="label"
								data-testid="admin-geo-edition" />
						</template>

						<NcButton
							variant="primary"
							:disabled="savingGeo || !geoProvider"
							type="submit"
							data-testid="admin-geo-save">
							{{ t('portaliq', 'Save geography settings') }}
						</NcButton>
					</form>

					<p class="portaliq-admin-settings__hint" role="status">
						<span v-if="geoError" data-testid="admin-geo-error">{{
							geoError
						}}</span>
						<span v-else-if="geoSaved" data-testid="admin-geo-saved">{{
							t(
								'portaliq',
								'Saved. The database is fetched by the monthly background job, or now with occ portaliq:traffic:geo-refresh.',
							)
						}}</span>
					</p>

					<p
						class="portaliq-admin-settings__hint"
						data-testid="admin-geo-status">
						<template v-if="geoStatus.present">
							{{
								t(
									'portaliq',
									'Database installed: {type}, fetched {fetchedAt}.',
									{
										type:
											geoStatus.metadata.databaseType
											|| 'unknown',
										fetchedAt:
											geoStatus.metadata.fetchedAt
											|| 'unknown',
									},
								)
							}}
							<br />
							{{
								t('portaliq', 'Attribution: {attribution}', {
									attribution:
										geoStatus.metadata.attribution || '',
								})
							}}
						</template>
						<template v-else>
							{{
								t(
									'portaliq',
									'No database installed yet. It is fetched when a portal first asks for a region, by the monthly job, or with occ portaliq:traffic:geo-refresh.',
								)
							}}
						</template>
					</p>
				</NcSettingsSection>
			</div>
		</template>

		<template #tab-actions>
			<div class="portaliq-admin-settings">
				<!--
				Who may do which action (operate-roles-for-content-and-actions
				REQ-ORA-001). One picker per action the app checks; an empty picker
				means only administrators. Administrators always keep every action.
			-->
				<NcSettingsSection
					class="cn-settings-section--wide"
					:name="t('portaliq', 'Actions')"
					:description="
						t(
							'portaliq',
							'Choose which groups may do each action. Administrators always may.',
						)
					">
					<div
						v-for="row in grantRows"
						:key="row.action"
						class="portaliq-admin-settings__grant"
						:data-testid="`admin-action-${row.action}`">
						<p class="portaliq-admin-settings__grant-label">
							<strong>{{ row.label }}</strong>
							<span>{{ row.description }}</span>
						</p>
						<NcSelect
							v-model="row.groups"
							:inputLabel="row.label"
							:options="grantGroupOptions"
							:multiple="true"
							:keepOpen="true"
							:disabled="savingGrants"
							label="label"
							:data-testid="`admin-action-groups-${row.action}`"
							@update:modelValue="saveGrantRows" />
						<p
							v-if="row.groups.length === 0"
							class="portaliq-admin-settings__hint">
							{{ t('portaliq', 'Only administrators') }}
						</p>
					</div>
					<p class="portaliq-admin-settings__hint" role="status">
						<span v-if="grantsError" data-testid="admin-actions-error">{{
							grantsError
						}}</span>
						<span
							v-else-if="grantsSaved"
							data-testid="admin-actions-saved"
							>{{ t('portaliq', 'Saved.') }}</span
						>
					</p>
				</NcSettingsSection>
			</div>
		</template>
	</CnAdminSettingsShell>
</template>

<script>
import { CnAdminSettingsShell } from '@conduction/nextcloud-vue'
import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import {
	NcButton,
	NcCheckboxRadioSwitch,
	NcNoteCard,
	NcPasswordField,
	NcSelect,
	NcSettingsSection,
	NcTextField,
} from '@nextcloud/vue'
import EnvironmentUsersSettingsSection from '../components/admin/EnvironmentUsersSettingsSection.vue'
import { loadGrants, saveGrants } from '../lib/actionGrants.js'

/**
 * The admin page's tabs (board PtAdminSettings, hydra
 * admin-settings-tabs). The ids are the address fragment
 * (`/settings/admin/portaliq#access`) and stay as shipped.
 *
 * @spec openspec/changes/archive/2026-11-29-admin-settings-tabs/specs/admin-ui/spec.md#requirement-the-admin-page-splits-into-tabs-and-can-be-delegated-req-ui-003
 */
const ADMIN_TABS = [
	{ id: 'general', label: 'General' },
	{ id: 'access', label: 'Sign-in and access' },
	{ id: 'visitors', label: 'Visitors' },
	{ id: 'actions', label: 'Actions' },
]

/**
 * The tab each linked section sits on. lib/Settings/connections.json and
 * older links point at a section (`#section-visitor-geography`); the shell
 * keeps the tab in the fragment, so such a link is rewritten to its tab
 * before the shell reads the address, and the page scrolls to the section.
 *
 * @spec openspec/changes/archive/2026-11-29-admin-settings-tabs/specs/admin-ui/spec.md#requirement-the-admin-page-splits-into-tabs-and-can-be-delegated-req-ui-003
 */
const SECTION_TABS = {
	'section-portal-auth-edge': 'access',
	'section-email-link': 'access',
	'section-internal-address': 'access',
	'section-environment-users': 'access',
	'section-visitor-geography': 'visitors',
}

/**
 * The section a link to the page named, its fragment rewritten to the
 * section's tab; '' when the fragment names a tab or nothing.
 *
 * @return {string} The section id to scroll to, or ''.
 * @spec openspec/changes/archive/2026-11-29-admin-settings-tabs/specs/admin-ui/spec.md#requirement-the-admin-page-splits-into-tabs-and-can-be-delegated-req-ui-003
 */
function sectionFromAddress() {
	if (typeof window === 'undefined') {
		return ''
	}
	const section = window.location.hash.replace(/^#/, '')
	const tab = SECTION_TABS[section]
	if (!tab || !window.history?.replaceState) {
		return ''
	}
	const url = new URL(window.location.href)
	url.hash = tab
	window.history.replaceState(window.history.state, '', url.toString())
	return section
}

/**
 * The geography database's status as the screen shows it.
 *
 * @param {object|undefined} status The stored status.
 * @return {{present: boolean, metadata: object}} Whether a database is there, and its metadata.
 */
function geoStatusOf(status) {
	return {
		present: Boolean(status && status.present),
		metadata: (status && status.metadata) || {},
	}
}

export default {
	name: 'AdminRoot',
	components: {
		CnAdminSettingsShell,
		EnvironmentUsersSettingsSection,
		NcSettingsSection,
		NcCheckboxRadioSwitch,
		NcNoteCard,
		NcPasswordField,
		NcSelect,
		NcTextField,
		NcButton,
	},

	data() {
		return {
			// Board PtAdminSettings: the path under the title,
			// "Beheerinstellingen / Portaliq", the first back to the server's
			// administration settings.
			breadcrumbs: [
				{
					label: this.t('portaliq', 'Administration settings'),
					href: generateUrl('/settings/admin'),
				},
				{ label: 'Portaliq' },
			],

			// The installed version for the version card on General.
			appVersion: loadState('portaliq', 'version', ''),

			// The section a link named, scrolled to once it renders.
			pendingSection: sectionFromAddress(),

			// Server-derived via IInitialStateService (AdminSettings::getForm());
			// never re-derived client-side (ADR-004 — no DOM data attributes).
			jwtSigningSecretConfigured: loadState(
				'portaliq',
				'jwtSigningSecretConfigured',
				false,
			),

			organisationInput: '',
			revoking: false,
			revokeResult: null,
			revokeFailed: false,

			// The groups that may edit portal pages, as `{id, label}` options
			// so the picker round-trips its own objects; the service accepts
			// either shape and stores the ids.
			editorGroups: [],
			groupOptions: [],
			savingGroups: false,
			groupsSaved: false,
			groupsError: '',

			// The Actions section: one row per action the app checks.
			grantRows: [],
			grantGroupOptions: [],
			savingGrants: false,
			grantsSaved: false,
			grantsError: '',

			// Visitor geography. The licence key field is write-only: it
			// starts empty whether or not one is stored, and an empty
			// field on save means "keep what is stored".
			geoProvider: null,
			geoAccountId: '',
			geoLicenseKey: '',
			geoLicenseKeySet: false,
			geoEdition: null,
			geoStatus: { present: false, metadata: {} },
			savingGeo: false,
			geoSaved: false,
			geoError: '',

			// The internal address for calls to this server. Empty means
			// the public address with the loopback fallback.
			internalBaseUrl: '',
			savingInternalBaseUrl: false,
			internalBaseUrlSaved: false,
			internalBaseUrlError: '',

			// The e-mail link switch, off until an administrator turns it on.
			emailLinkEnabled: false,
			savingEmailLink: false,
			emailLinkSaved: false,
			emailLinkError: '',
		}
	},

	computed: {
		/**
		 * The tab strip, labels translated.
		 *
		 * @return {Array<{id: string, label: string}>}
		 * @spec openspec/changes/archive/2026-11-29-admin-settings-tabs/specs/admin-ui/spec.md#requirement-the-admin-page-splits-into-tabs-and-can-be-delegated-req-ui-003
		 */
		adminTabs() {
			return ADMIN_TABS.map((tab) => ({
				id: tab.id,
				label: this.t('portaliq', tab.label),
			}))
		},

		/**
		 * The three providers as select options.
		 *
		 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-geography-must-come-from-an-offline-database-the-operator-chose
		 * @return {Array<{id: string, label: string}>} The options.
		 */
		geoProviderOptions() {
			return [
				{ id: 'none', label: t('portaliq', 'None (no geography)') },
				{ id: 'dbip', label: t('portaliq', 'DB-IP Lite (free, CC BY 4.0)') },
				{
					id: 'maxmind',
					label: t('portaliq', 'MaxMind (account required)'),
				},
			]
		},

		/**
		 * The two MaxMind editions as select options.
		 *
		 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-geography-must-come-from-an-offline-database-the-operator-chose
		 * @return {Array<{id: string, label: string}>} The options.
		 */
		geoEditionOptions() {
			return [
				{ id: 'GeoLite2-City', label: 'GeoLite2-City' },
				{ id: 'GeoIP2-City', label: 'GeoIP2-City' },
			]
		},
	},

	/**
	 * Load both admin blocks: the editor groups and the geography settings.
	 *
	 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-geography-must-come-from-an-offline-database-the-operator-chose
	 * @return {void}
	 */
	mounted() {
		this.loadEditorGroups()
		this.loadActionGrants()
		this.loadGeo()
		this.$nextTick(() => this.scrollToPendingSection())
	},

	methods: {
		/**
		 * Scroll to the section a link named, once; a section not on the
		 * page scrolls nowhere and is dropped.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-29-admin-settings-tabs/specs/admin-ui/spec.md#requirement-the-admin-page-splits-into-tabs-and-can-be-delegated-req-ui-003
		 */
		scrollToPendingSection() {
			const id = this.pendingSection
			this.pendingSection = ''
			const section =
				id && typeof document !== 'undefined'
					? document.getElementById(id)
					: null
			if (section && typeof section.scrollIntoView === 'function') {
				section.scrollIntoView({ block: 'start' })
			}
		},

		/**
		 * Load the configured editor groups and the instance's group list.
		 *
		 * @return {Promise<void>} Resolves when loaded.
		 *
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
		 */
		async loadEditorGroups() {
			try {
				const { data } = await axios.get(
					generateUrl('/apps/portaliq/api/settings'),
				)
				this.groupOptions = data.availableGroups || []
				this.editorGroups = (data.editor_groups || []).map(
					this.editorGroupChoice,
				)
			} catch {
				this.groupsError = t(
					'portaliq',
					'The editor groups could not be loaded.',
				)
			}
		},

		/**
		 * One configured editor group as the picker shows it: its own option
		 * where the group still exists, a bare id where it does not. A group
		 * that was deleted must stay visible as configured rather than
		 * silently dropping out of the setting on the next save.
		 *
		 * @param {string} id The group id.
		 * @return {{id: string, label: string}} The choice.
		 */
		editorGroupChoice(id) {
			return (
				this.groupOptions.find((option) => option.id === id) || {
					id,
					label: id,
				}
			)
		},

		/**
		 * Save the editor groups, which rewrites the page schema's write rules.
		 *
		 * @return {Promise<void>} Resolves when saved.
		 *
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-who-may-edit-pages-must-be-configurable-and-enforced-at-the-write
		 */
		async saveEditorGroups() {
			this.savingGroups = true
			this.groupsSaved = false
			this.groupsError = ''
			try {
				await axios.put(generateUrl('/apps/portaliq/api/settings'), {
					editor_groups: this.editorGroups.map((entry) => entry.id),
				})
				this.groupsSaved = true
			} catch {
				this.groupsError = t(
					'portaliq',
					'Saving the editor groups failed. Page editing is unchanged.',
				)
			} finally {
				this.savingGroups = false
			}
		},

		/**
		 * Load the actions and the groups granted each.
		 *
		 * @return {Promise<void>} Resolves when loaded.
		 *
		 * @spec openspec/changes/operate-roles-for-content-and-actions/specs/portal-admin-roles/spec.md#requirement-an-administrator-grants-an-action-to-a-group-on-screen-req-ora-001
		 */
		async loadActionGrants() {
			try {
				const loaded = await loadGrants(
					axios,
					generateUrl('/apps/portaliq/api/settings/actions'),
				)
				this.grantRows = loaded.rows
				this.grantGroupOptions = loaded.groupOptions
			} catch {
				this.grantsError = t('portaliq', 'The actions could not be loaded.')
			}
		},

		/**
		 * Save the grants as the pickers now stand.
		 *
		 * @return {Promise<void>} Resolves when saved.
		 *
		 * @spec openspec/changes/operate-roles-for-content-and-actions/specs/portal-admin-roles/spec.md#requirement-the-grants-accept-only-known-actions-and-existing-groups-req-ora-002
		 */
		async saveGrantRows() {
			this.savingGrants = true
			this.grantsSaved = false
			this.grantsError = ''
			try {
				const stored = await saveGrants(
					axios,
					generateUrl('/apps/portaliq/api/settings/actions'),
					this.grantRows,
				)
				this.grantRows = stored.rows
				this.grantsSaved = true
			} catch {
				this.grantsError = t(
					'portaliq',
					'Saving the actions failed. The grants are unchanged.',
				)
			} finally {
				this.savingGrants = false
			}
		},

		/**
		 * Load the geography settings and the database status. The
		 * response carries whether a key is stored, never the key.
		 *
		 * @return {Promise<void>} Resolves when loaded.
		 *
		 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-maxmind-credentials-must-never-be-echoed-back
		 */
		async loadGeo() {
			try {
				const { data } = await axios.get(
					generateUrl('/apps/portaliq/api/settings'),
				)
				this.showGeo(data.traffic_geo || {})
				this.internalBaseUrl = String(data.internal_base_url || '')
				this.emailLinkEnabled = data.email_link_signin_enabled === true
			} catch {
				this.geoError = t(
					'portaliq',
					'The geography settings could not be loaded.',
				)
			}
		},

		/**
		 * Show the stored geography: the provider (DB-IP when unknown), the
		 * account, whether a key is stored, the edition and the database
		 * status.
		 *
		 * @param {object} geo The stored `traffic_geo` block.
		 * @return {void}
		 */
		showGeo(geo) {
			this.geoProvider =
				this.geoProviderOptions.find((o) => o.id === geo.provider)
				|| this.geoProviderOptions[1]
			this.geoAccountId = String(geo.maxmindAccountId || '')
			this.geoLicenseKeySet = geo.maxmindLicenseKeySet === true
			this.geoEdition =
				this.geoEditionOptions.find((o) => o.id === geo.maxmindEdition)
				|| this.geoEditionOptions[0]
			this.geoStatus = geoStatusOf(geo.status)
		},

		/**
		 * Save the e-mail link switch; on failure the switch shows what is stored.
		 *
		 * @param {boolean} enabled The new state.
		 * @return {Promise<void>} Resolves when saved.
		 *
		 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#1
		 */
		async saveEmailLink(enabled) {
			this.savingEmailLink = true
			this.emailLinkSaved = false
			this.emailLinkError = ''
			try {
				const { data } = await axios.put(
					generateUrl('/apps/portaliq/api/settings'),
					{ email_link_signin_enabled: enabled === true },
				)
				this.emailLinkEnabled =
					(data.config || {}).email_link_signin_enabled === true
				this.emailLinkSaved = true
			} catch {
				this.emailLinkEnabled = !enabled
				this.emailLinkError = t(
					'portaliq',
					'The setting could not be saved. Try again.',
				)
			} finally {
				this.savingEmailLink = false
			}
		},

		/**
		 * Save the geography settings. The key travels only when typed.
		 *
		 * @return {Promise<void>} Resolves when saved.
		 *
		 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-maxmind-credentials-must-never-be-echoed-back
		 */
		async saveGeo() {
			if (!this.geoProvider) {
				return
			}
			this.savingGeo = true
			this.geoSaved = false
			this.geoError = ''
			const block = this.geoBlock()
			try {
				await axios.put(generateUrl('/apps/portaliq/api/settings'), {
					traffic_geo: block,
				})
				this.geoSaved = true
				this.geoLicenseKey = ''
				await this.loadGeo()
			} catch {
				this.geoError = t(
					'portaliq',
					'Saving the geography settings failed.',
				)
			} finally {
				this.savingGeo = false
			}
		},

		/**
		 * The geography as it is saved. The key travels only when typed.
		 *
		 * @return {object} The `traffic_geo` block.
		 */
		geoBlock() {
			const block = {
				provider: this.geoProvider.id,
				maxmindAccountId: this.geoAccountId,
				maxmindEdition: this.geoEdition
					? this.geoEdition.id
					: 'GeoLite2-City',
			}
			if (this.geoLicenseKey !== '') {
				block.maxmindLicenseKey = this.geoLicenseKey
			}
			return block
		},

		/**
		 * Save the internal address for calls to this server. The server
		 * refuses an invalid address and keeps the stored one.
		 *
		 * @return {Promise<void>} Resolves when saved.
		 *
		 * @spec openspec/specs/instance-loopback/spec.md#requirement-an-administrator-can-name-the-internal-address
		 */
		async saveInternalBaseUrl() {
			this.savingInternalBaseUrl = true
			this.internalBaseUrlSaved = false
			this.internalBaseUrlError = ''
			try {
				const { data } = await axios.put(
					generateUrl('/apps/portaliq/api/settings'),
					{ internal_base_url: this.internalBaseUrl.trim() },
				)
				this.showInternalBaseUrl((data && data.config) || {})
			} catch {
				this.internalBaseUrlError = t(
					'portaliq',
					'Saving the address failed.',
				)
			} finally {
				this.savingInternalBaseUrl = false
			}
		},

		/**
		 * Show what the server kept of the internal address: the stored one,
		 * or why it refused the one typed (the typed one stays in the field).
		 *
		 * @param {object} config The settings the server answered.
		 * @return {void}
		 */
		showInternalBaseUrl(config) {
			if (config.internal_base_url_refused === true) {
				this.internalBaseUrlError = t(
					'portaliq',
					'This address is not valid. Use http or https, without a password, a query or "..".',
				)
				return
			}
			this.internalBaseUrl = String(config.internal_base_url || '')
			this.internalBaseUrlSaved = true
		},

		/**
		 * Revoke every active portalSession for one organisation.
		 *
		 * The frontend half of the incident-response action whose backend twin
		 * is SessionAdminController::revokeOrganisation(), which carries this
		 * same anchor.
		 *
		 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#3.2
		 */
		async revokeOrganisation() {
			if (this.organisationInput === '') {
				return
			}
			this.revoking = true
			this.revokeResult = null
			this.revokeFailed = false
			try {
				const { data } = await axios.post(
					generateUrl(
						'/apps/portaliq/api/session-admin/revoke-organisation',
					),
					{ organisation: this.organisationInput },
				)
				this.revokeResult = data.revoked ?? 0
			} catch (error) {
				// A refused or incomplete run is an error, never "0 revoked"
				// (security review S5); a 503 still says how many were revoked.
				this.revokeFailed = true
				this.revokeResult = error?.response?.data?.revoked ?? 0
			} finally {
				this.revoking = false
			}
		},
	},
}
</script>

<style scoped>
.portaliq-admin-settings {
	max-width: 720px;
}

.portaliq-admin-settings__hint {
	margin: 0;
	color: var(--color-text-maxcontrast);
	line-height: 1.5;
}

.portaliq-admin-settings__grant {
	margin-block-end: 1.25rem;
}

.portaliq-admin-settings__grant-label {
	display: flex;
	flex-direction: column;
	margin: 0 0 0.25rem;
}

.portaliq-admin-settings__grant-label span {
	color: var(--color-text-maxcontrast);
}

.portaliq-admin-settings__revoke {
	display: flex;
	align-items: flex-end;
	gap: 8px;
	margin-top: 12px;
}

.portaliq-admin-settings__geo {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: 8px;
	margin-top: 12px;
	max-width: 420px;
}
</style>
