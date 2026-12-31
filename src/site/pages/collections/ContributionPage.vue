<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="pq-contribution-page"
		:class="{ 'pq-contribution-page--columns': hasAside }"
		:data-page="currentPage ? currentPage.id : undefined"
		data-testid="contribution-page">
		<p
			v-if="recordNotFound"
			class="utrecht-paragraph pq-contribution-page__notice"
			role="status"
			data-testid="contribution-page-record-not-found">
			{{ tr('This record is not in your list, so nothing of it is shown.') }}
		</p>

		<!-- A page that switches between records (`records`): for whom it
		     shows, as a radio group; the choice is the route
		     (site-mijn-omgeving-components REQ-SMO-008). -->
		<RecordSwitcher
			v-if="showsSwitcher"
			:rows="recordRows"
			:chosen="recordId"
			:titleFields="recordPage.titleFields || []"
			:subtitleFields="recordPage.subtitleFields || []"
			:subtitles="switcherSubtitles"
			:legend="switcherLegend"
			:name="`pq-switch-${currentPage ? currentPage.id : 'page'}`"
			@choose="choose" />

		<!-- A record page (contribution-record-page): the record's name and
		     the way back once one is open, a hint while the list shows. -->
		<!-- A page whose record is its heading, while no record is open
		     (zuiddrecht-resident-pages-match-the-boards). -->
		<!-- The portal's eyebrow, lede and buttons around that title
		     (pageHeads, board conduction/PtTickets "Support · Gemeente
		     Zuiddrecht", Exporteren, Nieuw ticket): the shell leaves them
		     to this page, which owns its heading. -->
		<div
			v-if="recordHeads && !activeRecord && listHead"
			class="pq-account__head"
			:class="{ 'pq-account__head--actions': listHeadButtons.length > 0 }"
			data-testid="contribution-list-head">
			<div class="pq-account__head-words">
				<p
					v-if="listHead.eyebrow"
					class="pq-account__eyebrow"
					data-testid="site-account-eyebrow">
					{{ listHead.eyebrow }}
				</p>
				<h1
					id="site-account-title"
					class="utrecht-heading-2"
					data-testid="site-account-title">
					{{ listHead.title || (entry ? entry.label : '') }}
				</h1>
				<p
					v-if="listHead.lede"
					class="utrecht-paragraph pq-account__lede"
					data-testid="site-account-lede">
					{{ listHead.lede }}
				</p>
			</div>
			<div
				v-if="listHeadButtons.length > 0"
				class="pq-account__head-actions"
				data-testid="site-account-head-actions">
				<button
					v-for="button in listHeadButtons"
					:key="
						(button.action || button.route || button.href) + button.label
					"
					type="button"
					class="utrecht-button"
					:class="[
						button.tone === 'primary'
							? 'utrecht-button--primary-action'
							: 'utrecht-button--secondary-action',
						{ 'utrecht-button--danger': button.tone === 'danger' },
					]"
					@click="pressListHeadButton(button)">
					<svg
						v-if="headIconPath(button)"
						class="pq-account__head-action-icon"
						viewBox="0 0 24 24"
						aria-hidden="true"
						focusable="false"
						data-testid="site-account-head-action-icon">
						<path :d="headIconPath(button)" />
					</svg>
					{{ button.label }}
				</button>
			</div>
		</div>
		<h1
			v-else-if="recordHeads && !activeRecord"
			id="site-account-title"
			class="utrecht-heading-2"
			data-testid="site-account-title">
			{{ entry ? entry.label : '' }}
		</h1>
		<!-- The portal's trail over the open record (recordHeads `trail`,
		     board kvk/PtStatus "Mijn KVK > Mijn zaken > HR-2026-0412"). -->
		<nav
			v-if="recordPage && activeRecord && ownTrail.length"
			class="pq-record__trail"
			:aria-label="tr('Breadcrumb')"
			data-testid="record-trail">
			<ol class="pq-record__trail-list">
				<template
					v-for="(crumb, c) in ownTrail"
					:key="`${c}-${crumb.label}`">
					<li
						v-if="c > 0"
						class="pq-record__trail-chevron"
						aria-hidden="true">
						<svg
							width="16"
							height="16"
							viewBox="0 0 24 24"
							focusable="false">
							<path
								d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z"
								fill="currentColor" />
						</svg>
					</li>
					<li class="pq-record__trail-item">
						<a
							v-if="crumb.route"
							class="utrecht-link"
							:href="hrefOf(crumb.route)"
							@click.prevent="$emit('navigate', crumb.route)"
							>{{ crumb.label }}</a
						>
						<span
							v-else
							aria-current="page"
							class="pq-record__trail-current"
							>{{ crumb.label }}</span
						>
					</li>
				</template>
			</ol>
		</nav>
		<div
			v-if="recordPage && activeRecord"
			class="pq-record__head"
			:class="{ 'pq-record__head--titled': recordHeads }"
			:data-record="recordId"
			data-testid="record-head">
			<!-- The record's name as the page's h1, the page label and the
			     record's reference as its eyebrow. -->
			<div v-if="recordHeads" class="pq-record__titles">
				<!-- The portal's own head over the record (recordHeads): the
				     status as a badge and a meta line in place of the eyebrow,
				     an intro under the title (board rijkshuisstijl/PtCase). -->
				<!-- The portal's own eyebrow (recordHeads `eyebrow`, board
				     commonground/PtEnvironment): the meta line then stands
				     under the title. -->
				<p
					v-if="ownHead && ownHead.eyebrow"
					class="pq-account__eyebrow"
					data-testid="record-head-eyebrow">
					{{ ownHead.eyebrow }}
				</p>
				<p
					v-else-if="ownHead && (ownHead.badge || ownHead.meta)"
					class="pq-record__meta"
					data-testid="record-head-meta">
					<span
						v-for="(chip, i) in ownHead.chips"
						:key="`chip-${i}`"
						class="pq-record__badge"
						:style="chipLook(chip)"
						:data-field="chip.field"
						data-testid="record-head-badge"
						>{{ chip.text }}</span
					>
					<span v-if="ownHead.meta">{{ ownHead.meta }}</span>
				</p>
				<p v-else class="pq-record__eyebrow" data-testid="record-eyebrow">
					{{ eyebrow }}
				</p>
				<h1
					:id="recordHeadingId"
					ref="recordHeading"
					class="utrecht-heading-2 pq-record__title pq-record__title--h1"
					tabindex="-1"
					data-testid="site-account-title">
					{{ recordName }}
				</h1>
				<p
					v-if="
						ownHead && ownHead.eyebrow && (ownHead.badge || ownHead.meta)
					"
					class="pq-record__meta pq-record__meta--under"
					data-testid="record-head-meta">
					<span
						v-for="(chip, i) in ownHead.chips"
						:key="`chip-under-${i}`"
						class="pq-record__badge"
						:style="chipLook(chip)"
						:data-field="chip.field"
						data-testid="record-head-badge"
						>{{ chip.text }}</span
					>
					<span v-if="ownHead.meta">{{ ownHead.meta }}</span>
				</p>
				<p
					v-if="ownHead && ownHead.intro.length"
					class="utrecht-paragraph pq-record__intro"
					data-testid="record-head-intro">
					{{ ownHead.intro.join(' ') }}
				</p>
			</div>
			<!-- The head's buttons (recordHeads `buttons`, board
			     rijkshuisstijl/PtCase): each opens the page's call to action
			     for its action in place, under its own label. -->
			<div
				v-if="ownHeadButtons.length || ownMenu.length"
				class="pq-record__actions"
				data-testid="record-head-actions">
				<template v-for="button in ownHeadButtons">
					<!-- A link button opens an address filled from the record
				     (board commonground/PtEnvironment "Open de werkplek"). -->
					<a
						v-if="button.href"
						:key="button.key"
						:href="button.href"
						class="utrecht-button"
						:class="
							button.primary
								? 'utrecht-button--primary-action'
								: 'utrecht-button--secondary-action'
						"
						:target="
							button.href.startsWith('https://') ? '_blank' : null
						"
						:rel="
							button.href.startsWith('https://')
								? 'noopener noreferrer'
								: null
						"
						:data-testid="`record-head-link-${button.key}`"
						>{{ button.label }}</a
					>
					<button
						v-else
						:key="button.key"
						:ref="`headButton-${button.key}`"
						type="button"
						class="utrecht-button"
						:class="[
							button.primary
								? 'utrecht-button--primary-action'
								: 'utrecht-button--secondary-action',
							{ 'pq-record__run': button.row },
						]"
						:aria-expanded="
							String(Boolean(headPick && headPick.key === button.key))
						"
						:data-testid="`record-head-button-${button.action}`"
						@click="openFromHead(button)">
						{{ button.label }}
					</button>
				</template>
				<!-- The overflow button beside them (recordHeads `menu`, board
				     conduction/PtTicket). -->
				<RecordHeadMenu
					v-if="ownMenu.length"
					:links="ownMenu"
					:label="tr('More actions for this case')"
					@navigate="$emit('navigate', $event)" />
			</div>
			<!-- A head button that runs a row action on the open record (board
			     conduction/PtTicket "Zet op opgelost") takes its step here. -->
			<RowActionStep
				v-if="pending && pending.fromHead && headRecordCollection"
				:key="pendingKey"
				:pending="pending"
				:collection="headRecordCollection"
				:api="api"
				:t="tr"
				:locale="lang"
				@done="afterRowAction(headRecordCollection, $event)"
				@close="headRowClosed" />
			<!-- The record's name as an h2 only when the record is not the
			     page's heading already: with no head buttons it read twice. -->
			<h2
				v-else-if="!recordHeads"
				:id="recordHeadingId"
				ref="recordHeading"
				class="utrecht-heading-2 pq-record__title"
				tabindex="-1">
				{{ recordName }}
			</h2>
			<!-- The way back, unless the portal's own links under the record
			     are the way back (recordHeads `foot`) or the portal says its
			     trail is (recordHeads `back: false`, board rijkshuisstijl/PtCase). -->
			<button
				v-if="
					recordRows.length > 1
					&& !switching
					&& ownFoot.length === 0
					&& ownBack
				"
				type="button"
				class="utrecht-button utrecht-button--secondary-action"
				data-testid="record-back"
				@click="closeRecord">
				{{ tr('Back to {label}', { label: backLabel }) }}
			</button>
			<!-- The portal's tabs under the record's own head (pageHeads
			     `tabs` of the record page, board commonground/PtEnvironment). -->
			<nav
				v-if="recordTabs.length > 0"
				class="pq-account__tabs pq-record__tabs"
				:aria-label="tr('Pages')"
				data-testid="record-head-tabs">
				<a
					v-for="tab in recordTabs"
					:key="tab.route"
					class="pq-account__tab"
					:class="{ 'pq-account__tab--current': tab.current }"
					:href="recordTabHref(tab.route)"
					:aria-current="tab.current ? 'page' : null"
					@click.prevent="$emit('navigate', tab.route)">
					{{ tab.label }}
				</a>
			</nav>
		</div>
		<p
			v-else-if="recordPage && recordRows.length > 1 && !switching && ownHint"
			class="utrecht-paragraph"
			data-testid="record-hint">
			{{ tr('Open a name to see everything about it.') }}
		</p>

		<!-- On a page with a published grid the parts stand in its cells (mijn-pages-on-grid REQ-MPG-003). -->
		<PartsFrame :grid="Boolean(pageGrid)">
			<!-- The blocks in the parts the portal places them in (blockLayout):
		     `top` across the width, then `main` beside an `aside` column. A
		     page that places nothing is one part that draws as before
		     (a-portal-lays-out-contributed-blocks). -->
			<div
				v-for="part in parts"
				:key="part.key || part.place"
				class="pq-contribution-page__part"
				:class="`pq-contribution-page__part--${part.place}`"
				:style="part.style"
				:data-place="part.place"
				data-testid="contribution-page-part">
				<!-- A widget of the grid that names no block (mijn-pages-on-grid REQ-MPG-006). -->
				<GridFreeWidget
					v-if="part.widget"
					:widget="part.widget"
					:portal="String((portal && portal.slug) || '')"
					:mijn="mijnContext"
					:locale="locale" />
				<!-- A side-column note that stands ABOVE the blocks placed there
			     (`at: top`, board kvk/PtStatus "Termijn" over "Afspraak");
			     without it a note stands under them, as before. -->
				<template v-if="part.place === 'aside'">
					<AsideNoteList
						:notes="asideNotesOnTop.map(withOpenableAction)"
						keyPrefix="aside-note-top"
						v-bind="asideListProps"
						@navigate="$emit('navigate', $event)"
						@action="openFromAction" />
				</template>
				<template v-for="item in part.items" :key="item.index">
					<!-- The portal's note ABOVE its block (`at: top`, board
				     commonground/PtCredentials: the line counting what waits,
				     what rotates and what expired, over the list). -->
					<template
						v-if="item.kind === 'table' || item.kind === 'detail' || item.kind === 'recordNotes'">
						<template
							v-for="(note, n) in blockNotesAbove(item)"
							:key="`note-above-${n}`">
							<BlockNote
								:note="note"
								data-testid="contribution-page-note-above"
								@navigate="$emit('navigate', $event)"
								@action="(name) => openNoteRowAction(item, note, name)" />
							<!-- The merged log of the block's rows (`log`), under its note. -->
							<LogLines
								v-if="note.log && handoverLogs[logKey(item, note)]"
								:lines="handoverLogs[logKey(item, note)]"
								:empty="note.emptyText || ''"
								:locale="lang" />
						</template>
					</template>
					<RichTextBlock
						v-if="item.kind === 'richText'"
						:markdown="item.block.markdown || ''" />

					<!-- A text filled from the open record, as text (REQ-SMO-027). -->
					<div
						v-else-if="item.kind === 'template'"
						class="pq-contribution-page__template"
						:class="
							toneOfTemplate(item)
								? `pq-contribution-page__template--${toneOfTemplate(item)}`
								: ''
						"
						data-testid="contribution-page-template">
						<p
							v-for="(sentence, s) in templateOf(item)"
							:key="s"
							class="utrecht-paragraph">
							{{ sentence }}
						</p>
					</div>

					<!-- Quick tiles: cta blocks that open a page or a route (REQ-SMO-024). -->
					<QuickTiles
						v-else-if="item.kind === 'tiles'"
						:tiles="tilesOf(item)"
						:heading="item.heading || ''"
						:lead="item.lead || ''"
						@open="openTile" />

					<!-- The overview's opening (site-school-blocks). -->
					<GreetingBlock
						v-else-if="item.kind === 'greeting'"
						:block="item.block"
						:session="session"
						:route="
							item.block.page ? tileTarget(item.block).route || '' : ''
						"
						:pageHeading="
							homeHeading && item.index === firstGreetingIndex
						"
						:line="greetingIntro"
						:actions="portal?.greetingActions || []"
						:comma="portal?.greetingComma !== false"
						:dateCapitalised="portal?.greetingDateCapitalised !== false"
						:salutation="portal?.greetingSalutation === true"
						:dateLine="portal?.greetingDateLine || 'today'"
						:lineStrong="portal?.greetingLineStrong || []"
						:lineFacts="portal?.greetingLineFacts || null"
						:organisation="greetingOrganisation"
						:api="api"
						:contributions="
							Array.isArray(contributions)
								? contributions
								: contributions?.contributions || []
						"
						:t="tr"
						:locale="lang"
						@navigate="$emit('navigate', $event)">
						<template v-if="item.action" #action>
							<SlotHost
								name="action"
								:block="{
									type: 'cta',
									action: item.block.action,
									label: item.block.label,
								}"
								:action="item.action"
								:contribution="currentContribution"
								:api="api"
								:t="tr"
								:locale="lang"
								@created="
									(object, written) =>
										afterWrite(written || item.action)
								" />
						</template>
					</GreetingBlock>

					<!-- A list or a figure whose read failed (a 429, a 5xx) says so in
			     one sentence with a retry, never an empty block
			     (portal-subject-rate-limit). -->
					<LoadError
						v-else-if="
							(item.kind === 'table' || item.kind === 'kpi')
							&& loadedOf(item.collection).failed === true
						"
						:text="tr('The items could not be loaded.')"
						:retryLabel="tr('Try again')"
						@retry="reload(item.collection)" />

					<!-- Rows as cards with a progress figure (REQ-SMO-028), and the
			     status, note and coming-up parts (site-school-blocks), under
			     the block's own heading ("Mijn kinderen") like any other
			     collection block (REQ-SMO-028, a cards block keeps its heading). -->
					<section
						v-else-if="
							item.kind === 'table' && item.block.display === 'cards'
						"
						class="pq-contribution-page__cards"
						:aria-labelledby="
							showsHeading(item) ? headingId(item) : undefined
						"
						:data-collection="item.collection.id"
						data-testid="contribution-page-cards">
						<component
							:is="`h${sectionLevel}`"
							v-if="showsHeading(item)"
							:id="headingId(item)"
							class="utrecht-heading-3">
							{{ headingOf(item) }}
						</component>
						<ProgressCards
							:rows="tableWindow(item).rows"
							:block="item.block"
							:collection="item.collection"
							:titleFields="item.collection.titleFields || []"
							:statusRows="
								item.block.status
									? loadedOf({ id: item.block.status.collection })
									: null
							"
							:today="today || undefined"
							:t="tr"
							:locale="lang" />
					</section>

					<!-- Dated rows, bars and mark chips (site-school-blocks). -->
					<template
						v-else-if="
							item.kind === 'table'
							&& displayComponent(item.block.display)
						">
						<component
							:is="displayComponent(item.block.display)"
							:rows="tableWindow(item).rows"
							:block="item.block"
							:collection="displayCollectionOf(item)"
							:label="item.block.label || item.collection.label || ''"
							:level="sectionLevel"
							:loading="loadedOf(item.collection).loading"
							:t="tr"
							:locale="lang"
							v-bind="rowsProps(item)">
							<!-- The portal's note drawn inside the block's card (`in: card`,
							     board conduction/PtEnvironment "Opslag" and "Gebruikers"
							     in the Kerngegevens card). -->
							<template v-if="blockNoteInCard(item)">
								<GridFreeWidget
									v-for="widget in blockNoteInCard(item).widgets || []"
									:key="widget.id"
									:widget="widget"
									:portal="String((portal && portal.slug) || '')"
									:mijn="mijnContext"
									:locale="locale"
									:record="String(recordId || '')" />
							</template>
						</component>
						<!-- A dated row's action takes the same step as the table's. -->
						<RowActionStep
							v-if="pendingHere(item)"
							:key="pendingKey"
							v-bind="rowActionStepProps(item)"
							@done="afterRowAction(item.collection, $event)"
							@close="pending = null" />
					</template>

					<!-- The first row as the overview's next step (display
					     `nextStep`, board conduction/PtHome "Volgende stap"). -->
					<NextStepCard
						v-else-if="
							item.kind === 'table'
							&& item.block.display === 'nextStep'
						"
						:rows="nextStepRowsOf(item)"
						:block="item.block"
						:layout="listLayoutOf(item)"
						:collection="item.collection"
						:headingId="headingId(item)"
						:level="sectionLevel"
						:emptyText="detailEmptyText(item)"
						:loading="loadedOf(item.collection).loading"
						:locale="lang"
						:data-collection="item.collection.id"
						@open="select(item.collection, $event)" />

					<div
						v-else-if="item.kind === 'table'"
						class="pq-contribution-page__collection"
						:data-collection="item.collection.id"
						data-testid="contribution-page-collection">
						<!-- One heading per title: a collection named like the page it
				     is on is already titled by the shell's h1, whose id it then
				     takes as its label. -->
						<!-- A table may carry a link beside its heading to the page it
						     comes from (overview `headLink`, board conduction/PtHome
						     "Alle tickets" over "Open tickets"). -->
						<div
							v-if="showsHeading(item) && tableHeadLinkOf(item)"
							class="pq-contribution-page__table-head">
							<component
								:is="`h${sectionLevel}`"
								:id="headingId(item)"
								class="utrecht-heading-3">
								{{ headingOf(item) }}
							</component>
							<a
								class="utrecht-link pq-contribution-page__table-head-link"
								:href="tableHeadLinkOf(item).href"
								data-testid="contribution-page-table-head-link"
								@click="
									followTableHeadLink(
										$event,
										tableHeadLinkOf(item),
									)
								"
								>{{ tableHeadLinkOf(item).label }}</a
							>
						</div>
						<component
							:is="`h${sectionLevel}`"
							v-else-if="showsHeading(item)"
							:id="headingId(item)"
							class="utrecht-heading-3">
							{{ headingOf(item) }}
						</component>
						<!-- The collection's own intro, as plain text (collection-intro). -->
						<p
							v-if="introOf(item.collection)"
							class="utrecht-paragraph pq-contribution-page__intro"
							data-testid="contribution-page-collection-intro">
							{{ introOf(item.collection) }}
						</p>
						<!-- The tabs' counted line over them (blockLayout tabs
						     `sentence`, board conduction/PtTickets "3 open. 1 wacht
						     op je antwoord."). -->
						<p
							v-if="
								item.block.tabs
								&& groupsOf(item).length === 0
								&& tabsLineOf(item) !== ''
							"
							class="utrecht-paragraph pq-contribution-page__tabs-line"
							aria-live="polite"
							data-testid="contribution-page-tabs-line">
							{{ tabsLineOf(item) }}
						</p>
						<!-- Tabs over one field of the rows, each with its count
				     (blockLayout `tabs`, board conduction/PtTickets). -->
						<div
							v-if="item.block.tabs && groupsOf(item).length === 0"
							class="pq-contribution-page__tabs"
							role="tablist"
							:aria-labelledby="labelOf(item)"
							data-testid="contribution-page-tabs">
							<button
								v-for="tab in tabsOf(item)"
								:key="tab.id"
								type="button"
								role="tab"
								class="pq-contribution-page__tab"
								:class="{
									'pq-contribution-page__tab--active':
										tab.id === tabOf(item),
								}"
								:aria-selected="
									tab.id === tabOf(item) ? 'true' : 'false'
								"
								:data-testid="`contribution-page-tab-${tab.id}`"
								@click="chooseTab(item, tab.id)">
								{{ tab.label }}
								<span
									class="pq-contribution-page__tab-count"
									:class="
										tab.tone
											? `pq-contribution-page__tab-count--${tab.tone}`
											: ''
									"
									>{{ tab.count }}</span
								>
							</button>
						</div>
						<!-- The filters, the table and its pages share one card when
						     the set frames it (board conduction/PtTickets); the tabs
						     stand over it on the page ground. -->
						<div class="pq-contribution-page__table-card">
							<!-- The search and the choice filters stand on one row, the
						     filters after the search (board conduction/PtTickets:
						     search, Alle apps, Prioriteit); they wrap on a phone. -->
							<div
								v-if="
									(item.block.search || item.block.filters)
									&& groupsOf(item).length === 0
								"
								class="pq-contribution-page__table-tools"
								data-testid="contribution-page-table-tools">
								<!-- A search field over the rows (blockLayout `search`, board
					     conduction/PtTickets 'Zoek in tickets'). -->
								<div
									v-if="
										item.block.search
										&& groupsOf(item).length === 0
									"
									class="pq-contribution-page__search"
									role="search">
									<input
										type="search"
										class="utrecht-textbox utrecht-textbox--html-input pq-contribution-page__search-input"
										:aria-label="item.block.search.label"
										:placeholder="
											item.block.search.placeholder
											|| item.block.search.label
										"
										:value="searchQueries[item.index] || ''"
										data-testid="contribution-page-search"
										@input="
											searchTable(item, $event.target.value)
										" />
								</div>
								<!-- Choice filters over the rows (blockLayout `filters`, board
					     conduction/PtTickets 'Alle apps', 'Prioriteit'): the first
					     choice keeps every row, the others are the rows' own values. -->
								<div
									v-if="
										item.block.filters
										&& groupsOf(item).length === 0
									"
									class="pq-contribution-page__filters"
									data-testid="contribution-page-filters">
									<select
										v-for="filter in choiceFiltersOf(item)"
										:key="filter.field"
										class="utrecht-select utrecht-select--html-select pq-contribution-page__filter"
										:aria-label="filter.label"
										:value="chosenOf(item, filter.field)"
										:data-testid="`contribution-page-filter-${filter.field}`"
										@change="
											chooseFilter(
												item,
												filter.field,
												$event.target.value,
											)
										">
										<option value="">
											{{ filter.label }}
										</option>
										<option
											v-for="choice in filterChoicesOf(
												item,
												filter,
											)"
											:key="choice.value"
											:value="choice.value">
											{{ choice.text }}
										</option>
									</select>
									<!-- A chip that keeps the signed-in person's own rows
								     (`mine`, board conduction/PtTickets "Gemeld door mij"). -->
									<button
										v-for="filter in mineFiltersOf(item)"
										:key="filter.field"
										type="button"
										class="pq-contribution-page__chip"
										:aria-pressed="
											chosenOf(item, filter.field) !== ''
												? 'true'
												: 'false'
										"
										:data-testid="`contribution-page-chip-${filter.field}`"
										@click="pressMine(item, filter.field)">
										{{ filter.label }}
									</button>
								</div>
							</div>
							<!-- The rows as a file (blockLayout `export`, board
				     conduction/PtTickets 'Exporteren'): what the tab, the search
				     and the filters keep, every row of it. -->
							<button
								v-if="
									exportOverTable(item, pageHeadActions)
									&& groupsOf(item).length === 0
								"
								type="button"
								class="utrecht-button utrecht-button--secondary-action pq-contribution-page__export"
								data-testid="contribution-page-export"
								@click="exportTable(item)">
								{{ item.block.export.label }}
							</button>
							<!-- The list as a PDF, when its collection opted in (cases-export-own-data-pdf). -->
							<PdfDownloadButton
								v-if="item.collection.exportPdf === true"
								:collection="item.collection"
								:api="api"
								:locale="lang" />
							<!-- A collection that declares groupByField shows one table per
				     child, each named by its own heading
				     (collection-group-by-field). -->
							<template
								v-for="group in groupsOf(item)"
								:key="group.value || '_rest'">
								<h3
									:id="groupHeadingId(item, group)"
									class="utrecht-heading-4 pq-contribution-page__group"
									data-testid="contribution-page-group">
									{{ group.label || tr('Other') }}
								</h3>
								<CollectionTable
									v-bind="tableBinding(item)"
									:objects="group.rows"
									:labelledby="groupHeadingId(item, group)" />
							</template>
							<CollectionTable
								v-if="groupsOf(item).length === 0"
								v-bind="tableBinding(item)"
								:objects="tableWindow(item).rows"
								:leadRows="rowsOf(item)"
								:labelledby="labelOf(item)" />
							<!-- The table's pages (`paging`, board conduction/PtTickets
						     "1 tot 7 van 44 tickets"). -->
							<TablePager
								v-if="
									item.block.paging && groupsOf(item).length === 0
								"
								:page="tableWindow(item).page"
								:pages="tableWindow(item).pages"
								:line="tableWindow(item).line"
								:t="tr"
								@page="choosePage(item, $event)" />
							<!-- The line under the table: how many rows it shows and their
							     total (blockLayout `foot`, board commonground/PtInvoices
							     "7 van 10 facturen · Totaal: € 12.920,00"). -->
							<p
								v-if="
									item.block.foot
									&& groupsOf(item).length === 0
									&& (footOf(item).sentence || footOf(item).total)
								"
								class="utrecht-paragraph pq-contribution-page__foot"
								data-testid="contribution-page-foot">
								<span>{{ footOf(item).sentence }}</span>
								<span v-if="footOf(item).total"
									>{{
										footOf(item).sumLabel
											? `${footOf(item).sumLabel}: `
											: ''
									}}<strong>{{ footOf(item).total }}</strong></span
								>
							</p>
							<!-- The papers of the year as one zip (blockLayout `foot.download`,
							     client-support-contract "The year in one download"). -->
							<YearDownloadButton
								v-if="item.block.foot && yearDownloadOf(item)"
								:collection="item.collection"
								:offer="yearDownloadOf(item)"
								:api="api"
								:locale="lang" />
							<!-- The cost per month of the year as bars with a table
							     alternative (blockLayout `foot.monthsLabel`,
							     client-support-contract REQ-CSP-007). -->
							<MonthlyCosts
								v-if="item.block.foot && monthsOf(item)"
								:months="monthsOf(item)"
								:locale="lang" />
						</div>
						<!-- A block that shows its first rows (`limit`) leads to all of
				     them: the collection's own page, else the rest here
				     (site-mijn-omgeving-components REQ-SMO-021). A block whose
				     heading already links on (`headLink`, board
				     commonground/PtStart "Alle tickets") draws no second link. -->
						<p
							v-if="
								groupsOf(item).length === 0
									&& tableWindow(item).more
									&& !item.block.headLink
							"
							class="utrecht-paragraph pq-contribution-page__more"
							data-testid="contribution-page-more">
							<a
								v-if="allRouteOf(item)"
								class="utrecht-link"
								:href="hrefOf(allRouteOf(item))"
								@click.prevent="$emit('navigate', allRouteOf(item))"
								>{{ seeAll(item) }}</a
							>
							<button
								v-else
								type="button"
								class="utrecht-button utrecht-button--subtle"
								@click="
									expanded = { ...expanded, [item.index]: true }
								">
								{{ seeAll(item) }}
							</button>
						</p>
						<!-- Sign and decline get their own step, every other endpoint
				     row action the plain confirm step: slice c fills it. -->
						<RowActionStep
							v-if="pendingHere(item)"
							:key="pendingKey"
							v-bind="rowActionStepProps(item)"
							@done="afterRowAction(item.collection, $event)"
							@close="pending = null" />
					</div>

					<template v-else-if="item.kind === 'detail'">
						<DetailCard
							:collection="
								withoutHeadActions(
									detailCollectionOf(item),
									headRecordCollection
										? headRecordCollection.id
										: '',
									[
										...headAttachedIds,
										...(item.block.omitActions || []),
									],
								)
							"
							:row="detailRow(item)"
							:quietWhenEmpty="item.quietWhenEmpty === true"
							:emptyText="detailEmptyText(item)"
							:api="api"
							:proposeAction="item.proposeAction"
							:editAction="item.editAction || null"
							:cardAction="item.cardAction || null"
							:actionNote="actionNoteOf(item)"
							:label="item.block.label || ''"
							:level="sectionLevel"
							:showTimeline="item.block.timeline !== false"
							:display="item.block.display || ''"
							:link="item.block.link || null"
							:omit="item.block.omit || []"
							:only="item.block.only || []"
							:quietWhenNoFacts="item.block.quietWhenNoFacts === true"
							:fieldOrder="item.block.fieldOrder || []"
							:joinFacts="item.block.joinFacts || []"
							:kindRoutes="item.block.kindRoutes || {}"
							:apartFields="item.block.apartFields || []"
							:apartTarget="apartTargetOf(item, pageItems)"
							:fieldWords="item.block.fieldWords || {}"
							:t="tr"
							:locale="lang"
							@navigate="$emit('navigate', $event)"
							@edit="(action, row) => onRowAction(item, action, row)"
							@action="
								(action, row) => onRowAction(item, action, row)
							" />
						<!-- The card's edit link opens the same form a table row's does. -->
						<RowActionStep
							v-if="pendingHere(item)"
							:key="pendingKey"
							:pending="pending"
							:collection="item.collection"
							:api="api"
							:t="tr"
							:locale="lang"
							@done="afterRowAction(item.collection, $event)"
							@close="pending = null" />
					</template>

					<!-- One figure as a segmented bar (site-school-blocks). -->
					<SegmentedFigure
						v-else-if="
							item.kind === 'kpi' && item.block.display === 'segmented'
						"
						:row="kpiRow(item)"
						:block="item.block"
						:label="item.block.label || ''"
						:level="sectionLevel"
						:loading="loadedOf(item.collection).loading"
						:t="tr"
						:locale="lang" />

					<KpiCards
						v-else-if="item.kind === 'kpi'"
						:cards="item.block.cards || []"
						:row="kpiRow(item)"
						:loading="loadedOf(item.collection).loading"
						:label="item.block.label || ''"
						:caption="item.block.caption || null"
						:level="sectionLevel"
						:t="tr"
						:locale="lang" />

					<!-- One day as a timetable (calendar-timetable-display). -->
					<TimetableDay
						v-else-if="
							item.kind === 'calendar'
							&& item.block.display === 'timetable'
						"
						:items="calendarOf(item)"
						:range="item.block.range || 'day'"
						:firstLabel="item.block.firstLabel || ''"
						:loading="calendarLoading(item)"
						:label="item.block.label || ''"
						:level="sectionLevel"
						:today="today || undefined"
						:t="tr"
						:locale="lang" />

					<!-- The same items as date tiles (site-school-blocks). -->
					<CalendarTiles
						v-else-if="
							item.kind === 'calendar'
							&& item.block.display === 'tiles'
						"
						:items="calendarOf(item)"
						:range="item.block.range || ''"
						:loading="calendarLoading(item)"
						:label="item.block.label || ''"
						:level="sectionLevel"
						:today="today || undefined"
						:t="tr"
						:locale="lang" />

					<CalendarBlock
						v-else-if="item.kind === 'calendar'"
						:items="calendarOf(item)"
						:loading="calendarLoading(item)"
						:label="item.block.label || ''"
						:level="sectionLevel"
						:today="today || undefined"
						:t="tr"
						:locale="lang" />

					<NewsBlock
						v-else-if="item.kind === 'news'"
						:api="api"
						:limit="item.block.limit || 3"
						:label="item.block.label || ''"
						:level="sectionLevel"
						:record="activeRecord"
						:contribution="currentContribution"
						:groups="openRecordGroups"
						:initialFeed="initialFeed"
						:t="tr"
						:locale="lang"
						@navigate="$emit('navigate', $event)" />

					<!-- What the resident still has to do and their newest messages
			     (site-mijn-omgeving-components), loaded on demand. -->
					<TasksBlock
						v-else-if="item.kind === 'tasks'"
						:block="item.block"
						:collection="item.collection"
						:rows="rowsOf(item)"
						:loading="loadedOf(item.collection).loading"
						:failed="loadedOf(item.collection).failed === true"
						:app="
							currentContribution ? currentContribution.app || '' : ''
						"
						:nav="nav"
						:level="sectionLevel"
						:t="tr"
						:locale="lang"
						:today="today || undefined"
						:api="api"
						@navigate="$emit('navigate', $event)"
						@retry="reload(item.collection)" />

					<CasesBlock
						v-else-if="item.kind === 'cases'"
						:block="item.block"
						:collection="item.collection"
						:rows="rowsOf(item)"
						:loading="loadedOf(item.collection).loading"
						:failed="loadedOf(item.collection).failed === true"
						:api="api"
						:app="
							currentContribution ? currentContribution.app || '' : ''
						"
						:nav="nav"
						:level="sectionLevel"
						:t="tr"
						:locale="lang"
						:today="today || undefined"
						@navigate="$emit('navigate', $event)"
						@retry="reload(item.collection)" />

					<StepsBlock
						v-else-if="item.kind === 'steps'"
						:block="item.block"
						:collection="item.collection"
						:record="activeRecord"
						:api="api"
						:level="sectionLevel"
						:route="
							item.block.page ? tileTarget(item.block).route || '' : ''
						"
						:stepAction="stepAction"
						:t="tr"
						:locale="lang"
						:today="today || undefined"
						@navigate="$emit('navigate', $event)" />

					<!-- The appointments marked for the person the record is about
			     (case-appointments-in-the-side-column, board kvk/PtStatus
			     'Afspraak'). -->
					<AppointmentsBlock
						v-else-if="item.kind === 'appointments'"
						:block="item.block"
						:collection="item.collection"
						:record="activeRecord"
						:api="api"
						:level="sectionLevel"
						:t="tr"
						:locale="lang"
						:today="today || undefined" />

					<!-- This month against the agreed service levels
			     (client-support-contract REQ-CSP-004, board
			     conduction/PtTickets 'De maand tegen de afspraken'). -->
					<template
						v-else-if="
							item.kind === 'serviceLevels' && item.block.eachRecord
						">
						<ServiceLevelsBlock
							v-for="row in loadedOf(item.collection).objects"
							:key="`${item.index}-${eachRowKey(row)}`"
							:block="item.block"
							:collection="item.collection"
							:record="row"
							:api="api"
							:level="sectionLevel"
							:t="tr"
							:locale="lang" />
					</template>
					<ServiceLevelsBlock
						v-else-if="item.kind === 'serviceLevels'"
						:block="item.block"
						:collection="item.collection"
						:record="activeRecord"
						:api="api"
						:level="sectionLevel"
						:t="tr"
						:locale="lang" />

					<!-- One card with the papers of every record (or of those its
			     rowWhen names), board zuidwaard/PtInvoices 'Betaalbewijzen'. -->
					<DocumentsBlock
						v-else-if="
							item.kind === 'documents'
							&& item.block.eachRecord
							&& item.block.together
						"
						:block="item.block"
						:collection="item.collection"
						:records="togetherRowsOf(item)"
						:api="api"
						:level="sectionLevel"
						:t="tr"
						:locale="lang" />

					<!-- One group per record the subject may read (documents-for-each-record). -->
					<template
						v-else-if="
							item.kind === 'documents' && item.block.eachRecord
						">
						<DocumentsBlock
							v-for="row in loadedOf(item.collection).objects"
							:key="`${item.index}-${eachRowKey(row)}`"
							:block="eachRecordBlockOf(item.block, row)"
							:collection="item.collection"
							:record="row"
							:api="api"
							:level="sectionLevel"
							:t="tr"
							:locale="lang" />
					</template>

					<!-- The open record's papers, or on a page with a detail block
			     the papers of the row that detail shows. -->
					<DocumentsBlock
						v-else-if="item.kind === 'documents'"
						:block="item.block"
						:collection="item.collection"
						:record="detailRow(item)"
						:api="api"
						:level="sectionLevel"
						:t="tr"
						:locale="lang" />

					<template v-else-if="item.kind === 'timeline'">
						<TimelineBlock
							:block="item.block"
							:collection="item.collection"
							:record="activeRecord"
							:api="api"
							:level="sectionLevel"
							:t="tr"
							:locale="lang" />
						<!-- The detail block's apart link rows land here
						     (board conduction/PtTicket 'Hoort bij'). -->
						<div
							v-if="apartTargetId(item)"
							:id="apartTargetId(item)"
							class="pq-contribution__apart" />
					</template>

					<!-- The messages about the open case, with the question about it
			     above them (capability-rows-said-and-planned T07). -->
					<template v-else-if="item.kind === 'messages'">
						<SlotHost
							v-if="item.action && !askBelow(item) && askBlock(item)"
							name="action"
							:block="askBlock(item)"
							:action="item.action"
							:contribution="currentContribution"
							:api="api"
							:t="tr"
							:locale="lang"
							:portalHelp="(portal && portal.help) || null"
							:opening="openingFor({ block: askBlock(item) })"
							@created="
								(object, written) => afterAsk(item, written)
							" />
						<MessagesBlock
							:block="item.block"
							:collection="item.collection"
							:record="messagesRecord(item)"
							:api="api"
							:level="sectionLevel"
							:t="tr"
							:locale="lang"
							:reloadKey="messagesAsked[item.index] || 0" />
						<!-- A reply form that stays open sits under the
						     conversation, as board conduction/PtTicket draws it. -->
						<SlotHost
							v-if="item.action && askBelow(item) && askBlock(item)"
							name="action"
							:block="askBlock(item)"
							:action="item.action"
							:contribution="currentContribution"
							:api="api"
							:t="tr"
							:locale="lang"
							:portalHelp="(portal && portal.help) || null"
							:opening="openingFor({ block: askBlock(item) })"
							@created="
								(object, written) => afterAsk(item, written)
							" />
					</template>

					<InboxBlock
						v-else-if="item.kind === 'inbox'"
						:block="item.block"
						:record="activeRecord"
						:api="api"
						:app="
							currentContribution ? currentContribution.app || '' : ''
						"
						:nav="nav"
						:level="sectionLevel"
						:t="tr"
						:locale="lang"
						:today="today || undefined"
						@navigate="$emit('navigate', $event)" />

					<SlotHost
						v-else-if="item.kind === 'citizenCase'"
						name="citizenCase"
						:block="item.block"
						:collection="item.collection"
						:quietWhenEmpty="item.quietWhenEmpty === true"
						:row="selected[item.collection.id] || null"
						:api="api"
						:t="caseTr"
						:locale="lang"
						:taskCollections="caseTaskCollections"
						:nav="nav"
						:app="
							currentContribution ? currentContribution.app || '' : ''
						"
						:stepsOnPage="hasStepsBlock"
						@stepAction="stepAction = $event"
						@askExplanation="askForExplanation"
						@offers="caseOffers = $event"
						@navigate="$emit('navigate', $event)" />

					<SlotHost
						v-else-if="item.kind === 'timedTask'"
						name="timedTask"
						:block="item.block"
						:collection="item.collection"
						:app="
							currentContribution ? currentContribution.app || '' : ''
						"
						:attempts="loadedOf(item.collection).objects"
						:api="api"
						:t="tr"
						:locale="lang"
						@changed="afterWrite(item.collection)" />

					<SlotHost
						v-else-if="item.kind === 'action' || item.kind === 'cta'"
						name="action"
						:block="withTitle(item.block)"
						:action="item.action"
						:contribution="currentContribution"
						:api="api"
						:t="tr"
						:locale="lang"
						:portalHelp="(portal && portal.help) || null"
						:opening="
							item.kind === 'cta'
							|| (item.block && item.block.behindButton)
								? openingFor(item)
								: null
						"
						@closed="headFormClosed"
						@created="
							(object, written) => afterWrite(written || item.action)
						" />

					<!-- The portal's own note under a contributed block ("Onderhoudscontract"
			     under "Je installaties", the direct-debit line under a detail
			     card); it shows only where its block shows. -->
					<BlockNote
						v-if="
							(item.kind === 'table' || item.kind === 'detail' || item.kind === 'recordNotes')
							&& blockNoteUnder(item)
						"
						:note="blockNoteUnder(item)"
						@navigate="$emit('navigate', $event)">
						<!-- The live widgets the note names, as beside or under the
						     page (board conduction/PtEnvironment "Opslag",
						     "Gebruikers" under the environment). -->
						<GridFreeWidget
							v-for="widget in blockNoteUnder(item).widgets || []"
							:key="widget.id"
							:widget="widget"
							:portal="String((portal && portal.slug) || '')"
							:mijn="mijnContext"
							:locale="locale"
							:record="String(recordId || '')" />
						<!-- The merged log of the block's rows (`log`), in the note. -->
						<LogLines
							v-if="
								blockNoteUnder(item).log
								&& handoverLogs[logKey(item, blockNoteUnder(item))]
							"
							:lines="handoverLogs[logKey(item, blockNoteUnder(item))]"
							:empty="blockNoteUnder(item).emptyText || ''"
							:locale="lang" />
					</BlockNote>
				</template>
				<!-- The portal's notes for the side column ("Uw rechten"), under
			     the blocks it places there. -->
				<template v-if="part.place === 'aside'">
					<AsideNoteList
						:notes="asideNotesUnder.map(withOpenableAction)"
						keyPrefix="aside-note"
						v-bind="asideListProps"
						@navigate="$emit('navigate', $event)"
						@action="openFromAction" />
				</template>
			</div>
		</PartsFrame>
		<!-- The portal's notes in a row of cards under the page's blocks
		     (`place: foot`, board commonground/PtTickets). -->
		<div
			v-if="footNotes.length"
			class="pq-contribution-page__foot-notes"
			data-testid="contribution-page-foot-notes">
			<BlockNote
				v-for="(note, n) in footNotes"
				:key="`foot-note-${n}`"
				:note="withOpenableAction(note)"
				aside
				:level="sectionLevel"
				:actions="openableActions"
				@navigate="$emit('navigate', $event)"
				@action="openFromAction">
				<GridFreeWidget
					v-for="widget in note.widgets || []"
					:key="widget.id"
					:widget="widget"
					:portal="String((portal && portal.slug) || '')"
					:mijn="mijnContext"
					:locale="locale"
					:record="String(recordId || '')" />
			</BlockNote>
		</div>
		<!-- The portal's links under the record (recordHeads `foot`, board
		     kvk/PtStatus "Terug naar het overzicht"), outlined. -->
		<p
			v-if="recordPage && activeRecord && ownFoot.length"
			class="pq-record__foot"
			data-testid="record-foot">
			<a
				v-for="link in ownFoot"
				:key="link.route"
				class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--secondary-action"
				:href="hrefOf(link.route)"
				@click.prevent="$emit('navigate', link.route)"
				>{{ link.label }}</a
			>
		</p>
	</section>
</template>

<script>
import { defineAsyncComponent, reactive } from 'vue'
import CalendarBlock from '../../components/collections/CalendarBlock.vue'
import CollectionTable from '../../components/collections/CollectionTable.vue'
import DetailCard from '../../components/collections/DetailCard.vue'
import KpiCards from '../../components/collections/KpiCards.vue'
import NewsBlock from '../../components/collections/NewsBlock.vue'
import RecordHeadMenu from '../../components/collections/RecordHeadMenu.vue'
import RichTextBlock from '../../components/collections/RichTextBlock.vue'
import RowActionStep from '../../components/collections/RowActionStep.vue'
import SlotHost from '../../components/collections/SlotHost.vue'
import LoadError from '../../components/mijn/LoadError.vue'
import LogLines from '../../components/mijn/LogLines.vue'
import { asksInput } from '../../../shared/actionInput.js'
import {
	anyGrouped,
	groupFieldOf,
	groupLabelCollection,
	groupOrderOf,
	groupRows,
} from '../../../shared/collectionGroups.js'
import { introOf } from '../../../shared/collectionIntro.js'
import {
	itemsInRange,
	listOrder,
	skipRows,
	sortRows,
	windowRows,
} from '../../../shared/listWindow.js'
import {
	consumeOpenTarget,
	forgetOpenTarget,
	headLinkEntry,
	navKeyFor,
	recordPageForRow,
} from '../../../shared/openRecord.js'
import { listedCollectionOf, routeForNav } from '../../../shared/portalNav.js'
import {
	allGroups,
	calendarItems,
	narrowToRecord,
	pickRow,
	recordGroups,
	recordTitle,
	withLookups,
} from '../../../shared/recordPage.js'
import {
	isEndpointRowAction,
	offersRowAction,
	recordPageRoute,
} from '../../../shared/rowAction.js'
import { dialogFor } from '../../../shared/signing.js'
import {
	columnValue,
	deriveColumns,
	formatCell,
	rowIdOf,
} from '../../components/collections/cells.js'
import { blockEmptyText } from '../../components/collections/emptyState.js'
import { blockLead } from '../../components/collections/lead.js'
import { actingFor } from '../../components/e/actingFor.js'
import {
	actionNoteFor,
	blockNotesFor,
	firstRowFor,
	noteActionOpens,
	noteForRecord,
	notesAsk,
	notesAt,
	noteStandsAbove,
	noteSitsInCard,
	noteWithCounts,
	recordMatches,
} from '../../components/mijn/blockNotes.js'
import {
	askBlockForRow,
	askBlockOf,
	withRecordHelp,
} from '../../components/mijn/caseMessages.js'
import { eachRecordBlock, togetherRows } from '../../components/mijn/documents.js'
import {
	greetingCountsFor,
	greetingLineKeeping,
	greetingOrganisationFor,
	portalTextIn,
} from '../../components/mijn/greeting.js'
import {
	buttonActionsOf,
	logOf,
	readLog,
	rowIdsFor,
} from '../../components/mijn/handoverLog.js'
import { blocks as mijnBlocks } from '../../components/mijn/index.js'
import { mijnContextOf } from '../../components/mijn/mijnContext.js'
import { siteHref } from '../../components/mijn/siteHref.js'
import { fillTemplate, recordLabel } from '../../components/mijn/template.js'
import { TODAY_FIELDS, todayValues } from '../../components/mijn/todayLine.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import {
	activeTab,
	besideOpenRecord,
	blockCollectionOf,
	cellLineIn,
	openingRow,
	pageOfRows,
	pageParts,
	rowsIn,
	rowsInTab,
	rowsMatching,
	rowsWhere,
	staysBesideRecord,
	tabCounts,
	tabsLine,
	valueLabelsWorded,
	withBlockLayout,
} from '../../lib/blockLayout.js'
import { headRowActionTarget } from '../../lib/headRowAction.js'
import {
	freeWidgetParts,
	gridOf,
	gridParts,
	inReadingOrder,
	withPageGrid,
} from '../../lib/pageGrid.js'
import { pageHeadFor } from '../../lib/pageHead.js'
import {
	drawableHeadButtons,
	headIconPath,
	headOpensBehindButton,
} from '../../lib/pageHead.js'
import { withOwnBlockWords, withOwnCollectionWords } from '../../lib/portalTexts.js'
import {
	chipLook,
	filledHead,
	headAttachedActions,
	headButtonsFor,
	headLinks,
	headStepAction,
	recordHeadFor,
	trailCurrentOf,
	withoutHeadActions,
} from '../../lib/recordHead.js'
import {
	csvFileName,
	EXPORT_ACTION,
	exportableTable,
	exportOverTable,
	tableCsv,
} from '../../lib/tableExport.js'
import {
	chosenWithPressed,
	filterChoices,
	mineChoice,
	rowsChosen,
} from '../../lib/tableFilters.js'
import { footDownload, footLine, footMonths, withoutSumsTheFootSays } from '../../lib/tableFoot.js'
import { addressLine, maskedBsn } from '../e/registeredDetails.js'
import { accountPageTranslator } from '../e/translate.js'
import { keepMessageTo } from '../inbox/conversations.js'
import { keepRecordToOpen, sessionStore as tabStore } from '../inbox/inbox.js'
import { apartTargetId, apartTargetOf } from './apartTarget.js'
import {
	createCollectionLoader,
	openRecordState,
	pickedRecord,
	readUnderMandate,
} from './collectionLoader.js'
import { hiddenWhenEmpty } from './hiddenWhenEmpty.js'
import {
	addsToTheList,
	resolveBlocks,
	rowActionsOf,
	withoutRecordWrites,
} from './pageBlocks.js'
import PartsFrame from './PartsFrame.js'
import { showsRecordSwitcher } from './recordSwitcher.js'
import { collectionsTranslator, pageLocale } from './translate.js'

import '@utrecht/button-link-css/dist/index.css'

/**
 * Where a record link is kept across the sign-in.
 *
 * @return {Storage|null}
 */
function sessionStore() {
	try {
		return typeof window !== 'undefined' ? window.sessionStorage : null
	} catch {
		return null
	}
}

/**
 * One contribution page (slice b, b1): its ordered blocks, rendered from the
 * contribution the page belongs to. The site's counterpart of the React
 * portal's PageView.jsx, registered under the `contribution` key.
 *
 * Tables, detail cards, item lists, timelines and rich text are built here.
 * Forms and buttons (`action`, `cta`), endpoint row action steps, change
 * proposals and attached actions (slice c), timed tasks (slice d) and the
 * resident's case (slice e) go to their named place (SlotHost, see
 * blockSlots.js), so this page never builds another slice's screen.
 *
 * On mount the page loads every collection its blocks read. After a write it
 * loads every collection on that register and schema again and emits
 * `unread` with the fresh count.
 *
 * A record link (`#open=<app>/<collection>/<id>`, kept across the sign-in)
 * that names a collection on this page selects that row, from the resident's
 * own scoped rows only. A record not in that list opens nothing and says so.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
 */
/**
 * What a resident chose over the page's tables, each by block index: the
 * limited tables to see whole, the tab shown, the words typed in the search
 * field, the value each choice filter keeps, per field, and the page shown.
 *
 * @return {{expanded: object, chosenTabs: object, searchQueries: object, chosenFilters: object, chosenPages: object}}
 */
function tableChoices() {
	return {
		expanded: {},
		chosenTabs: {},
		searchQueries: {},
		chosenFilters: {},
		chosenPages: {},
	}
}

/**
 * Whether a note of the list speaks of the open record, so it stays on that
 * record when the list leaves (board conduction/PtCredentialDone): one filled
 * from the record, or one filled from a row but drawn only for the record's
 * states ("Nog één gegeven staat klaar"). A note filled from a row alone
 * ("Staat klaar") belongs to the list.
 *
 * @param {object} note The note in the page language.
 * @return {boolean} Whether it stands on the open record.
 * @spec openspec/changes/credential-done-step/specs/portal-contribution-contract/spec.md
 */
function speaksOfTheOpenRecord(note) {
	return Boolean(note?.fromRecord) && (!note.fromRow || Boolean(note.whenRecord))
}

export default {
	name: 'ContributionPage',

	components: {
		PartsFrame,
		RecordHeadMenu,
		// On demand: only a grid with a widget that names no block loads it.
		GridFreeWidget: defineAsyncComponent(() => import('./GridFreeWidget.vue')),
		AsideNoteList: defineAsyncComponent(() => import('./AsideNoteList.vue')),
		CalendarBlock,
		CollectionTable,
		// On demand: only a collection that opted in with `exportPdf` loads it.
		PdfDownloadButton: defineAsyncComponent(
			() => import('../../components/collections/PdfDownloadButton.vue'),
		),

		// On demand: only a table whose foot shows the cost per month loads it.
		MonthlyCosts: defineAsyncComponent(
			() => import('../../components/collections/MonthlyCosts.vue'),
		),

		// On demand: only a table whose foot offers a year download loads it.
		YearDownloadButton: defineAsyncComponent(
			() => import('../../components/collections/YearDownloadButton.vue'),
		),

		DetailCard,
		KpiCards,
		LoadError,
		NewsBlock,
		RichTextBlock,
		SlotHost,
		RowActionStep,
		// On demand: only a table with `paging` loads it.
		TablePager: defineAsyncComponent(
			() => import('../../components/collections/TablePager.vue'),
		),

		// Each loads with its action rows and Den Haag CSS only when a page
		// holds one (site-mijn-omgeving-components design D1).
		TasksBlock: defineAsyncComponent(mijnBlocks.tasks),
		InboxBlock: defineAsyncComponent(mijnBlocks.inbox),
		CasesBlock: defineAsyncComponent(mijnBlocks.cases),
		StepsBlock: defineAsyncComponent(mijnBlocks.steps),
		RecordSwitcher: defineAsyncComponent(mijnBlocks.recordSwitcher),
		QuickTiles: defineAsyncComponent(mijnBlocks.quickTiles),
		ProgressCards: defineAsyncComponent(mijnBlocks.progressCards),
		DocumentsBlock: defineAsyncComponent(mijnBlocks.documents),
		TimelineBlock: defineAsyncComponent(mijnBlocks.timeline),
		ServiceLevelsBlock: defineAsyncComponent(mijnBlocks.serviceLevels),
		MessagesBlock: defineAsyncComponent(mijnBlocks.messages),
		AppointmentsBlock: defineAsyncComponent(mijnBlocks.appointments),
		// site-school-blocks, each on demand as well.
		DateRows: defineAsyncComponent(mijnBlocks.dateRows),
		NextStepCard: defineAsyncComponent(mijnBlocks.nextStep),
		GradeBars: defineAsyncComponent(mijnBlocks.bars),
		AvailabilityDays: defineAsyncComponent(mijnBlocks.availability),
		RowPairs: defineAsyncComponent(mijnBlocks.rowPairs),
		MarkChips: defineAsyncComponent(mijnBlocks.chips),
		SegmentedFigure: defineAsyncComponent(mijnBlocks.segments),
		GreetingBlock: defineAsyncComponent(mijnBlocks.greeting),
		BlockNote: defineAsyncComponent(mijnBlocks.blockNote),
		LogLines,
		CalendarTiles: defineAsyncComponent(mijnBlocks.calendarTiles),
		TimetableDay: defineAsyncComponent(mijnBlocks.timetable),
	},

	inject: {
		// The portal's `caseRefreshSeconds` (0 = read once), from the site shell.
		siteCaseRefreshSeconds: { default: () => () => 0 },
	},

	// The shell hands every page the whole contract (session, portal, nav, …);
	// this page reads none of those, and they must not land on the DOM.
	inheritAttrs: false,

	props: {
		/**
		 * The actions of the page head's buttons (pageHeads `actions`): an
		 * 'export' there takes the table's export button over the title.
		 */
		headActions: { type: Array, default: () => [] },
		/**
		 * The portal's head for this page while it lists, on a page that
		 * owns its heading (`record.heading: record`): `eyebrow`, `lede` and
		 * the `actions` buttons, drawn around the list's title.
		 */
		listHead: { type: Object, default: null },
		/** The session, for a greeting's first name (site-school-blocks). */
		session: { type: Object, default: null },
		/** Whether the page's first greeting is the screen's heading (/mijn). */
		homeHeading: { type: Boolean, default: false },
		/** Whether the portal's side-column notes stay off (the declared overview that has its own side column). */
		withoutAsideNotes: { type: Boolean, default: false },
		/** The navigation entry: `key`, `label`, `page`, `contribution`. */
		entry: { type: Object, default: null },
		/** The page, when no entry carries it. */
		page: { type: Object, default: null },
		/** The contribution, when no entry carries it. */
		contribution: { type: Object, default: null },
		/** The portal record, for its `help` on a form. */
		portal: { type: Object, default: null },
		/** The shared portal api, bound to the resident's bearer. */
		api: { type: Object, default: null },
		/** The contributions aggregate, or its list. */
		contributions: { type: [Object, Array], default: null },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The language. */
		locale: { type: String, default: '' },
		/** A record link to open, when the shell already read it. */
		openRecord: { type: Object, default: null },
		/** Rows to start from, by collection id, for a server render or a test. */
		initialData: { type: Object, default: null },
		/** Rows selected from the start, by collection id. */
		initialSelected: { type: Object, default: null },
		/** A news feed to start from, for a server render or a test. */
		initialFeed: { type: Array, default: null },
		/** Today, for the calendar; a test passes a fixed day. */
		today: { type: Date, default: null },
		/** Every navigation entry, so a task or message row finds its page. */
		nav: { type: Array, default: () => [] },
		/** The record the route chooses (`/mijn/<app>/<page>/<id>`), or ''. */
		routeRecordId: { type: String, default: '' },
	},

	emits: ['navigate', 'unread', 'refresh', 'recordOpened'],

	data() {
		return {
			store: { ...(this.initialData || {}) },
			selected: { ...(this.initialSelected || {}) },
			pending: null,
			busyRow: null,
			recordNotFound: false,
			target: this.openRecord,
			// What the resident chose over each table, by block index.
			...tableChoices(),
			loader: null,
			// Reads the open record again while the portal asks for it.
			followTimer: null,
			// How often the resident asked about the open record, by messages block index.
			messagesAsked: {},
			// The case's button at the current step, handed from the case
			// block to the steps block (case-page-tasks-decision-dates-and-next-step T08).
			stepAction: null,
			// What the case screen lets the page's own words open (`withdraw`).
			caseOffers: {},
			// The head button that opened its call to action's form, with a
			// count so pressing it again reopens and refocuses the form.
			headPick: null,
			// The registered address on one line, for a note that shows it.
			registeredAddress: '',
			// The BSN as the server masks it ("****3021"), for a note that shows it.
			registeredBsn: '',
		}
	},

	computed: {
		/**
		 * The portal's tabs under the open record's own head (pageHeads `tabs`
		 * keyed by this record page, board commonground/PtEnvironment), or none.
		 * Only the tabs are taken: the record head keeps its own words.
		 *
		 * @return {Array<{route: string, label: string, current: boolean}>} The tabs.
		 * @spec openspec/changes/record-page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-record-page-may-show-the-tabs-of-its-page-head
		 */
		recordTabs() {
			if (!this.recordPage || !this.activeRecord) {
				return []
			}
			return pageHeadFor(this.portal?.pageHeads, this.entry, this.lang)?.tabs || []
		},

		/**
		 * What the notes lists of the aside share.
		 *
		 * @return {object} The props of AsideNoteList, bar notes and key prefix.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
		 */
		asideListProps() {
			return {
				level: this.sectionLevel,
				actions: this.openableActions,
				portal: String((this.portal && this.portal.slug) || ''),
				mijn: this.mijnContext,
				locale: this.locale,
				record: String(this.recordId || ''),
			}
		},

		/**
		 * The portal's head buttons this page draws itself while it lists
		 * (listHead `actions`): only those with words and an action or route.
		 *
		 * @return {Array<{action?: string, route?: string, label: string, tone: string, icon?: string}>} The buttons.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		listHeadButtons() {
			return this.recordHeads && !this.activeRecord
				? drawableHeadButtons(this.listHead)
				: []
		},

		/**
		 * The actions the page head runs, whoever draws its buttons: the
		 * shell's, and this page's own while it lists. An 'export' there is
		 * the table's export, drawn once; a form behind a button opens from
		 * the head (board conduction/PtTickets).
		 *
		 * @return {Array<string>} The actions.
		 * @spec openspec/changes/archive/2026-12-26-list-head-on-record-pages/specs/portal-contribution-contract/spec.md#requirement-a-page-that-owns-its-heading-draws-the-portals-page-head-while-it-lists
		 */
		pageHeadActions() {
			const own = this.listHeadButtons
				.map((button) => button.action)
				.filter(Boolean)
			return [...new Set([...(this.headActions || []), ...own])]
		},

		/**
		 * The signed-in visitor's data as the shell hands it to a Mijn omgeving
		 * widget (`{api, contributions, nav, t, locale}`), or null signed out;
		 * the live widgets of a grid cell or a side note read their rows from it.
		 *
		 * @return {object|null} The context.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-several-live-widgets
		 */
		mijnContext() {
			return mijnContextOf(this)
		},

		/**
		 * Whether the page draws a steps block, which then holds the case's
		 * button at the current step instead of the case block.
		 *
		 * @return {boolean}
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t08
		 */
		hasStepsBlock() {
			return this.visibleBlocks.some((item) => item.kind === 'steps')
		},

		/**
		 * The index of the page's first greeting block, -1 without one.
		 *
		 * @return {number}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
		 */
		firstGreetingIndex() {
			const first = this.blocks.find((item) => item.kind === 'greeting')
			return first ? first.index : -1
		},

		/**
		 * The portal's line under the greeting, filled from the session: '' without one.
		 *
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
		 */
		greetingLine() {
			return greetingLineKeeping(
				portalTextIn(
					this.portal?.greetingLine,
					this.portal?.greetingLines,
					this.lang,
				),
				{
					session: this.session,
					rowFacts: Object.keys(this.portal?.greetingLineFacts || {}),
				},
			)
		},

		/**
		 * The person's unread messages, as the contributions answer counts them
		 * (the number the inbox menu item and its tile show).
		 *
		 * @return {number}
		 */
		unreadMessages() {
			return Array.isArray(this.contributions)
				? 0
				: Number(this.contributions?.unreadCount) || 0
		},

		/**
		 * The greeting line with the portal's counted sentence after it
		 * (`greetingCounts`), counted over the page's first cases block:
		 * "… KVK-nummer 90412736. Je inschrijving is vandaag afgerond en één
		 * zaak wacht op jou." (board kvk/PtHome). Either part alone when the
		 * other is empty.
		 *
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-add-a-counted-sentence-to-the-greeting-line
		 */
		greetingIntro() {
			const cases = this.blocks.find((item) => item.kind === 'cases')
			const counted = greetingCountsFor(
				this.portal?.greetingCounts,
				{
					rows: cases ? this.rowsOf(cases) : [],
					collection: cases?.collection || null,
					yourTurn: cases?.block?.yourTurn || [],
					today: this.today || new Date(),
					unread: this.unreadMessages,
				},
				this.lang,
			)
			return [this.greetingLine, counted]
				.filter((part) => part !== '')
				.join(' ')
		},

		/**
		 * The organisation button under the greeting, filled from the session.
		 *
		 * @return {{label: string, route: string}|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-name-the-organisation-under-the-greeting
		 */
		greetingOrganisation() {
			return greetingOrganisationFor(
				this.portal?.greetingOrganisation,
				this.session,
				this.lang,
			)
		},

		currentPage() {
			return this.entry?.page || this.page || null
		},

		currentContribution() {
			// The portal's own words for what the app wrote on its collections
			// (a je-portal's "Wacht op je reactie").
			return withOwnCollectionWords(
				this.entry?.contribution || this.contribution || null,
				this.portal?.texts,
				this.lang,
			)
		},

		/** The collections whose rows are tasks of a case (they declare `caseField`). */
		/**
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t03
		 */
		caseTaskCollections() {
			return (this.currentContribution?.collections || []).filter(
				(collection) => typeof collection?.caseField === 'string',
			)
		},

		lang() {
			return pageLocale(this.locale)
		},

		tr() {
			return collectionsTranslator(this.t, this.lang)
		},

		/**
		 * The case screen's translator: its own strings (slice e) where this
		 * page's do not know the key, as on the My cases page; without it a
		 * Dutch case page asked "Please answer before ..." (T08 live).
		 *
		 * @return {(key: string, vars?: object) => string}
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t08
		 */
		caseTr() {
			return accountPageTranslator(this.tr, this.lang)
		},

		/**
		 * The page's published grid, or null: then it draws through blockLayout.
		 *
		 * @return {object|null}
		 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-an-unconverted-page-must-render-through-blocklayout-a-converted-one-through-its-grid-req-mpg-003
		 */
		pageGrid() {
			return gridOf(this.currentPage)
		},

		blocks() {
			// The portal's own words for what the app wrote on the page (a je-portal's "je").
			const worded = withOwnBlockWords(
				this.currentPage,
				this.portal?.texts,
				this.lang,
			)
			const app = this.currentContribution?.app || ''
			// A converted page draws its grid's blocks with each widget's
			// presentation, never also blockLayout (mijn-pages-on-grid REQ-MPG-003).
			if (this.pageGrid) {
				return resolveBlocks(
					withPageGrid(worded, this.pageGrid, app, this.lang),
					this.currentContribution,
				)
			}
			// The portal's own layout of the app's blocks: display, heading and
			// place (a-portal-lays-out-contributed-blocks).
			return resolveBlocks(
				withBlockLayout(worded, this.portal?.blockLayout, app, this.lang),
				this.currentContribution,
			)
		},

		/**
		 * The portal's notes this page may draw in its side column: none on a
		 * block of the declared overview that lays out its own side column.
		 *
		 * @return {Array<object>|null}
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-declared-overview-may-place-blocks-in-a-side-column
		 */
		asideNoteSource() {
			return this.withoutAsideNotes ? [] : this.portal?.blockNotes
		},

		/**
		 * The portal's notes for the side column, for the blocks on screen.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
		 */
		asideNotes() {
			return this.notesFoundBy('aside')
		},

		/**
		 * The portal's notes for the row of cards under the page's blocks
		 * (`place: foot`, board commonground/PtTickets: "Storingen en
		 * onderhoud", "Reactietijden" and "Zelf oplossen" under the ticket box).
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-notes-in-a-row-under-the-page
		 */
		footNotes() {
			return this.notesFoundBy('foot')
		},

		/**
		 * The side-column notes that stand above the blocks placed there
		 * (`at: top`).
		 *
		 * @return {Array<object>}
		 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-stand-above-the-blocks
		 */
		asideNotesOnTop() {
			return this.asideNotes.filter((note) => note?.at === 'top')
		},

		/**
		 * The side-column notes that stand under those blocks, as every note
		 * did before `at` existed.
		 *
		 * @return {Array<object>}
		 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-stand-above-the-blocks
		 */
		asideNotesUnder() {
			return this.asideNotes.filter((note) => note?.at !== 'top')
		},

		/**
		 * Every item of the page, in reading order.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-block-may-draw-link-rows-as-a-section-of-their-own
		 */
		pageItems() {
			return this.parts.flatMap((part) => part.items || [])
		},

		/**
		 * The visible blocks in the parts they stand in (top, main, aside); a
		 * `besideRecord` list stands in the side column while a record is open.
		 *
		 * @return {Array<{place: string, items: Array<object>}>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
		 * @spec openspec/changes/list-beside-open-record/specs/portal-contribution-contract/spec.md
		 */
		parts() {
			if (this.pageGrid) {
				return inReadingOrder([
					...gridParts(this.visibleBlocks),
					...freeWidgetParts(this.pageGrid),
				])
			}
			return pageParts(
				besideOpenRecord(this.visibleBlocks, this.recordId !== ''),
				this.asideNotes.length > 0,
			)
		},

		/**
		 * Whether the page draws a side column: only beside a main part. A page
		 * that holds nothing but its aside (an overview block placed in the
		 * overview's own side column, board conduction/PtHome) is one column,
		 * else its content sat in a third of the block beside an empty two
		 * thirds.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
		 */
		hasAside() {
			return (
				this.parts.some((part) => part.place === 'aside')
				&& this.parts.some((part) => part.place === 'main')
			)
		},

		/**
		 * The page's record declaration, or null for an ordinary page.
		 *
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-may-be-the-record-page-of-a-collection
		 */
		recordPage() {
			return this.currentPage?.record || this.currentPage?.records || null
		},

		/**
		 * Whether the page switches between records (`records`): a record is
		 * always open, the first by default, and a switcher picks another.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
		 */
		switching() {
			return Boolean(this.currentPage?.records)
		},

		/**
		 * Whether the "for whom" switcher shows: not on a page the menu lists
		 * once per record, whose switcher is the menu.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-per-record-page-draws-no-switcher-of-its-own
		 */
		showsSwitcher() {
			return showsRecordSwitcher(this.currentPage, this.recordRows)
		},

		/**
		 * @return {string} The switcher's name for a screen reader.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
		 */
		/**
		 * The switcher's subtitle per record, from one related record
		 * (`records.subtitleLookup`, REQ-SMO-026): the child's group.
		 *
		 * @return {Record<string, string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-record-switcher-may-take-its-subtitle-from-a-related-record-req-smo-026
		 */
		switcherSubtitles() {
			const lookup = this.currentPage?.records?.subtitleLookup
			if (!lookup) {
				return {}
			}
			const rows = this.store[lookup.collection]?.objects || []
			const out = {}
			for (const record of this.recordRows) {
				const id = rowIdOf(record)
				const match = rows.find(
					(row) => String(row?.[lookup.matchField] ?? '') === id,
				)
				const value = match?.[lookup.valueField]
				if (id && typeof value === 'string' && value.trim() !== '') {
					out[id] = value.trim()
				}
			}
			return out
		},

		switcherLegend() {
			return mijnTranslator(this.t, this.lang)('Choose for whom')
		},

		recordRows() {
			return this.recordPage
				? this.store[this.recordPage.collection]?.objects || []
				: []
		},

		/**
		 * The open record: the row picked from the subject's own list, a row
		 * picked under a mandate (pickedRecord), or the only row there is.
		 *
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-may-be-the-record-page-of-a-collection
		 */
		activeRecord() {
			if (!this.recordPage) {
				return null
			}
			const rows = this.recordRows
			const picked = this.selected[this.recordPage.collection]
			if (rowIdOf(picked)) {
				return pickedRecord(rows, picked)
			}
			const loading = this.store[this.recordPage.collection]?.loading
			if (this.switching && !loading && !this.target) {
				// A switching page opens on its first record.
				return rows[0] || null
			}
			return rows.length === 1 && !loading ? rows[0] : null
		},

		recordId() {
			return rowIdOf(this.activeRecord) || ''
		},

		recordName() {
			return recordTitle(this.activeRecord, this.recordPage?.titleFields)
		},

		/**
		 * The open record's title and row, for a cta label.
		 *
		 * @return {{title: string, record: object|null}}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-label-may-name-any-field-of-the-open-record
		 */
		labelRecord() {
			return { title: this.recordName, record: this.activeRecord }
		},

		recordHeadingId() {
			return `pq-record-${this.currentPage?.id || 'page'}`
		},

		/**
		 * Whether the open record's name is the page's h1 (the record
		 * declares `heading: record`).
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		recordHeads() {
			return this.recordPage?.heading === 'record'
		},

		/**
		 * The eyebrow over the record's name: the page label and the record's
		 * reference ("Uw zaak · 2026-0082").
		 *
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		eyebrow() {
			const record = this.activeRecord || {}
			const reference = ['identifier', 'reference']
				.map((field) => record[field])
				.find((value) => typeof value === 'string' && value.trim() !== '')
			return [this.entry?.label || this.currentPage?.label, reference]
				.filter(Boolean)
				.join(' · ')
		},

		/**
		 * The portal's own head over the open record (`recordHeads`), filled
		 * from it: badge, meta line and intro; null when the portal words none.
		 *
		 * @return {{badge: string, meta: string, intro: Array<string>}|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
		 */
		ownHead() {
			const head = recordHeadFor(this.portal?.recordHeads, {
				app: this.currentContribution?.app || '',
				collection: this.recordPage?.collection || '',
			})
			return filledHead(head, this.activeRecord, this.lang)
		},

		/**
		 * The head's buttons whose action a call to action of this page runs,
		 * in the page language; none without a portal head or an open record.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		/**
		 * The portal's trail over the open record: its links, then the
		 * record's own crumb; none without a trail.
		 *
		 * @return {Array<{label: string, route: string}>} The crumbs; the last has no route.
		 * @spec openspec/specs/portal-contribution-contract/spec.md
		 */
		ownTrail() {
			if (!this.activeRecord) {
				return []
			}
			const head = recordHeadFor(this.portal?.recordHeads, {
				app: this.currentContribution?.app || '',
				collection: this.recordPage?.collection || '',
			})
			const links = headLinks(head, 'trail', this.lang)
			if (links.length === 0) {
				return []
			}
			const current =
				trailCurrentOf(head, this.activeRecord, this.lang) || this.recordName
			return current ? [...links, { label: current, route: '' }] : links
		},

		/**
		 * The portal's links behind the head's overflow button.
		 *
		 * @return {Array<{label: string, route: string}>} The links.
		 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
		 */
		ownMenu() {
			if (!this.activeRecord) {
				return []
			}
			return headLinks(
				recordHeadFor(this.portal?.recordHeads, {
					app: this.currentContribution?.app || '',
					collection: this.recordPage?.collection || '',
				}),
				'menu',
				this.lang,
			)
		},

		/**
		 * The portal's links under the open record.
		 *
		 * @return {Array<{label: string, route: string}>} The links.
		 * @spec openspec/specs/portal-contribution-contract/spec.md
		 */
		ownFoot() {
			if (!this.activeRecord) {
				return []
			}
			return headLinks(
				recordHeadFor(this.portal?.recordHeads, {
					app: this.currentContribution?.app || '',
					collection: this.recordPage?.collection || '',
				}),
				'foot',
				this.lang,
			)
		},

		/**
		 * Whether the open record keeps the page's own way back: not when
		 * the portal's head says `back: false`.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md
		 */
		ownBack() {
			const head = recordHeadFor(this.portal?.recordHeads, {
				app: this.currentContribution?.app || '',
				collection: this.recordPage?.collection || '',
			})
			return !(head && head.back === false)
		},

		/**
		 * Whether the list keeps the hint to open a name: not when the
		 * portal's head says `hint: false`.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-drop-a-button-it-words-elsewhere-on-a-record-page
		 */
		ownHint() {
			const head = recordHeadFor(this.portal?.recordHeads, {
				app: this.currentContribution?.app || '',
				collection: this.recordPage?.collection || '',
			})
			return !(head && head.hint === false)
		},

		/**
		 * The calls to action a note's line may open now: the head's buttons
		 * and what the case screen offers.
		 *
		 * @return {Array<string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
		 */
		openableActions() {
			return [
				...this.ownHeadButtons
					.filter((button) => !button.href)
					.map((button) => button.action),
				...Object.keys(this.caseOffers || {}),
			]
		},

		/**
		 * The calls to action a note's button can open on this page: those a
		 * head button opens, and those whose form waits behind an action
		 * block's button.
		 *
		 * @return {{head: Array<string>, forms: Array<string>}}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-person
		 */
		noteActionTargets() {
			const forms = this.parts
				.flatMap((part) => part.items)
				.filter(
					(item) =>
						item.kind === 'action'
						&& item.block?.behindButton === true
						&& item.block?.action,
				)
				.map((item) => String(item.block.action))
			return {
				head: this.ownHeadButtons
					.filter((button) => !button.href)
					.map((button) => button.action),

				forms,
			}
		},

		/**
		 * The head's buttons in the page language: those whose action a call
		 * to action or row action of this page runs, and link buttons filled
		 * from the open record; none without a portal head or an open record.
		 *
		 * @return {Array<object>}
		 * @spec openspec/changes/record-head-link-buttons/specs/portal-contribution-contract/spec.md#requirement-a-record-head-button-may-open-an-address-filled-from-the-record
		 */
		ownHeadButtons() {
			if (!this.recordHeads || !this.activeRecord) {
				return []
			}
			const head = recordHeadFor(this.portal?.recordHeads, {
				app: this.currentContribution?.app || '',
				collection: this.recordPage?.collection || '',
			})
			const actions = this.parts
				.flatMap((part) => part.items)
				.filter(
					(item) =>
						item.kind === 'cta' && item.action && item.block?.action,
				)
				.map((item) => String(item.block.action))
			return headButtonsFor(head, {
				locale: this.lang,
				actions,
				rowActions: this.headRowActions.map((action) => String(action.id)),
				record: this.activeRecord,
			})
		},

		/**
		 * The collection of the open record, for a head button that runs one
		 * of its row actions.
		 *
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		headRecordCollection() {
			const id = this.recordPage?.collection || ''
			return (
				this.currentContribution?.collections?.find((c) => c && c.id === id)
				|| null
			)
		},

		/**
		 * The row actions the open record offers to its head: updates and
		 * endpoint actions whose `rowWhen` the record meets, none when the
		 * record was read under a mandate.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		headRowActions() {
			const record = this.activeRecord
			const collection = this.headRecordCollection
			if (!record || !collection || readUnderMandate(record)) {
				return []
			}
			const own = rowActionsOf(this.currentContribution, collection).filter(
				(action) =>
					(action.type === 'update' || isEndpointRowAction(action))
					&& offersRowAction(action, record),
			)
			// An action attached to the record's collection (pipelinq's
			// "Zet op opgelost" on clientRequests) runs from the head too.
			const ids = own.map((action) => String(action.id))
			return [
				...own,
				...headAttachedActions(collection, record).filter(
					(action) => !ids.includes(String(action.id)),
				),
			]
		},

		/**
		 * The attached actions a head button runs: the detail card leaves
		 * them out, so the board's "Zet op opgelost" stands once.
		 *
		 * @return {Array<string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		headAttachedIds() {
			const attached = this.headRowActions
				.filter((action) => action.actionApp)
				.map((action) => String(action.id))
			return this.ownHeadButtons
				.filter((button) => button.row && attached.includes(button.action))
				.map((button) => button.action)
		},

		/**
		 * The name of the list a record goes back to: the menu's name for the
		 * list page (a portal's own name, residentMenu.labels: "Je omgeving"
		 * for stackiq's "My environments"), else the collection's label.
		 *
		 * @return {string}
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-name-a-contributed-page-its-own-way
		 */
		backLabel() {
			const collection = this.recordPage?.collection
			const app = String(this.entry?.key || '').split(':')[0]
			const listEntry = (this.nav || []).find(
				(item) => item && app !== '' && item.key === `${app}:${collection}`,
			)
			if (
				typeof listEntry?.label === 'string'
				&& listEntry.label.trim() !== ''
			) {
				return listEntry.label
			}
			const list = this.currentContribution?.collections?.find(
				(c) => c && c.id === collection,
			)
			return list?.label || this.entry?.label || ''
		},

		/**
		 * The blocks on screen: on a record page the list until a record is
		 * open, then every other block, without its writes when the record
		 * was read under a mandate.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-may-be-the-record-page-of-a-collection
		 * @spec openspec/specs/portal-my-cases/spec.md#requirement-a-case-read-under-a-mandate-offers-no-writes
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-leave-the-page-while-it-is-empty
		 */
		visibleBlocks() {
			return this.recordBlocks.filter(
				(item) =>
					item.kind !== 'table'
					|| !hiddenWhenEmpty(item, {
						loading: this.loadedOf(item.collection).loading,
						rows: this.tableWindow(item).rows,
					}),
			)
		},

		/**
		 * The logs the page's notes ask for, once their rows are known.
		 *
		 * @return {Array<{key: string, collection: object, action: string, ids: Array<string>}>}
		 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
		 */
		logJobs() {
			return this.visibleBlocks.flatMap((item) =>
				this.blockNotesOf(item).flatMap((note) => this.logJobOf(item, note)),
			)
		},

		/**
		 * The blocks for the record on screen, or all of them on an ordinary page.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-may-be-the-record-page-of-a-collection
		 */
		recordBlocks() {
			const record = this.recordPage
			if (!record) {
				return this.blocks
			}
			const isList = (item) =>
				item.kind === 'table' && item.collection?.id === record.collection
			const list = this.blocks.find(isList)?.collection
			// A block that adds a row to the list ("Nieuw ticket") stands
			// with the list, not on the open record (boards conduction/PtTickets, PtTicket).
			const withList = (item) => isList(item) || addsToTheList(item, list)
			if (!this.activeRecord) {
				return this.blocks.filter(
					(item) => withList(item) || item.kind === 'richText',
				)
			}
			// A list with `besideRecord` stays, beside the open record (board commonground/PtTickets).
			const open = this.blocks.filter(
				(item) => !withList(item) || staysBesideRecord(item),
			)
			const shown = readUnderMandate(this.activeRecord)
				? withoutRecordWrites(open)
				: open
			// The list leaves the open record, but its notes filled from that
			// record ("Opgeslagen en bevestigd", board conduction/PtCredentialDone)
			// still stand on it, in a notes-only slot.
			const listBlock = this.blocks.find(isList)
			const slot = listBlock && !staysBesideRecord(listBlock) ? { ...listBlock, kind: 'recordNotes' } : null
			return slot && this.blockNotesOf(slot).length > 0 ? [slot, ...shown] : shown
		},

		openRecordGroups() {
			return recordGroups(
				this.currentContribution,
				this.store,
				this.activeRecord,
			)
		},

		/**
		 * The groups a group-bound row must be for: the open record's, else
		 * every child's.
		 *
		 * @return {Array<string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-block-on-a-record-page-may-narrow-its-rows-to-the-open-record
		 */
		scopeGroups() {
			return this.activeRecord
				? this.openRecordGroups
				: allGroups(this.currentContribution, this.store)
		},

		/** Section headings sit one level below an open record's name. */
		sectionLevel() {
			return this.activeRecord ? 3 : 2
		},

		allContributions() {
			const list = Array.isArray(this.contributions)
				? this.contributions
				: this.contributions?.contributions
			return Array.isArray(list) && list.length > 0
				? list
				: [this.currentContribution].filter(Boolean)
		},

		pendingKey() {
			return this.pending
				? `${this.pending.action.id}:${rowIdOf(this.pending.row) || ''}`
				: ''
		},

		/**
		 * The record link to open on this page: one whose collection a block
		 * here reads, or the page's own record collection, so a route that
		 * chooses a record opens it.
		 *
		 * @return {object|null}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
		 */
		targetOnPage() {
			const target = this.target
			if (!target || target.app !== this.currentContribution?.app) {
				return null
			}
			return this.blocks.some(
				(item) =>
					item.collection && item.collection.id === target.collection,
			) || this.recordPage?.collection === target.collection
				? target
				: null
		},

		targetState() {
			const target = this.targetOnPage
			return target
				? openRecordState(this.store[target.collection], target)
				: { state: 'waiting' }
		},
	},

	watch: {
		/**
		 * Read the logs of the notes when their rows change.
		 *
		 * @param {Array<object>} jobs The jobs from `logJobs`.
		 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
		 */
		logJobs(jobs) {
			jobs.forEach((job) => this.readHandoverLog(job))
		},

		targetState(next) {
			this.applyTarget(next)
		},

		currentPage() {
			this.selected = {}
			this.pending = null
			this.headPick = null
			this.loadPage()
		},

		recordId() {
			this.headPick = null
		},
	},

	/**
	 * Load the page's collections, and take the record to open from the
	 * route, else from a record link.
	 *
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
	 */
	mounted() {
		this.loader = createCollectionLoader({ api: this.api, store: this.store })
		const routeCollection =
			this.recordPage?.collection || listedCollectionOf(this.currentPage)
		if (!this.target && this.routeRecordId && routeCollection) {
			// The route chooses the record (`/mijn/<app>/<page>/<id>`), on a
			// record page and on a page that lists it. A link kept for the
			// same record still brings its row and its collection, so a case
			// opened under a mandate opens on its route too.
			const kept = consumeOpenTarget(
				window.location,
				window.history,
				sessionStore(),
			)
			const same = kept?.id === this.routeRecordId
			const keptCollection = same && !this.recordPage ? kept.collection : ''
			this.target = {
				app: this.currentContribution?.app || '',
				collection: keptCollection || routeCollection,
				id: this.routeRecordId,
				row: same ? kept.row || null : null,
			}
		}
		if (!this.target) {
			this.target = consumeOpenTarget(
				window.location,
				window.history,
				sessionStore(),
			)
		}
		this.loadPage()
		this.loadRegisteredAddress()
		this.startFollowing()
	},

	/**
	 * Start the log state of the block notes (by `logKey`: lines, or absent
	 * while unread) and read the logs the first rows ask for.
	 *
	 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
	 */
	created() {
		this.handoverLogs = reactive({})
		this.handoverLogSignatures = {}
		this.logJobs.forEach((job) => this.readHandoverLog(job))
	},

	beforeUnmount() {
		this.stopFollowing()
	},

	methods: {
		/**
		 * The address of a tab under the record's own head.
		 *
		 * @param {string} route A tab's route.
		 * @return {string} The address of that page of the site.
		 * @spec openspec/changes/record-page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-record-page-may-show-the-tabs-of-its-page-head
		 */
		recordTabHref(route) {
			return siteHref(route)
		},

		apartTargetId,
		apartTargetOf,
		chipLook,

		headIconPath,

		/**
		 * A head button this page draws: one with a call to action opens it,
		 * one with only a route opens that page of the site, one with an
		 * address from the visitor's own row opens it in a new tab, as the
		 * shell's head buttons do.
		 *
		 * @param {{action?: string, route?: string}} button The head button.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		pressListHeadButton(button) {
			if (button.href) {
				window.open(button.href, '_blank', 'noopener,noreferrer')
				return
			}
			if (button.action) {
				this.openFromAction(button.action)
				return
			}
			if (button.route) {
				this.$emit('navigate', button.route)
			}
		},

		/**
		 * The rows a next-step card picks its first from: the block's rows
		 * that hold its `where`.
		 *
		 * @param {object} item The block.
		 * @return {Array<object>} The rows.
		 * @spec openspec/changes/overview-next-step-card/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-draw-its-first-row-as-a-next-step-card
		 */
		nextStepRowsOf(item) {
			return rowsWhere(item.block.where, this.rowsOf(item))
		},

		/**
		 * The page's notes one finder picks (the side column or the row under
		 * the page), for the blocks on screen, counted over their rows and
		 * filled from the open record.
		 *
		 * @param {string} place `aside` for the side column, `foot` for the row under the page.
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
		 */
		notesFoundBy(place) {
			const viewer = String(
				this.session?.displayName || this.session?.name || '',
			).trim()
			// Whom the person acts for ("Machtigingen"), from the mandates the
			// site learned at sign-in.
			const mandates = (actingFor.mandates || []).map(
				(mandate) => mandate?.label || '',
			)
			return (
				notesAt(this.asideNoteSource, {
					app: this.currentContribution?.app || '',
					// The list's notes-only slot on an open record places no side notes.
					blocks: this.visibleBlocks.filter((item) => item.kind !== 'recordNotes').map((item) => ({
						type: item.block?.type || '',
						collection:
							item.collection?.id || item.block?.collection || '',
					})),
					locale: this.lang,
					place,
				})
					// A note counting the rows of its collection on the page ("Deze maand").
					.map((note) =>
						noteWithCounts(
							note,
							this.countedRowsOf(note),
							new Date(),
							this.lang,
						),
					)
					.filter((note) => note !== null)
					// A note filled from the open record: the term, who sees the case.
					.map((note) =>
						noteForRecord(note, this.activeRecord, {
							locale: this.lang,
							viewer,
							mandates,
							address: this.registeredAddress,
							bsn: this.registeredBsn,
						}),
					)
					.filter((note) => note !== null)
			)
		},

		/**
		 * On a record page, read the record collection again every few seconds
		 * when the portal asks for it (`caseRefreshSeconds`), so the record's
		 * head, its steps and every block over the open record show a status
		 * the handler sets without a reload.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-an-open-record-page-follows-its-record-when-the-portal-asks-for-it
		 */
		startFollowing() {
			const seconds = Number(this.siteCaseRefreshSeconds()) || 0
			if (
				seconds <= 0
				|| !this.recordPage
				|| this.followTimer
				|| this.initialData
			) {
				return
			}
			this.followTimer = setInterval(
				() => this.followRecord(),
				Math.max(5, seconds) * 1000,
			)
		},

		/** Stop reading the record again. */
		stopFollowing() {
			if (this.followTimer) {
				clearInterval(this.followTimer)
				this.followTimer = null
			}
		},

		/**
		 * Read the record collection again in place; skipped while the tab is
		 * hidden or the resident is sending something on the page.
		 *
		 * @return {Promise<boolean>} Whether fresh rows landed.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-an-open-record-page-follows-its-record-when-the-portal-asks-for-it
		 */
		async followRecord() {
			if (
				!this.loader
				|| !this.recordPage
				|| this.pending
				|| this.busyRow
				|| (typeof document !== 'undefined' && document.hidden)
			) {
				return false
			}
			const collection = (this.currentContribution?.collections || []).find(
				(c) => c && c.id === this.recordPage.collection,
			)
			return collection ? this.loader.follow(collection) : false
		},

		/**
		 * The person's registered address and masked BSN, asked only when one
		 * of the portal's notes shows `{address}` or `{bsn}`; an answer
		 * without one leaves that line of the note out.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-name-whom-the-person-acts-for
		 * @spec openspec/specs/registered-details/spec.md#requirement-a-resident-sees-their-own-brp-record-req-ird-001
		 */
		async loadRegisteredAddress() {
			const notes = this.portal?.blockNotes
			if (
				!(notesAsk(notes, 'address') || notesAsk(notes, 'bsn'))
				|| typeof this.api?.fetchRegisteredDetails !== 'function'
			) {
				return
			}
			const details = await this.api.fetchRegisteredDetails()
			this.registeredAddress = addressLine(details)
			this.registeredBsn = maskedBsn(details)
		},

		/**
		 * The component a collection block's display draws with, or null for
		 * the table (site-school-blocks).
		 *
		 * @param {string} display The block's display.
		 * @return {string|null} The component name.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
		 */
		displayComponent(display) {
			return (
				{
					rows: 'DateRows',
					bars: 'GradeBars',
					chips: 'MarkChips',
					availability: 'AvailabilityDays',
					pairs: 'RowPairs',
				}[display] || null
			)
		},

		/**
		 * Load every collection the page's blocks read, and the children's
		 * names when a table groups.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-10-07-collection-group-by-field/tasks.md#T3
		 */
		loadPage() {
			if (this.loader && this.currentPage) {
				this.loader.loadPage(this.currentPage, this.currentContribution)
				this.loadGroupLabels()
				this.loadRecordGroups()
			}
		},

		/**
		 * Load the rows that name the groups (the guardian's children), when
		 * a table on this page groups its rows.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-10-07-collection-group-by-field/tasks.md#T3
		 */
		loadGroupLabels() {
			const source = groupLabelCollection(this.currentContribution)
			const grouped = anyGrouped(
				this.blocks
					.filter((item) => item.kind === 'table')
					.map((item) => item.collection),
			)
			if (source && grouped && !this.store[source.id]) {
				this.loader.load(source)
			}
		},

		/**
		 * The groups of the guardian's children, when a news block on a record
		 * page narrows the news to one child's groups.
		 *
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-news-block-must-show-the-subjects-latest-news
		 */
		loadRecordGroups() {
			const groups = this.currentContribution?.guardianAudience?.groups
			const source = (this.currentContribution?.collections || []).find(
				(c) => c && c.id === groups?.collection,
			)
			const groupBound = (scope) => Boolean(scope && scope.recordGroupsField)
			const wanted =
				(this.recordPage && this.blocks.some((item) => item.kind === 'news'))
				|| this.blocks.some(
					(item) =>
						groupBound(item.block)
						|| groupBound(item.block?.next)
						|| (item.block?.sources || []).some(groupBound),
				)
			if (source && wanted && !this.store[source.id]) {
				this.loader.load(source)
			}
		},

		/**
		 * A block's rows, narrowed to the open record when it names a record field.
		 *
		 * @param {object} item The page block.
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-block-on-a-record-page-may-narrow-its-rows-to-the-open-record
		 */
		/**
		 * The loaded rows of the collection a counting note names, or null
		 * while they are unknown (no block of it on screen, loading, failed).
		 *
		 * @param {object} note The note.
		 * @return {Array<object>|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
		 */
		countedRowsOf(note) {
			if (!note?.counts) {
				return null
			}
			const item = this.visibleBlocks.find(
				(one) =>
					(one.collection?.id || one.block?.collection || '')
					=== note.collection,
			)
			if (!item || !item.collection) {
				return null
			}
			const loaded = this.loadedOf(item.collection)
			if (
				!loaded
				|| loaded.loading
				|| loaded.failed === true
				|| !Array.isArray(loaded.objects)
			) {
				return null
			}
			return this.rowsOf(item)
		},

		rowsOf(item) {
			const rows = narrowToRecord(
				this.loadedOf(item.collection).objects,
				item.block,
				this.activeRecord,
				this.scopeGroups,
			)
			return withLookups(
				rows,
				item.block?.lookups,
				this.store,
				this.activeRecord,
			)
		},

		/**
		 * The row a kpi block reads.
		 *
		 * @param {object} item The kpi block.
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-kpi-block-must-show-figure-cards-from-one-row
		 */
		kpiRow(item) {
			return pickRow(this.rowsOf(item), item.block.pick)
		},

		/**
		 * A calendar block's items.
		 *
		 * @param {object} item The calendar block.
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-calendar-block-must-show-dated-rows-as-a-list-and-a-month
		 */
		calendarOf(item) {
			// Only today, this week or this month when the block says so
			// (site-mijn-omgeving-components REQ-SMO-021).
			return itemsInRange(
				calendarItems(
					item.block,
					this.store,
					this.activeRecord,
					this.scopeGroups,
				),
				item.block.range,
				this.today || new Date(),
			)
		},

		/**
		 * `{today}`, `{nextTime}` and `{nextTitle}` of a text block on the open record.
		 *
		 * @param {object} block The text block.
		 * @return {Record<string, string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
		 */
		todayOf(block) {
			if (!block?.status && !block?.next) {
				return {}
			}
			return todayValues(
				this.activeRecord,
				block,
				{
					statusRows: block.status
						? this.loadedOf({ id: block.status.collection })
						: null,
					nextRows: block.next
						? narrowToRecord(
								this.loadedOf({ id: block.next.collection }).objects,
								block.next,
								this.activeRecord,
								this.scopeGroups,
							)
						: [],
				},
				this.today || new Date(),
				this.lang,
			)
		},

		/**
		 * The tone a text block with a `status` wears today (board
		 * wilgenboom/Detail: the green line), or ''.
		 *
		 * @param {object} item The template block.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
		 */
		toneOfTemplate(item) {
			return item.block?.status ? this.todayOf(item.block).todayTone || '' : ''
		},

		/**
		 * The sentences of a template block, filled from the open record.
		 *
		 * @param {object} item The template block.
		 * @return {Array<string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-be-filled-from-the-record-req-smo-027
		 */
		templateOf(item) {
			const collection = (this.currentContribution?.collections || []).find(
				(c) => c && c.id === this.recordPage?.collection,
			)
			const record = this.activeRecord
				? { ...this.activeRecord, ...this.todayOf(item.block) }
				: this.activeRecord
			return fillTemplate(item.block.template, record, {
				whenEmpty: item.block.whenEmpty || {},
				fields: Array.isArray(collection?.fields)
					? [...collection.fields, ...TODAY_FIELDS]
					: null,
				locale: this.lang,
				marks: Array.isArray(item.block.marks) ? item.block.marks : [],
				months: Array.isArray(item.block.months) ? item.block.months : [],
			})
		},

		/**
		 * A cta block with `{title}` in its label filled with the open
		 * record's title; an action block with the page's own title, so the
		 * form does not print the heading the page already printed.
		 *
		 * @param {object} block The block.
		 * @return {object}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-on-a-page-of-its-own-does-not-repeat-the-page-title-req-eaf-004
		 * @spec openspec/changes/head-opens-behind-button/specs/portal-contribution-contract/spec.md#requirement-a-behind-button-form-whose-action-the-page-head-carries-draws-no-button-of-its-own
		 */
		withTitle(block) {
			if (block?.type === 'action') {
				return {
					...block,
					pageTitle: (this.entry && this.entry.label) || '',
					// The page head's button opens a form kept behind a
					// button, so the block draws no button of its own.
					...(headOpensBehindButton(block, this.pageHeadActions)
						? { headOpens: true }
						: {}),
				}
			}
			if (block?.type !== 'cta') {
				return block
			}
			// A cta with `withRecord` on a record page carries the open record,
			// for an action that creates something about it
			// (case-actions-on-the-case-page).
			const recordBlock =
				block.withRecord === true && this.recordId
					? { ...block, record: String(this.recordId) }
					: block
			// A head button opens this call to action, so it draws no button
			// of its own (board rijkshuisstijl/PtCase).
			const withRecord = this.ownHeadButtons.some(
				(button) => button.action === String(block.action || ''),
			)
				? { ...recordBlock, headOpens: true }
				: recordBlock
			if (!/\{\w+\}/.test(String(block.label || ''))) {
				return withRecord
			}
			return { ...withRecord, label: recordLabel(block, this.labelRecord) }
		},

		/**
		 * The detail card's collection without what the head runs.
		 *
		 * @param {object} collection The detail card's collection.
		 * @param {string} headCollection The open record's collection id.
		 * @param {Array<string>} headActions The attached actions the head runs.
		 * @return {object} The collection to draw.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		withoutHeadActions(collection, headCollection, headActions) {
			return withoutHeadActions(collection, headCollection, headActions)
		},

		/**
		 * Open the call to action a head button names, in its place on the
		 * page, under the button's label and with its preset.
		 *
		 * @param {object} button The head button.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		openFromHead(button) {
			if (button.row) {
				const action = this.headRowActions.find(
					(one) => String(one.id) === button.action,
				)
				if (action) {
					this.runFromHead(button, action)
				}
				return
			}
			this.headPick = {
				key: button.key,
				action: button.action,
				label: button.label,
				preset: button.preset,
				n: (this.headPick?.n || 0) + 1,
			}
		},

		/**
		 * A head button's row action on the open record: an endpoint action or
		 * an update that asks input opens its step under the head, a
		 * transition without fields runs at once.
		 *
		 * @param {object} button The head button.
		 * @param {object} action The resolved row action.
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		async runFromHead(button, action) {
			const row = this.activeRecord
			const endpoint = isEndpointRowAction(action) || Boolean(action.actionApp)
			if (endpoint || (action.type === 'update' && asksInput(action))) {
				this.pending = {
					collectionId: this.headRecordCollection?.id || '',
					index: -1,
					action: headStepAction(button, action),
					row,
					dialog: endpoint ? dialogFor(action) : 'form',
					fromHead: button.key,
				}
				return
			}
			if (!this.loader) {
				return
			}
			await this.loader.transition(action, row, this.headRecordCollection)
		},

		/**
		 * Focus a record-head button once the page has redrawn.
		 *
		 * @param {string} key The button's key.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		focusHeadButton(key) {
			this.$nextTick(() => {
				const ref = this.$refs[`headButton-${key}`]
				const button = Array.isArray(ref) ? ref[0] : ref
				button?.focus?.()
			})
		},

		/**
		 * A head button's step closed: focus goes back to its button.
		 *
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		headRowClosed() {
			const key = this.pending?.fromHead
			this.pending = null
			if (!key) {
				return
			}
			this.focusHeadButton(key)
		},

		/**
		 * A note's button opens a call to action a head button opens too;
		 * without such a button on the page the note draws no button.
		 *
		 * @param {object} note The note.
		 * @return {object} The note, its action kept only when it can open.
		 */
		withOpenableAction(note) {
			if (
				!note?.action
				|| noteActionOpens(note.action, this.noteActionTargets) !== ''
			) {
				return note
			}
			return { ...note, action: '' }
		},

		/**
		 * A note's button opens the call to action its action names, as the
		 * head button for that action does (board kvk/PtStatus "Vraag
		 * stellen" under "Behandeld door").
		 *
		 * A note's preset fills in its fields ("Meld een storing" opens the
		 * request as an outage).
		 *
		 * A page head button with `fromRow` opens the row action it names on the
		 * first row in that state (board commonground/PtCredentials "Bekijk wat
		 * klaarstaat").
		 *
		 * @param {string} action The action.
		 * @param {object|null} preset The fields the note fills in, or null.
		 * @param {object|null} headButton The page head button pressed, or null.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-person
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
		 * @spec openspec/changes/head-button-opens-a-row-action/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-row-action-on-the-first-row-that-matches
		 */
		openFromAction(action, preset = null, headButton = null) {
			const button = this.ownHeadButtons.find((one) => one.action === action)
			if (button) {
				this.openFromHead(preset ? { ...button, preset } : button)
				return
			}
			const target = headRowActionTarget(
				{
					parts: this.parts,
					rowsOf: (item) => this.countedRowsOf({ collection: item.collection?.id || '', counts: true }),
				},
				headButton,
			)
			if (target) {
				this.onRowAction(target.item, target.action, target.row)
				return
			}
			// The page head's 'Exporteren' downloads the page's table (board
			// conduction/PtTickets).
			if (action === EXPORT_ACTION) {
				const table = exportableTable(this.parts)
				if (table) {
					this.exportTable(table)
				}
				return
			}
			// An action block that keeps this form behind its button opens it
			// (board conduction/PtTickets "Meld een storing" opens "Nieuw ticket").
			if (noteActionOpens(action, this.noteActionTargets) === 'form') {
				this.headPick = {
					key: '',
					action,
					label: '',
					...(preset ? { preset } : {}),
					n: (this.headPick?.n || 0) + 1,
				}
				return
			}
			// Else what the case screen offers ("intrekken" inside "Uw rechten").
			const offered = this.caseOffers?.[action]
			if (typeof offered === 'function') {
				offered()
			}
		},

		/**
		 * The case page's "Ask for an explanation" opens the messages block's
		 * ask form with the explanation request filled in.
		 *
		 * @param {{message: string}} payload The prefilled message.
		 * @return {void}
		 * @spec openspec/changes/resident-case-page-owns-its-log/specs/citizen-case-documents/spec.md#scenario-the-timeline-and-the-deadline
		 */
		askForExplanation({ message }) {
			const items = (this.parts || []).flatMap((part) => part.items || [])
			const ask = items.find(
				(item) => item.kind === 'messages' && item.action && item.block?.askAction,
			)
			if (!ask) {
				return
			}
			const fields = ask.action.fields || []
			const field = fields.find((name) => name !== ask.action.recordField) || ''
			this.headPick = {
				key: '',
				action: String(ask.block.askAction),
				label: '',
				...(field && message ? { preset: { [field]: message } } : {}),
				n: (this.headPick?.n || 0) + 1,
			}
		},

		/**
		 * What a call to action opens with: the head button that named its
		 * action, or null.
		 *
		 * @param {object} item The cta item.
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		openingFor(item) {
			return this.headPick
				&& this.headPick.action === String(item.block?.action || '')
				? this.headPick
				: null
		},

		/**
		 * A form a head button opened is closed: the focus goes back to that
		 * button.
		 *
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		headFormClosed() {
			const key = this.headPick?.key
			this.headPick = null
			if (!key) {
				return
			}
			this.focusHeadButton(key)
		},

		/**
		 * The tiles of a run of page and route ctas: label and route.
		 *
		 * @param {object} item The tiles item.
		 * @return {Array<{key: string, label: string, route: string, block: object}>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
		 */
		tilesOf(item) {
			const inbox = routeForNav({ special: 'inbox' })
			const unread = this.unreadMessages
			return item.tiles
				.map((block, i) => {
					const target = this.tileTarget(block)
					// The tile that opens the inbox carries its unread count (board kvk/PtHome).
					const count = target.route === inbox && unread > 0 ? unread : 0
					return {
						key: `${item.index}:${i}`,
						label: recordLabel(block, this.labelRecord),
						route: target.route,
						carriesRecord: target.carriesRecord,
						count,
						countLabel:
							count > 0 ? this.tr('{count} unread', { count }) : '',
						block,
					}
				})
				.filter((tile) => tile.route !== '')
		},

		/**
		 * Where a tile goes: the page's route, with the open record chosen
		 * when the tile says `withRecord` and the page is a record page; else
		 * the declared route.
		 *
		 * `carriesRecord` says whether the record is IN the route. It decides
		 * whether the open record is also kept in storage on the way out: a
		 * route that already names the record must not be, because the shell
		 * reads a kept record BACK (`followAccountRoute` → `openRecordEntry`)
		 * and replaces the route with the page that LISTS the collection,
		 * which on a family page is the page the tile sits on. Measured on
		 * :8090: the tile's href was right and the address never moved.
		 *
		 * @param {object} block The cta block.
		 * @return {{route: string, carriesRecord: boolean}} The target, route
		 *         '' when the page is not offered.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
		 */
		tileTarget(block) {
			if (block.route) {
				return { route: block.route, carriesRecord: false }
			}
			const app = this.currentContribution?.app || ''
			const entry = (this.nav || []).find(
				(candidate) =>
					candidate.contribution?.app === app
					&& candidate.page?.id === block.page,
			)
			if (!entry) {
				return { route: '', carriesRecord: false }
			}
			const route = routeForNav(entry)
			const recordPage = entry.page.record || entry.page.records
			if (
				block.withRecord
				&& this.recordId
				&& recordPage
				&& recordPage.collection === this.recordPage?.collection
			) {
				return {
					route: `${route}/${encodeURIComponent(this.recordId)}`,
					carriesRecord: true,
				}
			}
			return { route, carriesRecord: false }
		},

		/**
		 * Where a tile goes. Kept for readers (and tests) that want the route
		 * alone.
		 *
		 * @param {object} block The cta block.
		 * @return {string} The route, or '' when the page is not offered.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
		 */
		tileRoute(block) {
			return this.tileTarget(block).route
		},

		/**
		 * Open a tile; with `withRecord` the open record is kept for the page
		 * that shows its collection, as a record link would.
		 *
		 * @param {object} tile The tile.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
		 */
		openTile(tile) {
			if (
				tile.block.withRecord
				&& tile.carriesRecord !== true
				&& this.recordId
				&& this.recordPage
			) {
				// Only when the route cannot name the record itself: the page
				// shows the collection as a list, so it has to be told which
				// record to open. A route that names it must not be kept as
				// well, or the shell reads the kept record back and sends the
				// resident to the listing page instead (see tileTarget()).
				keepRecordToOpen(tabStore(), {
					app: this.currentContribution?.app || '',
					collection: this.recordPage.collection,
					id: this.recordId,
				})
			}
			this.keepMessageTarget(tile.block)
			this.$emit('navigate', tile.route)
		},

		/**
		 * A cta with `messageTo` keeps the open record and the staff member
		 * its field names, so the messages page opens its form for them.
		 *
		 * @param {object} block The cta block.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-message-button-opens-the-form-with-its-teacher-chosen
		 */
		keepMessageTarget(block) {
			if (!block.messageTo || !this.recordId) {
				return
			}
			keepMessageTo(tabStore(), {
				recordRef: String(this.recordId),
				staffRef: String(this.activeRecord?.[block.messageTo] ?? ''),
			})
		},

		/**
		 * The sentence a detail block wrote for no record, in the page
		 * language, or '' (board conduction/PtHome 'Je omgeving').
		 *
		 * @param {object} item The detail block.
		 * @return {string} The sentence, or ''.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
		 */
		detailEmptyText(item) {
			return blockEmptyText(item.block, this.locale)
		},

		/**
		 * The collection a detail block draws, with the block's own words per
		 * value (board conduction/PtTicket reads the priority as P2).
		 *
		 * @param {object} item The detail block.
		 * @return {object} The collection.
		 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-name-its-own-words-per-value
		 */
		detailCollectionOf(item) {
			return valueLabelsWorded(item.collection, item.block.valueLabels)
		},

		/**
		 * The collection a block drawn as pairs, rows, bars or chips reads its
		 * columns from: the facts the block picks, with its own words per value
		 * (board conduction/PtEnvironment: Nextcloud, Host, Pakket, Klant sinds).
		 *
		 * @param {object} item The block.
		 * @return {object} The collection.
		 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-pairs-block-may-pick-its-own-facts
		 */
		displayCollectionOf(item) {
			return blockCollectionOf({
				collection: item.collection,
				block: item.block,
				locale: this.lang,
			})
		},

		/**
		 * The collection a table block draws, with the columns the block picks
		 * and the block's own words per value.
		 *
		 * @param {object} item The table block.
		 * @return {object} The collection.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-pick-its-columns
		 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
		 */
		tableCollectionOf(item) {
			// An overview block keeps its headings per language: read them first.
			const picked = blockCollectionOf({
				collection: item.collection,
				block: item.block,
				locale: this.lang,
			})
			const text = blockEmptyText(item.block, this.locale)
			const shown = text ? { ...picked, empty: { text } } : picked
			// The tabs' counted line stands for the collection's own lead, so
			// the count is said once (board conduction/PtTickets).
			// The foot line's total stands for the collection's own sums, so a
			// total is said once (board commonground/PtInvoices).
			const footed = withoutSumsTheFootSays(shown, item.block.foot)
			// A block's own lead stands for the collection's (board
			// conduction/PtHome "Open tickets").
			const own = blockLead(item.block, this.locale)
			const summed = own ? { ...footed, lead: own } : footed
			if (item.block.tabs && this.tabsLineOf(item) !== '') {
				const { lead, ...rest } = summed
				return rest
			}
			return summed
		},

		/**
		 * The rows of a table in its chosen tab that hold the search and the
		 * chosen filters, before its order and its limit.
		 *
		 * @param {object} item The table block.
		 * @return {Array<object>} The rows.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
		 */
		tableRowsChosen(item) {
			const matched = rowsMatching(
				rowsInTab(
					item.block.tabs,
					rowsWhere(item.block.where, this.rowsOf(item)),
					this.chosenTabs[item.index],
				),
				item.block.search ? this.searchQueries[item.index] || '' : '',
			)
			return rowsChosen(matched, {
				filters: item.block.filters,
				chosen: chosenWithPressed({
					filters: item.block.filters,
					chosen: this.chosenFilters[item.index],
					session: this.session,
				}),
			})
		},

		/**
		 * Whether a table draws its own export button: not when the page
		 * head carries 'Exporteren' already.
		 *
		 * @param {object} item The table block.
		 * @param {Array<string>} actions The head's button actions.
		 * @return {boolean} Whether the button stands over the table.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows
		 */
		exportOverTable(item, actions) {
			return exportOverTable(item, actions)
		},

		/**
		 * Downloads the rows a table holds for the chosen tab, search and
		 * filters, all of them and in its order, as CSV with the table's
		 * columns and its words for each cell.
		 *
		 * @param {object} item The table block.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows
		 */
		exportTable(item) {
			const rows = sortRows(
				this.tableRowsChosen(item),
				listOrder(item.block, item.collection),
			)
			const collection = this.tableCollectionOf(item)
			const options = { locale: this.lang, t: this.tr }
			const csv = tableCsv(rows, {
				// An open column is a button, not data: the export leaves it out.
				columns: deriveColumns(collection, rows).filter(
					(column) => column.render !== 'open',
				),
				cellText: (row, column) =>
					formatCell(columnValue(row, column), column.render, {
						...options,
						valueLabels: column.valueLabels,
					}),
			})
			const url = URL.createObjectURL(
				new Blob([csv], { type: 'text/csv;charset=utf-8' }),
			)
			const link = document.createElement('a')
			link.href = url
			link.download = csvFileName(item.block.label || collection?.label || '')
			link.click()
			URL.revokeObjectURL(url)
		},

		/**
		 * The rows a table shows: in its declared order, at most its limit
		 * until the resident asks for the rest.
		 *
		 * @param {object} item The table block.
		 * @return {{rows: Array<object>, more: boolean}}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-use-the-tasks-inbox-cases-steps-documents-and-timeline-blocks-req-smo-021
		 */
		tableWindow(item) {
			const sort = listOrder(item.block, item.collection)
			const rows = this.tableRowsChosen(item)
			if (this.expanded[item.index]) {
				return {
					// Without the rows a highlight already shows (collection-skip).
					rows: skipRows(sortRows(rows, sort), item.block),
					more: false,
				}
			}
			if (item.block.paging) {
				return pageOfRows(
					skipRows(sortRows(rows, sort), item.block),
					item.block.paging,
					this.chosenPages[item.index],
				)
			}
			return windowRows(rows, { ...item.block, sort })
		},

		/**
		 * Show another page of a paged table.
		 *
		 * @param {object} item The table block.
		 * @param {number} page The page, 1 the first.
		 * @return {void}
		 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
		 */
		choosePage(item, page) {
			this.chosenPages = { ...this.chosenPages, [item.index]: page }
		},

		/**
		 * A table's tabs with the number of rows in each.
		 *
		 * @param {object} item The table block.
		 * @return {Array<object>}
		 */
		tabsOf(item) {
			return tabCounts(item.block.tabs, this.rowsOf(item))
		},

		/**
		 * The foot line under a table: its sentence and its total, counting
		 * the rows it shows against the rows its tab, search and filters hold.
		 *
		 * @param {object} item The table block.
		 * @return {{sentence: string, sumLabel: string, total: string}} The parts.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
		 */
		footOf(item) {
			return footLine(item.block.foot, {
				shown: this.tableWindow(item).rows,
				all: this.tableRowsChosen(item),
				locale: this.lang,
			})
		},

		/**
		 * The year download a table's foot offers, or null.
		 *
		 * @param {object} item The table block.
		 * @return {{label: string, year: string}|null}
		 * @spec openspec/changes/client-support-contract/tasks.md#task-7
		 */
		yearDownloadOf(item) {
			return footDownload(item.block.foot, { all: this.tableRowsChosen(item) })
		},

		/**
		 * The cost per month a table's foot shows, or null.
		 *
		 * @param {object} item The table block.
		 * @return {{label: string, year: string, months: Array<object>}|null}
		 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
		 */
		monthsOf(item) {
			return footMonths(item.block.foot, {
				all: this.tableRowsChosen(item),
				locale: this.lang,
			})
		},

		/**
		 * The counted line a table's tabs write over themselves, or ''.
		 *
		 * @param {object} item The table block.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-tabs-may-write-a-counted-line-over-a-table
		 */
		tabsLineOf(item) {
			return tabsLine(this.tabsOf(item), {
				clear: item.block.tabs.clear,
				field: item.block.tabs.field,
				rows: this.rowsOf(item),
			})
		},

		/**
		 * The id of the tab a table shows.
		 *
		 * @param {object} item The table block.
		 * @return {string}
		 */
		tabOf(item) {
			return activeTab(item.block.tabs, this.chosenTabs[item.index])
		},

		/**
		 * Show the rows of a table that match what the resident typed, from
		 * its first rows.
		 *
		 * @param {object} item The table block.
		 * @param {string} query What the resident typed.
		 * @return {void}
		 */
		searchTable(item, query) {
			this.searchQueries = {
				...this.searchQueries,
				[item.index]: String(query || ''),
			}
			this.expanded = { ...this.expanded, [item.index]: false }
			this.chosenPages = { ...this.chosenPages, [item.index]: 1 }
		},

		/**
		 * Show another tab of a table, from its first rows.
		 *
		 * @param {object} item The table block.
		 * @param {string} id The tab's id.
		 * @return {void}
		 */
		chooseTab(item, id) {
			this.chosenTabs = { ...this.chosenTabs, [item.index]: id }
			this.expanded = { ...this.expanded, [item.index]: false }
			this.chosenPages = { ...this.chosenPages, [item.index]: 1 }
		},

		/**
		 * The route of the page that shows a collection whole, when that is
		 * another page than this one; '' otherwise.
		 *
		 * @param {object} item The table block.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-use-the-tasks-inbox-cases-steps-documents-and-timeline-blocks-req-smo-021
		 */
		allRouteOf(item) {
			const others = (this.nav || []).filter(
				(candidate) => candidate.key !== this.entry?.key,
			)
			const key = navKeyFor(others, {
				app: this.currentContribution?.app || '',
				collection: item.collection.id,
			})
			const entry = others.find((candidate) => candidate.key === key)
			return entry ? routeForNav(entry) : ''
		},

		/**
		 * @param {object} item The table block.
		 * @return {string} "Bekijk alle cijfers".
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-use-the-tasks-inbox-cases-steps-documents-and-timeline-blocks-req-smo-021
		 */
		seeAll(item) {
			const label = String(item.collection.label || '')
			return this.tr('See all {label}', {
				label: label.charAt(0).toLocaleLowerCase() + label.slice(1),
			})
		},

		/**
		 * @param {string} route An in-site route.
		 * @return {string} Its real address.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-use-the-tasks-inbox-cases-steps-documents-and-timeline-blocks-req-smo-021
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		calendarLoading(item) {
			return (item.block.sources || []).some(
				(source) => this.loadedOf({ id: source.collection }).loading,
			)
		},

		/**
		 * The row a detail block shows: on a record page the open record for
		 * the record collection, else the row picked in that table.
		 *
		 * @param {object} item The detail block.
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-may-be-the-record-page-of-a-collection
		 */
		detailRow(item) {
			if (
				this.recordPage
				&& item.collection.id === this.recordPage.collection
			) {
				return this.activeRecord
			}
			return this.selectedOf(item.collection)
		},

		/**
		 * The row picked in a collection's table, else the row a detail block
		 * on this page opens on (`opensRow`, blockLayout), else null.
		 *
		 * @param {object} collection The collection.
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
		 */
		selectedOf(collection) {
			const id = collection?.id
			if (this.selected[id]) {
				return this.selected[id]
			}
			if (this.recordPage && this.recordPage.collection === id) {
				return null
			}
			const detail = this.blocks.find(
				(item) =>
					item.kind === 'detail'
					&& item.collection?.id === id
					&& item.block?.opensRow,
			)
			return detail
				? openingRow(detail.block, this.loadedOf(detail.collection).objects)
				: null
		},

		/**
		 * Back to the list of a record page.
		 *
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-may-be-the-record-page-of-a-collection
		 */
		closeRecord() {
			if (this.recordPage) {
				this.selected = {
					...this.selected,
					[this.recordPage.collection]: null,
				}
			}
		},

		/**
		 * A collection's intro, or '' when it has none.
		 *
		 * @param {object} collection The contributed collection.
		 * @return {string}
		 *
		 * @spec openspec/changes/archive/2026-10-30-collection-intro/tasks.md#t2
		 */
		introOf(collection) {
			return introOf(collection)
		},

		/**
		 * A table block's rows in groups, or [] to render it as one table.
		 *
		 * @param {object} item The page block.
		 * @return {Array<{value: string, label: string, rows: Array<object>}>}
		 *
		 * @spec openspec/changes/archive/2026-10-07-collection-group-by-field/tasks.md#T3
		 * @spec openspec/changes/collection-group-order/tasks.md#T1
		 */
		groupsOf(item) {
			if (this.activeRecord && item.block?.recordField) {
				// One record's rows need no heading per record.
				return []
			}
			const source = groupLabelCollection(this.currentContribution)
			return groupRows(
				sortRows(
					this.loadedOf(item.collection).objects,
					listOrder(item.block, item.collection),
				),
				groupFieldOf(item.collection),
				source ? this.store[source.id]?.objects || [] : [],
				groupOrderOf(item.collection),
			)
		},

		/**
		 * The id of one group's heading, which labels that group's table.
		 *
		 * @param {object} item The page block.
		 * @param {object} group The group.
		 * @return {string}
		 *
		 * @spec openspec/changes/archive/2026-10-07-collection-group-by-field/tasks.md#T3
		 */
		groupHeadingId(item, group) {
			return `${this.headingId(item)}-group-${group.value ? group.value.replace(/[^A-Za-z0-9_-]/g, '') : 'rest'}`
		},

		/**
		 * Read one collection again, after its read failed.
		 *
		 * @param {object} collection The collection.
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-loading-and-empty-states-must-say-what-is-happening-req-smo-009
		 */
		reload(collection) {
			this.loader?.load(collection)
		},

		/**
		 * The block one record of an each-record documents block draws.
		 *
		 * @param {object} block The documents block.
		 * @param {object} row One row of its collection.
		 * @return {object}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-documents-block-for-each-record-shows-one-group-per-record
		 */
		eachRecordBlockOf(block, row) {
			return eachRecordBlock(block, row)
		},

		/**
		 * The rows a `together` documents block lists the papers of.
		 *
		 * @param {object} item The page item.
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
		 */
		togetherRowsOf(item) {
			return togetherRows(item.block, this.loadedOf(item.collection).objects)
		},

		/**
		 * @param {object} row A row.
		 * @return {string} Its id.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-documents-block-for-each-record-shows-one-group-per-record
		 */
		eachRowKey(row) {
			return rowIdOf(row) || ''
		},

		loadedOf(collection) {
			return (
				this.store[collection.id] || {
					loading: !this.initialData,
					objects: [],
				}
			)
		},

		headingId(item) {
			return `pq-collection-${item.index}-${item.collection.id}`
		},

		/**
		 * Whether a collection shows its own heading: it has a label, and
		 * the label is not the page title the shell already shows as h1.
		 *
		 * @param {object} item The page block.
		 * @return {boolean}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
		 */
		showsHeading(item) {
			const label = this.headingOf(item)
			// Nor when the portal leaves it out (blockLayout `heading: false`,
			// board conduction/PtTickets: the tabs stand under the page title),
			// nor when it repeats the app's own name of a page the portal renamed.
			return (
				item.block.heading !== false
				&& label !== ''
				&& label !== (this.entry && this.entry.label)
				&& label !== (this.entry && this.entry.appLabel)
			)
		},

		/**
		 * A collection block's heading: the block's own `label` ("Laatste
		 * cijfers"), else the collection's (collection-block-label).
		 *
		 * @param {object} item The page item.
		 * @return {string} The heading, or ''.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-keeps-its-own-heading
		 */
		headingOf(item) {
			return String(item.block?.label || item.collection?.label || '')
		},

		/**
		 * The id of the heading that names a collection's table: its own,
		 * else the shell's page title, else none.
		 *
		 * @param {object} item The page block.
		 * @return {string} The id, or ''.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
		 */
		labelOf(item) {
			if (this.showsHeading(item)) {
				return this.headingId(item)
			}
			return item.collection.label ? 'site-account-title' : ''
		},

		offers(action, row) {
			return offersRowAction(action, row)
		},

		/**
		 * What every table of a collection block gets, grouped or not: the
		 * collection, its loading state and selection, the row actions, the
		 * translator, how the rows draw, and what a select or a row action
		 * does. The rows and the heading that names them differ per table.
		 *
		 * @param {object} item The page block.
		 * @return {object} The props and listeners.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
		 */
		tableBinding(item) {
			return {
				collection: this.tableCollectionOf(item),
				loading: this.loadedOf(item.collection).loading,
				selectable: true,
				selectedRow: this.selectedOf(item.collection),
				rowActions: this.buttonActionsOf(item),
				offers: this.offers,
				busyRow: this.busyRow,
				t: this.tr,
				locale: this.lang,
				rowsLayout: this.listLayoutOf(item),
				cellLine: this.cellLineOf(item),
				tiles: item.block.display === 'tiles',
				onSelect: (row) => this.select(item.collection, row),
				onRowAction: (action, row) => this.onRowAction(item, action, row),
			}
		},

		/**
		 * The row actions a dated-rows block draws on its rows, with where a
		 * click goes, and on a record page's list the row that opens its
		 * record; nothing for bars and chips.
		 *
		 * @param {object} item The page block.
		 * @return {object} Props and the listener for the display component.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-its-day-and-offer-its-row-actions
		 */
		/**
		 * The portal's closing line for a detail card's action card, or ''.
		 *
		 * @param {object} item The resolved block.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
		 */
		actionNoteOf(item) {
			return actionNoteFor(
				this.portal?.blockNotes,
				{
					app: this.currentContribution?.app || '',
					collection: item.collection?.id || '',
				},
				this.lang,
			)
		},

		/**
		 * The portal's note under a collection block, in the page language, or null.
		 *
		 * @param {object} item The resolved block.
		 * @return {object|null} `{title, text, label, route}`.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
		 */
		blockNoteOf(item) {
			return this.blockNotesOf(item)[0] || null
		},

		/**
		 * Every note the portal places at a collection block, in the page
		 * language and the portal's order, each counted over the block's rows
		 * and, with `fromRow`, filled from the first row that matches; a note
		 * with nothing to show yet is left out.
		 *
		 * @param {object} item The resolved block.
		 * @return {Array<object>} The notes.
		 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
		 */
		blockNotesOf(item) {
			const rows = () =>
				this.countedRowsOf({ collection: item.collection?.id || '', counts: true })
			return blockNotesFor(
				this.portal?.blockNotes,
				{
					app: this.currentContribution?.app || '',
					collection: item.collection?.id || '',
					type: item.block?.type || '',
					locale: this.lang,
				},
			)
				// The list's notes-only slot on an open record keeps only the notes
				// that speak of that record: filled from it, or filled from a row but
				// shown for its states ("Nog één gegeven staat klaar").
				.filter((note) => item.kind !== 'recordNotes' || speaksOfTheOpenRecord(note))
				// A note counting its block's rows draws only once they are known.
				.map((note) =>
					noteWithCounts(note, this.countedRowsOf(note), new Date(), this.lang),
				)
				// A note filled from the first row that matches ("Staat klaar").
				.map((note) => (note?.fromRow ? this.noteFromRow(note, rows()) : note))
				// A note filled from the open record, in its states only ("Opgeslagen en bevestigd").
				.map((note) => (note?.fromRecord && !note.fromRow ? this.noteFromOpenRecord(note) : note))
				// Cards split their lines into rows, as an aside note's do.
				.map((note) =>
					note?.display === 'cards'
						? noteForRecord(note, null, { locale: this.lang })
						: note,
				)
				.filter((note) => note !== null)
		},

		/**
		 * The key of a note's log in `handoverLogs`.
		 *
		 * @param {object} item The resolved block.
		 * @param {object} note The note.
		 * @return {string} The key.
		 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
		 */
		logKey(item, note) {
			return `${item.collection?.id || ''}:${note.log?.action || ''}`
		},

		/**
		 * The row actions of a block that show as buttons: not the one a note
		 * of the block reads as its log.
		 *
		 * @param {object} item The resolved block.
		 * @return {Array<object>} The actions.
		 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
		 */
		buttonActionsOf(item) {
			return buttonActionsOf(item.tableActions, this.blockNotesOf(item))
		},

		/**
		 * The log a note asks for as a job, or nothing: the block's rows are
		 * known, the block offers the action and it is not sensitive.
		 *
		 * @param {object} item The resolved block.
		 * @param {object} note The note.
		 * @return {Array<object>} Zero or one job.
		 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
		 */
		logJobOf(item, note) {
			const log = logOf(note, item.tableActions)
			const rows = this.countedRowsOf({
				collection: item.collection?.id || '',
				counts: true,
			})
			if (!log || !item.collection || !Array.isArray(rows)) {
				return []
			}
			const ids = rowIdsFor(rows, log.rowField)
			return [
				{
					key: this.logKey(item, note),
					collection: item.collection,
					action: log.action,
					ids,
					signature: ids.join(','),
				},
			]
		},

		/**
		 * Read one note's log once per set of rows: one call per row, merged.
		 *
		 * @param {object} job The job from `logJobs`.
		 * @return {Promise<void>}
		 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
		 */
		async readHandoverLog(job) {
			if (!this.api || this.handoverLogSignatures[job.key] === job.signature) {
				return
			}
			this.handoverLogSignatures = {
				...this.handoverLogSignatures,
				[job.key]: job.signature,
			}
			const lines = await readLog(
				(id) =>
					this.api.forwardRowAction(job.collection, id, job.action, {}),
				job.ids,
			)
			this.handoverLogs[job.key] = lines
		},

		/**
		 * A note above or under a block filled from the open record, drawn only
		 * for the states its `whenRecord` names; null without an open record.
		 *
		 * @param {object} note The note in the page language.
		 * @return {object|null} The note.
		 * @spec openspec/changes/credential-done-step/specs/portal-contribution-contract/spec.md#requirement-a-main-column-note-may-be-filled-from-the-open-record-and-shown-for-some-of-its-states
		 */
		noteFromOpenRecord(note) {
			return noteForRecord(note, this.activeRecord, { locale: this.lang })
		},

		/**
		 * A note filled from the first of the rows that matches, carrying that
		 * row so its button can open the row's action; null without one.
		 *
		 * @param {object} note The note in the page language.
		 * @param {Array<object>|null} rows The block's rows, or null when unknown.
		 * @return {object|null} The note.
		 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
		 */
		noteFromRow(note, rows) {
			// `whenRecord` speaks of the open record, not the row the note is
			// filled from ("Nog één gegeven staat klaar" on a confirmed handover).
			if (note.whenRecord) {
				if (!this.activeRecord || !recordMatches(note, this.activeRecord)) {
					return null
				}
				note = { ...note, whenRecord: undefined }
			}
			const row = firstRowFor(note, rows)
			const filled = noteForRecord(note, row, { locale: this.lang })
			return filled ? { ...filled, row } : null
		},

		/**
		 * Open the row action a note's button names, for the row the note was
		 * filled from (board commonground/PtCredentials "Bekijk de API-sleutel"),
		 * as the row's own button would; nothing when the block offers no such
		 * row action.
		 *
		 * @param {object} item The resolved table block.
		 * @param {object} note The note.
		 * @param {string} name The action the button names.
		 * @return {void}
		 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
		 */
		openNoteRowAction(item, note, name) {
			const action = (item.tableActions || []).find(
				(one) => String(one?.id || '') === String(name || ''),
			)
			if (action && note?.row) {
				this.onRowAction(item, action, note.row)
			}
		},

		/**
		 * The portal's notes above a collection block (`at: top`).
		 *
		 * @param {object} item The resolved block.
		 * @return {Array<object>} The notes.
		 * @spec openspec/changes/block-note-above-its-block/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-above-a-contributed-block
		 */
		blockNotesAbove(item) {
			return this.blockNotesOf(item).filter((note) => noteStandsAbove(note))
		},

		/**
		 * The portal's note under a collection block, where every block note
		 * stood before `at`, or null.
		 *
		 * @param {object} item The resolved block.
		 * @return {object|null} The note.
		 * @spec openspec/changes/block-note-above-its-block/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-above-a-contributed-block
		 */
		blockNoteUnder(item) {
			return (
				this.blockNotesOf(item).find(
					(note) =>
						!noteStandsAbove(note)
						&& !(noteSitsInCard(note) && this.drawsNoteInCard(item)),
				) || null
			)
		},

		/**
		 * The portal's note drawn inside a block's card, after its rows
		 * (`in: card`), or null without one.
		 *
		 * @param {object} item The resolved block.
		 * @return {object|null} The note.
		 * @spec openspec/changes/block-note-in-its-card/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-note-inside-its-blocks-card
		 */
		blockNoteInCard(item) {
			if (!this.drawsNoteInCard(item)) {
				return null
			}
			return this.blockNotesOf(item).find((note) => noteSitsInCard(note)) || null
		},

		/**
		 * Whether a block draws a note inside its own card: only the pairs
		 * display has room for one; under any other block the note stands
		 * under it.
		 *
		 * @param {object} item The resolved block.
		 * @return {boolean} Whether it does.
		 */
		drawsNoteInCard(item) {
			return item.kind === 'table' && item.block?.display === 'pairs'
		},

		/**
		 * How a table's rows read when the portal draws it as a list or as
		 * tiles, or null for the table (zuidwaard/PtInvoices: Al je facturen
		 * aside; commonground/PtStart: Gezondheid van je omgeving).
		 *
		 * @param {object} item The resolved block.
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-table-as-a-list
		 */
		listLayoutOf(item) {
			const rows = item.block?.rows
			// A declared overview block keeps its translations; a blockLayout
			// entry arrives with them merged, so reading them again is a no-op.
			if (!['list', 'tiles', 'nextStep'].includes(item.block?.display)) {
				return null
			}
			return rowsIn(rows, this.lang)
		},

		/**
		 * The value a table's choice filter keeps, '' for every row.
		 *
		 * @param {object} item The table block.
		 * @param {string} field The filter's field.
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
		 */
		chosenOf(item, field) {
			return (
				chosenWithPressed({
					filters: item.block.filters,
					chosen: this.chosenFilters[item.index],
					session: this.session,
				})[field] || ''
			)
		},

		/**
		 * Keep the rows with this value in a filter's field ('' keeps every row).
		 *
		 * @param {object} item The table block.
		 * @param {string} field The filter's field.
		 * @param {string} value The chosen value.
		 * @return {void}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
		 */
		chooseFilter(item, field, value) {
			this.chosenFilters = {
				...this.chosenFilters,
				[item.index]: { ...this.chosenFilters[item.index], [field]: value },
			}
			this.chosenPages = { ...this.chosenPages, [item.index]: 1 }
		},

		/**
		 * Press or release a `mine` chip: keep the rows that name the
		 * signed-in person in its field, or every row again.
		 *
		 * @param {object} item The table block.
		 * @param {string} field The chip's field.
		 * @return {void}
		 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-choice-filter-may-be-a-chip-for-the-signed-in-persons-own-rows
		 */
		pressMine(item, field) {
			this.chooseFilter(
				item,
				field,
				mineChoice(this.chosenOf(item, field) !== '', this.session),
			)
		},

		/**
		 * A table's choice filters drawn as a select, without its chips.
		 *
		 * @param {object} item The table block.
		 * @return {Array<object>}
		 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-choice-filter-may-be-a-chip-for-the-signed-in-persons-own-rows
		 */
		choiceFiltersOf(item) {
			return (item.block.filters || []).filter((filter) => !filter.mine)
		},

		/**
		 * A table's `mine` chips, when the session names the person.
		 *
		 * @param {object} item The table block.
		 * @return {Array<object>}
		 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-choice-filter-may-be-a-chip-for-the-signed-in-persons-own-rows
		 */
		mineFiltersOf(item) {
			return mineChoice(false, this.session) === ''
				? []
				: (item.block.filters || []).filter((filter) => filter.mine)
		},

		/**
		 * The values a choice filter offers: those the table's rows hold, in
		 * the block's own words per value where it names them (board
		 * conduction/PtTickets: the priority filter offers P1 to P4, like the
		 * cells).
		 *
		 * @param {object} item The table block.
		 * @param {{field: string}} filter The filter.
		 * @return {Array<{value: string, text: string}>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
		 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
		 */
		filterChoicesOf(item, filter) {
			return filterChoices(filter, {
				rows: this.rowsOf(item),
				collection: valueLabelsWorded(
					item.collection,
					item.block.valueLabels,
				),
				locale: this.lang,
			})
		},

		/**
		 * The line a table draws under each row's first cell, or null.
		 *
		 * @param {object} item The resolved block.
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-draw-a-line-under-its-first-cell
		 */
		cellLineOf(item) {
			return cellLineIn(item.block, this.lang)
		},

		/**
		 * The link a table draws beside its heading (`headLink`), in the page
		 * language, when the visitor is offered the page it opens; null
		 * otherwise.
		 *
		 * @param {object} item The page block.
		 * @return {{label: string, route: string, href: string}|null}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-link-to-its-page-beside-its-heading
		 */
		tableHeadLinkOf(item) {
			const head = headLinkEntry(
				this.nav,
				item.block,
				this.currentContribution?.app || item.block?.app || '',
			)
			if (!head) {
				return null
			}
			const route = routeForNav(head.entry)
			return { label: this.tr(head.label), route, href: this.hrefOf(route) }
		},

		/**
		 * A plain click on a table's head link stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {{route: string}} link The head link.
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-link-to-its-page-beside-its-heading
		 */
		followTableHeadLink(event, link) {
			if (
				event.defaultPrevented
				|| event.button !== 0
				|| event.metaKey
				|| event.ctrlKey
				|| event.shiftKey
				|| event.altKey
			) {
				return
			}
			event.preventDefault()
			this.$emit('navigate', link.route)
		},

		/**
		 * The props of a rows block.
		 *
		 * @param {object} item The resolved block.
		 * @return {object} The props.
		 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
		 */
		rowsProps(item) {
			if (item.block.display !== 'rows') {
				return {}
			}
			const props = {}
			// A link beside the heading to another page ("Facturen" above a
			// project's money), when the resident is offered that page.
			const head = headLinkEntry(
				this.nav,
				item.block,
				this.currentContribution?.app || '',
			)
			if (head) {
				const route = routeForNav(head.entry)
				props.headLink = {
					label: head.label,
					route,
					href: this.hrefOf(route),
				}
				props.onNavigate = (target) => this.$emit('navigate', target)
			}
			if (this.buttonActionsOf(item).length) {
				props.rowActions = this.buttonActionsOf(item)
				props.offers = this.offers
				props.busyRow = this.busyRow
				props.onRowAction = (action, row) =>
					this.onRowAction(item, action, row)
			}
			// The list of a record page opens the record a resident picks,
			// as the table's row does ("Wiskunde A" opens that subject).
			if (
				this.recordPage
				&& item.collection?.id === this.recordPage.collection
			) {
				props.selectable = true
				props.onSelect = (row) => this.select(item.collection, row)
			}
			return props
		},

		/**
		 * Switch to another record: open it, and put it in the route so the
		 * choice survives a reload and a shared link.
		 *
		 * @param {string} id The chosen record's id.
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
		 */
		choose(id) {
			const row = this.recordRows.find(
				(candidate) => rowIdOf(candidate) === id,
			)
			if (!row || !this.recordPage) {
				return
			}
			this.select({ id: this.recordPage.collection }, row)
			if (this.entry) {
				this.$emit(
					'navigate',
					`${routeForNav(this.entry)}/${encodeURIComponent(id)}`,
				)
			}
		},

		/**
		 * Choose a row of a list: open it on its collection's record page
		 * when that is another page, else mark it here.
		 *
		 * @param {{id: string}} collection The row's collection.
		 * @param {object} row The row.
		 * @return {void}
		 * @spec openspec/changes/list-row-opens-its-record-page/specs/site-mijn-omgeving/spec.md#requirement-a-list-row-opens-its-collections-record-page
		 */
		select(collection, row) {
			const elsewhere = recordPageForRow(
				this.nav,
				this.entry,
				this.currentPage,
				{
					app: this.currentContribution?.app || '',
					collection: collection.id,
				},
			)
			const id = rowIdOf(row)
			if (elsewhere && id) {
				// The collection's record page is another page (REQ-SMO-010):
				// open the row there instead of only marking it here.
				this.$emit(
					'navigate',
					`${routeForNav(elsewhere)}/${encodeURIComponent(id)}`,
				)
				return
			}
			this.selected = { ...this.selected, [collection.id]: row }
			if (this.recordPage && collection.id === this.recordPage.collection) {
				// Opening a record moves the focus to its name, so a keyboard
				// or screen reader user lands where the page changed.
				this.$nextTick(() => this.$refs.recordHeading?.focus?.())
			}
		},

		/**
		 * Select the linked record once its collection has loaded, or say it
		 * is not in the resident's list; then forget the link.
		 *
		 * @param {object} state What openRecordState answered.
		 * @return {void}
		 */
		applyTarget(state) {
			const target = this.targetOnPage
			if (!target || state.state === 'waiting') {
				return
			}
			if (state.state === 'found') {
				this.selected = { ...this.selected, [target.collection]: state.row }
			}
			this.recordNotFound = state.state === 'missing'
			forgetOpenTarget(sessionStore())
			this.target = null
			this.$emit('recordOpened', target)
		},

		/**
		 * What the row-action dialog under a block is given.
		 *
		 * @param {object} item The resolved block.
		 * @return {object} The props of RowActionStep, bar its key.
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		rowActionStepProps(item) {
			return {
				pending: this.pending,
				viewAction: item.viewAction,
				collection: item.collection,
				api: this.api,
				t: this.tr,
				locale: this.lang,
			}
		},

		/**
		 * Whether the pressed row action's dialog belongs under this block:
		 * the block it was pressed in, so a table and a detail card of one
		 * collection do not both open it.
		 *
		 * @param {object} item The resolved block.
		 * @return {boolean}
		 */
		pendingHere(item) {
			return (
				Boolean(this.pending)
				&& !this.pending.fromHead
				&& this.pending.collectionId === item.collection?.id
				&& (this.pending.index === undefined
					|| this.pending.index === item.index)
			)
		},

		/**
		 * A row button: an endpoint action opens its step below the table, a
		 * `type: update` action with fields to fill in opens its form there
		 * (site-action-forms), and a transition without fields runs at once
		 * with no field data.
		 *
		 * @param {object} item The resolved table block.
		 * @param {object} action The action.
		 * @param {object} row The row.
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-update-row-action-that-needs-input-must-open-its-form-on-the-row
		 */
		async onRowAction(item, action, row) {
			if (action.type === 'update' && asksInput(action)) {
				this.pending = {
					collectionId: item.collection.id,
					index: item.index,
					action,
					row,
					dialog: 'form',
				}
				return
			}
			if (isEndpointRowAction(action)) {
				this.pending = {
					collectionId: item.collection.id,
					index: item.index,
					action,
					row,
					dialog: dialogFor(action),
				}
				return
			}
			if (!this.loader) {
				return
			}
			this.busyRow = rowIdOf(row) || null
			try {
				await this.loader.transition(action, row, item.collection)
			} finally {
				this.busyRow = null
			}
		},

		/**
		 * The cta that asks a question about the open record, for a messages block.
		 *
		 * @param {object} item The messages item.
		 * @return {object|null}
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		askBlock(item) {
			if (this.recordPage) {
				return this.withTitle(
					withRecordHelp(
						askBlockOf(item.block, this.tr),
						this.messagesRecord(item),
					),
				)
			}
			// A list page asks about the row picked in its table (board
			// conduction/PtTicket); no row picked, no ask.
			const row = this.detailRow(item)
			const ask = withRecordHelp(
				askBlockForRow(item.block, this.tr, rowIdOf(row)),
				row,
			)
			return ask ? this.withTitle(ask) : null
		},

		/**
		 * Whether a messages block's ask stands under the messages: when
		 * its form stays open (blockLayout `askOpen`), as a reply form.
		 *
		 * @param {object} item The messages item.
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-keep-its-reply-form-open-under-the-conversation
		 */
		askBelow(item) {
			return item.block?.askOpen === true
		},

		/**
		 * The record a messages block reads: the open record on a record
		 * page, else the row picked in that collection's table.
		 *
		 * @param {object} item The messages item.
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-on-a-list-page-follows-the-picked-row
		 */
		messagesRecord(item) {
			return this.recordPage ? this.activeRecord : this.detailRow(item)
		},

		/**
		 * After a question was asked: the usual after-write, then the
		 * messages read again, so the question shows under them.
		 *
		 * @param {object} item The messages item.
		 * @param {object} [written] The action that wrote.
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
		 */
		async afterAsk(item, written) {
			await this.afterWrite(written || item.action)
			this.messagesAsked = {
				...this.messagesAsked,
				[item.index]: (this.messagesAsked[item.index] || 0) + 1,
			}
		},

		/**
		 * After a row action: load its collection again and, when the action
		 * handed up a row to open (`thenOpen: "record"`), open that row's
		 * record page on this page's route (credential-done-step).
		 *
		 * @param {object} collection The collection the row belongs to.
		 * @param {{openRecord?: string}} [done] What the step handed up.
		 * @return {Promise<void>}
		 * @spec openspec/changes/credential-done-step/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-row-action-may-open-its-rows-record-page-when-it-succeeds
		 */
		async afterRowAction(collection, done) {
			await this.afterWrite(collection)
			const target = recordPageRoute(
				this.entry ? routeForNav(this.entry) : '',
				done?.openRecord,
			)
			if (target !== '') {
				this.pending = null
				this.$emit('navigate', target)
			}
		},

		/**
		 * After a write: load every collection on that register and schema
		 * again, and hand the fresh unread count to the shell.
		 *
		 * @param {{register: string, schema: string}} written What was written to.
		 * @return {Promise<void>}
		 */
		async afterWrite(written) {
			if (!this.loader || !written) {
				return
			}
			const unread = await this.loader.afterWrite(this.allContributions, {
				register: written.register,
				schema: written.schema,
			})
			if (typeof unread === 'number') {
				this.$emit('unread', unread)
			}
		},
	},
}
</script>

<style scoped>
/* Tabs above a table, each with its count (board conduction/PtTickets): a
   row of text buttons, the chosen one underlined in the portal's accent. */
.pq-contribution-page__table-tools {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: var(--pq-space-sm, 0.5rem);
	margin-block-end: var(--nldesign-spacing-md, 12px);
}

.pq-contribution-page__table-tools > .pq-contribution-page__search,
.pq-contribution-page__table-tools > .pq-contribution-page__filters {
	margin-block: 0;
}

.pq-contribution-page__table-tools > .pq-contribution-page__search {
	flex: 1 1 240px;
	max-inline-size: 360px;
}

.pq-contribution-page__filters {
	display: flex;
	flex-wrap: wrap;
	gap: var(--pq-space-sm, 0.5rem);
	margin-block-end: var(--pq-space-sm, 0.5rem);
}

.pq-contribution-page__filter {
	inline-size: auto;
	max-inline-size: 100%;
}

/* A `mine` chip: outlined while released, filled in the set's colour while
   pressed (board conduction/PtTickets "Gemeld door mij"). */
.pq-contribution-page__chip {
	align-self: center;
	padding-block: var(--nldesign-website-table-chip-padding-block, 4px);
	padding-inline: var(--nldesign-website-table-chip-padding-inline, 10px);
	border: 1px solid
		var(
			--nldesign-website-table-chip-border-color,
			var(--utrecht-color-blue-40, #1d3f8f)
		);
	border-radius: var(--nldesign-website-table-chip-border-radius, 999px);
	background: var(--nldesign-website-table-chip-background-color, transparent);
	color: var(
		--nldesign-website-table-chip-color,
		var(--utrecht-color-blue-40, #1d3f8f)
	);
	font: inherit;
	font-size: var(--nldesign-website-table-chip-font-size, 0.8125rem);
	font-weight: 600;
	cursor: pointer;
}

.pq-contribution-page__chip[aria-pressed='true'] {
	background: var(
		--nldesign-website-table-chip-pressed-background-color,
		var(--utrecht-color-blue-40, #1d3f8f)
	);
	color: var(--nldesign-website-table-chip-pressed-color, #fff);
}

.pq-contribution-page__chip::after {
	content: var(--nldesign-website-table-chip-suffix, none);
}

.pq-contribution-page__chip[aria-pressed='true']::after {
	content: ' \00d7';
}

.pq-contribution-page__chip:focus-visible {
	outline: 2px solid var(--utrecht-focus-outline-color, currentColor);
	outline-offset: 2px;
}

.pq-contribution-page__search {
	margin-block: 0 var(--nldesign-spacing-md, 12px);
}

.pq-contribution-page__search-input {
	inline-size: 100%;
	max-inline-size: 360px;
	/* A set draws the search field's magnifier (board conduction/PtTickets:
	   18px icon, text from 42px); unset, the field stays plain. */
	background-image: var(--nldesign-website-search-icon, none);
	background-repeat: no-repeat;
	background-position: var(--nldesign-website-search-icon-position, 14px center);
	background-size: var(--nldesign-website-search-icon-size, 18px 18px);
	padding-inline-start: var(
		--nldesign-website-search-padding-inline-start,
		var(--utrecht-textbox-padding-inline-start)
	);
}

.pq-contribution-page__tabs {
	display: flex;
	flex-wrap: wrap;
	gap: 4px 24px;
	margin: 0 0 16px;
	border-bottom: 1px solid var(--utrecht-color-grey-80, #d0d5dd);
}

.pq-contribution-page__tab {
	display: inline-flex;
	align-items: center;
	gap: 8px;
	min-height: 44px;
	padding: 0 2px;
	margin-bottom: -1px;
	border: 0;
	border-bottom: 2px solid transparent;
	background: none;
	color: var(--utrecht-document-color, inherit);
	font: inherit;
	font-weight: 600;
	cursor: pointer;
}

.pq-contribution-page__tab--active {
	border-bottom-color: var(--utrecht-link-color, currentcolor);
	color: var(--utrecht-link-color, inherit);
}

.pq-contribution-page__tab:focus-visible {
	outline: 2px solid var(--utrecht-focus-outline-color, currentcolor);
	outline-offset: 2px;
}

.pq-contribution-page__foot {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	gap: 8px 16px;
	margin: var(--nldesign-website-table-foot-margin, 0);
	padding: var(--nldesign-website-table-foot-padding, 12px 16px);
	font-size: var(--nldesign-website-table-foot-font-size, 0.875rem);
	color: var(
		--nldesign-website-table-foot-color,
		var(--utrecht-document-muted-color, inherit)
	);
}

.pq-contribution-page__foot strong {
	color: var(
		--nldesign-website-table-foot-strong-color,
		var(--utrecht-document-color, inherit)
	);
}

.pq-contribution-page__table-head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	justify-content: space-between;
	gap: 0.5rem;
}

.pq-contribution-page__table-head > :is(h2, h3, h4, h5) {
	margin-block-end: 0;
}

.pq-contribution-page__table-head-link {
	font-size: var(--nldesign-website-head-link-font-size, inherit);
	font-weight: var(--nldesign-website-head-link-font-weight, 600);
	text-decoration-line: var(
		--nldesign-website-head-link-text-decoration,
		var(
			--_utrecht-link-state-text-decoration,
			var(--utrecht-link-text-decoration, underline)
		)
	);
	white-space: nowrap;
}

.pq-contribution-page__table-head-link:is(:hover, :focus-visible) {
	text-decoration-line: underline;
}

.pq-contribution-page__tabs-line {
	margin: var(--nldesign-website-tabs-line-margin, 0 0 16px);
	color: var(--nldesign-website-tabs-line-color, inherit);
	font-size: var(--nldesign-website-tabs-line-font-size, inherit);
}

.pq-contribution-page__tab-count {
	min-width: var(--nldesign-website-tab-count-min-width, 24px);
	padding: 0 var(--nldesign-website-tab-count-padding-inline, 8px);
	border-radius: var(--nldesign-website-tab-count-border-radius, 999px);
	/* A set may give the count its own shape (board commonground/PtTickets:
	   the diamond). */
	clip-path: var(--nldesign-website-tab-count-clip-path, none);
	/* A set may tint the count (board conduction/PtTickets: primary light). */
	background: var(
		--nldesign-website-tab-count-background,
		var(--utrecht-color-grey-90, #eef0f3)
	);
	color: var(--nldesign-website-tab-count-color, inherit);
	font-size: var(--nldesign-website-tab-count-font-size, 13px);
	font-weight: var(--nldesign-website-tab-count-font-weight, inherit);
	line-height: var(--nldesign-website-tab-count-line-height, 22px);
	text-align: center;
}

/* The open tab's count may stand out (board commonground/PtTickets: navy). */
.pq-contribution-page__tab--active .pq-contribution-page__tab-count {
	background: var(
		--nldesign-website-tab-count-active-background,
		var(
			--nldesign-website-tab-count-background,
			var(--utrecht-color-grey-90, #eef0f3)
		)
	);
	color: var(
		--nldesign-website-tab-count-active-color,
		var(--nldesign-website-tab-count-color, inherit)
	);
}

/* A tab whose count asks for attention (`tone: warning`, board
   commonground/PtTickets "Wacht op jou": yellow). */
.pq-contribution-page__tab-count--warning {
	background: var(
		--nldesign-website-tab-count-warning-background,
		var(--nldesign-color-warning-background, #fff4d6)
	);
	color: var(--nldesign-website-tab-count-warning-color, inherit);
}

/* A text block that says where the record stands today wears that day's tone
   (board wilgenboom/Detail: the green line), in the set's status colours. */
.pq-contribution-page__template--success,
.pq-contribution-page__template--warning,
.pq-contribution-page__template--error {
	/* A line of its own, also in the record head's row of buttons. */
	flex: 0 0 100%;
	box-sizing: border-box;
	margin-block-end: var(--utrecht-space-block-md, 1rem);
	padding: 0.75rem 1.25rem;
	border: 1px solid currentcolor;
	border-radius: 0.625rem;
}

.pq-contribution-page__template--success {
	border-color: var(
		--nldesign-component-status-badge-success-color,
		var(--nl-data-badge-success-color, currentcolor)
	);
	background-color: var(
		--nldesign-component-status-badge-success-background-color,
		var(--nl-data-badge-success-background-color, transparent)
	);
}

.pq-contribution-page__template--warning {
	border-color: var(
		--nldesign-component-status-badge-warning-color,
		var(--nl-data-badge-warning-color, currentcolor)
	);
	background-color: var(
		--nldesign-component-status-badge-warning-background-color,
		var(--nl-data-badge-warning-background-color, transparent)
	);
}

.pq-contribution-page__template--error {
	border-color: var(
		--nldesign-component-status-badge-error-color,
		var(--nl-data-badge-error-color, currentcolor)
	);
	background-color: var(
		--nldesign-component-status-badge-error-background-color,
		var(--nl-data-badge-error-background-color, transparent)
	);
}

.pq-contribution-page__template--success .utrecht-paragraph,
.pq-contribution-page__template--warning .utrecht-paragraph,
.pq-contribution-page__template--error .utrecht-paragraph {
	display: inline;
	margin: 0 0.3em 0 0;
}

.pq-contribution-page__collection {
	margin-block-end: var(--utrecht-space-block-lg, 1.5rem);
}

/* The card around the filters, the table and its pages: no frame unless
   the set draws one (board conduction/PtTickets). */
.pq-contribution-page__table-card {
	padding: var(--nldesign-website-collection-card-padding, 0);
	border: var(--nldesign-website-collection-card-border-width, 0) solid
		var(--nldesign-website-collection-card-border-color, transparent);
	border-radius: var(--nldesign-website-collection-card-border-radius, 0);
	background: var(--nldesign-website-collection-card-background, transparent);
}

.pq-record__head {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: var(--utrecht-space-block-sm, 0.5rem);
	margin-block-end: var(--utrecht-space-block-md, 1rem);
}

/* The tab row takes a line of its own under the head, rule edge to edge. */
.pq-record__tabs {
	flex: 1 0 100%;
}

/* A portal's head band (--nldesign-website-record-head-band-*, board
   conduction/PtTicket): the trail and the head stand on one band as wide as
   the screen, closed by a rule. Unset, nothing is drawn. */
.pq-record__head {
	position: relative;
	isolation: isolate;
	padding-block-end: var(--nldesign-website-record-head-band-padding, 0);
}

/* Each layer is only as wide as its box and reaches the window edges with its
   shadow, clipped to its own rows: a layer set 100vmax past the box would widen
   the page's scroll area and scroll it sideways (as in WidgetGrid's bands). The
   clip sits on the layer, not the head, so the head's overflow menu still opens
   below it. */
.pq-record__trail::before,
.pq-record__head::before {
	content: '';
	position: absolute;
	z-index: -1;
	inset: 0;
	background: var(--nldesign-website-record-head-band-background, transparent);
	box-shadow: 0 0 0 100vmax
		var(--nldesign-website-record-head-band-background, transparent);
	clip-path: inset(0 -100vmax);
	pointer-events: none;
}

.pq-record__head::after {
	content: '';
	position: absolute;
	inset-inline: 0;
	inset-block-end: 0;
	block-size: 1px;
	background: var(--nldesign-website-record-head-band-rule-color, transparent);
	box-shadow: 0 0 0 100vmax
		var(--nldesign-website-record-head-band-rule-color, transparent);
	clip-path: inset(0 -100vmax);
	pointer-events: none;
}

.pq-record__title {
	margin: 0;
}

/* A long record name (a host such as noorderwaard.commonground.nu) breaks
   inside the column on a phone instead of widening the page; the titles
   may shrink beside the head's buttons. */
.pq-record__titles,
.pq-record__meta {
	min-width: 0;
	overflow-wrap: anywhere;
}

/* The board's case head: the eyebrow in the muted colour over a large
   title, the way back at the end of the line. */
.pq-record__head--titled {
	align-items: flex-start;
	gap: 1rem;
}

.pq-record__titles {
	display: flex;
	flex-direction: column;
	gap: 0.375rem;
}

.pq-record__eyebrow {
	margin: 0;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
	font-size: 1rem;
}

.pq-record__title--h1 {
	line-height: 1.15;
}

/* The portal's own head (recordHeads): the status badge and the meta line
   over the title, the intro under it (board rijkshuisstijl/PtCase). */
.pq-record__meta {
	margin: 0;
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.375rem 0.75rem;
	font-size: 0.875rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

/* A chip's look comes from the portal's tokens (chipLook in recordHead.js,
   board conduction/PtTicket: the status as a hexagon and words in its
   colour, the priority and the app in an outlined mono pill): per field a
   part over the head-wide token, per value the mark and words colours.
   Unset, a chip reads as before: a filled tag without a mark. */
.pq-record__badge {
	--pq-chip-default-text: var(
		--nldesign-color-primary,
		var(--utrecht-document-color, CanvasText)
	);
	--pq-chip-default-background: var(
		--nldesign-website-record-badge-background,
		var(
			--nldesign-color-background-subtle,
			color-mix(in srgb, currentColor 8%, transparent)
		)
	);
	--pq-chip-default-border-width: var(
		--nldesign-website-record-badge-border-width,
		0
	);
	--pq-chip-default-padding-inline: var(
		--nldesign-website-record-badge-padding-inline,
		0.625rem
	);
	--pq-chip-default-font-family: var(
		--nldesign-website-record-badge-font-family,
		inherit
	);
	--pq-chip-default-font-size: var(
		--nldesign-website-record-badge-font-size,
		inherit
	);
	--pq-chip-default-font-weight: var(
		--nldesign-website-record-badge-font-weight,
		600
	);
	--pq-chip-default-letter-spacing: var(
		--nldesign-website-record-badge-letter-spacing,
		normal
	);
	--pq-chip-default-text-transform: var(
		--nldesign-website-record-badge-text-transform,
		none
	);
	--pq-chip-default-mark-size: var(--nldesign-website-record-badge-mark-size, 0);
	--pq-chip-default-mark-block-size: var(
		--nldesign-website-record-badge-mark-block-size,
		0
	);
	--pq-chip-default-mark-gap: var(--nldesign-website-record-badge-mark-gap, 0);
	display: inline-flex;
	align-items: center;
	box-sizing: border-box;
	min-block-size: var(--nldesign-website-record-badge-min-block-size, 0);
	padding-block: var(--nldesign-website-record-badge-padding-block, 0.1875rem);
	padding-inline: var(--pq-chip-padding-inline, 0.625rem);
	border: var(--pq-chip-border-width, 0) solid
		var(--nldesign-website-record-badge-border-color, currentColor);
	border-radius: var(
		--nldesign-website-record-badge-border-radius,
		var(--nldesign-border-radius-small, 2px)
	);
	background: var(--pq-chip-background, var(--pq-chip-default-background));
	color: var(--pq-chip-text, var(--pq-chip-default-text));
	font-family: var(--pq-chip-font-family, inherit);
	font-size: var(--pq-chip-font-size, inherit);
	font-weight: var(--pq-chip-font-weight, 600);
	letter-spacing: var(--pq-chip-letter-spacing, normal);
	text-transform: var(--pq-chip-text-transform, none);
	white-space: nowrap;
}

.pq-record__badge::before {
	content: '';
	flex: 0 0 auto;
	inline-size: var(--pq-chip-mark-size, 0);
	block-size: var(--pq-chip-mark-block-size, 0);
	margin-inline-end: var(--pq-chip-mark-gap, 0);
	clip-path: var(--nldesign-website-record-badge-mark-clip-path, none);
	background-color: var(--pq-chip-tone, currentColor);
}

.pq-record__intro {
	margin: 0;
	max-inline-size: 46rem;
}

/* The portal's trail over the record (board kvk/PtStatus): 15px links with
   16px chevrons, the record's own crumb muted. A set may pull it up into the
   page's top padding (--nldesign-website-record-trail-offset). */
.pq-record__trail {
	margin-block: var(--nldesign-website-record-trail-offset, 0) 0;
	padding-block: var(--nldesign-website-record-head-band-padding, 0)
		var(--utrecht-space-block-md, 1rem);
	position: relative;
	isolation: isolate;
	font-size: var(--nldesign-website-record-trail-font-size, 0.9375rem);
}

.pq-record__trail-list {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 8px;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-record__trail-chevron {
	display: inline-flex;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, currentcolor)
	);
}

.pq-record__trail-current {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

/* The links under the record, on one line. */
.pq-record__foot {
	display: flex;
	flex-wrap: wrap;
	gap: 12px;
	margin: 0;
	padding-block-start: 8px;
}

/* The portal's notes in a row of cards under the page's blocks
   (board commonground/PtTickets): as many side by side as fit, one under
   the other on a phone. */
.pq-contribution-page__foot-notes {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr));
	gap: var(--utrecht-space-block-md, 1rem);
	align-items: stretch;
	margin-block-start: var(--utrecht-space-block-lg, 1.5rem);
}

/* The head's buttons beside the titles, wrapping under them when narrow
   (board rijkshuisstijl/PtCase). */
.pq-record__actions {
	display: flex;
	flex-wrap: wrap;
	gap: 0.625rem;
}

/* The parts of a page (a-portal-lays-out-contributed-blocks). One part
   draws as if it were not there. */
.pq-contribution-page__part--all {
	display: contents;
}

/* A converted page: its parts in the cells of its published grid, the same
   12 columns and row unit as a public page, without GridStack
   (mijn-pages-on-grid REQ-MPG-003). */
.pq-contribution-page__grid {
	display: grid;
	grid-template-columns: repeat(12, minmax(0, 1fr));
	grid-auto-rows: minmax(20px, auto);
	gap: var(--nldesign-website-grid-gap, 8px);
	align-items: start;
}

.pq-contribution-page__part--cell {
	min-width: 0;
}

@media (max-width: 768px) {
	/* On a phone every cell is full width, as on a public page. */
	.pq-contribution-page__grid {
		display: block;
	}
}

/* With a side column: what stands before the parts and the top part run
   across the width, then the main part beside the aside. Narrow screens
   keep one column, the aside after the main part. */
.pq-contribution-page--columns {
	display: grid;
	grid-template-columns: minmax(0, 1fr);
	column-gap: var(--utrecht-space-block-lg, 1.5rem);
	align-items: start;
}

.pq-contribution-page__part--aside {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-md, 1rem);
}

@media (min-width: 64em) {
	.pq-contribution-page--columns {
		grid-template-columns:
			minmax(0, 2fr)
			var(--nldesign-website-page-aside-width, minmax(0, 1fr));
	}

	.pq-contribution-page--columns
		> :not(.pq-contribution-page__part--main):not(
			.pq-contribution-page__part--aside
		) {
		grid-column: 1 / -1;
	}

	.pq-contribution-page--columns > .pq-contribution-page__part--main {
		grid-column: 1;
	}

	.pq-contribution-page--columns > .pq-contribution-page__part--aside {
		grid-column: 2;
	}
}
</style>
