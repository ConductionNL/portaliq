<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	"Wie verhuist er met u mee?" (data-lookups-and-checks-in-forms REQ-DIF-004),
	drawn on the Zuiddrecht board FormFamilyMembers: the partner and
	children the BRP holds on the resident's address, one checkbox card each
	with an initials avatar, a name, the relation and the birth year, nothing
	more, under a framed panel that names the address they are registered on.
	What is wrong in the BRP is not fixed here, and the block says so. The
	answer is the list of chosen references; the server checks them against
	the BRP again.
-->
<template>
	<div class="pq-family" :data-testid="testid">
		<p v-if="state === 'loading'" class="utrecht-paragraph" role="status">
			{{ words.loading }}
		</p>
		<p
			v-else-if="state === 'unavailable'"
			class="utrecht-paragraph"
			role="alert"
			data-testid="family-unavailable">
			{{ words.unavailable }}
		</p>
		<template v-else>
			<div class="pq-family__panel" data-testid="family-intro">
				<svg
					class="pq-family__panel-icon"
					width="22"
					height="22"
					viewBox="0 0 24 24"
					aria-hidden="true">
					<path :d="peopleIcon" />
				</svg>
				<div class="pq-family__panel-text">
					<strong>{{ panelTitle }}</strong>
					<span v-if="people.length">{{ foundLine }}</span>
				</div>
			</div>
			<div v-if="people.length" class="pq-family__cards">
				<label
					v-for="person in people"
					:key="person.ref"
					class="pq-family__card"
					:class="{
						'pq-family__card--chosen': chosen.includes(person.ref),
					}">
					<input
						type="checkbox"
						:checked="chosen.includes(person.ref)"
						:data-testid="`family-${person.ref}`"
						@change="toggle(person.ref)" />
					<span class="pq-family__avatar" aria-hidden="true">{{
						initials(person)
					}}</span>
					<span class="pq-family__who">
						<strong class="pq-family__name">{{ person.name }}</strong>
						<span class="pq-family__meta">{{ metaOf(person) }}</span>
					</span>
				</label>
			</div>
			<p class="utrecht-paragraph pq-family__note" data-testid="family-note">
				{{ words.note }}
			</p>
		</template>
	</div>
</template>

<script>
import { adoptSessionToken } from '../../lib/authApi.js'
import { fetchFamilyAnswer } from '../../lib/intakeApi.js'
import { initialsOf } from '../../lib/publicRecordsApi.js'
import { pageLocale } from '../../pages/inbox/translate.js'
import { toggleRef } from './family.js'
import { ICON_PATHS } from './icons.js'

import '@utrecht/paragraph-css/dist/index.css'

const WORDS = {
	nl: {
		loading: 'Laden…',
		unavailable:
			'Wij kunnen uw gezinsleden nu niet ophalen. Probeer het later opnieuw.',
		foundTitle: 'Wij vonden deze personen op uw adres',
		foundAt:
			'Ze staan op {address} ingeschreven in de Basisregistratie Personen. Kies wie er met u meeverhuist.',
		foundHere:
			'Ze staan op uw adres ingeschreven in de Basisregistratie Personen. Kies wie er met u meeverhuist.',
		foundAll:
			'Ze staan in de Basisregistratie Personen als uw partner of kind. Kies wie er met u meeverhuist.',
		foundAllTitle: 'Wij vonden deze personen',
		noneTitle:
			'Wij vonden geen partner of kinderen op uw adres in de Basisregistratie Personen',
		noneAllTitle:
			'Wij vonden geen partner of kinderen in de Basisregistratie Personen',
		note: 'Staat er iemand niet bij of klopt een gegeven niet? Dat regelt u niet in dit formulier. Neem contact met ons op, dan zoeken wij het uit.',
		partner: 'Partner',
		child: 'Kind',
		born: 'geboren in {year}',
	},
	en: {
		loading: 'Loading…',
		unavailable:
			'We cannot fetch your family members right now. Try again later.',
		foundTitle: 'We found these people at your address',
		foundAt:
			'They are registered at {address} in the Personal Records Database. Choose who is moving with you.',
		foundHere:
			'They are registered at your address in the Personal Records Database. Choose who is moving with you.',
		foundAll:
			'The Personal Records Database lists them as your partner or child. Choose who is moving with you.',
		foundAllTitle: 'We found these people',
		noneTitle:
			'We found no partner or children at your address in the Personal Records Database',
		noneAllTitle:
			'We found no partner or children in the Personal Records Database',
		note: 'Is someone missing, or is a detail wrong? You cannot fix that in this form. Contact us and we will look into it.',
		partner: 'Partner',
		child: 'Child',
		born: 'born in {year}',
	},
}

/**
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
 */
export default {
	name: 'FamilyMembers',

	props: {
		/** The chosen references. */
		modelValue: { type: Array, default: () => [] },
		/** The portal api base. */
		base: { type: String, default: '' },
		/** Keep only people at the resident's address. */
		sameAddressOnly: { type: Boolean, default: true },
		/** The test id of the block. */
		testid: { type: String, default: 'family-members' },
		/** The reader's locale; the page language when empty. */
		locale: { type: String, default: '' },
		/** The people already read (test seam). */
		initialPeople: { type: Array, default: null },
		/** The resident's street and number already read (test seam). */
		initialAddress: { type: String, default: '' },
	},

	emits: ['update:modelValue'],

	data() {
		return {
			people: this.initialPeople || [],
			address: this.initialAddress,
			state: this.initialPeople ? 'ready' : 'loading',
			peopleIcon: ICON_PATHS.people,
		}
	},

	computed: {
		/**
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
		 */
		words() {
			return WORDS[pageLocale(this.locale)] || WORDS.en
		},

		/**
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
		 */
		chosen() {
			return Array.isArray(this.modelValue) ? this.modelValue : []
		},

		/**
		 * The panel's bold first line: who was found, or that nobody was.
		 *
		 * @return {string} The title.
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
		 */
		panelTitle() {
			if (this.people.length) {
				return this.sameAddressOnly
					? this.words.foundTitle
					: this.words.foundAllTitle
			}
			return this.sameAddressOnly
				? this.words.noneTitle
				: this.words.noneAllTitle
		},

		/**
		 * The panel's second line: the address the people are registered on
		 * when the server named it, "uw adres" when it could not, and the
		 * register alone when the list is not limited to the address.
		 *
		 * @return {string} The line.
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
		 */
		foundLine() {
			if (!this.sameAddressOnly) {
				return this.words.foundAll
			}
			return this.address
				? this.words.foundAt.split('{address}').join(this.address)
				: this.words.foundHere
		},
	},

	/**
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
	 */
	mounted() {
		if (this.initialPeople === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * Read the people the BRP backs. Failure shows the sentence and no cards.
		 *
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
		 */
		async load() {
			const answer = await fetchFamilyAnswer(
				{ base: this.base, token: adoptSessionToken() || '' },
				this.sameAddressOnly,
			)
			this.people = answer ? answer.members : []
			this.address = answer ? answer.address : ''
			this.state = answer === null ? 'unavailable' : 'ready'
		},

		/**
		 * @param {object} person A listed person.
		 * @return {string} "HV" for Henk de Vries.
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
		 */
		initials(person) {
			return initialsOf(person.name)
		},

		/**
		 * @param {object} person A listed person.
		 * @return {string} "Partner, geboren in 1983".
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
		 */
		metaOf(person) {
			const relation = this.words[person.relation] || ''
			const born = person.birthYear
				? this.words.born.split('{year}').join(person.birthYear)
				: ''
			return [relation, born].filter(Boolean).join(', ')
		},

		/**
		 * @param {string} ref The reference of the person ticked or unticked.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
		 */
		toggle(ref) {
			this.$emit('update:modelValue', toggleRef(this.chosen, ref))
		},
	},
}
</script>

<style scoped>
/* FormFamilyMembers (data-lookups-and-checks-in-forms T08): a framed
   panel in the light primary, then one bordered card per person with the
   checkbox, a round initials avatar and the name over the relation; a
   chosen card takes the primary border. */
.pq-family {
	display: flex;
	flex-direction: column;
	gap: 14px;
}

.pq-family__panel {
	display: flex;
	gap: 12px;
	align-items: flex-start;
	padding: 16px 20px;
	border: 1px solid var(--nldesign-color-primary-light, #eaf0f7);
	border-radius: 4px;
	background: var(--nldesign-color-primary-light, #eaf0f7);
}

.pq-family__panel-icon {
	flex: none;
	margin-top: 1px;
	/* The primary itself, as the board draws it: `primary-text` is the text
	   colour ON the primary (white) and vanished on the light panel. */
	fill: var(--nldesign-color-primary, #234a78);
}

.pq-family__panel-text {
	display: flex;
	flex-direction: column;
	gap: 4px;
	font-size: 17px;
	line-height: 1.5;
}

.pq-family__cards {
	display: flex;
	flex-direction: column;
	gap: 10px;
}

.pq-family__card {
	display: flex;
	gap: 14px;
	align-items: center;
	padding: 16px 20px;
	border: 2px solid var(--nldesign-color-border, #d3d8df);
	border-radius: 6px;
	background: var(--nldesign-color-background, #fff);
	cursor: pointer;
}

.pq-family__card--chosen {
	border-color: var(--nldesign-color-primary, #3669a5);
	background: var(--nldesign-color-primary-light, #f4f8fc);
}

.pq-family__card input {
	flex: none;
	width: 24px;
	height: 24px;
	margin: 0;
	accent-color: var(--nldesign-color-primary, #3669a5);
}

.pq-family__avatar {
	display: flex;
	flex: none;
	align-items: center;
	justify-content: center;
	width: 44px;
	height: 44px;
	border-radius: 22px;
	background: var(--nldesign-color-primary-light, #eaf0f7);
	color: var(--nldesign-color-primary, #234a78);
	font-size: 16px;
	font-weight: 700;
}

.pq-family__who {
	display: flex;
	flex-direction: column;
	gap: 2px;
}

.pq-family__name {
	font-size: 18px;
}

.pq-family__meta,
.pq-family__note {
	color: var(--nldesign-color-text-muted, #4a4a4a);
	font-size: 16px;
}

.pq-family__note {
	margin: 0;
	line-height: 1.5;
}
</style>
