<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	One life domain of the resident (life-domain-theme-pages, board
	ThemeOverview): what to arrange (open tasks), the running cases, what can
	be arranged (actions, by rules on the products held) and the products held, with their
	validity and an update action per row. The shell shows the heading; this
	page shows the intro and the blocks. Everything is gathered from the
	contributions tagged with the theme and read through their scoped reads.
-->
<template>
	<section
		class="pq-theme"
		:aria-busy="loading ? 'true' : undefined"
		data-testid="theme-page">
		<p v-if="theme.intro" class="utrecht-paragraph" data-testid="theme-intro">
			{{ theme.intro }}
		</p>
		<p v-if="loading" class="utrecht-paragraph" role="status">
			{{ t('Loading…') }}
		</p>
		<p v-else-if="isEmpty" class="utrecht-paragraph" data-testid="theme-empty">
			{{ t('Nothing for you at {theme} right now.', { theme: theme.title }) }}
		</p>
		<p
			v-if="notice !== ''"
			class="utrecht-paragraph"
			role="status"
			data-testid="theme-notice">
			{{ t(notice) }}
		</p>

		<template v-if="!loading">
			<button
				v-if="allProducts"
				type="button"
				class="utrecht-link utrecht-link--button pq-theme__link"
				data-testid="theme-back"
				@click="navigate(themeRoute)">
				{{ t('Back to {theme}', { theme: theme.title }) }}
			</button>
			<section
				v-if="tasks.length > 0 && !allProducts"
				class="pq-theme__block"
				aria-labelledby="pq-theme-tasks"
				data-testid="theme-tasks">
				<div class="pq-theme__head">
					<h2 id="pq-theme-tasks" class="utrecht-heading-2">
						{{ t('What do I need to arrange') }}
					</h2>
					<button
						type="button"
						class="utrecht-link utrecht-link--button pq-theme__link"
						data-testid="theme-all-tasks"
						@click="navigate('__tasks__')">
						{{ t('View all tasks ({count})', { count: tasks.length }) }}
					</button>
				</div>
				<ul class="pq-theme__rows">
					<ActionRow
						v-for="task in tasks.slice(0, 5)"
						:key="task.key"
						:title="task.title"
						:meta="task.sub"
						:badges="
							task.due
								? [
										{
											text: t('Due {date}', {
												date: task.due,
											}),
											state: 'neutral',
										},
									]
								: []
						"
						button
						linkTitle
						data-testid="theme-task"
						@open="openTask(task)" />
				</ul>
			</section>

			<section
				v-if="offered.length > 0 && !allProducts"
				class="pq-theme__block"
				aria-labelledby="pq-theme-actions"
				data-testid="theme-actions">
				<h2 id="pq-theme-actions" class="utrecht-heading-2">
					{{ t('What can I arrange') }}
				</h2>
				<ul class="pq-theme__cards">
					<li
						v-for="entry in offered"
						:key="entry.action.id"
						class="pq-theme__card pq-theme__card--action"
						data-testid="theme-action">
						<!-- An action with a start page is one link to it, title,
						     line and chevron (board ThemeOverview); an action on
						     the one product it applies to opens that row's form;
						     else it stays text and works on a row below. -->
						<component
							:is="routeOfAction(entry) ? 'a' : 'button'"
							v-if="routeOfAction(entry) || heldOffer(entry)"
							class="pq-theme__action-link"
							:class="{
								'pq-theme__action-button': !routeOfAction(entry),
							}"
							:href="
								routeOfAction(entry)
									? hrefOf(routeOfAction(entry))
									: undefined
							"
							:type="routeOfAction(entry) ? undefined : 'button'"
							data-testid="theme-action-link"
							@click="actOn($event, entry)">
							<span class="pq-theme__action-text">
								<span class="pq-theme__name pq-theme__action-name">{{
									actionName(entry)
								}}</span>
								<span
									v-if="actionLine(entry)"
									class="pq-theme__sub"
									>{{ actionLine(entry) }}</span
								>
							</span>
							<svg
								class="pq-theme__chevron"
								viewBox="0 0 24 24"
								aria-hidden="true"
								focusable="false">
								<path
									d="M9 6l6 6-6 6"
									fill="none"
									stroke="currentColor"
									stroke-width="2" />
							</svg>
						</component>
						<template v-else>
							<strong class="pq-theme__name">{{
								actionName(entry)
							}}</strong>
							<span v-if="actionLine(entry)" class="pq-theme__sub">{{
								actionLine(entry)
							}}</span>
						</template>
					</li>
				</ul>
			</section>

			<section
				v-if="cases.length > 0 && !allProducts"
				class="pq-theme__block"
				aria-labelledby="pq-theme-cases"
				data-testid="theme-cases">
				<div class="pq-theme__head">
					<h2 id="pq-theme-cases" class="utrecht-heading-2">
						{{ casesHeading }}
					</h2>
					<button
						type="button"
						class="utrecht-link utrecht-link--button pq-theme__link"
						data-testid="theme-all-cases"
						@click="navigate('__cases__')">
						{{ t('All cases') }}
					</button>
				</div>
				<ul class="pq-theme__stack">
					<li
						v-for="item in cases"
						:key="item.key"
						class="pq-theme__card pq-theme__card--split"
						data-testid="theme-case">
						<span class="pq-theme__main">
							<span class="pq-theme__title">
								<a
									v-if="item.route"
									class="utrecht-link pq-theme__name pq-theme__case-link"
									:href="hrefOf(item.route)"
									data-testid="theme-case-link"
									@click="openRoute($event, item.route)"
									>{{ item.title }}</a
								>
								<strong v-else class="pq-theme__name">{{
									item.title
								}}</strong>
								<DataBadge
									v-if="item.status"
									:text="item.status"
									:state="item.tone"
									data-testid="theme-case-tag" />
							</span>
							<span v-if="item.line" class="pq-theme__sub">{{
								item.line
							}}</span>
						</span>
						<span
							v-if="item.dueDay"
							class="pq-theme__end"
							data-testid="theme-case-due">
							<span class="pq-theme__end-label">{{
								t('Due by')
							}}</span>
							<strong>{{ item.dueDay }}</strong>
						</span>
					</li>
				</ul>
			</section>

			<section
				v-for="product in products"
				:key="`${product.app}:${product.collection.id}`"
				class="pq-theme__block"
				:aria-labelledby="`pq-theme-products-${product.collection.id}`"
				data-testid="theme-products">
				<div class="pq-theme__head">
					<h2
						:id="`pq-theme-products-${product.collection.id}`"
						class="utrecht-heading-2">
						{{
							t('My {products}', {
								products: theme.productsLabel || t('products'),
							})
						}}
					</h2>
					<span class="pq-theme__count" data-testid="theme-products-count">
						{{ countLine(product) }}
					</span>
				</div>
				<ul class="pq-theme__stack">
					<li
						v-for="item in shownProducts(product)"
						:key="item.view.id"
						class="pq-theme__card pq-theme__card--split"
						data-testid="theme-product">
						<span class="pq-theme__main">
							<span class="pq-theme__title">
								<a
									v-if="item.route"
									class="utrecht-link pq-theme__name pq-theme__case-link"
									:href="hrefOf(item.route)"
									data-testid="theme-product-link"
									@click="openRoute($event, item.route)"
									>{{ item.view.title }}</a
								>
								<strong v-else class="pq-theme__name">{{
									item.view.title
								}}</strong>
								<DataBadge
									:text="item.view.tag"
									:state="toneOf(item.view.state)" />
							</span>
							<span v-if="item.view.meta" class="pq-theme__sub">{{
								item.view.meta
							}}</span>
							<span
								v-if="item.actions.length > 0"
								class="pq-theme__buttons">
								<button
									v-for="action in item.actions"
									:key="action.id"
									type="button"
									class="utrecht-button utrecht-button--secondary-action"
									data-testid="theme-product-action"
									@click="
										editing = {
											id: item.view.id,
											action,
											row: item.row,
										}
									">
									{{ action.label || action.title || action.id }}
								</button>
							</span>
						</span>
						<span
							v-if="item.view.validUntilDay"
							class="pq-theme__end"
							data-testid="theme-product-until">
							<span class="pq-theme__end-label">{{
								t('Valid until')
							}}</span>
							<strong>{{ item.view.validUntilDay }}</strong>
						</span>
						<RowActionDialog
							v-if="
								editing
								&& editing.id === item.view.id
								&& isEndpoint(editing.action)
							"
							:action="editing.action"
							:collection="product.collection"
							:row="editing.row"
							:api="api"
							:t="t"
							@close="editing = null"
							@done="saved(product)" />
						<ProductUpdateForm
							v-else-if="editing && editing.id === item.view.id"
							class="pq-theme__form"
							:action="editing.action"
							:row="editing.row"
							:api="api"
							:t="t"
							@cancel="editing = null"
							@saved="saved(product)" />
					</li>
				</ul>
				<button
					v-if="!allProducts && hasMore(product)"
					type="button"
					class="utrecht-link utrecht-link--button pq-theme__link pq-theme__more"
					data-testid="theme-all-products"
					@click="navigate(productsRoute)">
					{{
						t('View all {products}', {
							products: theme.productsLabel || t('products'),
						})
					}}
					<svg
						class="pq-theme__chevron"
						viewBox="0 0 24 24"
						aria-hidden="true"
						focusable="false">
						<path d="M9 6l6 6-6 6" />
					</svg>
				</button>
			</section>
		</template>
	</section>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import ActionRow from '../../components/mijn/ActionRow.vue'
import DataBadge from '../../components/mijn/DataBadge.vue'
import ProductUpdateForm from './ProductUpdateForm.vue'
import {
	isThemeProductsRoute,
	routeForNav,
	themeProductsRoute,
} from '../../../shared/portalNav.js'
import { isEndpointRowAction } from '../../../shared/rowAction.js'
import { siteHref } from '../../components/mijn/siteHref.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import { keepTaskToOpen, sessionStore } from '../inbox/inbox.js'
import { dayInYear, longDate, readerLocale } from './format.js'
import {
	actionRoute,
	countLine,
	gather,
	offeredActions,
	offerTarget,
	PRODUCT_LIMIT,
	productView,
	recordRoute,
	rowActions,
	sortedProducts,
	startsFirst,
	taskView,
	themeCasesHeading,
	themeCaseSteps,
	themeCaseViews,
	themePortalTasks,
	themeYourTurn,
} from './themes.js'

/** The tag tone per product state, as the board colours it: green while valid. */
const PRODUCT_TONES = { valid: 'success', upcoming: 'info', expired: 'neutral' }

/**
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t03
 */
export default {
	name: 'ThemePage',

	components: {
		ActionRow,
		DataBadge,
		ProductUpdateForm,
		// The endpoint row action's own dialog (a form, a confirm, a signing),
		// as a collection table opens it; loaded only when pressed.
		RowActionDialog: defineAsyncComponent(
			() => import('../../components/c/RowActionDialog.vue'),
		),
	},

	props: {
		/** The navigation entry of the theme: `theme` holds slug, title, intro and productsLabel. */
		entry: { type: Object, required: true },
		/** The contributions aggregate. */
		contributions: { type: Object, default: null },
		/** The portal api (`fetchCollection`, `updateObject`). */
		api: { type: Object, required: true },
		/** The translator `t(key, vars)`. */
		t: { type: Function, required: true },
		/** The shell's `navigate(target)`: a navigation key or an in-site route. */
		navigate: { type: Function, default: () => {} },
		/** The route on screen; the theme's own route with `/producten` lists every product. */
		currentRoute: { type: String, default: '' },
		/** The reader's locale; the page's `<html lang>` when empty. */
		locale: { type: String, default: '' },
		/** Today as `YYYY-MM-DD` (test seam). */
		today: { type: String, default: '' },
	},

	data() {
		return {
			loading: true,
			rows: {},
			// Per case id the steps its collection's provider answered, or null.
			steps: {},
			portalTasks: [],
			editing: null,
			notice: '',
		}
	},

	computed: {
		/**
		 * @return {string} The theme's own route.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05b
		 */
		themeRoute() {
			return this.entry?.special ? routeForNav(this.entry) : ''
		},

		/**
		 * @return {string} The route of the full product list of this theme.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05b
		 */
		productsRoute() {
			return themeProductsRoute(this.entry)
		},

		/**
		 * @return {boolean} Whether this is the full product list: every product, expired ones last, and nothing else.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05b
		 */
		allProducts() {
			return isThemeProductsRoute(this.entry, this.currentRoute)
		},

		/**
		 * @return {object} The theme: slug, title, intro, productsLabel.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t03
		 */
		theme() {
			return (
				this.entry.theme || {
					slug: '',
					title: this.entry.label || '',
					intro: '',
					productsLabel: '',
				}
			)
		},

		/**
		 * @return {{tasks: Array<object>, products: Array<object>, actions: Array<object>}} What the theme gathers.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t03
		 */
		gathered() {
			return gather(this.theme.slug, this.contributions?.contributions)
		},

		/**
		 * @return {Array<object>} The product collections with their rows.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
		 */
		products() {
			return this.gathered.products
				.map((product) => ({
					...product,
					rows: this.rows[this.keyOf(product)] || [],
				}))
				.filter((product) => product.rows.length > 0)
		},

		/**
		 * @return {Array<object>} The open tasks of the theme, as rows to list.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t03
		 */
		tasks() {
			const reading = readerLocale(this.locale)
			const today = new Date(`${this.day}T12:00:00`)
			// The portal tasks on the theme's running cases first, then what
			// the apps ask in their tagged collections, soonest day first.
			const portal = themePortalTasks(
				this.portalTasks,
				this.cases,
				mijnTranslator(this.t, this.locale),
			).map((task) => ({
				...task,
				raw: task.due,
				due: dayInYear(task.due, reading, today),
			}))
			const asked = this.gathered.tasks.flatMap((task) =>
				(this.rows[this.keyOf(task)] || []).map((row, index) => {
					const view = taskView(row, task.collection, reading)
					return {
						key: `${this.keyOf(task)}:${row.id ?? index}`,
						title: view.title,
						sub: view.sub,
						raw: view.due,
						due: dayInYear(view.due, reading, today),
					}
				}),
			)
			const time = (task) => {
				const ms = Date.parse(task.raw || '')
				return Number.isNaN(ms) ? Number.POSITIVE_INFINITY : ms
			}
			return [...portal, ...asked].sort((a, b) => time(a) - time(b))
		},

		/**
		 * @return {Array<{key: string, id: string, title: string, status: string, line: string, dueDay: string}>} The running cases of the theme's cases collections, as the board's cards.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t10
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		cases() {
			const reading = {
				tr: mijnTranslator(this.t, this.locale),
				locale: readerLocale(this.locale),
				today: this.day ? new Date(`${this.day}T12:00:00`) : new Date(),
			}
			return this.gathered.cases.flatMap((entry) =>
				themeCaseViews(this.rows[this.keyOf(entry)], entry.collection, {
					...reading,
					yourTurn: themeYourTurn(
						entry,
						this.contributions?.contributions,
					),
					steps: this.steps,
				}).map((item, index) => ({
					...item,
					key: `${this.keyOf(entry)}:${item.id || index}`,
					route: recordRoute(
						entry,
						item.id,
						this.contributions?.contributions,
					),
				})),
			)
		},

		/**
		 * @return {string} The heading of the cases block: the label the theme's cases collections share ("Mijn zaken over parkeren", board ThemeOverview), or "My cases" when they name none or differ.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		casesHeading() {
			return themeCasesHeading(this.gathered.cases) || this.t('My cases')
		},

		/**
		 * @return {Array<object>} The actions to offer: a `when` must hold for a product held.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t06
		 */
		offered() {
			return startsFirst(
				offeredActions(this.gathered.actions, this.products),
				this.contributions?.contributions || this.contributions,
			)
		},

		/**
		 * @return {boolean} Whether there is nothing to show.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t03
		 */
		isEmpty() {
			// The full product list is empty when the resident holds none.
			if (this.allProducts) {
				return this.products.length === 0
			}
			return (
				this.tasks.length === 0
				&& this.cases.length === 0
				&& this.offered.length === 0
				&& this.products.length === 0
			)
		},

		/**
		 * @return {string} Today as `YYYY-MM-DD`.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
		 */
		day() {
			return this.today || new Date().toISOString().slice(0, 10)
		},
	},

	/**
	 * Read the rows of every collection the theme gathers.
	 *
	 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t03
	 */
	async mounted() {
		await this.load()
	},

	methods: {
		/**
		 * Open a task: a portal task on "Mijn taken" with it picked, an app's
		 * task on "Mijn taken" itself.
		 *
		 * @param {{uuid?: string}} task The task row.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		openTask(task) {
			if (task?.uuid) {
				keepTaskToOpen(sessionStore(), task.uuid)
			}
			this.navigate('__tasks__')
		},

		/**
		 * @param {string} state A product's state: valid, upcoming or expired.
		 * @return {string} The tone of its tag.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		toneOf(state) {
			return PRODUCT_TONES[state] || 'neutral'
		},

		/**
		 * @param {object} action A row action.
		 * @return {boolean} Whether it goes to its app's endpoint (its own dialog) rather than an update form.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		isEndpoint(action) {
			return isEndpointRowAction(action)
		},

		/**
		 * @param {{app: string, collection: object}} entry A gathered collection.
		 * @return {string} Its key in `rows`.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t03
		 */
		keyOf(entry) {
			return `${entry.app}:${entry.collection.id}`
		},

		/**
		 * Read the rows, each collection on its own: one that fails reads as empty.
		 *
		 * @return {Promise<void>} Resolves when read.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t03
		 */
		async load() {
			const wanted = [
				...this.gathered.tasks,
				...this.gathered.cases,
				...this.gathered.products,
			]
			const rows = {}
			// The resident's portal tasks, only when the theme has cases they
			// can belong to; a failed read lists none.
			const portalTasks =
				this.gathered.cases.length > 0
				&& typeof this.api.fetchTasks === 'function'
					? this.api.fetchTasks().catch(() => null)
					: Promise.resolve(null)
			const [page] = await Promise.all([
				portalTasks,
				...wanted.map(async (entry) => {
					const answer = await this.api.fetchCollection(entry.collection, {
						orNull: true,
					})
					rows[this.keyOf(entry)] = Array.isArray(answer) ? answer : []
				}),
			])
			this.portalTasks =
				Array.isArray(page?.results) && page.failed !== true
					? page.results
					: []
			this.rows = rows
			this.loading = false
			this.steps = await themeCaseSteps(
				this.api,
				this.gathered.cases.map((entry) => ({
					collection: entry.collection,
					rows: rows[this.keyOf(entry)],
				})),
			)
		},

		/**
		 * @param {{app: string, action: object}} entry An offered action.
		 * @return {string} The in-site route of its start page, or ''.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		routeOfAction(entry) {
			return actionRoute(
				entry,
				this.contributions?.contributions || this.contributions,
			)
		},

		/**
		 * The form an action card opens when the action works on one product
		 * shown on this page (its row's own button opens the same one).
		 *
		 * @param {{app: string, action: object}} entry An offered action.
		 * @return {{id: string, action: object, row: object}|null} What `editing` takes, or null.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		heldOffer(entry) {
			const target = offerTarget(
				entry,
				this.products,
				this.contributions?.contributions || this.contributions,
			)
			if (
				!target
				|| !this.shownProducts(target.product).some(
					(item) => item.view.id === target.id,
				)
			) {
				return null
			}
			return { id: target.id, action: entry.action, row: target.row }
		},

		/**
		 * @param {string} route An in-site route.
		 * @return {string} Its address, so a new tab works.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * Open an action's start page in the site, unless the reader asked for a new tab.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {{app: string, action: object}} entry The action.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		openAction(event, entry) {
			this.openRoute(event, this.routeOfAction(entry))
		},

		/**
		 * Act on an action's link: follow its start page, or open the form of
		 * the one product it applies to.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {object} entry The action entry.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		actOn(event, entry) {
			if (this.routeOfAction(entry)) {
				this.openAction(event, entry)
				return
			}
			this.editing = this.heldOffer(entry)
		},

		/**
		 * @param {object} entry The action entry.
		 * @return {string} The action's name: its label, title or id.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		actionName(entry) {
			return entry.action.label || entry.action.title || entry.action.id
		},

		/**
		 * @param {object} entry The action entry.
		 * @return {string} The line under the name, or ''.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		actionLine(entry) {
			return entry.action.summary || entry.action.description || ''
		},

		/**
		 * Open an in-site route, unless the reader asked for a new tab.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {string} route The route.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		openRoute(event, route) {
			if (event?.ctrlKey || event?.metaKey || event?.shiftKey) {
				return
			}
			event?.preventDefault?.()
			this.navigate(route)
		},

		/**
		 * @param {string} value A date.
		 * @return {string} It as written for the reader, or ''.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
		 */
		dateOf(value) {
			return value ? longDate(value, readerLocale(this.locale)) : ''
		},

		/**
		 * @param {{collection: object, rows: Array<object>}} product A product collection with its rows.
		 * @return {string} The count line.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
		 */
		countLine(product) {
			return countLine(product.rows.length, product.collection, this.t)
		},

		/**
		 * @param {{collection: object, rows: Array<object>}} product A product collection with its rows.
		 * @return {boolean} Whether there are more products than the page shows, or any has expired.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
		 */
		hasMore(product) {
			return (
				product.rows.length > PRODUCT_LIMIT
				|| sortedProducts(product.rows, product.collection, this.day).some(
					(row) =>
						productView(row, {
							collection: product.collection,
							today: this.day,
							format: (d) => d,
							t: this.t,
						}).state === 'expired',
				)
			)
		},

		/**
		 * The products to list: valid first, at most three; on the full list every one, expired last.
		 *
		 * @param {{app: string, collection: object, rows: Array<object>}} product A product collection with its rows.
		 * @return {Array<{row: object, view: object, actions: Array<object>, route: string}>} The rows to show; `route` opens the product's own page when its app declares one (board ThemeOverview draws the title as a link), else ''.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		shownProducts(product) {
			const sorted = sortedProducts(product.rows, product.collection, this.day)
			const list = this.allProducts ? sorted : sorted.slice(0, PRODUCT_LIMIT)
			return list.map((row) => {
				const view = productView(row, {
					collection: product.collection,
					today: this.day,
					format: (date) => this.dateOf(date),
					t: this.t,
				})
				return {
					row,
					view,
					actions: rowActions(row, product, this.gathered.actions),
					route: recordRoute(
						product,
						view.id,
						this.contributions?.contributions,
					),
				}
			})
		},

		/**
		 * An update was saved: close the form and read the products again, so the row shows the new value.
		 *
		 * @param {{app: string, collection: object}} product The product collection.
		 * @return {Promise<void>} Resolves when read.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t05
		 */
		async saved(product) {
			this.editing = null
			this.notice = 'Your change is saved.'
			const answer = await this.api.fetchCollection(product.collection, {
				orNull: true,
			})
			this.rows = {
				...this.rows,
				[this.keyOf(product)]: Array.isArray(answer) ? answer : [],
			}
		},
	},
}
</script>

<style scoped>
/* The ThemeOverview board: each block a heading with its link or count on
   the right; tasks as bordered rows with a tag and a chevron; what can be
   arranged as cards in a grid; cases and products as cards with their day on
   the right. */
.pq-theme > * + * {
	margin-block-start: var(--utrecht-space-block-lg, 2.25rem);
}

.pq-theme__block {
	display: flex;
	flex-direction: column;
	gap: 0.875rem;
}

.pq-theme__head {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: baseline;
	gap: 0.5rem;
}

.pq-theme__head > h2 {
	margin: 0;
}

/* Board ThemeOverview: the block headings are a size under the page title. */
.pq-theme h2 {
	font-size: 1.75rem;
}

.pq-theme__rows,
.pq-theme__stack,
.pq-theme__cards {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-theme__rows {
	border-block-start: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, currentcolor)
		);
}

.pq-theme__rows > li {
	border-block-end: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, currentcolor)
		);
}

.pq-theme__stack {
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
}

.pq-theme__cards {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(min(100%, 16.25rem), 1fr));
	gap: 1rem;
}

.pq-theme__card {
	box-sizing: border-box;
	padding: 1.25rem 1.5rem;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, currentcolor)
		);
	border-radius: var(--nldesign-website-border-radius-large, 0.375rem);
	background-color: var(--nldesign-color-background, Canvas);
}

.pq-theme__card--action {
	display: flex;
	flex-direction: column;
	gap: 0.375rem;
	block-size: 100%;
}

.pq-theme__action-link {
	display: flex;
	align-items: flex-start;
	justify-content: space-between;
	gap: 0.75rem;
	block-size: 100%;
	color: inherit;
	text-decoration: none;
}

.pq-theme__action-button {
	inline-size: 100%;
	padding: 0;
	border: 0;
	background: none;
	font: inherit;
	text-align: start;
	cursor: pointer;
}

.pq-theme__action-text {
	display: flex;
	flex-direction: column;
	gap: 0.375rem;
}

.pq-theme__case-link {
	color: var(--utrecht-link-color, LinkText);
	text-decoration: underline;
}

.pq-theme__action-name {
	color: var(--utrecht-link-color, LinkText);
	text-decoration: underline;
}

.pq-theme__action-link:focus-visible {
	outline: var(--utrecht-focus-outline-width, 2px)
		var(--utrecht-focus-outline-style, solid)
		var(--utrecht-focus-outline-color, currentcolor);
	outline-offset: 2px;
}

.pq-theme__chevron {
	flex-shrink: 0;
	inline-size: 1.25rem;
	block-size: 1.25rem;
	margin-block-start: 0.125rem;
	color: var(--utrecht-link-color, LinkText);
}

.pq-theme__card--split {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.75rem 1.5rem;
}

.pq-theme__main {
	display: flex;
	flex: 1 1 20rem;
	flex-direction: column;
	gap: 0.375rem;
	min-inline-size: 0;
}

.pq-theme__title {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.5rem 0.75rem;
}

.pq-theme__name {
	font-size: 1.25rem;
	font-weight: 600;
}

.pq-theme__sub,
.pq-theme__count,
.pq-theme__end-label {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

.pq-theme__end {
	display: flex;
	flex: none;
	flex-direction: column;
	align-items: flex-end;
	gap: 0.125rem;
	text-align: end;
}

.pq-theme__end > strong {
	font-size: 1.125rem;
	font-weight: 600;
}

.pq-theme__end-label {
	font-size: 0.9375rem;
}

.pq-theme__form {
	flex: 1 1 100%;
}

.pq-theme__buttons {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
}

.pq-theme__link {
	background: none;
	border: 0;
	padding: 0;
	cursor: pointer;
	font-weight: 600;
	text-decoration: underline;
}

.pq-theme__more {
	display: inline-flex;
	align-self: flex-start;
	align-items: center;
	gap: 0.375rem;
}

.pq-theme__chevron {
	inline-size: 1.25rem;
	block-size: 1.25rem;
	fill: none;
	stroke: currentcolor;
	stroke-width: 2;
}
</style>
