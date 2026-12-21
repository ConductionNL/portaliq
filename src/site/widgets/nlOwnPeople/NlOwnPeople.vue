<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The people one of the visitor's own records names (board conduction/PtHome
	"Je team bij Conduction"): initials, the name, the role and one action
	each, with an optional line under the list. The record is the first row
	the shell's subject-scoped read answered for the named collection, so
	another organisation's people never show. Signed out the widget shows a
	sign-in prompt and reads nothing (REQ-SNW-012).
-->
<template>
	<div class="nl-own-people" data-testid="nl-own-people">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-people-failed">
			{{ failedText }}
		</p>
		<!-- The card keeps its heading and line while the record names nobody
		     yet, with a calm sentence in place of the list (board
		     conduction/PtHome; never a blank card). -->
		<template v-else-if="!loading">
			<h2
				v-if="label"
				class="utrecht-heading-2 pq-people__title"
				:class="{ 'pq-people__title--card': titleSize === 'card' }">
				{{ tr(label) }}
			</h2>
			<ul v-if="people.length > 0" class="pq-people">
				<li
					v-for="(person, index) in people"
					:key="person.key"
					class="pq-people__row"
					data-testid="nl-own-people-row">
					<span
						v-if="person.initials"
						class="pq-people__initials"
						:class="{
							'pq-people__initials--hex': mark === 'hex',
							'pq-people__initials--lead':
								mark === 'hex' && index === 0,
						}"
						aria-hidden="true"
						>{{ person.initials }}</span
					>
					<span class="pq-people__who">
						<strong class="pq-people__name">{{ person.name }}</strong>
						<span v-if="person.role" class="pq-people__role">{{
							person.role
						}}</span>
					</span>
					<a
						v-if="person.actionLabel"
						class="utrecht-link pq-people__action"
						:href="person.href"
						data-testid="nl-own-people-action"
						>{{ person.actionLabel }}</a
					>
				</li>
			</ul>
			<p
				v-else-if="empty.trim()"
				class="utrecht-paragraph pq-people__empty"
				data-testid="nl-own-people-empty">
				{{ tr(empty.trim()) }}
			</p>
			<p
				v-if="note.trim()"
				class="utrecht-paragraph pq-people__note"
				data-testid="nl-own-people-note">
				{{ tr(note.trim()) }}
			</p>
		</template>
	</div>
</template>

<script>
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import { peopleOf } from './people.js'

import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-own-record-may-name-its-people-each-with-a-role-and-one-action
 */
export default {
	name: 'NlOwnPeople',

	components: { SignInPrompt },

	mixins: [ownRows],

	props: {
		/** The record's list field that names the people, `portalTeam` when empty. */
		field: { type: String, default: '' },
		/** A line under the list ("Support bereikbaar, werkdagen 8:30 tot 17:30."). */
		note: { type: String, default: '' },
		/** The calm sentence while the record names nobody yet. */
		empty: { type: String, default: '' },
		/**
		 * The mark around the initials: `round` (default) or `hex`, a
		 * pointy-top hexagon with the first person, the lead, in the dark tone
		 * (board conduction/PtHome; the hexagon is Conduction's, set per portal).
		 */
		mark: {
			type: String,
			default: 'round',
			validator: (value) => ['round', 'hex'].includes(value),
		},

		/** `card` sizes the heading as the other cards of a side column do; '' keeps the section heading. */
		titleSize: { type: String, default: '' },
	},

	computed: {
		/**
		 * @return {Array<object>} The people of the visitor's own record.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-own-record-may-name-its-people-each-with-a-role-and-one-action
		 */
		people() {
			return peopleOf(this.rows[0] || null, this.field)
		},

		/**
		 * @return {string} What the widget says when the read failed, in the page language.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-own-record-may-name-its-people-each-with-a-role-and-one-action
		 */
		failedText() {
			return this.tr('Not available right now.')
		},

		/**
		 * The page's translator, the portal's own words first, so the
		 * heading, the line and the empty sentence read in English mode.
		 *
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-own-record-may-name-its-people-each-with-a-role-and-one-action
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
/* Board conduction/PtHome "Je team bij Conduction": a row per person, the
   initials in a round mark, name over role, and the action at the end. */
.pq-people__title {
	margin-block: 0 0.75rem;
}

/* The heading as a side card's title (board conduction/PtHome). */
.pq-people__title--card {
	font-size: var(--nldesign-website-account-card-title-font-size, 1rem);
	font-weight: var(--nldesign-website-account-card-title-font-weight, 600);
	line-height: 1.4;
}

.pq-people {
	display: grid;
	gap: 0.75rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-people__row {
	display: flex;
	align-items: center;
	gap: 0.75rem;
}

.pq-people__initials {
	display: inline-flex;
	flex: none;
	align-items: center;
	justify-content: center;
	inline-size: 2.25rem;
	block-size: 2.25rem;
	border-radius: 50%;
	background-color: var(--utrecht-data-badge-background-color, Canvas);
	color: var(--utrecht-data-badge-color, CanvasText);
	font-size: 0.8125rem;
	font-weight: 600;
}

/* The house mark (mark: hex): a pointy-top hexagon, the lead in the dark tone. */
.pq-people__initials--hex {
	block-size: 2.5rem;
	border-radius: 0;
	clip-path: polygon(50% 0, 100% 25%, 100% 75%, 50% 100%, 0 75%, 0 25%);
	background-color: var(
		--nldesign-website-account-people-mark-background,
		var(
			--utrecht-data-badge-background-color,
			color-mix(in srgb, CanvasText 10%, Canvas)
		)
	);
	color: var(
		--nldesign-website-account-people-mark-color,
		var(--utrecht-data-badge-color, CanvasText)
	);
}

.pq-people__initials--lead {
	background-color: var(
		--nldesign-website-account-people-lead-mark-background,
		var(--nldesign-color-primary, CanvasText)
	);
	color: var(
		--nldesign-website-account-people-lead-mark-color,
		var(--nldesign-color-primary-inverse, Canvas)
	);
}

.pq-people__who {
	display: flex;
	flex: 1;
	flex-direction: column;
	min-inline-size: 0;
}

.pq-people__role,
.pq-people__empty,
.pq-people__note {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}

.pq-people__action {
	flex: none;
	font-size: 0.875rem;
}

.pq-people__empty,
.pq-people__note {
	margin-block: 0.75rem 0;
}

.pq-people__empty {
	margin-block-start: 0;
}
</style>
