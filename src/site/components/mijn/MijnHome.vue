<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	What /mijn opens on (design D4): a greeting, then "Wat u nog moet doen"
	(the open portal tasks), then every page a contribution marks
	`home: true`, each under its app's name when there are several, then the
	pages another app marks `homeSection: true` as part of it. Without a
	home page it shows the running cases of every `cases` collection and the
	newest messages instead. It is never blank: with nothing to do it says so.
-->
<template>
	<section class="pq-mijn-home" data-testid="mijn-home">
		<!--
			The same id AND the same data-testid as AccountArea's own heading:
			/mijn opens on this component instead, and a test (or another app's
			suite) that waits for the testid must find the heading either way.
		-->
		<!-- A home page that opens with a greeting block says this itself,
		     with the date and one call to action (site-school-blocks). -->
		<!-- The portal's own overview (portal-declared-overview): its blocks in
		     its order, instead of the overview composed from home pages. -->
		<template v-if="declaredOverview">
			<!-- The regions of the declared overview (board conduction/PtHome):
			     a top row and two columns once a block stands in the aside,
			     else one flow drawn exactly as before. -->
			<div
				v-for="region in overviewLayout"
				:key="region.key"
				:class="region.class"
				:data-testid="`mijn-home-overview-${region.key}`">
				<component
					:is="column.tag"
					v-for="column in region.columns"
					:key="column.key"
					:class="column.class"
					:data-testid="`mijn-home-overview-${column.key}`">
					<!-- The ask for an e-mail address (AccountArea's prompt slot)
					     opens the main column, under the greeting band and the
					     figures; board conduction/PtHome draws nothing above the
					     band. In one flow it opens the flow. -->
					<slot
						v-if="column.key === 'main' || column.key === 'flow-items'"
						name="prompt" />
					<template v-for="item in column.items" :key="item.key">
						<FiguresBlock
							v-if="item.block.type === 'figures'"
							:block="item.block"
							:contributions="contributions?.contributions || []"
							:api="api"
							:locale="locale"
							@navigate="$emit('navigate', $event)" />
						<!-- The portal's own task list (no app): the open tasks this
				     overview reads itself. As an app block it resolved to
				     nothing, so the aside stayed empty (env-portal-data-r5). -->
						<section
							v-else-if="ownsTasks(item)"
							class="pq-mijn-home__tasks pq-mijn-home__declared pq-mijn-home__declared--tasks"
							:aria-labelledby="`pq-mijn-home-tasks-${item.index}`"
							data-testid="mijn-home-declared-tasks">
							<h2
								:id="`pq-mijn-home-tasks-${item.index}`"
								class="utrecht-heading-3">
								{{
									item.block.label
									|| tr('What you still have to do')
								}}
							</h2>
							<HomeTaskList v-bind="taskList" />
						</section>
						<!-- A card whose app does not contribute yet keeps its
						     frame and its own calm sentence (board
						     conduction/PtHome, env-portal-match-1220 C). -->
						<section
							v-else-if="item.absent"
							class="pq-mijn-home__page pq-mijn-home__declared"
							:class="`pq-mijn-home__declared--${item.block.type}`"
							:aria-labelledby="`pq-mijn-home-absent-${item.index}`"
							data-testid="mijn-home-declared-absent">
							<h2
								:id="`pq-mijn-home-absent-${item.index}`"
								class="utrecht-heading-3">
								{{ item.block.label }}
							</h2>
							<EmptyState :text="absentTextOf(item)" />
						</section>
						<!-- A live widget the portal places itself (board
						     commonground/PtStart "Opslag en gebruikers"). -->
						<section
							v-else-if="item.block.type === 'widget'"
							class="pq-mijn-home__page pq-mijn-home__declared pq-mijn-home__declared--widget"
							data-testid="mijn-home-declared-widget">
							<GridFreeWidget
								:widget="widgetOf(item, item.index)"
								:portal="String((portal && portal.slug) || '')"
								:mijn="mijnContext"
								:locale="locale"
								@navigate="$emit('navigate', $event)" />
						</section>
						<section
							v-else
							class="pq-mijn-home__page pq-mijn-home__declared"
							:class="`pq-mijn-home__declared--${item.block.type}`"
							data-page="__overview__"
							data-testid="mijn-home-declared">
							<ContributionPage
								:entry="overviewEntryOf(item)"
								:session="session"
								:portal="portal"
								:homeHeading="
									item.block.type === 'greeting'
									&& item.index === 0
								"
								:withoutAsideNotes="overviewRegions.columns"
								v-bind="pageContext"
								@navigate="$emit('navigate', $event)" />
						</section>
					</template>
				</component>
			</div>
		</template>

		<template v-else>
			<!-- Without a declared overview the prompt stands above the heading. -->
			<slot name="prompt" />
			<h1
				v-if="!homeGreets"
				id="site-account-title"
				class="utrecht-heading-2"
				data-testid="site-account-title">
				{{ greeting }}
			</h1>

			<section
				v-if="showTasks"
				class="pq-mijn-home__tasks"
				aria-labelledby="pq-mijn-home-tasks"
				data-testid="mijn-home-tasks">
				<h2 id="pq-mijn-home-tasks" class="utrecht-heading-3">
					{{ tr('What you still have to do') }}
				</h2>
				<HomeTaskList v-bind="taskList" />
			</section>

			<template v-if="homeEntries.length > 0">
				<section
					v-for="entry in homeEntries"
					:key="entry.key"
					class="pq-mijn-home__page"
					:data-page="entry.page.id"
					data-testid="mijn-home-page">
					<h2 v-if="homeEntries.length > 1" class="utrecht-heading-3">
						{{ appNameOf(entry) }}
					</h2>
					<ContributionPage
						:entry="entry"
						:session="session"
						:portal="portal"
						:homeHeading="homeGreets && entry === homeEntries[0]"
						v-bind="pageContext"
						@navigate="$emit('navigate', $event)" />
				</section>
			</template>

			<template v-else>
				<ContributionPage
					v-for="overview in caseOverviews"
					:key="overview.key"
					:entry="overview"
					v-bind="pageContext"
					@navigate="$emit('navigate', $event)" />
				<InboxBlock
					:block="{ type: 'inbox', limit: 2, label: tr('New messages') }"
					:api="api"
					:nav="nav"
					:level="2"
					:t="t"
					:locale="locale"
					@navigate="$emit('navigate', $event)" />
			</template>

			<!-- Another app's part of the overview: its blocks, no app heading. -->
			<section
				v-for="entry in homeSections"
				:key="entry.key"
				class="pq-mijn-home__page pq-mijn-home__section"
				:data-page="entry.page.id"
				data-testid="mijn-home-section">
				<ContributionPage
					:entry="entry"
					:session="session"
					:portal="portal"
					v-bind="pageContext"
					@navigate="$emit('navigate', $event)" />
			</section>
		</template>

		<!-- The overview's closing row (overview-facts-check-and-aside, board
		     kvk/PtHome): the facts the company checks, each with its change
		     link, beside a side column with the company card and the
		     portal's own blocks. Without any of them only today's card
		     shows, under the overview (example-site-mijn-kvk T03). -->
		<div
			v-if="closingMain || closingAside"
			class="pq-mijn-home__closing"
			:class="{ 'pq-mijn-home__closing--split': closingMain && closingAside }"
			data-testid="mijn-home-closing">
			<div v-if="closingMain" class="pq-mijn-home__closing-main">
				<section
					v-if="factsCheck"
					class="pq-mijn-home__panel pq-mijn-home__check"
					aria-labelledby="pq-mijn-home-check"
					data-testid="mijn-home-facts-check">
					<div class="pq-mijn-home__panel-head">
						<h2 id="pq-mijn-home-check" class="utrecht-heading-3">
							{{ factsCheck.title }}
						</h2>
						<a
							v-if="factsCheck.link"
							class="utrecht-link pq-mijn-home__panel-link"
							:href="hrefOf(factsCheck.link.route)"
							data-testid="mijn-home-facts-check-link"
							@click="go($event, factsCheck.link.route)">
							{{ factsCheck.link.label }}
						</a>
					</div>
					<p v-if="factsCheck.intro" class="pq-mijn-home__intro">
						{{ factsCheck.intro }}
					</p>
					<dl class="pq-mijn-home__check-rows">
						<div
							v-for="row in factsCheck.rows"
							:key="row.key"
							class="pq-mijn-home__check-row"
							data-testid="mijn-home-facts-check-row">
							<dt>{{ row.label }}</dt>
							<dd class="pq-mijn-home__check-value">
								{{ row.value }}
							</dd>
							<dd v-if="row.change" class="pq-mijn-home__check-change">
								<a
									class="utrecht-link"
									:href="hrefOf(row.change.route)"
									:aria-label="`${row.change.label}: ${row.label}`"
									@click="go($event, row.change.route)">
									{{ row.change.label }}
								</a>
							</dd>
						</div>
					</dl>
					<p v-if="factsCheck.note" class="pq-mijn-home__note">
						{{ factsCheck.note }}
					</p>
				</section>

				<!-- The signed-in company's facts, as the portal lists them (example-site-mijn-kvk T03). -->
				<section
					v-if="organisationCard && !organisationCard.aside"
					class="pq-mijn-home__organisation"
					aria-labelledby="pq-mijn-home-organisation"
					data-testid="mijn-home-organisation">
					<h2 id="pq-mijn-home-organisation" class="utrecht-heading-3">
						{{ organisationCard.title }}
					</h2>
					<DescriptionList
						:items="organisationCard.rows"
						itemTestid="mijn-home-organisation-fact" />
					<p
						v-if="organisationCard.note"
						class="pq-mijn-home__note"
						data-testid="mijn-home-organisation-note">
						{{ organisationCard.note }}
					</p>
				</section>
			</div>

			<aside v-if="closingAside" class="pq-mijn-home__closing-aside">
				<section
					v-if="organisationCard && organisationCard.aside"
					class="pq-mijn-home__panel pq-mijn-home__organisation pq-mijn-home__organisation--aside"
					aria-labelledby="pq-mijn-home-organisation"
					data-testid="mijn-home-organisation">
					<div class="pq-mijn-home__panel-head">
						<h2 id="pq-mijn-home-organisation" class="utrecht-heading-3">
							{{ organisationCard.title }}
						</h2>
						<a
							v-if="organisationCard.link"
							class="utrecht-link pq-mijn-home__panel-link"
							:href="hrefOf(organisationCard.link.route)"
							@click="go($event, organisationCard.link.route)">
							{{ organisationCard.link.label }}
						</a>
					</div>
					<dl class="pq-mijn-home__terms">
						<div
							v-for="row in organisationCard.rows"
							:key="row.key"
							class="pq-mijn-home__term"
							data-testid="mijn-home-organisation-fact">
							<dt>{{ row.label }}</dt>
							<dd>{{ row.value }}</dd>
						</div>
					</dl>
					<p
						v-if="organisationCard.note"
						class="pq-mijn-home__note"
						data-testid="mijn-home-organisation-note">
						{{ organisationCard.note }}
					</p>
				</section>
				<BlockNote
					v-for="(block, i) in overviewAside"
					:key="i"
					:note="block"
					aside
					:level="2"
					:class="{
						'pq-mijn-home__aside-block--plain': block.tone !== 'tint',
					}"
					class="pq-mijn-home__aside-block"
					data-testid="mijn-home-aside-block"
					@navigate="$emit('navigate', $event)" />
			</aside>
		</div>
	</section>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import BlockNote from './BlockNote.vue'
import DescriptionList from './DescriptionList.vue'
import EmptyState from './EmptyState.vue'
import FiguresBlock from './FiguresBlock.vue'
import HomeTaskList from './HomeTaskList.vue'
import InboxBlock from './InboxBlock.vue'
import { takePlainClick } from '../../lib/plainClick.js'
import {
	keepTaskToOpen,
	sessionStore,
	TASKS_ROUTE,
} from '../../pages/inbox/inbox.js'
import { blockEmptyText } from '../collections/emptyState.js'
import { gateSources, shownBlocks, sourceKey } from './blockGate.js'
import { figureCollectionOf } from './figures.js'
import { organisationCardFor, overviewAsideFor } from './greeting.js'
import {
	caseOverviewsOf,
	declaredOverviewOf,
	homeEntriesOf,
	homeGreets,
	homeListsTasks,
	homeSectionsOf,
	overviewIn,
	overviewLayoutOf,
	overviewRegionsOf,
	overviewWidgetOf,
	ownTasksBlock,
} from './home.js'
import { mijnContextOf, pageContextOf } from './mijnContext.js'
import { deadlineBadge } from './rows.js'
import { siteHref } from './siteHref.js'
import { mijnTranslator } from './translator.js'

/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
 */
export default {
	name: 'MijnHome',

	components: {
		BlockNote,
		DescriptionList,
		EmptyState,
		ContributionPage: defineAsyncComponent(
			() => import('../../pages/collections/ContributionPage.vue'),
		),

		FiguresBlock,
		HomeTaskList,
		GridFreeWidget: defineAsyncComponent(
			() => import('../../pages/collections/GridFreeWidget.vue'),
		),

		InboxBlock,
	},

	props: {
		/** The session, for the greeting. */
		session: { type: Object, default: null },
		/** The portal record, for its line under the greeting. */
		portal: { type: Object, default: null },
		/** The signed-in navigation. */
		nav: { type: Array, default: () => [] },
		/** The contributions aggregate. */
		contributions: { type: Object, default: null },
		/** The shared portal api. */
		api: { type: Object, default: null },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** Tasks to start from, for a test. */
		initialTasks: { type: Array, default: null },
		/** Hands out the tasks read the shell started beside the account, once (or null). */
		takeTasks: { type: Function, default: null },
	},

	emits: ['navigate'],

	data() {
		return {
			tasks: this.initialTasks,
			tasksFailed: false,
			tasksRoute: TASKS_ROUTE,
			gateRows: {},
		}
	},

	computed: {
		/**
		 * What every contribution page on this page shares: the api, the
		 * contributions, the menu, the translator and the language.
		 *
		 * @return {object}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
		 */
		pageContext() {
			return pageContextOf(this)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * "Welkom, Sanne": the name the header shows, never a number.
		 *
		 * @return {string}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		greeting() {
			const name = String(
				this.session?.displayName || this.session?.name || '',
			).trim()
			const first = name.split(/\s+/)[0] || ''
			return first === ''
				|| /^\d+$/.test(first)
				|| name === this.session?.subjectRef
				? this.tr('Welcome')
				: this.tr('Welcome, {name}', { name: first })
		},

		/**
		 * The portal's card about the signed-in company, filled from the
		 * session, or null.
		 *
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-show-the-signed-in-companys-facts-on-the-overview-req-exs-kvk-002
		 */
		organisationCard() {
			return organisationCardFor(
				this.portal?.organisationCard,
				this.session,
				this.locale,
			)
		},

		/**
		 * The facts the company checks, each with its change link, or null
		 * (overview-facts-check-and-aside).
		 *
		 * @return {object|null}
		 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
		 */
		factsCheck() {
			return organisationCardFor(
				this.portal?.factsCheck,
				this.session,
				this.locale,
			)
		},

		/**
		 * The portal's own blocks in the overview's side column.
		 *
		 * @return {Array<object>}
		 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
		 */
		overviewAside() {
			return overviewAsideFor(this.portal?.overviewAside, this.locale)
		},

		/**
		 * @return {boolean} Whether the closing row has a main column.
		 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
		 */
		closingMain() {
			return Boolean(
				this.factsCheck
				|| (this.organisationCard && !this.organisationCard.aside),
			)
		},

		/**
		 * @return {boolean} Whether the closing row has a side column.
		 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
		 */
		closingAside() {
			return (
				Boolean(this.organisationCard?.aside)
				|| this.overviewAside.length > 0
			)
		},

		/**
		 * The signed-in visitor's data as the shell hands it to a Mijn omgeving
		 * widget (`{api, contributions, nav, t, locale}`), or null signed out;
		 * a widget block of the overview reads its own rows from it.
		 *
		 * @return {object|null} The context.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-widget-block-on-the-overview-mounts-a-live-widget
		 */
		mijnContext() {
			return mijnContextOf(this)
		},

		/**
		 * What both places that draw the open tasks hand HomeTaskList: the
		 * rows, the failed read, the tasks page, the badges, the translator,
		 * and what a retry or a click on a row does.
		 *
		 * @return {object} The props and listeners.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
		 */
		taskList() {
			return {
				tasks: this.tasks,
				failed: this.tasksFailed,
				route: this.tasksRoute,
				badgesOf: this.badgesOf,
				t: this.tr,
				onRetry: this.loadTasks,
				onOpen: this.openTask,
			}
		},

		/**
		 * The portal's own overview, its blocks resolved against the apps
		 * that contribute and each headed in the page language.
		 *
		 * @return {Array<object>|null} The blocks, or null when the portal declares none.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
		 */
		declaredOverview() {
			return shownBlocks(this.resolvedOverview, this.gateRows)
		},

		/**
		 * The declared overview resolved against the apps, before the blocks
		 * whose `shownWhen` keeps them out are dropped.
		 *
		 * @return {Array<object>|null} The blocks, or null when the portal declares none.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
		 */
		resolvedOverview() {
			return declaredOverviewOf(
				overviewIn(this.portal?.overview, this.locale),
				this.contributions?.contributions,
			)
		},

		/**
		 * The collections the overview's block gates read.
		 *
		 * @return {Array<{app: string, collection: string}>} The sources.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
		 */
		gateReads() {
			return gateSources(this.resolvedOverview)
		},

		/**
		 * The declared overview in its regions (top, main, aside), or one flow.
		 *
		 * @return {{columns: boolean, flow: Array<object>, top: Array<object>, main: Array<object>, aside: Array<object>}}
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-declared-overview-may-place-blocks-in-a-side-column
		 */
		overviewRegions() {
			return overviewRegionsOf(this.declaredOverview)
		},

		/**
		 * The wrappers the template draws the regions in: one flow without
		 * a side column (laid out as before), else the top row and the row
		 * of the main and side columns.
		 *
		 * @return {Array<{key: string, class: string, columns: Array<{key: string, tag: string, class: string, items: Array<object>}>}>}
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-declared-overview-may-place-blocks-in-a-side-column
		 */
		overviewLayout() {
			return overviewLayoutOf(this.overviewRegions)
		},

		/**
		 * @return {Array<object>} The home pages.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		homeEntries() {
			return homeEntriesOf(this.nav)
		},

		/**
		 * @return {Array<object>} Other apps' parts of the overview.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-add-its-blocks-to-the-overview
		 */
		homeSections() {
			return homeSectionsOf(this.nav)
		},

		/**
		 * Whether the one home page opens with a greeting block, which then
		 * takes the heading's place (site-school-blocks).
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		homeGreets() {
			return homeGreets(this.homeEntries)
		},

		/**
		 * @return {Array<object>} The default overview, without a home page.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		caseOverviews() {
			return caseOverviewsOf(
				this.contributions?.contributions,
				this.tr('Running cases'),
			)
		},

		/**
		 * "Wat u nog moet doen" shows when the portal has tasks; never when the
		 * one home page lists them itself; with home
		 * pages only when something is open, without them always, so a
		 * resident with nothing to do reads that.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		showTasks() {
			if (this.homeEntries.length === 0) {
				return true
			}
			// The home page lists the tasks itself: once is enough.
			if (homeListsTasks(this.homeEntries)) {
				return false
			}
			return (
				this.tasksFailed
				|| (Array.isArray(this.tasks) && this.tasks.length > 0)
			)
		},
	},

	watch: {
		gateReads: { handler: 'loadGates', immediate: true },
	},

	/**
	 * Read the open tasks on arrival.
	 *
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
	 */
	created() {
		if (this.tasks === null) {
			this.loadTasks()
		}
	},

	methods: {
		/**
		 * Read each collection a block gate names once; one that no app
		 * contributes or the api cannot read counts as failed, so its blocks
		 * show as before.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
		 */
		async loadGates() {
			await Promise.all(this.gateReads.map((source) => this.loadGate(source)))
		},

		/**
		 * @param {{app: string, collection: string}} source The source.
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
		 */
		async loadGate(source) {
			const collection = figureCollectionOf(
				source,
				this.contributions?.contributions,
			)
			let answer = null
			if (collection && typeof this.api?.fetchCollection === 'function') {
				try {
					answer = await this.api.fetchCollection(collection, {
						orNull: true,
					})
				} catch {
					answer = null
				}
			}
			// Await before spreading: the gates load in parallel.
			this.gateRows = {
				...this.gateRows,
				[sourceKey(source)]: Array.isArray(answer) ? answer : 'failed',
			}
		},

		/**
		 * Whether a declared overview block is the portal's own task list.
		 *
		 * @param {{block: object, contribution: object|null}} item The block.
		 * @return {boolean}
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
		 */
		ownsTasks(item) {
			return ownTasksBlock(item)
		},

		/**
		 * One block of the declared overview as a page entry, so the
		 * contribution page draws it as it draws a contributed block.
		 *
		 * @param {{key: string, block: object, contribution: object|null}} item The block.
		 * @return {object} The entry.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
		 */
		/**
		 * The live widget a widget block of the declared overview mounts.
		 *
		 * @param {{block: object}} item The resolved block.
		 * @param {number} i Its place.
		 * @return {{id: string, widgetKey: string, props: object}|null} The placement.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-widget-block-on-the-overview-mounts-a-live-widget
		 */
		widgetOf(item, i) {
			return overviewWidgetOf(item.block, i)
		},

		/**
		 * The sentence a card whose app does not contribute says.
		 *
		 * @param {{block: object}} item The resolved block.
		 * @return {string} Its own empty sentence in the page language.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
		 */
		absentTextOf(item) {
			return blockEmptyText(item.block, this.locale)
		},

		overviewEntryOf(item) {
			return {
				key: item.key,
				page: { id: '__overview__', blocks: [item.block] },
				contribution: item.contribution,
			}
		},

		/**
		 * Read the portal's open tasks, soonest deadline first; a failed read
		 * says so.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		async loadTasks() {
			this.tasks = null
			this.tasksFailed = false
			let page
			try {
				// The shell's read, started beside the account, on arrival;
				// a fresh read otherwise.
				page = await (this.takeTasks?.() ?? this.api?.fetchTasks?.())
			} catch {
				page = null
			}
			if (!Array.isArray(page?.results) || page.failed === true) {
				this.tasksFailed = true
				return
			}
			const time = (task) => {
				const ms = Date.parse(task?.dueAt || '')
				return Number.isNaN(ms) ? Number.POSITIVE_INFINITY : ms
			}
			this.tasks = [...page.results].sort((a, b) => time(a) - time(b))
		},

		/**
		 * @param {object} task A task.
		 * @return {Array<object>} Its deadline badge, or none.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		badgesOf(task) {
			if (task?.overdue === true) {
				return [{ text: this.tr('Overdue'), state: 'error' }]
			}
			const badge = deadlineBadge(
				task?.dueAt,
				new Date(),
				this.tr,
				this.locale,
			)
			return badge ? [badge] : []
		},

		/**
		 * Open one task on "Mijn taken".
		 *
		 * @param {object} task The task.
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		openTask(task) {
			keepTaskToOpen(sessionStore(), task.uuid)
			this.$emit('navigate', TASKS_ROUTE)
		},

		/**
		 * @param {string} route A route of the site.
		 * @return {string} Its address.
		 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * A plain click on a link stays in the site; a modified click opens
		 * it as the browser would.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {string} route The route.
		 * @return {void}
		 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
		 */
		go(event, route) {
			if (takePlainClick(event)) {
				this.$emit('navigate', route)
			}
		},

		/**
		 * @param {object} entry A home page's entry.
		 * @return {string} Its app's name.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		appNameOf(entry) {
			return entry.contribution?.label || entry.contribution?.app || ''
		},
	},
}
</script>

<style scoped>
/*
 * The overview's message box and open cases as panels. A theme that sets
 * --nldesign-website-account-block-border-width (and -padding, -background)
 * frames them as board rijkshuisstijl/PtOverview does: white, a 1px
 * hairline in the panel colour, 24px inside. Without the tokens they stay
 * unframed, as before. Only on the overview: the same blocks elsewhere keep
 * their own look.
 */
.pq-mijn-home__page :deep(:is(.pq-inbox-block, .pq-cases-block)) {
	padding: var(--nldesign-website-account-block-padding, 0);
	border: var(--nldesign-website-account-block-border-width, 0) solid
		var(
			--nldesign-website-account-panel-border-color,
			var(--utrecht-color-grey-90, #e6e6e6)
		);
	border-radius: var(--nldesign-website-account-panel-radius, 0);
	background: var(--nldesign-website-account-block-background, transparent);
}

/*
 * The closing row (overview-facts-check-and-aside). Every measure is a token
 * with a fallback, so a theme draws the panels as its boards want them; the
 * kvk set gives board kvk/PtHome's white, square, hairline-bordered panels.
 */
.pq-mijn-home__closing {
	display: grid;
	gap: var(
		--nldesign-website-account-closing-gap,
		var(--utrecht-space-block-lg, 1.5rem)
	);
	align-items: start;
}

.pq-mijn-home__closing--split {
	grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
}

@media (width < 48em) {
	.pq-mijn-home__closing--split {
		grid-template-columns: minmax(0, 1fr);
	}
}

.pq-mijn-home__closing-main,
.pq-mijn-home__closing-aside {
	display: grid;
	gap: var(
		--nldesign-website-account-closing-gap,
		var(--utrecht-space-block-lg, 1.5rem)
	);
	min-width: 0;
}

.pq-mijn-home__panel,
.pq-mijn-home__aside-block--plain {
	padding: var(--nldesign-website-account-panel-padding, 1.5rem);
	border: var(--nldesign-website-account-panel-border-width, 1px) solid
		var(
			--nldesign-website-account-panel-border-color,
			var(--utrecht-color-grey-90, #e6e6e6)
		);
	border-radius: var(--nldesign-website-account-panel-radius, 0);
	background: var(
		--nldesign-website-account-panel-background,
		var(--utrecht-document-background-color, Canvas)
	);
}

.pq-mijn-home__aside-block {
	gap: var(--nldesign-website-account-aside-gap, 0.75rem);
	border-radius: var(--nldesign-website-account-panel-radius, 0);
}

.pq-mijn-home__aside-block:not(.pq-mijn-home__aside-block--plain) {
	padding: var(--nldesign-website-account-panel-padding, 1.5rem);
	border: var(--nldesign-website-account-aside-tint-border-width, 0) solid
		var(--nldesign-website-account-aside-tint, transparent);
	background: var(
		--nldesign-website-account-aside-tint,
		var(
			--nldesign-color-background-subtle,
			color-mix(in srgb, currentColor 5%, transparent)
		)
	);
}

.pq-mijn-home__panel-head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	justify-content: space-between;
	gap: 0.5rem 1rem;
}

.pq-mijn-home__panel-head h2 {
	margin: 0;
}

/*
 * The panel titles and their spacing (overview-panel-type-measures). Each
 * token falls back to the measure the element takes today, so a theme
 * without them draws the row as before; the kvk set gives board
 * kvk/PtHome's 22/26.4 for the facts check and 20/24 at gap 10 for the
 * side column.
 */
.pq-mijn-home__check .pq-mijn-home__panel-head h2 {
	font-size: var(
		--nldesign-website-account-check-title-font-size,
		var(--utrecht-heading-3-font-size)
	);
	line-height: var(
		--nldesign-website-account-check-title-line-height,
		var(--utrecht-heading-3-line-height)
	);
}

/* A live widget on the overview heads its card at the size of the other
   overview cards (board commonground/PtStart "Opslag en gebruikers",
   "Apps", "Contract en facturen"), so a link beside it stays on its row. */
.pq-mijn-home__declared--widget :deep(.utrecht-heading-2) {
	font-size: var(
		--nldesign-website-account-widget-title-font-size,
		var(--utrecht-heading-3-font-size)
	);
	line-height: var(
		--nldesign-website-account-widget-title-line-height,
		var(--utrecht-heading-3-line-height)
	);
}

.pq-mijn-home__closing-aside h2,
.pq-mijn-home__closing-aside :deep(h2) {
	font-size: var(
		--nldesign-website-account-aside-title-font-size,
		var(--utrecht-heading-3-font-size)
	);
	line-height: var(
		--nldesign-website-account-aside-title-line-height,
		var(--utrecht-heading-3-line-height)
	);
}

/*
 * The card titles of the declared overview's two columns
 * (overview-card-title-measure, board commonground/PtStart draws every card
 * head at 20px). Each title keeps its own heading measure when the set does
 * not name one, so a theme without the tokens draws them as before.
 */
.pq-mijn-home__overview-columns :deep(h2.utrecht-heading-2) {
	font-size: var(
		--nldesign-website-overview-card-title-font-size,
		var(--utrecht-heading-2-font-size)
	);
	line-height: var(
		--nldesign-website-overview-card-title-line-height,
		var(--utrecht-heading-2-line-height)
	);
}

.pq-mijn-home__overview-columns :deep(h2.utrecht-heading-3) {
	font-size: var(
		--nldesign-website-overview-card-title-font-size,
		var(--utrecht-heading-3-font-size)
	);
	line-height: var(
		--nldesign-website-overview-card-title-line-height,
		var(--utrecht-heading-3-line-height)
	);
}

.pq-mijn-home__check > .pq-mijn-home__intro {
	margin-block-start: var(
		--nldesign-website-account-check-intro-gap,
		var(--utrecht-space-block-sm, 0.75rem)
	);
}

.pq-mijn-home__panel-link {
	font-weight: 600;
}

.pq-mijn-home__intro {
	margin-block: var(--utrecht-space-block-sm, 0.75rem) 0;
}

.pq-mijn-home__check-rows {
	margin-block: var(--utrecht-space-block-md, 1rem) 0;
}

.pq-mijn-home__check-row {
	display: grid;
	grid-template-columns: minmax(8rem, 1fr) minmax(0, 2fr) auto;
	gap: var(--utrecht-space-inline-md, 1rem);
	padding-block: 0.75rem;
	border-block-start: 1px solid
		var(
			--nldesign-website-account-panel-border-color,
			var(--utrecht-color-grey-90, #e6e6e6)
		);
}

.pq-mijn-home__check-row dd {
	margin: 0;
}

.pq-mijn-home__check-value {
	font-weight: 600;
}

@media (width < 36em) {
	.pq-mijn-home__check-row {
		grid-template-columns: minmax(0, 1fr) auto;
	}

	.pq-mijn-home__check-row dt {
		grid-column: 1 / -1;
	}
}

.pq-mijn-home__terms {
	display: grid;
	gap: var(--nldesign-website-account-aside-gap, 0.75rem);
	margin-block: var(
			--nldesign-website-account-aside-gap,
			var(--utrecht-space-block-sm, 0.75rem)
		)
		0;
}

.pq-mijn-home__term dt {
	font-size: 0.875rem;
	color: var(--utrecht-document-subtle-color, inherit);
}

.pq-mijn-home__term dd {
	margin: 0;
	font-weight: 600;
}

.pq-mijn-home > * + *,
.pq-mijn-home__overview-flow > * + *,
.pq-mijn-home__overview-main > * + *,
.pq-mijn-home__overview-aside > * + * {
	margin-block-start: var(--utrecht-space-block-lg, 1.5rem);
}

/*
 * The declared overview's two columns (board conduction/PtHome): the main
 * column two thirds, the side column one third, one under the other on a
 * phone. The same tokens as the closing row, so a theme sets both at once.
 */
.pq-mijn-home__overview-columns {
	display: grid;
	grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
	gap: var(
		--nldesign-website-account-closing-gap,
		var(--utrecht-space-block-lg, 1.5rem)
	);
	align-items: start;
}

@media (width < 48em) {
	.pq-mijn-home__overview-columns {
		grid-template-columns: minmax(0, 1fr);
	}
}

.pq-mijn-home__overview-main,
.pq-mijn-home__overview-aside {
	min-width: 0;
}

/*
 * On a tinted page ground the board draws every overview block in the two
 * columns as a card (conduction/PtHome: Je omgeving, Open tickets, Volgende
 * stap, Berichten, Je team). A set gives the card its ground, border, radius
 * and padding; unset, the blocks stand on the page as before. The block is
 * the surface, so a table inside it does not draw a card of its own.
 */
.pq-mijn-home__overview-columns .pq-mijn-home__declared {
	--nldesign-website-collection-table-border-width: 0px;
	--nldesign-website-collection-table-padding-inline: 0px;
	/* Nor the card the tickets page draws round its filters and table
	   (board conduction/PtTickets): on PtHome 'Open tickets' that read as a
	   second frame inside the overview card. */
	--nldesign-website-collection-card-border-width: 0px;
	--nldesign-website-collection-card-padding: 0px;
	--nldesign-website-collection-card-background: transparent;
	padding-block: var(--nldesign-website-overview-card-padding-block, 0);
	padding-inline: var(--nldesign-website-overview-card-padding-inline, 0);
	border: var(--nldesign-website-overview-card-border-width, 0) solid
		var(--nldesign-website-overview-card-border-color, transparent);
	border-radius: var(--nldesign-website-overview-card-border-radius, 0);
	background: var(--nldesign-website-overview-card-background, transparent);
}

/*
 * The card's title takes the card's own type size (board conduction/PtHome:
 * 16/19.2 on every overview card; commonground/PtStart: 20/24), where the
 * blocks draw a heading-2 or heading-3 of the page scale. Each falls back to
 * what the utrecht heading class itself reads, so a set without the tokens
 * draws the titles as before.
 */
.pq-mijn-home__overview-columns .pq-mijn-home__declared :deep(.utrecht-heading-2) {
	font-size: var(
		--nldesign-website-overview-card-heading-font-size,
		var(--utrecht-heading-2-font-size, revert)
	);
	line-height: var(
		--nldesign-website-overview-card-heading-line-height,
		var(--utrecht-heading-2-line-height)
	);
}

.pq-mijn-home__overview-columns .pq-mijn-home__declared :deep(.utrecht-heading-3) {
	font-size: var(
		--nldesign-website-overview-card-heading-font-size,
		var(--utrecht-heading-3-font-size, revert)
	);
	line-height: var(
		--nldesign-website-overview-card-heading-line-height,
		var(--utrecht-heading-3-line-height)
	);
}

/* A widget without a row to show draws nothing (nlOwnBalance, REQ-SNW-012):
   its card goes too, so the column closes up instead of keeping an empty
   frame (board conduction/PtHome). */
.pq-mijn-home__declared--widget:empty {
	display: none;
}

/* A widget that draws its own surface (board commonground/PtStart "Volgende
   update") fills the card, so the card itself stays bare. */
.pq-mijn-home__overview-columns
	.pq-mijn-home__declared--widget:has(.pq-own-surface) {
	padding: 0;
	border-color: transparent;
	background: transparent;
}

.pq-mijn-home__note {
	margin-block: var(--utrecht-space-block-sm, 0.5rem) 0;
	color: var(--utrecht-document-subtle-color, inherit);
	font-size: var(--utrecht-typography-scale-sm-font-size, 0.875rem);
}

.pq-mijn-home__list {
	margin: 0;
	padding: 0;
}
</style>
