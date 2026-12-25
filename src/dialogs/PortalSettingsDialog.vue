<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
  PortalSettingsDialog: which of a portal's differing fields take the value
  of the shipped design.

  Its own file per ADR-004's modal-isolation rule. Spawned by `Ontwerp
  opnieuw laden` on the portal detail page (src/lib/siteReload.js) when a
  reload kept a portal whose settings differ from the shipped site file. One
  checkbox per field, none ticked; it closes with the ticked fields, or with
  nothing when the administrator keeps their own.

  @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-the-administrator-chooses-per-field-which-shipped-settings-to-take
-->
<template>
	<CnDialog
		:look="look"
		:name="t('portaliq', 'Take settings from the shipped design')"
		size="normal"
		data-testid="portal-settings"
		@closing="$emit('close', null)">
		<p class="portal-settings__intro">
			{{
				t(
					'portaliq',
					'These fields of the portal differ from the shipped design. Tick the ones that take the shipped value: what was set here for them is overwritten. Fields you leave unticked stay as they are.',
				)
			}}
		</p>
		<ul class="portal-settings__fields">
			<li v-for="entry in fields" :key="entry.field">
				<NcCheckboxRadioSwitch
					:modelValue="chosen.includes(entry.field)"
					:data-testid="`portal-settings-${entry.field}`"
					@update:modelValue="toggle(entry.field, $event)">
					<code>{{ entry.field }}</code>
				</NcCheckboxRadioSwitch>
				<p
					v-if="entry.paths.length > 1 || entry.paths[0] !== entry.field"
					class="portal-settings__paths">
					{{ entry.paths.join(', ') }}
				</p>
			</li>
		</ul>
		<p v-if="missing" class="portal-settings__missing" role="alert">
			{{ t('portaliq', 'Tick at least one field, or keep yours.') }}
		</p>

		<template #actions>
			<NcButton @click="$emit('close', null)">
				{{ t('portaliq', 'Keep mine') }}
			</NcButton>
			<NcButton
				variant="primary"
				data-testid="portal-settings-confirm"
				@click="confirm">
				{{ t('portaliq', 'Take shipped settings') }}
			</NcButton>
		</template>
	</CnDialog>
</template>

<script>
import { CnDialog } from '@conduction/nextcloud-vue'
import { translate as t } from '@nextcloud/l10n'
import { NcButton, NcCheckboxRadioSwitch } from '@nextcloud/vue'

export default {
	name: 'PortalSettingsDialog',

	components: {
		CnDialog,
		NcButton,
		NcCheckboxRadioSwitch,
	},

	props: {
		/** The look to draw in; a spawned dialog gets the app's (src/lib/dialogLook.js). */
		look: {
			type: String,
			default: undefined,
		},

		/** The differing fields: `{ field, paths }`, as settingFields() groups them. */
		fields: {
			type: Array,
			default: () => [],
		},
	},

	emits: ['close'],

	data() {
		return {
			chosen: [],
			missing: false,
		}
	},

	methods: {
		t,

		/**
		 * Tick or untick one field.
		 *
		 * @param {string} field The field.
		 * @param {boolean} on Whether it is ticked.
		 * @return {void}
		 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-the-administrator-chooses-per-field-which-shipped-settings-to-take
		 */
		toggle(field, on) {
			const others = this.chosen.filter((candidate) => candidate !== field)
			this.chosen = on ? [...others, field] : others
			this.missing = false
		},

		/**
		 * Close with the ticked fields, or say that one is needed.
		 *
		 * @return {void}
		 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-the-administrator-chooses-per-field-which-shipped-settings-to-take
		 */
		confirm() {
			if (this.chosen.length === 0) {
				this.missing = true
				return
			}
			this.$emit('close', [...this.chosen])
		},
	},
}
</script>

<style scoped>
.portal-settings__intro {
	margin-bottom: 8px;
}

.portal-settings__fields {
	list-style: none;
	margin: 0;
	padding: 0;
}

.portal-settings__paths {
	margin: 0 0 4px 36px;
	color: var(--color-text-maxcontrast);
	overflow-wrap: anywhere;
}

.portal-settings__missing {
	margin-top: 8px;
	color: var(--color-error-text);
}
</style>
