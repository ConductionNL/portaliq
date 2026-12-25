<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The domain and sign-in settings of one of the visitor's own environments,
	on a CMS page (client-environment-status task 2, REQ-CES-010), as a
	description list. Only the visitor's own row is read (REQ-CES-001); a
	failed read says "Not available right now." (REQ-CES-011). Signed out the
	widget shows a sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-domain" data-testid="nl-own-domain">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="items.length > 0">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<DescriptionList :items="items" itemTestid="nl-own-domain-item" />
		</template>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-domain-failed">
			{{ tr('Not available right now.') }}
		</p>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph"
			data-testid="nl-own-domain-none">
			{{ tr('There is nothing to show here yet.') }}
		</p>
	</div>
</template>

<script>
import DescriptionList from '../../components/mijn/DescriptionList.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { dateLocale } from '../../components/mijn/dates.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import { domainItems, domainRecord } from './domain.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export default {
	name: 'NlOwnDomain',

	components: { DescriptionList, SignInPrompt },

	mixins: [ownRows],

	computed: {
		/**
		 * @return {Array<object>} The settings as description list items.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
		 */
		items() {
			const format = new Intl.DateTimeFormat(
				dateLocale(this.mijn?.locale || this.locale),
				{
					day: 'numeric',
					month: 'long',
					year: 'numeric',
				},
			)
			return domainItems(
				domainRecord(this.rows, this.routeParam),
				this.tr,
				(value) => {
					const date = new Date(
						typeof value === 'string' ? value : Number.NaN,
					)
					return Number.isNaN(date.getTime()) ? '' : format.format(date)
				},
			)
		},

		/**
		 * @return {(key: string) => string} The translator.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},
}
</script>
