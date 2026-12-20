<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The apps installed in one of the visitor's own environments, on a CMS
	page (client-environment-status task 2, REQ-CES-005): per app its name,
	installed version, the newest version in the app store and a state in a
	data badge whose text says it. The rows are the visitor's own
	`clientEnvironments` (stackiq), so another organisation's environment
	never shows (REQ-CES-001). A failed read says "Not available right now."
	(REQ-CES-011). Signed out the widget shows a sign-in prompt and reads
	nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-apps" data-testid="nl-own-apps">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template v-else-if="items.length > 0">
			<h2 v-if="label" class="utrecht-heading-2">
				{{ label }}
			</h2>
			<ul class="pq-apps">
				<li
					v-for="item in items"
					:key="item.key"
					class="pq-apps__row"
					data-testid="nl-own-apps-row">
					<span class="pq-apps__name">{{ item.name }}</span>
					<span v-if="item.installed" class="pq-apps__version">{{
						tr('Installed {version}', { version: item.installed })
					}}</span>
					<span v-if="item.available" class="pq-apps__version">{{
						tr('Available {version}', { version: item.available })
					}}</span>
					<DataBadge
						v-if="item.state"
						:text="item.state"
						:state="item.tone" />
					<span v-if="item.usage" class="pq-apps__usage">{{
						item.usage
					}}</span>
				</li>
			</ul>
		</template>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-apps-failed">
			{{ tr('Not available right now.') }}
		</p>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph"
			data-testid="nl-own-apps-none">
			{{ tr('There is nothing to show here yet.') }}
		</p>
	</div>
</template>

<script>
import DataBadge from '../../components/mijn/DataBadge.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { longDate } from '../../components/mijn/dates.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import { appItems, installedApps } from './apps.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-each-app-with-its-version-and-what-is-next-req-ces-005
 */
export default {
	name: 'NlOwnApps',

	components: { DataBadge, SignInPrompt },

	mixins: [ownRows],

	props: {
		/** The row field that lists the installed apps. */
		appsField: { type: String, default: 'apps' },
	},

	computed: {
		/**
		 * @return {Array<object>} The installed apps as rows.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-each-app-with-its-version-and-what-is-next-req-ces-005
		 */
		items() {
			const locale = this.mijn?.locale || this.locale
			return appItems(
				installedApps(this.rows, this.routeParam, this.appsField),
				this.tr,
				(value) => longDate(value, locale),
			)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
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

<style scoped>
.pq-apps {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-apps__row {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.25rem 0.75rem;
	padding-block: 0.5rem;
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
}

.pq-apps__name {
	flex: 1 1 10rem;
	font-weight: 600;
}

.pq-apps__version,
.pq-apps__usage {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}

.pq-apps__usage {
	flex-basis: 100%;
}
</style>
