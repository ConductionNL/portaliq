<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The answer to a lookup form (a-visitor-follows-a-job-by-reference-and-postcode):
	the page a lookup form opens reads the reference and the postcode from its
	address and asks one app what it holds for them. The app answers only when
	both belong together; anything else reads as "nothing found", the same
	for a wrong number and a wrong postcode.
-->
<template>
	<section
		class="nl-lookup-answer"
		data-testid="nl-lookup-answer"
		aria-live="polite">
		<p v-if="state === 'loading'" class="utrecht-paragraph" role="status">
			{{ say('loading') }}
		</p>
		<p v-else-if="state === 'failed'" class="utrecht-paragraph" role="status">
			{{ say('failed') }}
		</p>
		<p
			v-else-if="state === 'missing' || state === 'empty'"
			class="utrecht-paragraph"
			data-testid="nl-lookup-answer-missing">
			{{ state === 'empty' ? say('missing') : notFound || say('notFound') }}
		</p>
		<template v-else>
			<h2 v-if="answer.title" class="utrecht-heading-2">{{ answer.title }}</h2>
			<dl
				v-if="answer.facts.length > 0"
				class="nl-lookup-answer__facts"
				data-testid="nl-lookup-answer-facts">
				<div v-for="fact in answer.facts" :key="fact.label">
					<dt>{{ fact.label }}</dt>
					<dd>{{ fact.value }}</dd>
				</div>
			</dl>
			<section
				v-for="section in answer.sections"
				:key="section.heading"
				class="nl-lookup-answer__section">
				<h3 class="utrecht-heading-3">{{ section.heading }}</h3>
				<MarkdownBlock :source="section.markdown" />
			</section>
		</template>
		<p v-if="state !== 'loading' && back" class="utrecht-paragraph">
			<a class="utrecht-link" :href="back.href" @click="openBack($event)">{{
				backLabel || say('back')
			}}</a>
		</p>
	</section>
</template>

<script>
import MarkdownBlock from '../../components/MarkdownBlock.vue'
import { authoredLink, staysInSite } from '../../components/mijn/links.js'
import { fetchReferenceLookup } from '../../lib/publicCatalogue.js'
import { interpolate, pageLocale } from '../../pages/inbox/translate.js'
import { lookupQuery } from './answer.js'
import strings from './strings.js'

import '@utrecht/heading-2-css/dist/index.css'
import '@utrecht/heading-3-css/dist/index.css'
import '@utrecht/link-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-3
 */
export default {
	name: 'NlLookupAnswer',

	components: { MarkdownBlock },

	props: {
		/** The app that answers, e.g. `planninq`. */
		app: { type: String, default: '' },
		/** The address field holding the reference. */
		referenceParam: { type: String, default: 'reference' },
		/** The address field holding the postcode. */
		postcodeParam: { type: String, default: 'postcode' },
		/** The author's words when nothing matches; empty uses the widget's own. */
		notFound: { type: String, default: '' },
		/** The words of the link back. */
		backLabel: { type: String, default: '' },
		/** The address of the link back, e.g. the page with the form. */
		backHref: { type: String, default: '/' },
		/** The serving portal, from the host. */
		portal: { type: String, default: '' },
	},

	emits: ['navigate'],

	data() {
		return {
			answer: null,
			state: 'loading',
		}
	},

	computed: {
		/**
		 * @return {object|null} The link back.
		 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-3
		 */
		back() {
			return authoredLink(this.backHref)
		},
	},

	/**
	 * Ask once the widget is on the page.
	 *
	 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-3
	 */
	mounted() {
		this.load()
	},

	methods: {
		/**
		 * Ask the app for what the address names.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-3
		 */
		async load() {
			const search =
				typeof window !== 'undefined' ? window.location.search : ''
			const query = lookupQuery(
				search,
				{
					app: this.app,
					referenceParam: this.referenceParam,
					postcodeParam: this.postcodeParam,
				},
				pageLocale(),
			)
			if (query === null) {
				this.state = 'empty'
				return
			}
			this.state = 'loading'
			try {
				const answer = await fetchReferenceLookup(this.portal, query)
				if (!answer) {
					this.state = 'missing'
					return
				}
				this.answer = {
					title: answer.title || '',
					facts: Array.isArray(answer.facts) ? answer.facts : [],
					sections: Array.isArray(answer.sections) ? answer.sections : [],
				}
				this.state = 'ready'
			} catch {
				this.state = 'failed'
			}
		},

		/**
		 * @param {string} key A string key.
		 * @param {object} [vars] Placeholders.
		 * @return {string} The words in the page language.
		 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-3
		 */
		say(key, vars) {
			return interpolate((strings[pageLocale()] || strings.nl)[key], vars)
		},

		/**
		 * A plain click on a page of this site stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-3
		 */
		openBack(event) {
			if (!staysInSite(event, this.back)) {
				return
			}
			event.preventDefault()
			this.$emit('navigate', this.back.route)
		},
	},
}
</script>

<style scoped>
/* Tokens only (tests/widget-tokens.spec.mjs). */
.nl-lookup-answer__facts {
	display: grid;
	grid-template-columns: minmax(8rem, max-content) 1fr;
	gap: 0.5rem 1.5rem;
	margin: 0.75rem 0 1.5rem;
}

.nl-lookup-answer__facts > div {
	display: contents;
}

.nl-lookup-answer__facts dt {
	font-weight: 600;
}

.nl-lookup-answer__facts dd {
	margin: 0;
}

.nl-lookup-answer__section {
	margin-block-end: 1.5rem;
}
</style>
