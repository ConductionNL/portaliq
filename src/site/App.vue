<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		THE `ac-*` SKELETON IS THE REFERENCE IMPLEMENTATION'S, ON PURPOSE.

		`nlds-app.css` is 1362 `ac-*` selectors and 633 `con-*` against 157
		`utrecht-*` — it styles the reference's DOM, not a portal's, so loading
		it changed nothing on screen until this renderer emitted the matching
		structure. Captured from the running reference rather than guessed:

		  .ac-app-container
		    header.ac-header                       1280x151
		      .ac-header__navigation-main          1280x96
		      .ac-header__navigation-secondary     1280x55
		        .container                         1200 @ x=40
		      .ac-header__navigation-breadcrumb
		    main.ac-app-main                       1280 @ x=0, full bleed
		      .container                           1200 @ x=40
		    footer.ac-footer
		      h2.sr-only
		      section                              96px band, blue-600
		        .container.ac-footer__container     4-column grid, 28px gap
		      section.ac-footer__sub-footer        28px band, blue-500

		Two things in that tree are load-bearing in a way the class names do
		NOT advertise, and both are explained where they are emitted below:
		the footer needs TWO sections (the CSS selects on `:first-of-type` /
		`:last-of-type:not(:only-of-type)`, never on `.ac-footer__sub-footer`),
		and every reading region needs its own `.container` — `ac-app-main` is
		deliberately full-bleed.

		`pq-site` and the `data-testid`s stay so the existing e2e keeps
		addressing the same nodes.
	-->
	<div
		class="pq-site ac-app-container"
		:class="[
			themeClass,
			{
				'pq-site--full-page-signin': fullPageSignIn,
				'pq-site--closed-wait': closedBootHold,
			},
		]"
		:aria-busy="closedBootHold ? 'true' : null"
		data-testid="site-root">
		<!--
			NO SKIP LINK HERE — it is emitted by `templates/site.php`, ahead of
			this mount point.

			It lived here, and here it did not exist until the bundle had
			downloaded, parsed and mounted. The visitor who most needs a skip
			link is the one tabbing into a page that is still loading, and for
			them there was nothing to find. The shell owns the document, so the
			shell owns the SC 2.4.1 affordance; a second one at this level would
			be a duplicate tab stop announcing the same target twice.
		-->
		<!--
			THE HEADER REGION (REQ-PTB-008, REQ-PTB-009). Its default is one
			`brandHeader` block, which reproduces the header this shell used to
			hard-code; a portal or page can replace it or leave it empty. The
			shell owns the data, the block owns the markup (REQ-PTB-004).
		-->
		<template
			v-for="block in fullPageSignIn || closedBootHold ? [] : regions.header"
			:key="block.id || block.widgetKey">
			<BrandHeader
				v-if="block.widgetKey === 'brandHeader'"
				v-bind="authoredProps(block)"
				:title="site.title || ''"
				:variant="headerVariant"
				:menus="headerMenus"
				:showNavigation="!menuOnPage"
				:currentRoute="menuRoute"
				:breadcrumbs="breadcrumbs"
				:session="session"
				:sessionLabel="sessionLabel"
				:pillLabel="accountPillLabel"
				:signedInLabel="t('Logged in')"
				:accountLink="ownAreaLink"
				:signInRoutes="signInRoutes"
				:registerRoute="registerRoute"
				:registerLabel="t('Register')"
				:signOutLabel="t('Sign out')"
				:headerTools="headerTools"
				:accountMenuLabel="t('Menu of {name}')"
				:userMenuLabel="t('User menu')"
				:breadcrumbLabel="t('Breadcrumb')"
				:logoLabel="t('Logo')"
				:searchBox="headerSearch"
				:searchLabel="t('Search')"
				:accountLabel="accountLabel"
				:accountHref="hrefForRoute('/mijn')"
				:hrefFor="hrefForRoute"
				:menuLabel="t('Menu')"
				:languages="languages"
				:languageLabel="t('Language')"
				:organisations="organisations"
				:organisationLabel="t('Organisation')"
				@navigate="go"
				@search="goSearch"
				@signout="signOut"
				@chooseOrganisation="chooseOrganisation">
				<!-- For whom the resident acts, beside the name when the portal
				     puts the chooser there (residentMenu.actingForInHeader,
				     board rijkshuisstijl/PtOverview: 'Kies boven in het menu
				     voor wie u kijkt'). -->
				<!-- The buildiq square beside the signed-in pill, only for an
				     editor (pages-on-shared-widget-gallery REQ-PGW-004). -->
				<template v-if="editing" #beheer>
					<SiteBuildiqSquare
						:context="editing"
						:editing="editingPage"
						@action="onBuildiqAction" />
				</template>
				<template v-if="actingForInHeader" #account>
					<ActingForBar
						compact
						:t="t"
						:locale="locale"
						:name="residentName"
						selectId="pq-acting-for-header" />
				</template>
			</BrandHeader>
			<WidgetGrid
				v-else
				:widgets="[block]"
				v-bind="gridContext"
				v-on="gridListeners" />
		</template>

		<!-- The warning before an inactivity sign-out (signin-session-idle-warning-and-sso T06). -->
		<IdleWarningDialog
			v-if="session && idleWarning && idleTimes"
			:times="idleTimes"
			:locale="locale"
			@stay="staySignedIn"
			@signout="signOut" />
		<p
			v-if="idleSignedOut && !session"
			class="utrecht-paragraph pq-idle-signed-out"
			role="status"
			data-testid="site-idle-signed-out">
			{{ idleSignedOutMessage }}
		</p>

		<!-- The answer to a `#confirm-email=` link (identity-profile-page T08). -->
		<p
			v-if="confirmMessage"
			class="container utrecht-paragraph"
			:role="confirmMessage.role"
			data-testid="site-confirm-email">
			{{ confirmMessage.text }}
		</p>

		<!-- What came of an invitation link (`#claim=`), or the ask to sign
		     in for it (invitation-secret-joins-the-signed-in-account). -->
		<p
			v-if="claimMessage"
			class="container utrecht-paragraph"
			:role="claimMessage.role"
			data-testid="site-claim-invitation">
			{{ claimMessage.text }}
		</p>

		<!--
			The ask for an e-mail address while the account has none. On a
			`/mijn` page the signed-in area shows it in its own content column,
			above the page heading (see AccountArea's `prompt` slot below);
			here it stands above any other page.
		-->
		<div
			v-if="session && contactPrompt && !accountRoute"
			class="container pq-site__contact-prompt">
			<ContactPrompt
				:t="t"
				:navigate="goSection"
				@dismiss="contactPrompt = false" />
		</div>

		<!--
			The install offer (REQ-SRP-046). Renders nothing until the browser
			offers installation, so no empty box stands here otherwise.
		-->
		<!-- Loads only once the browser offers an install (public-bundle-budget):
		     the shell keeps that first offer and hands it over. -->
		<InstallBanner
			v-if="installOffer"
			class="container"
			:t="t"
			:offered="installOffer" />

		<!-- Maintenance and warning notices running now (operate-maintenance-notice). -->
		<SiteNotices
			v-if="shownNotices.length > 0"
			:notices="shownNotices"
			:locale="locale" />

		<!--
			`.container` IS THE CONTENT COLUMN, AND IT IS NOT OPTIONAL.

			`ac-app-main` itself is full-bleed — measured on the reference, 1280
			wide at x=0 with zero padding — because the bands inside it paint
			edge to edge. What holds the READING column is a `.container`:
			`max-width: 1200px; margin: 0 40px; padding: 0 16px`, landing at
			x=40, and every band in the header and footer already uses one.

			Main was the only region emitting its content as a direct child, so
			body copy started hard against the viewport edge at x=0 while the
			navigation above it and the footer below both began at 40. On a wide
			screen that is a full-width line of text — the least readable layout
			the design system can produce, and the only place it happened.
		-->
		<main id="pq-main" class="ac-app-main pq-site__main">
			<!--
				MAIN IS FULL-BLEED AND THE CONTAINER MOVED INWARDS.

				It used to wrap everything here, which was right while the only
				block was markdown and wrong the moment bands existed: a hero
				inside this column measured 1168px against the reference's 1280,
				and nothing inside the hero could recover the width because the
				clamp was an ancestor.

				This is the reference's own structure — `main` full-bleed, every
				`section` bringing its own `.container` — so each region below
				takes one, and `WidgetGrid` decides per block whether to.
			-->
			<!--
				AN ACCOUNT MESSAGE IS A NOTICE ABOVE THE CONTENT, NOT A LINE IN
				THE HEADER (account-messages-as-alert). The failed sign-in and
				the no-access sentence share one NL Design System alert, under
				the header, so the header keeps its place and size.
			-->
			<div
				v-if="signinMessage"
				class="container pq-site__account-message"
				data-testid="site-account-message">
				<div
					class="utrecht-alert utrecht-alert--warning pq-site__account-alert"
					role="alert"
					data-testid="site-signin-failed">
					<p class="utrecht-paragraph">
						{{ signinMessage }}
					</p>
				</div>
			</div>
			<div>
				<!-- THE HERO REGION: the page's own hero band, else the
				     portal's, unless the page clears it (REQ-PTB-009). -->
				<WidgetGrid
					v-if="
						!guestLink
						&& !fullPageSignIn
						&& !loading
						&& !error
						&& page
						&& regions.hero.length
						&& !linkSentShown
					"
					data-testid="site-region-hero"
					:widgets="regions.hero"
					v-bind="gridContext"
					v-on="gridListeners" />

				<!--
					THE SIDE MENU (site-navigation-block). When the side region
					holds a menu block it renders as a column LEFT of the content,
					and first in the document, so the reading order and the tab
					order match what is seen. On a phone the column stacks above
					the content and the block collapses behind its own button.
				-->
				<div
					class="pq-site__layout"
					:class="{ 'pq-site__layout--side-menu': showSideMenu }"
					data-testid="site-layout">
					<aside
						v-if="showSideMenu"
						class="pq-site__aside pq-site__aside--menu"
						data-testid="site-region-aside">
						<WidgetGrid
							:widgets="regions.aside"
							v-bind="gridContext"
							v-on="gridListeners" />
					</aside>
					<div class="pq-site__content">
						<!-- A signed link opens its one act before any page (REQ-GST-002). -->
						<GuestActionPage
							v-if="guestLink"
							:authBase="guestAuthBase"
							:portal="site.slug || portalSlug" />

						<!-- After "Send me a sign-in link", the portal's status page in
				     place of the page (board zuidwaard/PtSignIn). -->
						<EmailLinkSent
							v-else-if="linkSentShown"
							class="container"
							:page="linkSentText"
							:address="linkSent.address"
							:at="linkSent.at"
							:authBase="guestAuthBase"
							:portal="site.slug || portalSlug"
							@back="linkSent = null"
							@resent="linkSent = { ...linkSent, at: $event }" />

						<!-- A mailed way in (an activation, an invitation, one case by
				     its number) opens before any page (identity-ways-in-screens). -->
						<WayInLink
							v-else-if="wayInLink"
							:authBase="guestAuthBase"
							:portal="site.slug || portalSlug"
							:portalName="site.title || ''"
							:emailSignIn="waysIn.emailSignIn"
							:t="waysInT" />

						<!-- Edit mode on a Mijn page: the editor mounts in place of the
				     signed-in area, without a resident session (mijn-pages-on-grid REQ-MPG-006). -->
						<div
							v-else-if="
								accountRoute && editMode && editing && editing.mijn
							"
							data-testid="site-edit-host">
							<p v-if="editorStatus" class="container" role="status">
								{{ editorStatus }}
							</p>
							<div ref="editorHost" />
						</div>

						<!-- The signed-in area owns every `/mijn` route; no CMS page is
				     read for it (src/shared/portalNav.js). -->
						<AccountArea
							v-else-if="accountRoute || (signInNeeded && !session)"
							:sessionKnown="sessionKnown"
							:session="session"
							:loading="account.loading"
							:nav="nav"
							:entry="accountEntry"
							:contributions="account.contributions"
							:api="api"
							:takeTasks="takeOverviewTasks"
							:signInRoutes="signInRoutes"
							:ways="waysIn"
							:waysT="waysInT"
							:authBase="guestAuthBase"
							:portalSlug="site.slug || portalSlug"
							:devLogin="signinConfig.devLogin === true"
							:devError="devError"
							:t="t"
							:locale="locale"
							:portal="site"
							:menuGroups="residentMenu"
							:currentRoute="route"
							@devlogin="devLogin"
							@navigate="goSection"
							@unread="unreadOverride = $event"
							@refresh="loadAccount"
							@claimed="onCodeClaimed"
							@signout="signOut">
							<template v-if="session && contactPrompt" #prompt>
								<ContactPrompt
									:t="t"
									:navigate="goSection"
									@dismiss="contactPrompt = false" />
							</template>
						</AccountArea>

						<!-- A shared dossier link is public: anyone who has it reads the
				     documents in it that are public now (site-shared-dossier). -->
						<SharedDossierPage
							v-else-if="sharedDossierRoute"
							:token="sharedDossierToken"
							:instanceRoot="instanceRoot"
							:t="t"
							@loaded="onSharedDossierLoaded" />

						<!-- A survey invitation link is answered without an account
				     (openregister survey-object, decision D5). -->
						<SurveyAnswerPage
							v-else-if="surveyRoute"
							:anchor="surveyAnchor"
							:instanceRoot="instanceRoot"
							:t="t"
							@loaded="onSurveyLoaded" />

						<!-- The co-signer's page of a form that needs a second signature
				     (resident-identity-in-forms REQ-RIF-003). -->
						<CosignPage
							v-else-if="cosignRoute"
							:token="cosignToken"
							:authBase="guestAuthBase"
							:portal="site.slug || portalSlug"
							:t="t" />

						<!-- One public document's own page, read through the public read
				     of its publication (publication-detail-page-complete REQ-PDC-002).
				     Nothing found renders the not-found page below. -->
						<DocumentPage
							v-else-if="
								documentRoute && !(error && error.status === 404)
							"
							:publicationId="documentRoute.publicationId"
							:documentId="documentRoute.documentId"
							:hrefForRoute="hrefForRoute"
							:t="t"
							@navigate="go"
							@notfound="onDocumentMissing"
							@subject="onDocumentSubject" />

						<!-- Every portal's accessibility statement, generated from its
				     latest measurement (site-accessibility-statement). -->
						<AccessibilityStatementPage
							v-else-if="statementRoute"
							:portalSlug="site.slug || portalSlug"
							:portalName="site.title || ''"
							:locale="chosenLocale"
							:t="t" />

						<!-- A page a contributing app publishes on this portal
				     (portal-theme-blocks-and-contributed-pages REQ-PTB-011).
				     An unknown one renders the not-found page below. -->
						<AnswerLinkPage
							v-else-if="answerLink"
							:key="route"
							:link="answerLink"
							:apiBase="guestAuthBase"
							:token="cosignToken"
							:t="t" />

						<ContributionPage
							v-else-if="contributionPage"
							:page="contributionPage.page"
							:contribution="contributionPage.contribution"
							:session="session"
							:apiBase="guestAuthBase"
							:t="t" />

						<p
							v-else-if="loading"
							class="container"
							role="status"
							data-testid="site-loading">
							{{ t('Loading…') }}
						</p>

						<!-- A failed load says so. Rendering an empty page instead would
			     make a broken deployment look exactly like an empty site — the
			     one confusion this surface can least afford. -->
						<!-- The portal's own search when it authored no search page
				     (portal-public-search task 5): the header's search box
				     never lands on "not found". -->
						<div
							v-else-if="generatedSearch"
							class="container"
							data-testid="site-generated-search">
							<h1 class="utrecht-heading-1">
								{{ t('Search') }}
							</h1>
							<FederatedSearchBlock
								v-bind="generatedSearchProps"
								@navigate="go" />
						</div>

						<NotFoundPage
							v-else-if="error && error.status === 404"
							:path="route"
							:site="site"
							:portalSlug="portalSlug"
							:locale="chosenLocale"
							:hasWaysIn="signInRoutes.length > 0"
							:searchEnabled="headerSearch.enabled"
							:hrefForRoute="hrefForRoute"
							:t="t"
							@navigate="go"
							@search="goSearch" />
						<div
							v-else-if="error"
							class="container"
							role="alert"
							data-testid="site-error">
							<h2>{{ t('Something went wrong') }}</h2>
							<p>{{ t('The content could not be loaded.') }}</p>
						</div>

						<!--
					`utrecht-article` IS A PROSE MEASURE, so a grid does not get
					one.

					The class carries `max-inline-size` in token sets that
					define it — Rotterdam's is 750px, straight from RODS — and
					that is exactly right for a column of running text. Applied
					to a 12-column widget grid it clamps the whole page to a
					reading width: measured at 1280px viewport, the article came
					out 750px wide at x=0 while the header and footer
					`.container`s sat at x=40 and 1200px, so the content was both
					narrower than the design and misaligned with the furniture
					above and below it.

					The element stays an `<article>` either way — the page IS a
					self-contained document, which is a question about semantics
					and not about line length.
				-->
						<!-- Edit mode: the editor bundle mounts in place of the page. -->
						<div
							v-else-if="editMode && editing && editing.pageId"
							data-testid="site-edit-host">
							<p v-if="editorStatus" class="container" role="status">
								{{ editorStatus }}
							</p>
							<div ref="editorHost" />
						</div>
						<!-- The space after the page's last block is the theme's
						     (`--nldesign-site-page-end-space`, none by default):
						     board rijkshuisstijl/PtStart leaves 56px above the footer. -->
						<article
							v-else-if="page"
							class="pq-site__page"
							:class="bodyIsGrid ? null : 'utrecht-article'"
							:lang="contentLocale"
							data-testid="site-page">
							<!--
						THE RENDERER'S OWN TITLE HEADING IS A FALLBACK, not a
						fixture. A page whose body opens with a hero already
						declares its heading, and emitting this one as well
						printed the same sentence twice — once here in black
						above the band, once inside the band.

						The check is on the BODY rather than on a flag, because
						the duplication is a property of what the page actually
						renders, not of what an author remembered to tick.
					-->
							<div v-if="!bodyProvidesHeading" class="container">
								<!-- The page's own heading is the h1: the site name in the
						     header is not a heading (REQ-PTB-004). The class keeps
						     the size it had as an h2. -->
								<h1
									class="utrecht-heading-2"
									data-testid="page-title">
									{{ page.title }}
								</h1>
							</div>

							<!-- The page's help text, closed under its heading
							     (help-texts-and-form-help). -->
							<div v-if="page.helpText" class="container">
								<PageHelp :text="page.helpText" />
							</div>

							<!-- The page's hero image, from the portal's media library or
					     an address (site-page-seo-history-and-media T08). The
					     content API resolves media:<id> and carries the item's
					     alternative text with it. -->
							<div v-if="page.hero && page.hero.url" class="container">
								<img
									class="pq-site-hero"
									data-testid="page-hero"
									:src="page.hero.url"
									:alt="page.hero.alt" />
							</div>

							<!-- The main region: the page's own widgets outside the other
					     four regions (REQ-PTB-008). -->
							<WidgetGrid
								v-if="page.body && page.body.type === 'grid'"
								:widgets="regions.main"
								v-bind="gridContext"
								:rowBands="pageRowBands"
								v-on="gridListeners" />

							<div v-else class="container">
								<MarkdownBlock
									data-testid="page-markdown"
									:source="
										(page.body && page.body.markdown) || ''
									" />
								<PageArticleBlock
									v-if="page.body && page.body.article"
									:article="page.body.article" />
							</div>
						</article>
					</div>
				</div>

				<aside
					v-if="
						!showSideMenu
						&& !linkSentShown
						&& !loading
						&& !error
						&& page
						&& regions.aside.length
					"
					class="pq-site__aside"
					data-testid="site-region-aside">
					<WidgetGrid
						:widgets="regions.aside"
						v-bind="gridContext"
						v-on="gridListeners" />
				</aside>

				<!--
					NEITHER THE GLOSSARY NOR THE CONTRIBUTED SURFACES ARE
					HARD-CODED HERE ANY MORE.

					They were two `<section>`s carrying literal
					`<h2>Begrippenlijst</h2>` and `<h2>Diensten</h2>`, rendered on
					every page that happened to satisfy a condition. That made
					them impossible for a portal to move, rename, translate,
					reorder or leave out — "Diensten / Meldingen" appeared under
					the content of pages whose author never asked for it, and the
					glossary could only ever live at one route.

					Both are CONTENT, so both belong in a page body as blocks an
					author places. The data still reaches this component and is
					still fetched over the same public contract; what changed is
					that nothing renders it unless a page asks.

					BOTH HALVES OF THAT MOVE ARE NEEDED, and only one of them
					shipped first. The `glossary` block existed and was placed;
					the contributed surfaces lost their section and gained no
					block, so the public contract kept answering with
					contributions that no page could render — a bridge built
					from one side, which is invisible because the page still
					looks complete. `contributions` is now a block too, and it
					takes its rows from here for the same reason the glossary
					does: this renderer runs at a public origin, so a block that
					fetched for itself could not mount there.
				-->
			</div>
		</main>

		<!-- The support hours and the outage line, on every signed-in page,
		     from the site's configuration (client-support-contract REQ-CSP-005). -->
		<SupportBlock
			v-if="supportBlock && !fullPageSignIn && !closedBootHold"
			:block="supportBlock"
			:t="t" />

		<!-- THE FOOTER REGION. Its default is one `footerColumns` block
		     (REQ-PTB-005); a portal or page can replace it or leave it empty. -->
		<!-- A closed portal's sign-in is the whole page: its languages and
		     legal links stand in one short row inside it (closed-portal T06). -->
		<div
			v-if="
				fullPageSignIn
				&& (signInLanguages.length > 1 || signInLegalLinks.length)
			"
			class="pq-site__signin-foot"
			data-testid="site-signin-foot">
			<nav
				v-if="signInLanguages.length > 1"
				:aria-label="t('Language')"
				class="pq-site__signin-foot-nav">
				<ul class="pq-site__signin-foot-list">
					<li v-for="entry in signInLanguages" :key="entry.locale">
						<a
							class="utrecht-link"
							:href="entry.href"
							:hreflang="entry.locale"
							:lang="entry.locale"
							:aria-current="
								entry.locale === languages.current
									? 'true'
									: undefined
							"
							data-testid="site-signin-foot-language">
							{{ entry.label }}
						</a>
					</li>
				</ul>
			</nav>
			<nav
				v-if="signInLegalLinks.length"
				:aria-label="t('Legal links')"
				class="pq-site__signin-foot-nav">
				<ul class="pq-site__signin-foot-list">
					<li v-for="item in signInLegalLinks" :key="item.href">
						<a
							class="utrecht-link"
							:href="signInFootHref(item.href)"
							:target="
								isExternalLink(item.href) ? '_blank' : undefined
							"
							:rel="
								isExternalLink(item.href)
									? 'noopener noreferrer'
									: undefined
							"
							data-testid="site-signin-foot-legal"
							@click="onSignInFootLink($event, item.href)">
							{{ item.label }}
						</a>
					</li>
				</ul>
			</nav>
		</div>

		<template
			v-for="block in fullPageSignIn || closedBootHold ? [] : regions.footer"
			:key="block.id || block.widgetKey">
			<FooterColumns
				v-if="block.widgetKey === 'footerColumns'"
				v-bind="authoredProps(block)"
				:title="site.title || ''"
				:tagline="site.tagline || ''"
				:menus="footerMenus"
				:legalLinks="legalLinks"
				:footer="footerInLocale"
				:kindLine="site.organisationKindLine || ''"
				:addressOf="hrefForRoute"
				@navigate="go" />
			<WidgetGrid
				v-else
				:widgets="[block]"
				v-bind="gridContext"
				v-on="gridListeners" />
		</template>

		<!--
			THE EDITING DOOR when the header region holds no brand header: the
			same buildiq square, last in the document. It renders nothing at
			all until the probe has said yes — see `refreshEditingContext`.
		-->
		<div
			v-if="editing && !headerHasBrandHeader"
			class="container pq-site__beheer">
			<SiteBuildiqSquare
				:context="editing"
				:editing="editingPage"
				@action="onBuildiqAction" />
		</div>
	</div>
</template>

<script>
import { defineAsyncComponent, markRaw } from 'vue'
import BrandHeader from './components/BrandHeader.vue'
import FooterColumns from './components/FooterColumns.vue'
import MarkdownBlock from './components/MarkdownBlock.vue'
import SupportBlock from './components/SupportBlock.vue'
import WidgetGrid from './components/WidgetGrid.vue'
import { hasDownloadToken, keepDownloadToken } from '../shared/downloadLink.js'
import { createTranslator, loadBundle, needsBundle } from '../shared/i18n/index.js'
import { logoutTarget, silentSignInUrl } from '../shared/idleSession.js'
import { ACTING_FOR_KEY } from '../shared/myCases.js'
import { noticesFor } from '../shared/notices.js'
import { consumeOpenTarget, OPEN_STORAGE_KEY } from '../shared/openRecord.js'
import { withPagePortal } from '../shared/pagePortal.js'
import {
	ACCOUNT_ROUTE,
	buildNav,
	isAccountRoute,
	navEntryForRoute,
	routeForNav,
	shellSections,
} from '../shared/portalNav.js'
import { headerToolsOf } from './components/chrome/headerActions.js'
import { ContactPrompt } from './components/e/index.js'
import { InstallBanner } from './components/f/index.js'
import { portalTextIn } from './components/mijn/greeting.js'
import { isJumpOnPage } from './components/mijn/links.js'
import { applyOwnScheme } from './displayScheme.js'
import {
	authoredStatement,
	isStatementRoute,
	showsGeneratedStatement,
	signInFootLinks,
	withStatementLink,
} from './lib/accessibilityStatement.js'
import {
	accountCrumbs,
	accountRedirect,
	keepsStartAddress,
	loggedInAs,
	opensOnOverview,
	overviewPlacesWidget,
	pillLabel,
	startRedirect,
} from './lib/accountArea.js'
import { resolveAnswerLink } from './lib/answerLink.js'
import { setAssistantAvailable } from './lib/assistantAvailable.js'
import {
	adoptSessionToken,
	authBaseFrom,
	clearSessionToken,
	fetchSession,
	formSignInWay,
	refreshSession,
	signInRoutes,
	storeSessionToken,
	takeSigninNotices,
} from './lib/authApi.js'
import { withoutStyling } from './lib/blockProps.js'
import { asksForEditMode, withoutEditParameter } from './lib/buildiqSquareActions.js'
import { captureLanding } from './lib/campaignTracking.js'
import { runtimeConfig } from './lib/contentApi.js'
import {
	fetchContributions,
	fetchGlossary,
	fetchMenus,
	fetchPage,
	fetchPages,
	fetchSite,
	resolveApiBase,
} from './lib/contentApi.js'
import {
	parseContributionRoute,
	resolveContributionPage,
} from './lib/contributionApi.js'
import { isCosignRoute } from './lib/cosignRoute.js'
import {
	authoredTrail,
	crumbLabel,
	pageTitlesByRoute,
	signInCrumbs,
	unnamedParentRoutes,
} from './lib/crumbWords.js'
import { documentRouteOf } from './lib/documentRoute.js'
import { editorBaseFrom, fetchEditingContext } from './lib/editorApi.js'
import { asideOf, columnGapOf, rowBandsOf } from './lib/gridPlacement.js'
import { createIdleTracker, idlePreviewWanted } from './lib/idleTracker.js'
import { instanceRootFrom } from './lib/instanceRoot.js'
import { languageEntries, requestedLocale } from './lib/languageNav.js'
import { LINK_SENT_EVENT, linkSentPage } from './lib/linkSent.js'
import { loadSiteEditor } from './lib/loadSiteEditor.js'
import {
	chooseOrganisation as chooseOrganisationAt,
	forgetOrganisations,
	loadOrganisations as loadOrganisationList,
	organisations as organisationList,
} from './lib/organisationSwitch.js'
import { tabRowMenuRoute } from './lib/pageHead.js'
import { blocksOwnHeading } from './lib/pageHeading.js'
import { loadPortalApi, portalApiLib } from './lib/portalApiLoader.js'
import { portalTextsFor, withPortalTexts } from './lib/portalTexts.js'
import { pageRegionsOf, resolveRegions } from './lib/regions.js'
// The resident menu itself (lib/residentMenu.js) loads with the account
// reads, once a resident is signed in: a public page never shows it
// (public-bundle-budget). Only the area's name and link stay in the entry.
import { ownAreaLink as ownAreaLinkFor, withAreaName } from './lib/residentArea.js'
import { isSharedDossierRoute, sharedDossierToken } from './lib/sharedDossier.js'
import {
	footerIn,
	footerMenusOf,
	headerMenusOf,
	headerSearchOf,
	headerVariantOf,
	legalLinksOf,
	linkAddress,
	menuLabelFor,
	menusWithAddresses,
	registerRouteOf,
} from './lib/shellData.js'
import { authenticationIn } from './lib/signInText.js'
import {
	addressAfterMove,
	addressOfRoute,
	namesNoRoute,
	routeOfLocation,
	splitRoute,
} from './lib/siteAddress.js'
import {
	hasNavigationBlock,
	navigationGroups,
	sideMenuOf,
} from './lib/siteNavigation.js'
import {
	contentSearchEndpoint,
	generatedSearchProps,
	showsGeneratedSearch,
} from './lib/siteSearch.js'
import { menuRouteOf, subjectCrumbs, subjectOf } from './lib/subjectTrail.js'
import { supportBlockOf, supportInLanguage } from './lib/supportBlock.js'
import { isSurveyRoute, surveyAnchor } from './lib/surveyRoute.js'
import { hasWayInLink, waysInFrom } from './lib/waysInBoot.js'
import {
	loadWaysInTranslator,
	waysInTranslatorLib,
} from './lib/waysInTranslatorLoader.js'
import { openRecordEntry } from './pages/collections/index.js'
import { confirmEmailFromLink, contactPromptWanted } from './pages/e/index.js'
import { TASK_STORAGE_KEY } from './pages/inbox/taskStorage.js'

/**
 * LOADED ON DEMAND, and the budget is why — the same reason the detail and
 * search blocks are.
 *
 * `webpack.site.js` sets `performance.hints: 'error'` at 400 KiB because this
 * bundle is downloaded by a first-time visitor on a phone before anything
 * renders. Bundling the editing control eagerly took the entrypoint from 389
 * KiB to 411 KiB and FAILED THE BUILD — which is the budget doing its job, on
 * a control that almost every visitor to a public portal will never be shown.
 *
 * It is imported only once the probe has said this session may edit, so a
 * reader never downloads it at all.
 */
/**
 * Where claimInvitation.js keeps an invitation's secret (its CLAIM_STORAGE_KEY).
 * The shell reads it to load that module only when a claim was kept.
 */
const CLAIM_STORAGE_KEY = 'portaliq.claimInvitation'

// The signed-in area, the sign-in screen and the resident menu render only on
// the `/mijn` routes or where a page needs a sign-in, never on the public
// first paint, so they load on demand (site-content S18).
// The area reads through the portal API, which loads on demand as well: the
// component renders only once both have arrived, so it never sees a null `api`.
/**
 * The shell's boot state.
 *
 * - `sessionKnown`: whether the session has been read yet; until then the
 *   signed-in area shows neither the way in nor a page.
 * - `bootSettled`: whether the first load (site, session, route) has settled.
 *   A closed portal shows nothing but its quiet ground until then, so a
 *   visitor sees one layout, never the shell on its way there.
 * - `sessionRead`: the session read started first thing at boot, so it runs
 *   beside the portal read instead of after it.
 * - `skippedSignedOut`: whether a closed portal left its glossary and the
 *   contributions unread while signed out, to read once a session arrives.
 *
 * @return {object} The initial boot state.
 *
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portal-paints-once
 */
function bootState() {
	return {
		sessionKnown: false,
		bootSettled: false,
		sessionRead: null,
		overviewTasksRead: null,
		skippedSignedOut: false,
	}
}

let accountAreaLoad = null

/**
 * The signed-in area and what it reads through, loaded once. A closed portal
 * starts this at boot, beside the session read, so its sign-in is in when the
 * first paint is (closed-portal A5).
 *
 * @return {Promise<object>} The AccountArea component.
 */
function loadAccountArea() {
	if (accountAreaLoad === null) {
		accountAreaLoad = Promise.all([
			import(/* webpackChunkName: "account" */ './components/AccountArea.vue'),
			loadPortalApi(),
			loadWaysInTranslator(),
		]).then(([component]) => component)
	}
	return accountAreaLoad
}

/**
 * What a closed portal's first paint needs besides the session: the signed-in
 * area and its sign-in page. A failure is the async component's to show.
 *
 * @return {Promise<void>} Resolves when loaded or failed.
 */
function preloadClosedSignIn() {
	return Promise.all([
		loadAccountArea(),
		import('./components/chrome/SignInPage.vue'),
	]).then(
		() => undefined,
		() => undefined,
	)
}

const AccountArea = defineAsyncComponent(loadAccountArea)

/**
 * Start loading the signed-in overview's modules (`/mijn` itself): the
 * overview, the block page it draws its blocks with and, when the portal's
 * overview places one, the live widget. The overview imports the same
 * modules once it mounts; started at the session, they load beside the
 * account reads instead of one tier after another. A failure is the
 * overview's to show when it imports them itself.
 *
 * @param {object|null} site The site shell.
 * @return {void}
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
 */
function preloadOverview(site) {
	import('./components/mijn/MijnHome.vue').catch(() => undefined)
	import('./pages/collections/ContributionPage.vue').catch(() => undefined)
	if (overviewPlacesWidget(site)) {
		import('./pages/collections/GridFreeWidget.vue').catch(() => undefined)
	}
}

// The acting-for chooser in the header, only for a portal that puts it there
// and a signed-in resident (residentMenu.actingForInHeader).
const ActingForBar = defineAsyncComponent(
	() =>
		import(
			/* webpackChunkName: "account" */ './components/mijn/ActingForBar.vue'
		),
)

// A page names an article only on campaign pages; its block loads then.
const PageArticleBlock = defineAsyncComponent(
	() =>
		import(
			/* webpackChunkName: "page-article" */ './components/PageArticleBlock.vue'
		),
)

// The page after "Send me a sign-in link" loads only once a link was asked for.
const EmailLinkSent = defineAsyncComponent(
	() => import(/* webpackChunkName: "ways-in" */ './components/EmailLinkSent.vue'),
)
const NotFoundPage = defineAsyncComponent(
	() => import('./components/NotFoundPage.vue'),
)
// A contributed page (`/diensten/{app}/{page}`) loads on demand: few visits
// open one, and the site entry has a size budget (REQ-PTB-011).
const ContributionPage = defineAsyncComponent(
	() => import('./components/ContributionPage.vue'),
)
const SiteBuildiqSquare = defineAsyncComponent(
	() =>
		import(
			/* webpackChunkName: "buildiq-square" */ './components/SiteBuildiqSquare.vue'
		),
)
// The warning before an inactivity sign-out shows only once a session goes
// idle, so it loads then and the site entry stays inside its size budget.
const IdleWarningDialog = defineAsyncComponent(
	() => import('./components/IdleWarningDialog.vue'),
)

// Loaded only when a notice is running, so a portal without one pays nothing
// for it in the site bundle (operate-maintenance-notice).
const SiteNotices = defineAsyncComponent(
	() => import('./components/SiteNotices.vue'),
)

// Loaded only when somebody opens a shared dossier link, so every other
// visitor pays nothing for it in the site bundle (site-shared-dossier).
const AccessibilityStatementPage = defineAsyncComponent(
	() => import('./components/AccessibilityStatementPage.vue'),
)
const DocumentPage = defineAsyncComponent(
	() => import('./components/DocumentPage.vue'),
)
// The generated search page, loaded only on a portal's search route when the
// portal authored no page there (portal-public-search task 5).
const FederatedSearchBlock = defineAsyncComponent(
	() => import('./components/FederatedSearchBlock.vue'),
)
const CosignPage = defineAsyncComponent(() => import('./components/CosignPage.vue'))
const SurveyAnswerPage = defineAsyncComponent(
	() => import('./components/SurveyAnswerPage.vue'),
)
const SharedDossierPage = defineAsyncComponent(
	() => import('./components/SharedDossierPage.vue'),
)

// The guest page for a signed link (identity-guest-page-for-signed-links),
// loaded only when the address carries one.
const PageHelp = defineAsyncComponent(() => import('./components/PageHelp.vue'))

const GuestActionPage = defineAsyncComponent(
	() => import('./pages/GuestActionPage.vue'),
)

// The page a mailed answer link opens, declared by the contributing app
// (portal-written-decision-answer).
const AnswerLinkPage = defineAsyncComponent(
	() => import('./pages/AnswerLinkPage.vue'),
)

// What a mailed way-in link opens (identity-ways-in-screens), loaded only
// when the address carries one.
// With the ways-in translator it is handed (`waysInT`), which loads beside it.
const WayInLink = defineAsyncComponent(() =>
	Promise.all([import('./components/WayInLink.vue'), loadWaysInTranslator()]).then(
		([component]) => component,
	),
)

/**
 * The built-in site renderer.
 *
 * It reads the PUBLIC content API and nothing else — the same endpoints the
 * Docusaurus plugin reads. That is what keeps the CMS headless: if this
 * component ever needed a Portaliq internal, the finding would be that the API
 * is incomplete (ADR-086 §1).
 */
export default {
	name: 'App',

	components: {
		PageHelp,
		AccountArea,
		ContactPrompt,
		ActingForBar,
		BrandHeader,
		FooterColumns,
		SupportBlock,
		GuestActionPage,
		AnswerLinkPage,
		EmailLinkSent,
		WayInLink,
		IdleWarningDialog,
		InstallBanner,
		MarkdownBlock,
		PageArticleBlock,
		NotFoundPage,
		ContributionPage,
		SharedDossierPage,
		SurveyAnswerPage,
		CosignPage,
		DocumentPage,
		AccessibilityStatementPage,
		FederatedSearchBlock,
		SiteBuildiqSquare,
		SiteNotices,
		WidgetGrid,
	},

	/**
	 * The language the page's content is written in, for the blocks that
	 * format a date inside it (site-dates-in-content-language). A function,
	 * so a block reads the current page's language after a navigation.
	 *
	 * @return {{siteContentLocale: () => string}} The provided values.
	 * @spec openspec/specs/site-look/spec.md#requirement-a-date-inside-page-content-must-read-in-the-content-language
	 */
	provide() {
		return {
			siteContentLocale: () => this.contentLocale,
			// The portal's organisation type label, so a line names the kind of
			// organisation that runs it (portal-identity-from-the-admin REQ-PIA-003).
			siteOrganisationType: () => this.site?.organisationTypeLabel || '',
			// How often an open case page reads the case again; 0 reads it once.
			siteCaseRefreshSeconds: () => Number(this.site?.caseRefreshSeconds) || 0,
			// How the portal's forms are laid out when a form block names no
			// presentation of its own (PtForm formPresentation).
			siteFormPresentation: () => String(this.site?.formPresentation || ''),
			// The own area's name and the contact page's route, for the
			// actions of a form that is not available (FormNotAvailable).
			siteAccountLabel: () =>
				this.accountLabel || this.ownAreaLink?.label || '',

			siteContactRoute: () => this.site?.contactRoute || '',
			// The signed-in organisation, for a heading's eyebrow (nlHeading).
			siteOrganisationName: () => String(this.session?.organisationName || ''),
			// The signed-in person, for an eyebrow's `{personName}` (board PtAccount).
			sitePersonName: () => this.residentName,

			siteHref: (route) => this.hrefForRoute(route),
			// The DigiD way in a form's introduction offers to a visitor who is
			// not signed in (board FormStart), worked out when asked so it
			// returns to the page the form is on.
			siteFormSignInWay: () => this.formSignInWayNow(),
			// The portal's own words for the page language, so the help
			// details (written once, in Dutch) read in it too.
			sitePortalWords: () => portalTextsFor(this.site?.texts, this.locale),
		}
	},

	props: {
		/** Explicit site slug, when not resolving by host. */
		portalSlug: {
			type: String,
			default: '',
		},
	},

	data() {
		return {
			// Bumped when a French or German bundle arrives, so `t` reads it
			// (site-french-and-german REQ-SFG-002).
			bundleLoads: 0,
			// A failed sign-in (REQ-BEL-006), or no account on this portal
			// (REQ-PIS-OBJ-007), that the edge sent back; each read once.
			...takeSigninNotices(),
			// A bearer in the fragment means the resident just signed in;
			// read before the session fetch strips it. A fresh sign-in on the
			// home page opens the signed-in area, as `/portal` does.
			freshSignIn: /[#&]token=/.test(String(window.location.hash || '')),
			// Whether the session is read yet, and how the first load went
			// (bootState, closed-portal A5).
			...bootState(),
			// What the signed-in shell loaded for the session (the
			// contributions aggregate, message threads and news feed); the
			// navigation is built from it (src/shared/portalNav.js).
			account: {
				loading: false,
				contributions: null,
				threads: [],
				news: [],
			},

			// The rows a page lists itself per row of (`perRecord`), by
			// `<app>:<collection>` (site-mijn-omgeving-components REQ-SMO-020).
			recordRows: {},
			// lib/residentMenu.js once loaded (loadAccount), null before.
			residentMenuLib: null,
			// The resident's open tasks, counted beside "My tasks" in the menu.
			openTasks: 0,

			// The inbox's unread count after a page changed it, else null.
			unreadOverride: null,
			devError: '',
			// The page on screen is behind the portal's sign-in.
			signInNeeded: false,
			// The answer to a `#confirm-email=` link, or null.
			confirmMessage: null,
			// What came of an invitation link (`#claim=`), or null.
			claimMessage: null,
			// Whether to ask for an e-mail address (slice e's ContactPrompt).
			contactPrompt: false,
			// A signed link for one guest act (`#guest/...`); the page reads it.
			guestLink: String(window.location.hash).startsWith('#guest/'),
			// A mailed way in (`#activate=`, `#invitation=`, `#reference=`).
			wayInLink: hasWayInLink(window.location),
			// The address and moment a sign-in link was asked for, while the
			// portal's status page shows (board zuidwaard/PtSignIn), or null.
			linkSent: null,
			// The browser's install offer, kept until the banner is in.
			installOffer: null,
			site: {},
			// The language the visitor chose with the language switch
			// (`?lang=`), sent on every content read. '' asks for the
			// portal's default.
			chosenLocale: requestedLocale(window.location.search),
			menus: [],
			// Titles of the published pages above the page on screen that no
			// menu names, by route: their crumbs read them, not the slug.
			parentTitles: {},
			parentTitlesLocale: null,
			glossary: [],
			contributions: [],
			session: null,
			// The idle window (signin-session-idle-warning-and-sso T06).
			idleTimes: null,
			idleWarning: false,
			idleSignedOut: false,
			idleTracker: null,
			page: null,
			route: '/',
			// The trailing segment of a route that resolved to its PARENT
			// page — the publication id in `/publicatie/<id>`. Empty for an
			// ordinary page. See `loadRoute`.
			routeParam: '',
			// The title of the shared dossier on screen, once it is read.
			sharedDossierTitle: '',
			surveyTitle: '',
			// Whether the portal authored its own page at the statement's route.
			statementAuthored: false,
			// What a block on the page shows, told by it (site-article-page-follows-the-board).
			subject: null,
			loading: true,
			error: null,
			// The editing context for the route on screen, or null for every
			// visitor who may not edit — which is almost all of them.
			editing: null,
			// Edit mode (portal-in-place-editing): on, its status line, its unmount.
			editMode: false,
			editorStatus: '',
			unmountEditor: null,
			// Set once the probe has refused, and never unset for this page
			// load. It is what keeps a reader's visit to one extra request in
			// total rather than one per navigation: whether a session MAY edit
			// does not change while they browse, only which page it is on.
			editingDenied: false,
		}
	},

	computed: {
		/**
		 * The portal's status page after a sign-in link, in the page language, or null.
		 *
		 * @return {object|null}
		 * @spec openspec/specs/site-chrome/spec.md#requirement-the-portal-may-show-a-status-page-after-a-sign-in-link-is-asked-for
		 */
		linkSentText() {
			return linkSentPage(this.site?.authentication, this.site?.locale)
		},

		/**
		 * Whether the status page shows in place of the page.
		 *
		 * @return {boolean}
		 */
		linkSentShown() {
			return this.linkSent !== null && this.linkSentText !== null
		},

		/**
		 * Theme class for the resolved site.
		 *
		 * Mirrors the fleet's theming convention — a `<variant>-theme` class
		 * whose tokens come from themiq. Portaliq defines no tokens of its own
		 * (ADR-086 §6); if the theme does not resolve, the page is unstyled
		 * rather than silently restyled to somebody else's brand.
		 *
		 * @return {string} The theme class, or ''.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-request-must-resolve-to-exactly-one-portal-or-to-none
		 */
		themeClass() {
			return this.site.theme ? `${this.site.theme}-theme` : ''
		},

		/**
		 * Whether the portal is closed: the site record says so, or, before it
		 * has loaded, the page config the server inlined with the shell.
		 *
		 * @return {boolean} True for a closed portal.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portal-paints-once
		 */
		closedPortal() {
			return this.site.closed === true || runtimeConfig().closed === true
		},

		/**
		 * Whether a closed portal still holds its first paint: until the site,
		 * the session and the route have settled it shows only its ground, no
		 * header, no footer and no loading line, so there is one first paint
		 * and one final layout, signed out and signed in alike.
		 *
		 * @return {boolean} True while the closed portal holds.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portal-paints-once
		 */
		closedBootHold() {
			return this.closedPortal && !this.bootSettled
		},

		/**
		 * Whether a closed portal's sign-in is the whole page: signed out, on
		 * the screen where the signed-in area shows its way in, with no one-off
		 * screen (a guest link, a mailed way in, the sent-link page) or the
		 * editor in its place. The header, hero and footer regions then stay
		 * out, as board conduction/PtSignIn draws it. A sign-in page that says
		 * `chrome: true` keeps them (board commonground/PtSignIn).
		 *
		 * @return {boolean} True when the sign-in fills the page.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portals-sign-in-fills-the-page
		 */
		fullPageSignIn() {
			return (
				this.site.closed === true
				&& this.signedOutOnSignIn
				&& !this.signInReplaced
				&& this.site?.authentication?.signInPage?.chrome !== true
			)
		},

		/**
		 * Whether the visitor is known to be signed out and stands where the
		 * signed-in area shows its way in.
		 *
		 * @return {boolean} True on the sign-in screen, signed out.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portals-sign-in-fills-the-page
		 */
		signedOutOnSignIn() {
			return (
				this.sessionKnown
				&& !this.session
				&& Boolean(this.accountRoute || this.signInNeeded)
			)
		},

		/**
		 * Whether a one-off screen (a guest link, a mailed way in, the sent-link
		 * page) or the editor stands in the sign-in's place.
		 *
		 * @return {boolean} True when the sign-in is not on screen.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portals-sign-in-fills-the-page
		 */
		signInReplaced() {
			return Boolean(
				this.guestLink
				|| this.wayInLink
				|| this.linkSentShown
				|| this.editMode,
			)
		},

		/**
		 * The portal's languages for the row inside a full-page sign-in.
		 *
		 * @return {Array<object>} `{locale, label, href}` entries.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portals-sign-in-fills-the-page
		 */
		signInLanguages() {
			return Array.isArray(this.languages.locales)
				? this.languages.locales
				: []
		},

		/**
		 * Whether the page body already opens with its own heading.
		 *
		 * Only a `hero` qualifies today: it is the one block that renders a
		 * page-level heading. Asking the BODY rather than trusting a flag keeps
		 * this true by construction — a page gains or loses its own heading by
		 * gaining or losing the block that draws one.
		 *
		 * @return {boolean} True when the renderer must not add a title heading.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		/**
		 * Whether this page's body is a widget grid rather than markdown.
		 *
		 * Decides whether the page wears `utrecht-article`, which carries a
		 * prose `max-inline-size` — see the template.
		 *
		 * @return {boolean} True when the body is a grid.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		/**
		 * The breadcrumb trail for the current route.
		 *
		 * Built from the route's own segments, with the CURRENT page's title
		 * used for the last crumb once the page has loaded. Intermediate
		 * segments are humanised from the path rather than looked up — an
		 * ancestor need not be a page at all (`/publicatie` is a page,
		 * `/publicatie/<id>` is a subject), so asking the CMS for a title per
		 * ancestor would 404 on the common case.
		 *
		 * @return {Array<object>} `{route, label}` crumbs, home first.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		breadcrumbs() {
			// The page after a sign-in link was asked for sits under Log in.
			if (this.linkSentShown) {
				return signInCrumbs('/mijn', this.t, this.hrefForRoute)
			}
			// A missing page is no place on the site to trail to (NotFound).
			if (this.error && this.error.status === 404) {
				return []
			}
			if (this.accountRoute) {
				// A portal may show its own area without a trail (own-area-without-trail, board kvk/PtHome).
				if (this.site?.ownAreaBreadcrumb === false) {
					return []
				}
				// Signed out, the own area is the sign-in page.
				if (!this.session) {
					// A sign-in page that says `breadcrumb: false` stands without a trail (board kvk/PtSignIn).
					if (
						authenticationIn(
							this.site?.authentication,
							this.site?.locale,
						).signInPage?.breadcrumb === false
					) {
						return []
					}
					return signInCrumbs(this.route, this.t, this.hrefForRoute)
				}
				return accountCrumbs(this.accountEntry, this.t, this.hrefForRoute, {
					route: this.route,
					groups: this.residentMenu,
				})
			}
			// The statement, a document page and a shared dossier: no page sits
			// at their parents and their ids or tokens are not words.
			const ownLabel = this.ownRouteCrumbLabel()
			if (ownLabel !== null) {
				return this.homeAndHereCrumbs(ownLabel)
			}
			// A page that names its own place in the site (board
			// frankendesk/PtService) keeps that trail; with a subject on
			// screen the route's own trail stands.
			const named = this.subject
				? null
				: authoredTrail(
						this.page && this.page.body,
						{ route: this.route, label: this.page && this.page.title },
						(route) => this.hrefForRoute(route),
					)
			if (named !== null) {
				return named
			}
			const crumbs = [
				{ route: '/', label: this.t('Home'), href: this.hrefForRoute('/') },
			]
			const segments = String(this.route || '/')
				.split('/')
				.filter(Boolean)

			segments.forEach((segment, index) => {
				const route = `/${segments.slice(0, index + 1).join('/')}`
				const isLast = index === segments.length - 1

				// The id segment of `/publicatie/<id>` is not a word; the
				// page's own title is what a visitor recognises.
				let fromRoute = segment.charAt(0).toUpperCase() + segment.slice(1)
				if (isLast === true && this.page && this.page.title) {
					fromRoute = this.page.title
				}
				// The header menu's own words for a route it names, so the trail
				// reads like the menu ("Home › Afval"), on every crumb; a portal
				// that chooses `breadcrumb: page` names the page on screen by its
				// own title (site-breadcrumb-follows-the-school-boards).
				const label = crumbLabel({
					fromRoute,
					fromMenu: menuLabelFor(this.menus, route),
					isLast,
					pageTitle: this.page?.title,
					choice: this.site.breadcrumb,
					fromPage: isLast ? '' : this.parentTitles[route] || '',
				})

				crumbs.push({ route, label, href: this.hrefForRoute(route) })
			})

			return subjectCrumbs(crumbs, this.subject, {
				labelFor: (route) => menuLabelFor(this.menus, route),
				hrefFor: (route) => this.hrefForRoute(route),
			})
		},

		/**
		 * The route the header menu marks: inside the section of the subject
		 * on screen when a block told one, else the route. With the resident
		 * menu in the header bar, a case opened from "Mijn zaken" marks that
		 * item, as the side menu does (AccountArea's menuRoute); board
		 * kvk/PtStatus draws the "Mijn zaken" tab current on the case page.
		 *
		 * @return {string} The route.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-article-page-follows-the-board/specs/site-look/spec.md#requirement-a-news-article-reads-like-the-article-board
		 * @spec openspec/specs/site-resident-menu/spec.md
		 */
		menuRoute() {
			// A tab of a head's row marks the row's own item (page-head-tabs).
			const route = tabRowMenuRoute(
				menuRouteOf(this.route, this.subject),
				this.site?.pageHeads,
			)
			if (!this.ownBarMenu) {
				return route
			}
			// ownBarMenu is null until lib/residentMenu.js has loaded.
			const lib = this.residentMenuLib
			return lib.menuCurrentRoute(route, {
				groups: lib.residentMenuGroups(this.nav, this.residentMenuSource),
				nav: this.nav,
				contributions: this.account?.contributions || null,
			})
		},

		/**
		 * Whether this page's body is a widget grid rather than markdown.
		 *
		 * Decides whether the page wears `utrecht-article`, which carries a
		 * prose `max-inline-size` — see the template.
		 *
		 * @return {boolean} True when the body is a grid.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		bodyIsGrid() {
			return (
				(this.page && this.page.body && this.page.body.type === 'grid')
				=== true
			)
		},

		/**
		 * Whether the page body already declares its own heading.
		 *
		 * @return {boolean} True when the renderer must not add a title.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 * @spec openspec/specs/site-look/spec.md#requirement-a-page-must-have-one-title-heading
		 */
		bodyProvidesHeading() {
			const body = this.page.body || {}
			const main = body.type === 'grid' ? this.regions.main : []

			// A block that renders its SUBJECT's name owns the page heading.
			//
			// `hero` states the page's own title. `publicationDetail` states
			// the publication's, which is the more specific and more useful
			// one — so a detail page printed "Publicatie" as an h1 and then
			// "Subsidieregister Rotterdam" as another, two page titles where
			// the reference has one, and the generic one first.
			//
			// A hero in the hero region counts too, the portal's included: the
			// page then keeps one h1 (REQ-PTB-009). So does an `nlHeading` at
			// level 1 (site-page-layout).
			return blocksOwnHeading([...this.regions.hero, ...main])
		},

		/**
		 * Every region's blocks for the page on screen: the page's own, else
		 * the portal's, else the default shell.
		 *
		 * @return {object} Region name to widgets, all five present.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-regions-must-resolve-page-first-then-portal-then-default-req-ptb-009
		 */
		regions() {
			return resolveRegions(
				pageRegionsOf(this.page && this.page.body),
				this.site.regions,
			)
		},

		/**
		 * The rows the page body paints edge to edge on a tone of the theme
		 * (rows-on-a-band); only the main region's grid draws them, since
		 * their row numbers are the page body's.
		 *
		 * @return {Array<{from: number, to: number, tone: string}>}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-paint-rows-on-a-band-of-the-theme-req-rob-001
		 */
		pageRowBands() {
			return rowBandsOf(this.page && this.page.body)
		},

		/**
		 * What every widget grid on the page is handed by the host.
		 *
		 * @return {object} The WidgetGrid props besides `widgets`.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007
		 */
		// What every widget grid tells the shell.
		gridListeners() {
			return {
				navigate: this.go,
				search: this.goSearch,
				subject: this.onSubject,
			}
		},

		gridContext() {
			return {
				glossary: this.glossary,
				contributions: this.contributions,
				routeParam: this.routeParam,
				portal: this.site.slug || '',
				signedIn: this.session !== null,
				audience: this.session?.audience || '',
				// A note's line for the signed-in visitor names them (board frankendesk/PtService).
				signedInName: this.residentName,
				searchInsideDocuments: this.site.searchInsideDocuments !== false,
				// "Fout melden" and the withdrawal notice, both opt-in
				// (publication-error-reports-and-withheld-notices).
				publications: this.site.publications || null,
				organisation: this.site.organisation || null,
				navigation: this.navigation,
				languages: this.languages,
				// The portal's sign-in ways, for the nlSignIn block (lane L2, G-13).
				signInRoutes: this.signInRoutes,
				// The help details every form offers (help-texts-and-form-help).
				portalHelp: this.site.help || null,
				// The portal's hero image, for a hero without its own
				// (portal-identity-from-the-admin REQ-PIA-002).
				heroImage: this.site.heroImage || '',
				// A fixed-width aside column (site-aside-column).
				aside: asideOf(this.page && this.page.body),
				// The room between the columns, when the page names it.
				columnGap: columnGapOf(this.page && this.page.body),
				// The Mijn omgeving widgets' data, only with a session
				// (site-nlds-widget-palette REQ-SNW-012).
				mijn: this.mijnContext,
			}
		},

		/**
		 * What the signed-in shell holds for the Mijn omgeving widgets on a
		 * CMS page: the api bound to the visitor's bearer, the contributions
		 * the server answered for them, the navigation and the translator.
		 * Null without a session, so a widget reads nothing.
		 *
		 * @return {object|null} The data, or null.
		 *
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		mijnContext() {
			if (!this.session) {
				return null
			}
			// The portal API is in before a session is; only a failed load
			// leaves it out, and then no widget gets a context to read with.
			if (!this.api) {
				return null
			}
			return {
				api: this.api,
				contributions: this.account?.contributions?.contributions || [],
				nav: this.nav,
				t: this.t,
				locale: this.locale,
			}
		},

		/**
		 * The language switch's data: the portal's own locales as links to
		 * this page in each, and the one in effect. The content API answered
		 * both on `/site` (ContentController::site), so nothing here invents
		 * a language.
		 *
		 * @return {{locales: Array<object>, current: string, codes: boolean}} The switch's props.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
		 */
		languages() {
			return {
				locales: languageEntries(
					this.site.locales,
					this.hrefForRoute(this.route),
				),

				current: this.site.locale || '',
				// The header names them by code (NL, EN) when the portal asks (site-french-and-german T05).
				codes: this.site.languageSwitch === 'codes',
			}
		},

		/**
		 * The header's search box, and the page every search box opens
		 * (site-chrome-follows-the-design).
		 *
		 * @return {object} `{enabled, placeholder, route}`.
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
		 */
		headerSearch() {
			return headerSearchOf(this.site)
		},

		/**
		 * Where a search box sends a term: the portal's search page.
		 *
		 * @return {string} The route, `/zoeken` unless the portal names another.
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
		 */
		searchRoute() {
			return this.headerSearch.route
		},

		/**
		 * What the resident menu is built from: the translator, the unread
		 * count, the address of a route, the known rows, the portal's own
		 * groups (zuiddrecht-resident-pages-match-the-boards), the items it
		 * leaves out (resident-menu-leave-out), the open tasks and the
		 * running cases per theme (life-domain-theme-pages T10).
		 *
		 * @return {object} The second argument of residentMenuGroups().
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-parity-must-be-measured-before-the-react-portal-goes-req-srp-051
		 */
		residentMenuSource() {
			return {
				t: this.t,
				unread: this.unreadCount,
				hrefFor: this.hrefForRoute,
				recordRows: this.recordRows,
				layout: this.site?.residentMenu?.groups,
				leaveOut: this.site?.residentMenu?.leaveOut,
				onlyDeclared: this.site?.residentMenu?.onlyDeclared === true,
				openTasks: this.openTasks,
				locale: this.locale,
				// From the menu's own chunk: this source is read only with it.
				themeCases: this.residentMenuLib
					? this.residentMenuLib.themeCaseCounts(
							this.account?.contributions?.contributions,
							this.recordRows,
						)
					: {},

				area: this.accountLabel,
			}
		},

		/**
		 * The menu block's data: the header menus and the signed-in
		 * navigation in groups, the route on screen, and the labels in the
		 * site's language (site-navigation-block).
		 *
		 * @return {object} `{groups, currentRoute, label, toggleLabel}`.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-menu-block-must-show-the-portals-navigation-in-groups
		 */
		navigation() {
			return {
				groups: navigationGroups({
					// The resident's own items in the groups of the menu beside
					// `/mijn` (site-resident-menu), so both menus read alike.
					residentGroups:
						this.session && this.nav.length > 0 && this.residentMenuLib
							? this.residentMenuLib.residentMenuGroups(
									this.nav,
									this.residentMenuSource,
								)
							: [],
					menus: menusWithAddresses(
						headerMenusOf(this.menus),
						this.hrefForRoute,
					),
				}),

				currentRoute: this.route,
				label: this.t('Menu'),
				toggleLabel: this.t('Menu'),
			}
		},

		/**
		 * Whether the CMS page carries a menu block, so the header leaves
		 * its own menu out and every link is on the page once.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-with-a-menu-block-must-leave-the-header-menu-out
		 */
		menuOnPage() {
			return hasNavigationBlock(this.regions) && !this.accountRoute
		},

		/**
		 * Whether the side region renders as a menu column left of the
		 * content: it holds a menu block and the screen is a CMS page, not a
		 * one-off link or the editor. The signed-in area (`/mijn`) has its
		 * own menu beside the content (ResidentMenu, site-resident-menu).
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-with-a-menu-block-must-leave-the-header-menu-out
		 */
		showSideMenu() {
			return (
				sideMenuOf(this.regions)
				&& !this.pageReplaced
				&& this.page !== null
				&& !this.accountRoute
			)
		},

		/**
		 * Whether something other than the CMS page fills the content: a
		 * one-off screen, an error, or the editor on a page.
		 *
		 * @return {boolean}
		 */
		pageReplaced() {
			return this.oneOffScreen || Boolean(this.error) || this.editingPage
		},

		/**
		 * Whether the screen is one a link opens on its own: a guest link, a
		 * mailed way in, a shared dossier or the accessibility statement.
		 *
		 * @return {boolean}
		 */
		oneOffScreen() {
			return Boolean(
				this.guestLink
				|| this.wayInLink
				|| this.sharedDossierRoute
				|| this.surveyRoute
				|| this.cosignRoute
				|| this.statementRoute,
			)
		},

		/**
		 * Whether the editor is open on a page.
		 *
		 * @return {boolean}
		 */
		editingPage() {
			return Boolean(
				this.editMode
				&& this.editing
				&& (this.editing.pageId || this.editing.mijn),
			)
		},

		/**
		 * Whether the header region draws the brand header, which carries the
		 * buildiq square in its utility row.
		 *
		 * @return {boolean} True when a `brandHeader` block is in the header.
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-buildiq-squares-menu-must-follow-the-edit-state-req-pgw-004
		 */
		headerHasBrandHeader() {
			return (this.regions?.header || []).some(
				(block) => block && block.widgetKey === 'brandHeader',
			)
		},

		/**
		 * The menus shown in the header bar: the website's own pages, never
		 * the resident's items.
		 *
		 * PLACEMENT COMES FROM `position`, WHICH IS WHAT THAT FIELD IS FOR — the
		 * register describes it as "ordering of this menu relative to others on
		 * the same portal (a header menu versus a footer menu)". So the rule is
		 * read off the existing contract rather than added to it: no schema
		 * change, no data migration, and a portal that declares one menu keeps
		 * behaving exactly as it did.
		 *
		 * Position 0 is the header. Everything else is a footer column.
		 *
		 * THE SIGNED-IN NAVIGATION USED TO BE ONE MORE MENU HERE, and a resident
		 * with a few apps installed got a bar of twenty links: the website's
		 * pages and every app's pages in one row. It now sits beside the content
		 * on the `/mijn` pages (residentMenu below, site-resident-menu), unless
		 * the portal draws it in this bar instead (`residentMenu.inHeader`),
		 * never both.
		 *
		 * @return {Array} The header menus.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-blue-bar-must-carry-the-websites-pages-only-req-srm-001
		 */
		headerMenus() {
			// A portal that draws the own menu in the bar shows it there once
			// signed in, in place of the website's pages (ownBarMenu below).
			if (this.ownBarMenu) {
				return [this.ownBarMenu]
			}
			// A menu link opens its page where the site is served under the
			// app path as well as on a portal domain (siteAddress.js).
			return menusWithAddresses(headerMenusOf(this.menus), this.hrefForRoute)
		},

		/**
		 * The resident's own menu in groups, shown beside the content on the
		 * `/mijn` pages only (AccountArea); empty when signed out.
		 *
		 * @return {Array<object>} The groups.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
		 */
		residentMenu() {
			// In the header bar it is on the page once already.
			if (this.residentMenuInHeader) {
				return []
			}
			const lib = this.residentMenuLib
			if (!lib || !lib.showsResidentMenu(this.session, this.route, this.nav)) {
				return []
			}
			return lib.residentMenuGroups(this.nav, this.residentMenuSource)
		},

		/**
		 * Whether the chooser of for whom the resident acts stands in the
		 * header beside their name instead of above Mijn overzicht: the
		 * portal asks for it and a resident is signed in. It shows nothing
		 * for a resident who holds no mandate.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
		 */
		actingForInHeader() {
			return (
				this.site?.residentMenu?.actingForInHeader === true
				&& Boolean(this.session)
			)
		},

		/**
		 * @return {string} The resident's name, for "Uzelf, {name}" in the header chooser.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-must-see-and-switch-for-whom-they-act-req-smo-008
		 */
		residentName() {
			// The name the header shows (BrandHeader's personName); person.js
			// stays out of the site entry (public-bundle-budget).
			return String(
				this.session?.displayName || this.session?.name || '',
			).trim()
		},

		/**
		 * Whether the resident menu stands in the header bar instead of
		 * beside the content: the portal asks for it and a resident is
		 * signed in with something to put in it.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
		 */
		residentMenuInHeader() {
			return (
				this.site?.residentMenu?.inHeader === true
				&& Boolean(this.session)
				&& Array.isArray(this.nav)
				&& this.nav.length > 0
			)
		},

		/**
		 * What the bar's dropdowns read for their counted lines: the portal's
		 * summaries, the counts and rows those read, and the page language
		 * (board conduction/PtChrome).
		 *
		 * @return {object} `{title, descriptions, summaries, badges, recordRows, locale}`.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
		 */
		barMenuNamed() {
			const menu = this.site?.residentMenu || {}
			return {
				title: this.accountLabel || this.t('My area'),
				descriptions: menu.descriptions,
				summaries: menu.summaries,
				badges: menu.badges,
				recordRows: this.recordRows,
				locale: this.locale,
			}
		},

		/**
		 * The resident menu as one bar menu for the header, null unless the
		 * portal draws it there (board rijkshuisstijl/PtHeader).
		 *
		 * @return {object|null} `{title, items}`.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
		 */
		ownBarMenu() {
			const lib = this.residentMenuInHeader ? this.residentMenuLib : null
			if (!lib) {
				return null
			}
			return lib.withSummaries(this.describedBarMenu, this.barMenuNamed)
		},

		/**
		 * The bar menu with the portal's item descriptions, before the counted
		 * lines go under its dropdowns; read only through ownBarMenu, which
		 * checks the menu is drawn in the header.
		 *
		 * @return {object|null} `{title, items}`.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
		 */
		describedBarMenu() {
			const lib = this.residentMenuLib
			return lib.withDescriptions(
				lib.residentBarMenu(
					lib.residentMenuGroups(this.nav, this.residentMenuSource),
					this.accountLabel || this.t('My area'),
				),
				this.residentMenuDescribe,
			)
		},

		/**
		 * The portal's one-line descriptions of the bar's dropdown items and
		 * the page language they are read in (board conduction/PtChrome).
		 *
		 * @return {{descriptions: object|undefined, locale: string}} The two.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
		 */
		residentMenuDescribe() {
			return {
				descriptions: this.site?.residentMenu?.descriptions,
				locale: this.locale,
			}
		},

		/**
		 * The top right link to the resident's own area, null when signed out.
		 *
		 * @return {object|null} The link.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-header-must-hold-the-name-the-way-to-the-own-area-and-sign-out-req-srm-003
		 */
		ownAreaLink() {
			return ownAreaLinkFor(this.session, this.t, this.hrefForRoute)
		},

		/**
		 * The notices above every page: the public ones, and once a resident
		 * is signed in also the signed-in ones the shell carries, each once
		 * (operate-maintenance-notice, REQ-SRP-010).
		 *
		 * @return {Array<object>} The notices.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-notices-must-show-above-every-page-req-srp-010
		 */
		shownNotices() {
			return noticesFor(
				this.site.notices,
				runtimeConfig().portalNotices,
				this.session !== null,
			)
		},

		/**
		 * The language the page's content is written in: the page record's
		 * own `locale`, else the site's. A Dutch page on a portal that also
		 * serves English stays Dutch for an English browser, so its dates read
		 * "2 oktober", not "2 October" (site-dates-in-content-language). Also
		 * the page's `lang`, so a screen reader reads the content in its own
		 * language (WCAG 3.1.2).
		 *
		 * @return {string} A two-letter language.
		 * @spec openspec/specs/site-look/spec.md#requirement-a-date-inside-page-content-must-read-in-the-content-language
		 */
		contentLocale() {
			const own = String(this.page?.locale || '').trim()
			return own !== '' ? own.slice(0, 2).toLowerCase() : this.locale
		},

		/**
		 * The site's language: the portal's, else the document's.
		 *
		 * @return {string} A language code, `nl` when nothing says otherwise.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		locale() {
			const lang =
				this.site.locale
				|| (typeof document !== 'undefined' && document.documentElement.lang)
				|| 'nl'
			return String(lang).slice(0, 2).toLowerCase()
		},

		/**
		 * The portal's name for the own area in the page language:
		 * `accountLabels[locale]`, else its language (`en` for `en-GB`), else `accountLabel`.
		 *
		 * @return {string} The label, or ''.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
		 */
		accountLabel() {
			return portalTextIn(
				this.site?.accountLabel,
				this.site?.accountLabels,
				this.locale,
			)
		},

		/**
		 * The site translator: English source strings, Dutch and English
		 * bundles shared with `/portal` (src/shared/i18n).
		 * The resident's own area reads under the name the portal gives its
		 * account button, when it gives one.
		 *
		 * @return {(key: string, vars?: object) => string} The translator.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-the-own-area-must-carry-the-name-the-portal-gives-it
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
		 */
		t() {
			// Read so a bundle that arrives later re-translates the page.
			void this.bundleLoads
			return withAreaName(
				withPortalTexts(
					createTranslator(this.locale),
					this.site?.texts,
					this.locale,
				),
				this.accountLabel,
			)
		},

		/**
		 * How a resident signs in here, from the shell (`site()` in
		 * PortalPageController): dev login, silent sign-in, organisation.
		 *
		 * @return {object} The sign-in settings, possibly empty.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		signinConfig() {
			return runtimeConfig().signin || {}
		},

		/**
		 * The shared portal API, bound to this portal and to the bearer
		 * this tab keeps (sessionStorage, per tab).
		 *
		 * @return {object} The API.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		api() {
			// Null until lib/portalApiLoader.js has loaded the module; every
			// reader waits for it (portalApiReady) or needs a session, which is
			// only set once the module is in.
			const lib = portalApiLib.value
			if (!lib) {
				return null
			}
			return lib.createPortalApi(...this.portalApiArgs)
		},

		/**
		 * What binds the portal API to this portal and this tab's bearer.
		 *
		 * @return {Array<object>} `[config, store]` for createPortalApi().
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		portalApiArgs() {
			return [
				{
					apiBase: authBaseFrom(resolveApiBase()),
					organisationSlug: this.site.slug || this.portalSlug || '',
					audience: this.signinConfig.audience || '',
					language: this.locale,
				},
				{
					getToken: () => adoptSessionToken() || null,
					setToken: storeSessionToken,
				},
			]
		},

		/**
		 * The person's organisations for the account menu's switch.
		 *
		 * @return {Array<object>} `{clientId, organisationName, active}` entries.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
		 */
		organisations() {
			return organisationList.value
		},

		/**
		 * The organisation switch's calls, bound like the portal API; null
		 * until its module is in.
		 *
		 * @return {object|null} From createOrganisationApi().
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
		 */
		organisationApi() {
			const lib = portalApiLib.value
			return lib ? lib.createOrganisationApi(...this.portalApiArgs) : null
		},

		/**
		 * The signed-in navigation, empty when signed out.
		 *
		 * @return {Array<object>} The entries.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		nav() {
			if (
				!this.session
				|| !this.account.contributions
				|| !this.residentMenuLib
			) {
				return []
			}
			// A portal may name a contributed page its own way (residentMenu.labels).
			return this.residentMenuLib.withPortalNames(
				buildNav(
					// A portal may count a contributed page (residentMenu.badges).
					this.residentMenuLib.withPortalBadges(
						this.account.contributions.contributions,
						this.site?.residentMenu?.badges,
					),
					this.t,
					shellSections({ session: this.session, ...this.account }),
				),
				this.site?.residentMenu?.labels,
				this.locale,
			)
		},

		/**
		 * @return {boolean} Whether the route on screen is in the signed-in area.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		accountRoute() {
			return isAccountRoute(this.route)
		},

		/**
		 * @return {boolean} Whether the route on screen is a shared dossier link.
		 *
		 * @spec openspec/specs/site-shared-dossier/spec.md#requirement-a-shared-dossier-link-must-open-a-public-page-req-ssd-001
		 */
		sharedDossierRoute() {
			return isSharedDossierRoute(this.route)
		},

		/**
		 * @return {boolean} Whether a survey answered by link is on screen.
		 *
		 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
		 */
		surveyRoute() {
			return isSurveyRoute(this.route)
		},

		/**
		 * @return {string} The survey link's anchor on screen, or ''.
		 *
		 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
		 */
		surveyAnchor() {
			return surveyAnchor(this.route)
		},

		/**
		 * @return {boolean} Whether the co-sign page is on screen.
		 *
		 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
		 */
		cosignRoute() {
			return isCosignRoute(this.route)
		},

		/**
		 * @return {{publicationId: string, documentId: string}|null} The ids of the
		 *   document page on screen, or null on any other route.
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		documentRoute() {
			return documentRouteOf(this.route)
		},

		/**
		 * The contributed page on screen, resolved from the contributions
		 * already loaded rather than a second request: the public contract
		 * carries every page a contributing app publishes, so asking the CMS
		 * for a `/diensten/…` route would be a guaranteed 404.
		 *
		 * @return {{page: object, contribution: object}|null} The page and the
		 *   contribution whose actions it names, or null.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-a-contributed-page-must-be-reachable-at-its-own-route-req-ptb-011
		 */
		contributionPage() {
			return resolveContributionPage(this.contributions, this.route)
		},

		/**
		 * The answer link on screen: a path a contributing app declared on an
		 * action (`answerLink`), read from the contributions already loaded.
		 *
		 * @return {object|null} The match of `resolveAnswerLink`, or null.
		 *
		 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
		 */
		answerLink() {
			return resolveAnswerLink(this.answerLinkSources(), this.route)
		},

		/**
		 * @return {string} The co-signer's bearer once a session is known, else ''.
		 */
		cosignToken() {
			return this.session ? adoptSessionToken() || '' : ''
		},

		/**
		 * @return {boolean} Whether the generated search is on screen: the
		 *   search route, with no authored page there.
		 *
		 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
		 */
		generatedSearch() {
			return showsGeneratedSearch(this.route, {
				searchRoute: this.searchRoute,
				loading: this.loading,
				error: this.error,
			})
		},

		/**
		 * @return {object} The search block's options for the generated search.
		 *
		 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
		 */
		generatedSearchProps() {
			return generatedSearchProps(
				contentSearchEndpoint(
					resolveApiBase(),
					this.site?.slug || this.portalSlug,
				),
				this.t,
			)
		},

		/**
		 * @return {boolean} Whether the generated accessibility statement is on
		 *   screen: its route, with no authored page there.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002
		 */
		statementRoute() {
			return showsGeneratedStatement(this.route, {
				loading: this.loading,
				authored: this.statementAuthored,
			})
		},

		/**
		 * @return {string} The share token of the route on screen, or ''.
		 *
		 * @spec openspec/specs/site-shared-dossier/spec.md#requirement-a-shared-dossier-link-must-open-a-public-page-req-ssd-001
		 */
		sharedDossierToken() {
			return sharedDossierToken(this.route)
		},

		/**
		 * @return {string} The Nextcloud instance root other apps are reached under.
		 *
		 * @spec openspec/specs/site-shared-dossier/spec.md#requirement-a-shared-dossier-link-must-open-a-public-page-req-ssd-001
		 */
		instanceRoot() {
			return instanceRootFrom(resolveApiBase())
		},

		/**
		 * @return {object|null} The navigation entry the route names.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		accountEntry() {
			return navEntryForRoute(this.nav, this.route)
		},

		/**
		 * The bell, help and account menu the portal declares in `headerTools`
		 * (boards conduction/PtHeader, commonground/PtHeader).
		 *
		 * @return {{accountMenu: boolean, actions: Array}} The header's signed-in tools.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-may-carry-a-utility-bar-and-one-action-req-hub-001
		 */
		headerTools() {
			return headerToolsOf(this.site?.headerTools, {
				t: this.t,
				unread: this.unreadCount,
				locale: this.locale,
				session: this.session,
			})
		},

		/**
		 * @return {number} The inbox's unread count.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		unreadCount() {
			return (
				this.unreadOverride ?? (this.account.contributions?.unreadCount || 0)
			)
		},

		/**
		 * @return {string} The one sentence a failed sign-in shows.
		 *
		 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-a-failed-login-returns-to-the-login-screen-without-a-reason-req-bel-006
		 */
		signinFailedMessage() {
			return this.t(
				'Signing in did not work. Try again or choose another way in.',
			)
		},

		/**
		 * @return {string} The sentence the sign-in header shows: a failed sign-in, else no access, else ''.
		 *
		 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-nextcloud-user-without-portal-access-gets-a-page-not-json-req-pis-obj-007
		 */
		signinMessage() {
			return this.signinFailed
				? this.signinFailedMessage
				: this.signinNoAccessMessage
		},

		/**
		 * @return {string} The no-access sentence after the Nextcloud way in, or ''.
		 *
		 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-nextcloud-user-without-portal-access-gets-a-page-not-json-req-pis-obj-007
		 */
		signinNoAccessMessage() {
			if (!this.signinNoAccess) {
				return ''
			}
			return this.t(
				'Your account has no access to this portal yet. Ask your contact at {organisation} for access.',
				{ organisation: String(this.site?.title || '') },
			)
		},

		/**
		 * The portal's header shape, `double` unless it chose `single`.
		 *
		 * @return {string} The variant.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
		 */
		headerVariant() {
			return headerVariantOf(this.site, this.session !== null)
		},

		/**
		 * The register destination the portal declares, or null.
		 *
		 * @return {object|null} `{href, label}`.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
		 */
		registerRoute() {
			return registerRouteOf(this.site)
		},

		/**
		 * The support hours and outage line the site configures, only while
		 * a client is signed in.
		 *
		 * @return {object|null} `{hours, outage}`, or null.
		 *
		 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
		 */
		supportBlock() {
			return supportBlockOf(
				supportInLanguage(this.site?.support, this.locale),
				this.session !== null,
			)
		},

		/**
		 * The footer's link columns: position 1, and any position the legal
		 * strip does not claim.
		 *
		 * @return {Array} The footer menus.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
		 */
		footerMenus() {
			return footerMenusOf(this.menus)
		},

		/**
		 * The legal strip's links: the portal's own, else its strip menu's.
		 *
		 * @return {Array} `{label, href}` entries.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002
		 */
		legalLinks() {
			// Every portal links its accessibility statement from the footer
			// (site-accessibility-statement REQ-SAS-002): in the legal strip,
			// unless a footer column already does.
			return withStatementLink(
				legalLinksOf(this.site, this.menus),
				this.t('Accessibility'),
				this.footerMenus,
			)
		},

		/**
		 * The full-page sign-in's legal links: it shows no footer, so the
		 * footer column that links the statement joins the legal links.
		 *
		 * @return {Array} `{label, href}` entries.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portals-sign-in-fills-the-page
		 */
		signInLegalLinks() {
			return withStatementLink(
				signInFootLinks(this.legalLinks, this.footerMenus),
				this.t('Accessibility'),
			)
		},

		/**
		 * The doors the site config opens besides the sign-in buttons.
		 *
		 * @return {object} See waysInFrom().
		 *
		 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/tasks.md#T07
		 */
		waysIn() {
			return waysInFrom(this.signinConfig)
		},

		/**
		 * The translator of the ways in: the site's, with their own strings
		 * for the keys its bundle lacks.
		 *
		 * @return {Function}
		 *
		 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/tasks.md#T08
		 */
		waysInT() {
			// The site's own translator until lib/waysInTranslatorLoader.js has
			// loaded the ways' strings; the screens that read it wait for them.
			const lib = waysInTranslatorLib.value
			return lib ? lib.waysInTranslator(this.t, this.locale) : this.t
		},

		/**
		 * The portal API base the guest page posts to.
		 *
		 * @return {string} The base, `.../portal/api`.
		 *
		 * @spec openspec/changes/archive/2026-10-01-identity-guest-page-for-signed-links/tasks.md#T03
		 */
		guestAuthBase() {
			return authBaseFrom(resolveApiBase())
		},

		/**
		 * The portal's footer in the page language.
		 *
		 * @return {object} `footer`, or its translation for the page language.
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-may-speak-each-language-of-the-site
		 */
		footerInLocale() {
			return footerIn(this.site?.footer, this.locale)
		},

		/**
		 * The sign-in routes this portal offers, from its DECLARED modes.
		 *
		 * Derived from `/api/content/site`, so the decision travels on the
		 * public contract even though the act of signing in does not.
		 *
		 * @return {Array} Zero or more routes.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-must-offer-only-the-sign-in-routes-it-declares
		 */
		signInRoutes() {
			// The cards in the page language (sign-in page per language).
			const site = {
				...this.site,
				authentication: authenticationIn(
					this.site?.authentication,
					this.locale,
				),
			}
			return signInRoutes(site, {
				authBase: authBaseFrom(resolveApiBase()),
				t: this.t,
				// One click on a demo per example resident, beside the portal's
				// own ways in (demo-sign-in-beside-the-account).
				exampleResident: this.signinConfig.exampleResident || '',
				demoResidents: this.signinConfig.exampleResidents || [],
				// The e-mail link, behind the instance switch (sign-in-with-an-email-link).
				emailLink: this.waysIn.emailLink === true,
			})
		},

		/**
		 * @return {string} Why the visitor was signed out, in the site's language.
		 *
		 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T06
		 */
		idleSignedOutMessage() {
			return this.t('You were signed out because you were inactive.')
		},

		/**
		 * @return {string} How to name the signed-in visitor.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-must-offer-only-the-sign-in-routes-it-declares
		 */
		sessionLabel() {
			return loggedInAs(this.session, this.t)
		},

		/**
		 * @return {string} The account pill's accessible name: who is signed in, and where it leads.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-name-the-signed-in-person-never-their-reference
		 */
		accountPillLabel() {
			const area = this.accountLabel || this.t('My area')
			return pillLabel(this.session, { t: this.t, area })
		},
	},

	/**
	 * Boot: resolve the route, then load the portal and its first page —
	 * entirely from the public content API, with no Nextcloud global read.
	 *
	 * @return {Promise<void>} Resolves when the first page is on screen.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-renderer-must-not-depend-on-nextcloud-globals
	 */
	watch: {
		/** Going anywhere leaves the status page after a sign-in link. */
		route() {
			this.linkSent = null
		},

		/**
		 * Once signed in, apply the person's stored display scheme, so it
		 * holds on every page and device (portal-display-scheme).
		 *
		 * @param {object|null} api The signed-in portal api, or null.
		 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
		 */
		'mijnContext.api': {
			immediate: true,
			/**
			 * Apply the stored scheme once the signed-in api is there.
			 *
			 * @param {object|null} api The signed-in portal api, or null.
			 * @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009
			 */
			handler(api) {
				if (api) {
					applyOwnScheme(api, document.body)
				}
			},
		},

		locale: {
			immediate: true,
			/**
			 * Fetch the French or German words when the page is in that
			 * language; the translator reads English until they arrive.
			 *
			 * @param {string} locale The site's language.
			 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sites-own-words-may-read-french-and-german-req-sfg-002
			 */
			handler(locale) {
				if (!needsBundle(locale)) {
					return
				}
				loadBundle(locale).then((loaded) => {
					if (loaded) {
						this.bundleLoads += 1
					}
				})
			},
		},
	},

	/**
	 * Keep the browser's install offer from the start, when the portal opts in
	 * to one: the banner that shows it loads only once there is one
	 * (public-bundle-budget).
	 *
	 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-install-offer-must-be-dismissible-req-srp-046
	 */
	created() {
		// Only a portal that opts in keeps the browser's offer (install-offer-is-opt-in).
		if (runtimeConfig().installOffer === true) {
			window.addEventListener('beforeinstallprompt', this.onInstallOffer)
		}
	},

	/**
	 * Boot the shell: the landing, the kept links, the site and the route. A
	 * closed portal holds its first paint until all of it has settled.
	 *
	 * @return {Promise<void>} Resolves when booted.
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portal-paints-once
	 */
	async mounted() {
		// The landing's campaign parameters are captured HERE, on every page
		// of the site, not only where a form block mounts: the form block
		// loads on demand, so a visitor who lands on the campaign page and
		// walks to the form later would otherwise have no first touch, and
		// a page that was never given a form would record none at all.
		// Synchronously, before any fetch: the shell carries the resolved
		// slug, so a visitor who moves on before the site loads still has
		// the landing that brought them. The site fetch below repeats it
		// under the slug the API answers with, which is the same one.
		captureLanding(this.portalSlug || runtimeConfig().resolvedPortal || '')
		// A notification's record link (`#open=<app>/<collection>/<id>`) is
		// kept in sessionStorage before anything else reads the address, so
		// it survives the sign-in and opens once the navigation has loaded.
		this.keepOpenTarget()
		// An invitation's secret (`#claim=<secret>`) is kept the same way,
		// and handed back once the visitor is signed in. Like the mandate and
		// contact invitations below, its module loads only when the mail
		// left one, so the visitor's entry does not carry it
		// (public-bundle-budget).
		if (window.location.hash.includes('#claim=')) {
			const { keepClaimSecret } = await import('../shared/claimInvitation.js')
			keepClaimSecret(window.location, window.history, this.claimStorage())
		}
		if (window.location.hash.includes('#mandate-invitation=')) {
			const { keepMandateInvitation } =
				await import('../shared/mandateInvitation.js')
			keepMandateInvitation(
				window.location,
				window.history,
				this.claimStorage(),
			)
		}
		if (window.location.hash.includes('#contact-invitation=')) {
			const { keepContactInvitation } =
				await import('../shared/contactInvitation.js')
			keepContactInvitation(
				window.location,
				window.history,
				this.claimStorage(),
			)
		}
		this.route = this.routeFromLocation()
		window.addEventListener('popstate', this.onPopState)
		window.addEventListener(LINK_SENT_EVENT, this.onLinkSent)
		// A closed portal holds its first paint until all of this has settled
		// (closedBootHold); its sign-in chunks load beside the reads.
		const signInReady = this.closedPortal ? preloadClosedSignIn() : null
		try {
			await this.loadSite()
			captureLanding(this.site.slug || this.portalSlug)
			await this.loadRoute(this.route)
			await signInReady
		} finally {
			this.bootSettled = true
		}
	},

	/**
	 * Stop listening, and stop the idle window.
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T06
	 */
	beforeUnmount() {
		window.removeEventListener('popstate', this.onPopState)
		window.removeEventListener(LINK_SENT_EVENT, this.onLinkSent)
		window.removeEventListener('beforeinstallprompt', this.onInstallOffer)
		this.idleTracker?.stop()
	},

	methods: {
		/**
		 * The contributions an answer link may be declared in: the signed-in
		 * person's own aggregate first (member actions are offered there
		 * only), then the public ones.
		 *
		 * @return {Array} The contributions.
		 *
		 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
		 */
		answerLinkSources() {
			return [
				...(this.account?.contributions?.contributions || []),
				...(this.contributions || []),
			]
		},

		/**
		 * The DigiD way in a form's introduction offers to a visitor who is not
		 * signed in (board FormStart), or null once the visitor is signed in or
		 * the session is not known yet.
		 *
		 * @return {object|null} The sign-in way, or null.
		 * @spec openspec/specs/portal-form-statements/spec.md#requirement-a-form-can-open-with-an-introduction-page-req-fci-001
		 */
		formSignInWayNow() {
			if (!this.sessionKnown || this.session) {
				return null
			}
			return formSignInWay(this.site, {
				authBase: authBaseFrom(resolveApiBase()),
				t: this.t,
			})
		},

		/**
		 * Keep the first install offer instead of letting the browser show its
		 * own bar, and so mount the banner; the banner keeps any later one.
		 *
		 * @param {Event} event The `beforeinstallprompt` event.
		 * @return {void}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-install-offer-must-be-dismissible-req-srp-046
		 */
		onInstallOffer(event) {
			event.preventDefault()
			if (this.installOffer === null) {
				this.installOffer = markRaw(event)
			}
		},

		/**
		 * The in-site route this browser location represents.
		 *
		 * @return {string} The route, always with a leading slash.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-renderer-must-not-depend-on-nextcloud-globals
		 */
		routeFromLocation() {
			return routeOfLocation(window.location, runtimeConfig())
		},

		/**
		 * A sign-in link was asked for: show the portal's status page, when it wrote one.
		 *
		 * @param {CustomEvent} event `{detail: {address, at}}`.
		 * @spec openspec/specs/site-chrome/spec.md#requirement-the-portal-may-show-a-status-page-after-a-sign-in-link-is-asked-for
		 */
		onLinkSent(event) {
			if (this.linkSentText === null) {
				return
			}
			this.linkSent = { address: event.detail.address, at: event.detail.at }
			window.scrollTo?.(0, 0)
		},

		/**
		 * Handle browser back/forward.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		onPopState() {
			const next = this.routeFromLocation()
			// A fragment link (`#nl-own-team-invite`) only moves on the page:
			// the browser scrolls, the page stays as it is.
			if (
				isJumpOnPage(next, {
					route: this.route,
					hash: window.location.hash,
				})
			) {
				return
			}
			this.route = next
			this.loadRoute(next)
		},

		/**
		 * Load the portal record, its menus and its glossary.
		 *
		 * @return {Promise<void>} Resolves when loaded.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-request-must-resolve-to-exactly-one-portal-or-to-none
		 */
		async loadSite() {
			// The session is asked FIRST, beside the portal read, not after it:
			// a closed portal's first paint waits on it (closed-portal A5).
			this.sessionRead = fetchSession(authBaseFrom(resolveApiBase()))
			if (!(await this.loadPortal())) {
				return
			}
			let caughtUp = null
			if (this.closedPortal) {
				// A closed portal reads nothing more for a visitor without a
				// session: the contributions would only answer 401. With a
				// session they are read beside the account, not before it, so
				// the first signed-in frame waits on the slower of the two.
				await this.readSession()
				caughtUp = this.catchUpSignedIn()
			} else {
				await this.loadContributions()
				await this.readSession()
			}

			// A confirmation link needs no session; it is read once, at boot.
			// The portal API loads only when the address carries a link to confirm.
			this.confirmMessage = await confirmEmailFromLink({
				api: {
					confirmEmail: async (secret) => {
						const api = await this.portalApiReady()
						return api ? api.confirmEmail(secret) : null
					},
				},
				t: this.t,
			})

			await this.redeemKeptInvitations()
			await this.enterAccount({ countsLater: true })
			await caughtUp
		},

		/**
		 * Load the portal record, its menus and its glossary; a failure is
		 * the page's error.
		 *
		 * @return {Promise<boolean>} Whether the portal answered.
		 */
		async loadPortal() {
			try {
				const [site, menus, glossary] = await this.readPortal()
				this.site = site
				setAssistantAvailable(site?.assistantEnabled === true)
				this.menus = menus
				this.glossary = glossary
			} catch (error) {
				this.error = error
				return false
			}
			return true
		},

		/**
		 * Read the portal record, its menus and its glossary at once, in the
		 * visitor's language; a portal behind its sign-in still names itself.
		 *
		 * @return {Promise<Array>} The site, the menus and the glossary.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portal-paints-once
		 */
		readPortal() {
			return Promise.all([
				fetchSite(this.portalSlug, this.chosenLocale),
				this.unlessSignInNeeded(
					fetchMenus(this.portalSlug, this.chosenLocale),
					[],
				),
				this.closedPortal
					? []
					: this.unlessSignInNeeded(
							fetchGlossary(this.portalSlug, this.chosenLocale),
							[],
						),
			])
		},

		/**
		 * What a closed portal left unread while the session was unknown (its
		 * glossary and the contributions), read once there is a session; a
		 * visitor without one asks for neither (closed-portal A5).
		 *
		 * @return {Promise<void>} Resolves when read, or at once signed out.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portal-paints-once
		 */
		async catchUpSignedIn() {
			if (!this.session) {
				this.skippedSignedOut = true
				return
			}
			this.skippedSignedOut = false
			const [glossary] = await Promise.all([
				this.unlessSignInNeeded(
					fetchGlossary(this.portalSlug, this.chosenLocale),
					[],
				).catch(() => []),
				this.loadContributions(),
			])
			this.glossary = glossary
		},

		/**
		 * Load the contributed surfaces.
		 *
		 * Contributions load SEPARATELY and never reject into the portal's
		 * own read. They come from third-party apps reached through a
		 * duck-typed provider (ADR-046): a leaf app that is broken, half
		 * installed, or simply absent must cost the visitor a section, not
		 * the whole portal. The CMS content is the portal; this is an
		 * addition to it.
		 *
		 * @return {Promise<void>} Resolves when loaded.
		 */
		async loadContributions() {
			try {
				this.contributions = await fetchContributions(this.portalSlug)
			} catch {
				this.contributions = []
			}
		},

		/**
		 * Read the session, watch it for idleness and title the tab.
		 *
		 * The session is read last and cannot fail the page. A portal whose
		 * auth edge is down must still serve its public content, which is
		 * the overwhelming majority of what it serves; `fetchSession`
		 * resolves null rather than throwing for exactly that reason.
		 *
		 * @return {Promise<void>} Resolves when read.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-parity-must-be-measured-before-the-react-portal-goes-req-srp-051
		 */
		async readSession() {
			const session = await (this.sessionRead
				?? fetchSession(authBaseFrom(resolveApiBase())))
			this.sessionRead = null
			if (session) {
				// The overview's module loads beside the account, not after it
				// (portal-signed-in-load).
				const onOverview = opensOnOverview(this.site, this.route)
				if (onOverview) {
					preloadOverview(this.site)
				}
				// Everything a session shows reads through the portal API, so it
				// is in before the session is (portalApiLoader.js).
				const api = await this.portalApiReady()
				// The overview's open tasks are read beside the account, not
				// after the overview mounts; it takes this read once.
				this.overviewTasksRead =
					onOverview && typeof api?.fetchTasks === 'function'
						? api.fetchTasks().catch(() => null)
						: null
			}
			this.session = session
			this.sessionKnown = true
			this.watchIdle()

			this.applyDocumentTitle()
		},

		/**
		 * The open tasks read at the session for the overview, handed out
		 * once: the overview that mounts first takes it, a later visit to the
		 * overview reads its tasks afresh. Null when none was started.
		 *
		 * @return {Promise<object|null>|null} The read, or null.
		 *
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
		 */
		takeOverviewTasks() {
			const read = this.overviewTasksRead
			this.overviewTasksRead = null
			return read
		},

		/**
		 * Hand back the invitations kept from a mail before the account
		 * loads, so what they share is there on the first read: a claim
		 * first, then a contact invitation, then one to act on someone's
		 * behalf (site-mandates-the-represented-manage T4). The first answer
		 * is the message.
		 *
		 * @return {Promise<void>} Resolves when redeemed.
		 */
		async redeemKeptInvitations() {
			await this.handBackKeptClaim()
			await this.redeemKeptInvitation(
				'portaliq.contactInvitation',
				async () =>
					(await import('../shared/contactInvitation.js'))
						.redeemKeptContactInvitation,
			)
			await this.redeemKeptInvitation(
				'portaliq.mandateInvitation',
				async () =>
					(await import('../shared/mandateInvitation.js'))
						.redeemKeptMandateInvitation,
			)
		},

		/**
		 * Hand back a kept claim; a claimed one changes who the session is,
		 * so the session is read again.
		 *
		 * @return {Promise<void>} Resolves when redeemed.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-parity-must-be-measured-before-the-react-portal-goes-req-srp-051
		 */
		async handBackKeptClaim() {
			if (!this.claimStorage()?.getItem(CLAIM_STORAGE_KEY)) {
				this.claimMessage = null
				return
			}
			const { redeemKeptClaim } = await import('../shared/claimInvitation.js')
			const api = await this.portalApiReady()
			if (!api) {
				return
			}
			this.claimMessage = await redeemKeptClaim({
				api,
				session: this.session,
				t: this.t,
				storage: this.claimStorage(),
			})
			if (this.claimMessage?.claimed) {
				await this.reloadSession()
			}
		},

		/**
		 * Hand back one kept invitation, loading its redeemer only when the
		 * mail left one; it answers only when nothing answered before it.
		 *
		 * @param {string} key The sessionStorage key the invitation is kept under.
		 * @param {() => Promise<(kept: object) => Promise<object|null>>} redeemerOf Loads the invitation's redeemer.
		 * @return {Promise<void>} Resolves when redeemed.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-parity-must-be-measured-before-the-react-portal-goes-req-srp-051
		 */
		async redeemKeptInvitation(key, redeemerOf) {
			if (!this.claimStorage()?.getItem(key)) {
				return
			}
			const redeem = await redeemerOf()
			const api = await this.portalApiReady()
			if (!api) {
				return
			}
			this.claimMessage =
				this.claimMessage
				|| (await redeem({
					api,
					session: this.session,
					t: this.t,
					storage: this.claimStorage(),
				}))
		},

		/**
		 * Open the account with a session, else try a silent sign-in.
		 *
		 * @param {{countsLater?: boolean}} [options] `countsLater` to fill the
		 *     menu's counts and record rows after the account settled.
		 * @return {Promise<void>} Resolves when the account loaded.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portal-paints-once
		 */
		async enterAccount({ countsLater = false } = {}) {
			if (this.session) {
				await this.loadAccount({ countsLater })
			} else {
				this.trySilentSignIn()
			}
		},

		/**
		 * A code from a letter was right (invitation-code-from-a-letter).
		 * Reading the account again rebuilds the navigation and remounts the
		 * page the code was typed on, so the sentence is shown by the shell,
		 * at the top of the page, where it survives that.
		 *
		 * @return {Promise<void>} Resolves when the account is read again.
		 *
		 * @spec openspec/specs/portal-identity-space/spec.md
		 */
		async onCodeClaimed() {
			const { codeOutcome } = await import('../shared/claimInvitation.js')
			this.claimMessage = {
				role: 'status',
				text: this.t(codeOutcome({ ok: true }).text),
			}
			window.scrollTo?.({ top: 0 })
			await this.reloadSession()
			await this.loadAccount()
		},

		/**
		 * Read the session again after a claim. A claim can move a person's
		 * own account into the invitation's audience and hand back a new
		 * bearer for it; the session read here then names that audience.
		 *
		 * @return {Promise<void>} Resolves when the session is read again.
		 *
		 * @spec openspec/specs/portal-identity-space/spec.md
		 */
		async reloadSession() {
			const session = await fetchSession(authBaseFrom(resolveApiBase()))
			if (session) {
				await this.portalApiReady()
				this.session = session
				this.watchIdle()
				if (this.skippedSignedOut) {
					await this.catchUpSignedIn()
				}
			}
		},

		/**
		 * sessionStorage for a kept invitation, or null where the browser
		 * refuses it.
		 *
		 * @return {Storage|null}
		 *
		 * @spec openspec/specs/portal-identity-space/spec.md
		 */
		claimStorage() {
			try {
				return window.sessionStorage
			} catch {
				return null
			}
		},

		/**
		 * A content read that a portal behind a sign-in refuses to a visitor
		 * without a session (401) or below its trust floor (403) answers the
		 * fallback, so the door (title, theme, sign-in routes) still renders.
		 * Any other failure stays a failure.
		 *
		 * @param {Promise<Array<object>>} read The content read.
		 * @param {Array<object>} fallback What a refused read answers.
		 * @return {Promise<Array<object>>} The read's answer, or the fallback.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		async unlessSignInNeeded(read, fallback) {
			try {
				return await read
			} catch (error) {
				if (error && (error.status === 401 || error.status === 403)) {
					return fallback
				}
				throw error
			}
		},

		/**
		 * The portal API, once its module is in (lib/portalApiLoader.js); null
		 * when it could not be loaded, so the caller leaves its read for the
		 * next time.
		 *
		 * @return {Promise<object|null>} The bound API, or null.
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-parity-must-be-measured-before-the-react-portal-goes-req-srp-051
		 */
		async portalApiReady() {
			try {
				await loadPortalApi()
			} catch {
				return null
			}
			return this.api
		},

		/**
		 * Load the resident menu (lib/residentMenu.js) once, beside the
		 * account reads: only a signed-in resident sees it, so a public
		 * first load does not carry it (public-bundle-budget).
		 *
		 * @return {Promise<void>} Resolves when it is loaded.
		 *
		 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
		 */
		async loadResidentMenu() {
			if (this.residentMenuLib) {
				return
			}
			try {
				const lib = await import(
					/* webpackChunkName: "resident-menu" */ './lib/residentMenu.js'
				)
				this.residentMenuLib = markRaw({ ...lib })
			} catch {
				// The page still renders; only the own menu stays away until
				// the next account read asks for it again.
			}
		},

		/**
		 * Read what the signed-in navigation is built from, as `/portal`
		 * does: the contributions aggregate, the message threads and the
		 * news feed, each fail-closed. Then follow the route the navigation
		 * implies (the default page for a bare `/mijn`).
		 *
		 * The menu's counts and record rows come after: at boot they fill in
		 * once the frame is drawn (`countsLater`), so the first signed-in
		 * frame waits on one round of reads, not on four.
		 *
		 * @param {{countsLater?: boolean}} [options] `countsLater` to leave
		 *     the counts unawaited.
		 * @return {Promise<void>} Resolves when loaded.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		async loadAccount({ countsLater = false } = {}) {
			if (!this.session || !(await this.portalApiReady())) {
				return
			}
			this.account = { ...this.account, loading: true }
			this.loadOrganisations().catch(() => {})
			const [contributions, threads, news, contactPrompt] = await Promise.all([
				this.api.getContributions(),
				this.api.fetchThreads(),
				this.api.fetchNewsFeed(),
				contactPromptWanted(this.session),
				this.loadResidentMenu(),
			])
			this.unreadOverride = null
			this.contactPrompt = contactPrompt
			this.account = {
				loading: false,
				contributions,
				threads: threads || [],
				news: news || [],
			}
			this.followAccountRoute()
			const counts = this.loadAccountCounts(contributions)
			if (countsLater) {
				counts.catch(() => {})
				return
			}
			await counts
		},

		/**
		 * The menu's record rows, the open-task count and the mandates the
		 * resident holds, read after the account; a session that changed in
		 * the meantime keeps what it has.
		 *
		 * @param {object|null} contributions The contributions aggregate.
		 * @return {Promise<void>} Resolves when read.
		 *
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		async loadAccountCounts(contributions) {
			const session = this.session
			const [rows, openTasks] = await Promise.all([
				this.residentMenuLib
					? this.residentMenuLib.loadPerRecordRows(
							this.residentMenuLib.withPortalBadges(
								contributions?.contributions,
								this.site?.residentMenu?.badges,
							),
							this.api,
						)
					: {},
				// The count beside "My tasks", from the same reads that page
				// lists: the portal's tasks and what the apps ask in their
				// tasks blocks.
				this.myTasksCount(contributions),
				this.learnHeldMandates(contributions),
			])
			if (this.session !== session) {
				return
			}
			this.recordRows = rows
			this.openTasks = openTasks
		},

		/**
		 * The mandates the resident holds, so the acting-for bar can name its
		 * party before Mijn zaken was opened (REQ-SMO-008). Only when the
		 * portal lists cases: that answer carries the mandates. The acting-for
		 * state loads with it, out of the public entry.
		 *
		 * @param {object|null} contributions The contributions aggregate.
		 * @return {Promise<void>} Resolves when learned.
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		async learnHeldMandates(contributions) {
			if (contributions?.cases?.enabled !== true) {
				return
			}
			const [{ learnMandates }, answer] = await Promise.all([
				import('./components/e/actingFor.js'),
				this.api.fetchMyCases().catch(() => null),
			])
			learnMandates(answer)
		},

		/**
		 * The count beside "My tasks": the portal's open tasks plus the open
		 * rows of the apps' tasks blocks, as the page lists both; none when
		 * the portal has no tasks section.
		 *
		 * @param {object|null} contributions The contributions aggregate.
		 * @return {Promise<number>} The count.
		 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
		 */
		async myTasksCount(contributions) {
			if (
				shellSections({ session: this.session, ...this.account }).tasks
				!== true
			) {
				return 0
			}
			const portal =
				typeof this.api.fetchTasks === 'function' && this.residentMenuLib
					? this.residentMenuLib.openTaskCount(
							await this.api.fetchTasks().catch(() => null),
						)
					: 0
			// The tasks page's own chunk: the shell's entry stays as small as it was.
			const { contributedTaskCount } =
				await import('./pages/inbox/contributedTasks.js')
			const apps = await contributedTaskCount(
				contributions,
				typeof this.api.fetchCollection === 'function'
					? (collection, options) =>
							this.api.fetchCollection(collection, options)
					: null,
			).catch(() => 0)
			return portal + apps
		},

		/**
		 * Forget everything the signed-in shell loaded, and what this tab
		 * kept for the resident: whom they acted for, the record link and the
		 * task they were opening. On a shared device the next resident starts
		 * from none of it.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		forgetAccount() {
			this.overviewTasksRead = null
			forgetOrganisations()
			this.account = {
				loading: false,
				contributions: null,
				threads: [],
				news: [],
			}
			this.unreadOverride = null
			this.recordRows = {}
			this.openTasks = 0
			this.contactPrompt = false
			// Whom they acted for is dropped from this tab at once; the
			// acting-for state (components/e/actingFor.js, not in the entry)
			// forgets it as soon as its module is in.
			try {
				window.sessionStorage.removeItem(ACTING_FOR_KEY)
			} catch {
				// Without storage nothing was kept.
			}
			import('./components/e/actingFor.js')
				.then(({ forgetActingFor }) => forgetActingFor())
				.catch(() => {})
			try {
				this.claimStorage()?.removeItem(CLAIM_STORAGE_KEY)
			} catch {
				// Without storage nothing was kept.
			}
			try {
				window.sessionStorage.removeItem(OPEN_STORAGE_KEY)
				window.sessionStorage.removeItem(TASK_STORAGE_KEY)
			} catch {
				// Without storage nothing was kept.
			}
		},

		/**
		 * Open the signed-in area after a fresh sign-in on the home page,
		 * and replace a bare `/mijn` (or a page the navigation does not
		 * offer) with the default page.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		followAccountRoute() {
			if (!this.session || this.nav.length === 0) {
				return
			}
			// A kept record link opens the page that shows its collection.
			// A kept export link opens My details, which saves the zip.
			const details = this.nav.find((entry) => entry.special === 'details')
			if (details && hasDownloadToken(this.sessionStore())) {
				this.freshSignIn = false
				if (this.route !== routeForNav(details)) {
					this.replaceRoute(routeForNav(details))
				}
				return
			}
			const opened = openRecordEntry(this.nav)
			if (opened) {
				this.freshSignIn = false
				this.replaceRoute(routeForNav(opened))
				return
			}
			if (this.freshSignIn && this.route === '/') {
				this.freshSignIn = false
				this.replaceRoute(ACCOUNT_ROUTE)
			}
			const target = accountRedirect(this.nav, this.route)
			if (target) {
				this.replaceRoute(target)
			}
		},

		/**
		 * Go to a section by its key (`__account__`, `account`) or to an
		 * in-site route, the way pages and prompts ask for one.
		 *
		 * @param {string} target A navigation key, a section name or a route.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		goSection(target) {
			const value = String(target || '')
			if (value.startsWith('/')) {
				this.go(value)
				return
			}
			const entry = this.nav.find(
				(candidate) =>
					candidate.key === value || candidate.special === value,
			)
			if (entry) {
				this.go(routeForNav(entry))
			}
		},

		/**
		 * This tab's sessionStorage, or null where it cannot be read.
		 *
		 * @return {Storage|null}
		 */
		sessionStore() {
			try {
				return window.sessionStorage
			} catch {
				return null
			}
		},

		/**
		 * Keep a record link from the address for after the sign-in.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-record-link-must-open-its-record-after-sign-in-req-srp-021
		 */
		keepOpenTarget() {
			let storage = null
			try {
				storage = window.sessionStorage
			} catch {
				// Without storage the link lives as long as this page view.
			}
			// A mailed export link (download-everything-we-hold) waits the same way.
			if (!keepDownloadToken(window.location, window.history, storage)) {
				consumeOpenTarget(window.location, window.history, storage)
			}
		},

		/**
		 * Show another in-site route in place of this history entry.
		 *
		 * @param {string} route The route.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
		 */
		replaceRoute(route) {
			this.route = route
			// A portal without a public start keeps its bare address: `/`
			// shows the sign-in, and the overview after it, without `?route=`.
			if (
				keepsStartAddress(this.site, {
					bareAddress: namesNoRoute(window.location, runtimeConfig()),
					route,
				})
			) {
				this.applyDocumentTitle()
				return
			}
			const url = addressAfterMove(
				route,
				window.location.href,
				runtimeConfig(),
			)
			window.history.replaceState({}, '', url)
			this.applyDocumentTitle()
		},

		/**
		 * Mint a test session where the server accepts the dev login, and
		 * carry on signed in.
		 *
		 * @return {Promise<void>} Resolves when signed in, or refused.
		 *
		 * @spec openspec/changes/archive/2026-10-07-portal-signin-on-its-own-address/tasks.md#T2
		 */
		async devLogin() {
			this.devError = ''
			const api = await this.portalApiReady()
			if (!api) {
				this.devError = this.t('Dev-login request failed.')
				return
			}
			const minted = await api.devLogin(
				this.signinConfig.audience || undefined,
				this.signinConfig.signinOrganisation || undefined,
			)
			if (!minted) {
				this.devError = this.t('Dev-login is disabled on this environment.')
				return
			}
			this.session = await fetchSession(authBaseFrom(resolveApiBase()))
			this.watchIdle()
			await this.loadAccount()
		},

		/**
		 * Try a silent sign-in once per browser session, where the
		 * organisation turned it on, and never after a failed sign-in or an
		 * inactivity sign-out. The login returns to this page.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T09
		 */
		trySilentSignIn() {
			if (this.signinFailed || this.idleSignedOut) {
				return
			}
			let store
			try {
				store = window.sessionStorage
			} catch {
				return
			}
			this.goToSilentSignIn(silentSignInUrl(this.silentSignInConfig(), store))
		},

		/**
		 * Where a silent sign-in starts: the auth edge, the organisation and
		 * its provider, and the portal.
		 *
		 * @return {{apiBase: string, signinOrganisation: string, silentSignIn: string, organisationSlug: string}}
		 */
		silentSignInConfig() {
			return {
				apiBase: authBaseFrom(resolveApiBase()),
				signinOrganisation: this.signinConfig.signinOrganisation || '',
				silentSignIn: this.signinConfig.silentSignIn || '',
				organisationSlug: this.site.slug || this.portalSlug || '',
			}
		},

		/**
		 * Go to a silent sign-in, returning to this page; nothing without one.
		 *
		 * @param {string} url The silent sign-in address, or ''.
		 * @return {void}
		 */
		goToSilentSignIn(url) {
			if (!url) {
				return
			}
			const back = window.location.pathname + window.location.search
			window.location.assign(`${url}&returnTo=${encodeURIComponent(back)}`)
		},

		/**
		 * Put the PORTAL's name in the browser tab.
		 *
		 * Found by comparing against the portal this replaces: that one titles
		 * its tab properly and this one said "Nextcloud" — the hosting
		 * platform's name, on a white-label portal whose entire purpose is
		 * that a visitor never learns what it is built on.
		 *
		 * It is not a cosmetic detail. The tab title is the bookmark name, the
		 * history entry, the window-switcher label and the search-result
		 * heading. A municipality's portal filed under "Nextcloud" is wrong in
		 * every one of those places at once, and none of them appear in a
		 * screenshot of the page.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-request-must-resolve-to-exactly-one-portal-or-to-none
		 */
		applyDocumentTitle() {
			const portalName = this.site.title
			if (!portalName) {
				return
			}

			const pageName = this.tabPageName()
			document.title =
				pageName && pageName !== portalName
					? `${pageName} - ${portalName}`
					: portalName
		},

		/**
		 * The name of what the tab shows: the subject, else the statement,
		 * else the shared dossier, else the route's own page.
		 *
		 * @return {string|undefined} The name.
		 */
		tabPageName() {
			if (this.subject) {
				return this.subject.title
			}
			if (this.statementRoute) {
				return this.t('Accessibility statement')
			}
			if (this.sharedDossierRoute) {
				return this.sharedDossierTitle || this.t('Shared dossier')
			}
			if (this.surveyRoute) {
				return this.surveyTitle || this.t('Survey')
			}
			return this.routePageName()
		},

		/**
		 * The name of the route's own page: the account entry in the account
		 * area, else the page's search title first
		 * (site-page-seo-history-and-media), so the tab reads what the server
		 * already put in the head.
		 *
		 * @return {string|undefined} The name.
		 */
		routePageName() {
			return this.accountRoute
				? this.accountEntry?.label || this.t('My area')
				: this.page?.seo?.title || this.page?.title
		},

		/**
		 * End the portal session and return to the signed-out view.
		 *
		 * The local state is cleared even when the edge refuses, because the
		 * alternative is a page that says "signed in" to somebody who has just
		 * asked, twice, not to be.
		 *
		 * @return {Promise<void>} Resolves when signed out.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-must-offer-only-the-sign-in-routes-it-declares
		 */
		/**
		 * The person's organisations for the account menu's switch, only when
		 * the portal asks for it (headerTools.organisationSwitch, board
		 * conduction/PtChrome).
		 *
		 * @return {Promise<void>} Resolves when read.
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
		 */
		loadOrganisations() {
			const on = this.headerTools.organisationSwitch === true
			return loadOrganisationList(on ? this.organisationApi : null)
		},

		/**
		 * Read for another organisation (lib/organisationSwitch.js).
		 *
		 * @param {string} clientId The chosen organisation's client id.
		 * @return {Promise<void>} Resolves when chosen.
		 *
		 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
		 */
		chooseOrganisation(clientId) {
			return chooseOrganisationAt(this.organisationApi, clientId)
		},

		async signOut() {
			const token = adoptSessionToken()
			let answer = null
			try {
				const response = await fetch(
					`${authBaseFrom(resolveApiBase())}/session`,
					{
						method: 'DELETE',
						credentials: 'include',
						// The edge revokes the session the BEARER names. Without it
						// the request is anonymous, the server revokes nothing, and
						// only this tab forgets — a sign-out that leaves a live
						// token behind is the one failure mode that matters here.
						headers: token
							? withPagePortal({
									Accept: 'application/json',
									Authorization: `Bearer ${token}`,
								})
							: {},
					},
				)
				answer = response.ok ? await response.json() : null
			} catch {
				// Reported by the state change below, not by an alert.
			}

			clearSessionToken()
			this.endIdle()
			this.session = null
			this.forgetAccount()

			// The broker's own sign-out, when it offers one
			// (signin-session-idle-warning-and-sso T11).
			const target = logoutTarget(answer)
			if (target) {
				window.location.assign(target)
			}
		},

		/**
		 * Start the idle window for the session on screen: activity refreshes
		 * the bearer, idling opens the warning, expiry signs out.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T06
		 */
		watchIdle() {
			this.idleTracker?.stop()
			if (!this.session) {
				return
			}
			this.idleTracker = createIdleTracker({
				refresh: () => refreshSession(authBaseFrom(resolveApiBase())),
				onTimes: (times) => {
					this.idleTimes = times
					this.idleWarning = false
				},
				onWarn: () => {
					this.idleWarning = true
				},
				onEnd: () => {
					clearSessionToken()
					this.endIdle()
					this.session = null
					this.forgetAccount()
					this.idleSignedOut = true
				},
			})
			this.idleTimes = {
				expiresAt: Number(this.session.expiresAt),
				hardExpiresAt: Number(this.session.hardExpiresAt),
				idleTimeout: Number(this.session.idleTimeout),
			}
			this.idleSignedOut = false
			this.idleTracker.start(this.session)
			if (idlePreviewWanted(this.session, window.location.search)) {
				this.idleWarning = true
			}
		},

		/**
		 * "Stay signed in": refresh now.
		 *
		 * @return {Promise<void>} Resolves when refreshed.
		 *
		 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T06
		 */
		async staySignedIn() {
			await this.idleTracker?.extend()
		},

		/**
		 * Stop the idle window.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T06
		 */
		endIdle() {
			this.idleTracker?.stop()
			this.idleTracker = null
			this.idleTimes = null
			this.idleWarning = false
		},

		/**
		 * Take what a block on the page shows (a news article's title and
		 * section) for the breadcrumb, the menu and the tab.
		 *
		 * @param {object|null} told What the block emitted.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-article-page-follows-the-board/specs/site-look/spec.md#requirement-a-news-article-reads-like-the-article-board
		 */
		onSubject(told) {
			this.subject = subjectOf(told)
			this.applyDocumentTitle()
		},

		/**
		 * Take the shared dossier's title for the tab and the breadcrumb.
		 *
		 * @param {string} title The dossier's title, or ''.
		 * @return {void}
		 *
		 * @spec openspec/specs/site-shared-dossier/spec.md#requirement-a-shared-dossier-link-must-open-a-public-page-req-ssd-001
		 */
		onSharedDossierLoaded(title) {
			this.sharedDossierTitle = title || ''
			this.applyDocumentTitle()
		},

		/**
		 * Take the survey's title for the tab and the breadcrumb.
		 *
		 * @param {string} title The survey's title, or ''.
		 * @return {void}
		 *
		 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
		 */
		onSurveyLoaded(title) {
			this.surveyTitle = title || ''
			this.applyDocumentTitle()
		},

		/**
		 * The last crumb's label on a route whose trail is only home and itself,
		 * or null on any other route.
		 *
		 * @return {string|null} The label.
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		ownRouteCrumbLabel() {
			const own = [
				{
					on: this.statementRoute,
					label: () => this.t('Accessibility statement'),
				},
				{
					on: this.documentRoute,
					label: () =>
						this.subject ? this.subject.title : this.t('Document'),
				},
				{
					on: this.sharedDossierRoute,
					label: () => this.sharedDossierTitle || this.t('Shared dossier'),
				},
				{
					on: this.surveyRoute,
					label: () => this.surveyTitle || this.t('Survey'),
				},
			].find((row) => Boolean(row.on))
			return own === undefined ? null : own.label()
		},

		/**
		 * A two-crumb trail: home, then the current route under the given label.
		 *
		 * @param {string} label The current route's label.
		 * @return {Array<object>} `{route, label, href}` crumbs, home first.
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		homeAndHereCrumbs(label) {
			return [
				{ route: '/', label: this.t('Home'), href: this.hrefForRoute('/') },
				{ route: this.route, label, href: this.hrefForRoute(this.route) },
			]
		},

		/**
		 * A document page found nothing: the not-found page renders, with
		 * nothing of the document (REQ-PDC-002).
		 *
		 * @return {void}
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		onDocumentMissing() {
			this.subject = null
			this.error = { status: 404 }
			this.applyDocumentTitle()
		},

		/**
		 * A document page names its document, for the trail and the tab.
		 *
		 * @param {{title: string}|null} subject What the page shows.
		 * @return {void}
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		onDocumentSubject(subject) {
			this.subject = subject
			this.applyDocumentTitle()
		},

		/**
		 * Load one page by route.
		 *
		 * @param {string} route The in-portal route.
		 * @param {{fresh?: boolean}} [options] `fresh` to read past the browser cache.
		 * @return {Promise<void>} Resolves when loaded.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-unpublished-content-must-be-indistinguishable-from-absent-content
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-site-must-show-what-an-editor-published-not-a-cached-copy-req-ssp-001
		 */
		async loadRoute(route, { fresh = false } = {}) {
			this.signInNeeded = false
			this.subject = null
			// A portal without a public start opens its own area at `/`.
			const start = startRedirect(this.site, route)
			if (start) {
				this.replaceRoute(start)
				route = start
			}
			if (this.openPagelessRoute(route)) {
				return
			}

			// The accessibility statement opens on every portal: the portal's
			// own page at the route when it authored one, else the generated
			// statement, never "not found".
			this.statementAuthored = false
			if (isStatementRoute(route)) {
				await this.openStatementRoute(route, fresh)
				return
			}

			await this.openPageRoute(route, fresh)
		},

		/**
		 * Open a route that renders without a CMS page: the signed-in area, a
		 * shared dossier, the co-sign page or a document page.
		 *
		 * @param {string} route The in-portal route.
		 * @return {boolean} Whether the route was one of them.
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		openPagelessRoute(route) {
			// The signed-in area renders from the session, not from a CMS
			// page, so no page is read for it.
			if (isAccountRoute(route)) {
				this.openAccountRoute()
				return true
			}

			// A shared dossier link renders from opencatalogi's answer, not
			// from a CMS page, so it opens on every portal without one.
			if (isSharedDossierRoute(route)) {
				this.openSharedDossierRoute()
				return true
			}

			// A survey link renders from OpenRegister's public survey door,
			// not from a CMS page, so it opens on every portal without one.
			if (isSurveyRoute(route)) {
				this.openSharedDossierRoute()
				this.surveyTitle = ''
				return true
			}

			// The co-sign page works from the code and the co-signer's own
			// sign-in, so it opens on every portal without a CMS page.
			if (isCosignRoute(route)) {
				this.openSharedDossierRoute()
				return true
			}

			// A document page renders from opencatalogi's public read, so it
			// opens on every portal without a CMS page (REQ-PDC-002).
			if (documentRouteOf(route) !== null) {
				this.openSharedDossierRoute()
				return true
			}

			// A contributed page renders from the contributions already
			// loaded; an unknown app or page is the site's not-found state
			// (REQ-PTB-011).
			if (resolveAnswerLink(this.answerLinkSources(), route) !== null) {
				this.openSharedDossierRoute()
				this.error = null
				return true
			}
			if (parseContributionRoute(route) !== null) {
				this.openSharedDossierRoute()
				this.error =
					resolveContributionPage(this.contributions, route) === null
						? { status: 404 }
						: null
				return true
			}
			return false
		},

		/**
		 * Open the signed-in area.
		 *
		 * @return {void}
		 */
		openAccountRoute() {
			this.page = null
			this.error = null
			this.routeParam = ''
			this.loading = false
			this.followAccountRoute()
			this.applyDocumentTitle()
			// A Mijn page is edited in place by a page editor (mijn-pages-on-grid
			// REQ-MPG-006); the probe asks once per visit for everyone else.
			this.refreshEditingContext()
		},

		/**
		 * Open a shared dossier link; the dossier names itself once loaded.
		 *
		 * @return {void}
		 */
		openSharedDossierRoute() {
			this.page = null
			this.error = null
			this.routeParam = ''
			this.sharedDossierTitle = ''
			this.loading = false
			this.applyDocumentTitle()
		},

		/**
		 * Open the accessibility statement: the authored page when there is
		 * one, which editors may then edit, else the generated statement.
		 *
		 * @param {string} route The in-portal route.
		 * @param {boolean} fresh Whether to read past the browser cache.
		 * @return {Promise<void>} Resolves when loaded.
		 */
		async openStatementRoute(route, fresh) {
			this.error = null
			this.routeParam = ''
			this.loading = true
			this.page = await authoredStatement(() =>
				fetchPage(route, this.portalSlug, {
					fresh,
					locale: this.chosenLocale,
				}),
			)
			await this.showStatement()
		},

		/**
		 * Show the statement just read: the authored page, which editors may
		 * then edit, or the generated statement without one.
		 *
		 * @return {Promise<void>} Resolves when shown.
		 */
		async showStatement() {
			this.statementAuthored = this.page !== null
			this.loading = false
			this.applyDocumentTitle()
			if (this.statementAuthored) {
				await this.refreshEditingContext()
			}
		},

		/**
		 * Open a CMS page by route, falling back to its parent when the route
		 * addresses a thing rather than a page.
		 *
		 * @param {string} route The in-portal route.
		 * @param {boolean} fresh Whether to read past the browser cache.
		 * @return {Promise<void>} Resolves when loaded.
		 */
		async openPageRoute(route, fresh) {
			this.startPageRead()
			try {
				this.page = await this.readPage(route, fresh)
				this.readParentTitles(route)
			} catch (error) {
				if (await this.openParentPage({ route, fresh }, error)) {
					return
				}
				this.showPageError(error)
			} finally {
				this.loading = false
			}

			// After the page, never before it. The probe is an addition for
			// editors and must not be able to delay — or fail — the content
			// every other visitor came for.
			await this.refreshEditingContext()
		},

		/**
		 * Read the titles of the published pages above a route that no menu
		 * names, once per language, so their crumbs name them. Only a route
		 * that has such a parent asks; a failed read leaves the slug.
		 *
		 * @param {string} route The in-portal route.
		 * @return {Promise<void>} Resolves when read.
		 */
		async readParentTitles(route) {
			const unnamed = unnamedParentRoutes(route, (parent) =>
				menuLabelFor(this.menus, parent),
			)
			if (
				unnamed.length === 0
				|| this.parentTitlesLocale === this.chosenLocale
			) {
				return
			}
			const locale = this.chosenLocale
			try {
				const titles = pageTitlesByRoute(
					await fetchPages(this.portalSlug, locale),
				)
				this.parentTitles = titles
				this.parentTitlesLocale = locale
			} catch {
				// The slug stays; the page itself is already shown.
			}
		},

		/**
		 * Clear the last page's error and segment and show the read going on.
		 *
		 * @return {void}
		 */
		startPageRead() {
			this.loading = true
			this.error = null
			this.routeParam = ''
		},

		/**
		 * Read one published page, in the visitor's language.
		 *
		 * @param {string} route The in-portal route.
		 * @param {boolean} fresh Whether to read past the browser cache.
		 * @return {Promise<object>} The page.
		 */
		readPage(route, fresh) {
			return fetchPage(route, this.portalSlug, {
				fresh,
				locale: this.chosenLocale,
			})
		},

		/**
		 * Open the parent page of a route that was not found, handing it the
		 * trailing segment.
		 *
		 * A ROUTE CAN ADDRESS A THING RATHER THAN A PAGE.
		 *
		 * `/publicatie/8f21…` is one page and thousands of subjects; no CMS
		 * holds a page per publication. So an unresolved route falls back to
		 * its PARENT and hands the trailing segment to the page as
		 * `routeParam`, which is how `/publicatie/<id>` resolves to the
		 * `/publicatie` page rendering that id.
		 *
		 * Only ONE level, and only on a 404. Walking all the way up would make
		 * `/does/not/exist` render the home page — a mistyped URL answering
		 * with content is worse than answering with "not found", because
		 * nothing tells the visitor they are in the wrong place.
		 *
		 * @param {{route: string, fresh: boolean}} read The route that was read, and whether past the browser cache.
		 * @param {Error} error Why the route's page was not read.
		 * @return {Promise<boolean>} Whether the parent was tried, found or not.
		 */
		async openParentPage(read, error) {
			const parent = this.parentRoute(read.route)
			if (this.isNotFound(error) !== true || parent === null) {
				return false
			}
			try {
				this.page = await this.readPage(parent, read.fresh)
				this.routeParam = read.route.slice(parent.length + 1)
			} catch (parentError) {
				this.error = parentError
				this.page = null
			}
			this.loading = false
			return true
		},

		/**
		 * Show why a route's page is not there.
		 *
		 * @param {Error} error Why the page was not read.
		 * @return {void}
		 */
		showPageError(error) {
			this.page = null
			// A page behind the portal's sign-in shows the way in rather
			// than an error: the signed-in area renders signed out.
			this.signInNeeded = Boolean(
				error && (error.status === 401 || error.status === 403),
			)
			// A 404 is information, not a fault — an unknown route and an
			// unpublished page are answered identically by the API on
			// purpose, and both belong on screen as "not found".
			this.error = error
		},

		/**
		 * Run what the buildiq square's menu chose (REQ-PGW-004). Outside edit
		 * mode "Pagina bewerken" opens it, and Pagina's… and Menu… open it with
		 * that panel; in edit mode every choice goes to the editor.
		 *
		 * @param {string} key The action's key.
		 * @return {Promise<void>} Resolves when the action ran.
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-buildiq-squares-menu-must-follow-the-edit-state-req-pgw-004
		 */
		async onBuildiqAction(key) {
			if (this.editMode) {
				if (
					this.unmountEditor
					&& typeof this.unmountEditor.command === 'function'
				) {
					this.unmountEditor.command(key)
				}
				return
			}
			if (key === 'edit') {
				await this.enterEditMode()
			} else if (key === 'pages' || key === 'menu') {
				await this.enterEditMode(key)
			}
		},

		/**
		 * Open edit mode once for an address with `cn_edit=1`, then take the
		 * parameter off the address so a reload does not open it again
		 * (REQ-PGW-005). Only called once the editing context said yes.
		 *
		 * @return {Promise<void>} Resolves when edit mode is open, or at once.
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-a-site-address-must-open-edit-mode-with-cn_edit1-req-pgw-005
		 */
		async openEditModeFromAddress() {
			if (
				typeof window === 'undefined'
				|| !asksForEditMode(window.location.search)
			) {
				return
			}
			window.history.replaceState(
				window.history.state,
				'',
				withoutEditParameter(window.location.href),
			)
			if (this.editing && (this.editing.pageId || this.editing.mijn)) {
				await this.enterEditMode()
			}
		},

		/**
		 * Leave edit mode and read the page again.
		 *
		 * @return {Promise<void>} Resolves when the page is shown.
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
		 */
		async leaveEditMode() {
			if (this.unmountEditor) {
				this.unmountEditor()
				this.unmountEditor = null
			}
			this.editMode = false
			// Fresh: the page may have been published a moment ago, and an
			// ordinary read answers from the browser cache for five minutes.
			await this.loadRoute(this.route, { fresh: true })
		},

		/**
		 * After the editor published, read the page on screen again past the
		 * browser cache, quietly: the editor stays open, and leaving it shows
		 * the published page, not the copy the cache still held.
		 *
		 * @return {Promise<void>} Resolves when the page is read.
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-site-must-show-what-an-editor-published-not-a-cached-copy-req-ssp-001
		 */
		async refreshShownPage() {
			if (this.routeParam !== '') {
				return
			}
			try {
				this.page = await fetchPage(this.route, this.portalSlug, {
					fresh: true,
					locale: this.chosenLocale,
				})
			} catch {
				// Leaving edit mode reads the page again anyway; a failed
				// refresh here must not disturb the editor.
			}
		},

		/**
		 * Load the editor bundle and mount it where the page was.
		 *
		 * @param {string} [panel] A panel to open at once (`pages` or `menu`); a click event counts as none.
		 * @return {Promise<void>} Resolves when the editor is mounted.
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
		 */
		async enterEditMode(panel = '') {
			if (this.editMode) {
				return
			}
			this.editMode = true
			this.editorStatus = 'De editor wordt geladen…'
			try {
				const editor = await loadSiteEditor()
				await this.$nextTick()
				if (!this.$refs.editorHost) {
					return
				}
				this.unmountEditor = editor.mount(this.$refs.editorHost, {
					pageId: this.editing.pageId || '',
					portal: (this.site && this.site.slug) || this.portalSlug || '',
					// A Mijn page: its grid, outline and the portal's blockLayout (REQ-MPG-006).
					mijn: this.editing.mijn || null,
					blockLayout: (this.site && this.site.blockLayout) || [],
					onLeave: () => this.leaveEditMode(),
					onSaved: () => this.refreshShownPage(),
					panel: typeof panel === 'string' ? panel : '',
				})
				this.editorStatus = ''
			} catch {
				this.editorStatus =
					'De editor kon niet worden geladen. Laad de pagina opnieuw en probeer het nog eens.'
			}
		},

		/**
		 * Resolve whether this visitor may edit the page on screen.
		 *
		 * Asked at most ONCE for a visitor who may not: `canEdit` is a property
		 * of the session, not of the route, so a refusal settles the question
		 * for the whole visit. For an editor it is re-asked per route, because
		 * WHICH page is behind a route is exactly what changes.
		 *
		 * @return {Promise<void>} Resolves when the context is settled.
		 *
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-site-must-offer-an-editing-entry-point-only-to-a-visitor-who-may-edit
		 */
		async refreshEditingContext() {
			if (this.editingDenied === true) {
				return
			}
			// A closed portal's signed-out visitor edits nothing, so it is not
			// asked (that read only answered 401, closed-portal A5).
			if (this.closedPortal && !this.session) {
				return
			}

			const context = await fetchEditingContext(
				editorBaseFrom(resolveApiBase()),
				this.route,
				this.portalSlug,
			)

			if (context === null) {
				this.editingDenied = true
				this.editing = null
				return
			}

			this.editing = context
			await this.openEditModeFromAddress()
		},

		/**
		 * The parent of a multi-segment route, or null when there is none.
		 *
		 * @param {string} route The in-site route.
		 * @return {string|null} The parent route.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		parentRoute(route) {
			const segments = String(route || '')
				.split('/')
				.filter(Boolean)

			if (segments.length < 2) {
				return null
			}

			return `/${segments.slice(0, -1).join('/')}`
		},

		/**
		 * Whether a load error was a 404 rather than a real failure.
		 *
		 * Checked explicitly: retrying the parent on a 500 would turn a broken
		 * backend into a page that renders, which hides the outage.
		 *
		 * @param {object} error The rejection from fetchPage.
		 * @return {boolean} True when the route simply does not exist.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		isNotFound(error) {
			return (error && error.status) === 404
		},

		/**
		 * Navigate within the site without a full page load.
		 *
		 * @param {string} link The target route.
		 * @return {void}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		/**
		 * Navigate to an in-site route without leaving the document.
		 *
		 * The counterpart to `onPopState`: this one pushes the entry, that one
		 * consumes it, and both end in `loadRoute` so forward and back render
		 * by the same path.
		 *
		 * ONLY ROOT-RELATIVE LINKS ARE FOLLOWED HERE. Anything else — an
		 * absolute URL, a `mailto:`, a protocol-relative `//host` — is left to
		 * the browser, which is the only thing entitled to leave this origin.
		 *
		 * @param {string} link The in-portal route, e.g. `/begrippen`.
		 * @return {void}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		/**
		 * A real, shareable href for an in-site route.
		 *
		 * The breadcrumb intercepts the click, but the anchor still carries a
		 * working URL so middle-click, "open in new tab" and a page whose
		 * bundle failed to load all behave.
		 *
		 * @param {string} route The in-site route.
		 * @return {string} The href.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		/**
		 * Take a term typed into the home page's hero straight to the results.
		 *
		 * The term travels in `_search`, which is the parameter the search
		 * block reads on mount — so the landing page's box and the search
		 * page's box produce the same URL, and that URL is shareable.
		 *
		 * @param {string} term The submitted term.
		 * @return {void}
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		goSearch(term) {
			// The portal and the chosen language stay on the address, as on
			// every link (addressOfRoute).
			const url = addressOfRoute(
				this.searchRoute,
				window.location.href,
				runtimeConfig(),
			)
			if (term) {
				url.searchParams.set('_search', term)
			}

			this.route = this.searchRoute
			window.history.pushState({}, '', url)
			this.loadRoute(this.searchRoute)
		},

		/**
		 * A shell block's authored props, without `style` and `class`. The
		 * shell's own data is bound after them, so it wins.
		 *
		 * @param {object} block The region's block.
		 * @return {object} The authored props.
		 *
		 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007
		 */
		authoredProps(block) {
			return withoutStyling(block.props)
		},

		/**
		 * A real, shareable href for an in-site route.
		 *
		 * The breadcrumb intercepts the click, but the anchor still carries a
		 * working URL so middle-click, "open in new tab" and a page whose
		 * bundle failed to load all behave.
		 *
		 * @param {string} route The in-site route.
		 * @return {string} The href.
		 *
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-body-must-be-either-a-widget-grid-or-markdown
		 */
		hrefForRoute(route) {
			// A short address on a host that serves the site at its root, the
			// long one anywhere else (siteAddress.js).
			return addressOfRoute(
				route,
				window.location.href,
				runtimeConfig(),
			).toString()
		},

		/**
		 * Move to an in-site route and add it to the history, in the
		 * addressing of this host (siteAddress.js).
		 *
		 * @param {string} link The route, with a leading slash.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-the-renderer-must-read-and-write-the-addresses-of-its-host-req-srh-004
		 */
		/**
		 * Follow a legal link in the full-page sign-in's row inside the site.
		 *
		 * @param {Event} event The click.
		 * @param {string} link The route.
		 *
		 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-closed-portals-sign-in-fills-the-page
		 */
		/**
		 * The href of a legal link in the full-page sign-in's foot row: a site
		 * route in the site's own addressing, a link to another site as authored.
		 *
		 * @param {string} link The authored link.
		 * @return {string} The href.
		 *
		 * @spec openspec/changes/signin-legal-links-keep-external/specs/site-navigation/spec.md#requirement-a-menu-link-to-a-site-page-carries-the-sites-own-address
		 */
		signInFootHref(link) {
			return linkAddress(link, (route) => this.hrefForRoute(route))
		},

		/**
		 * Whether a link goes to another site, as the footer decides it.
		 *
		 * @param {string} link The authored link.
		 * @return {boolean} True for an http(s) address.
		 */
		isExternalLink(link) {
			return /^https?:\/\//i.test(String(link || ''))
		},

		onSignInFootLink(event, link) {
			if (!String(link || '').startsWith('/')) {
				return
			}
			event.preventDefault()
			this.go(link)
		},

		go(link) {
			if (!link || !link.startsWith('/')) {
				return
			}

			// A link may carry a query (a lookup form's answers): the route is its path.
			const { path } = splitRoute(link)
			this.route = path
			const url = addressAfterMove(link, window.location.href, runtimeConfig())
			window.history.pushState({}, '', url)
			this.loadRoute(path)
		},
	},
}
</script>

<!--
	THE PAGE SHELL. Unscoped on purpose: these rules target Nextcloud's own
	`body` and `#content`, which are not this component's elements and which a
	scoped block therefore cannot reach.

	MEASURED on a live instance before this block existed — a white-label
	government portal was rendering as a 451px-wide white column floating on
	Nextcloud's blue theming WALLPAPER:

	    body      position: fixed; background: rgb(0,103,158)
	                                url(/apps/theming/img/background/jo-my…)
	    #content  position: fixed; margin: 50px 8px 8px      <- app chrome
	    .pq-site  451px of 1264    <- shrink-wrapped: NC makes #content a flex
	                                  container and the site never claimed width

	Removing the header (RENDER_AS_BASE) took away the bar at the top and left
	all of that behind. A visitor still saw Nextcloud — just without its name
	on it, which is arguably worse than the header was.

	So the public site resets the page it is served in: no wallpaper, no fixed
	positioning, no app-chrome offsets, full width. Guarded by `.layout-base`
	and `#content.app-public` so it can only ever apply on the public site
	route, never to the admin SPA rendered by the same app.
-->
<style>
/* A heading widget's eyebrow (nlHeading `eyebrow`): short text after a
   hexagon in the portal's mark colour (board conduction/PtTeam). Here, not in
   the widget: a widget only styles itself where NL Design System has no CSS. */
.pq-heading__eyebrow {
	display: flex;
	gap: 0.5rem;
	align-items: center;
	margin-block: 0 0.5rem;
	font-size: 0.8125rem;
	font-weight: 600;
	color: var(--utrecht-document-color, CanvasText);
}

.pq-heading__eyebrow::before {
	content: '';
	flex: 0 0 auto;
	inline-size: 0.625rem;
	block-size: 0.75rem;
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
	background-color: var(
		--pq-heading-eyebrow-mark-color,
		var(--utrecht-link-color, LinkText)
	);
}

body.layout-base {
	position: static;
	width: 100%;
	min-height: 100vh;
	margin: 0;
	background-image: none;
	/* The page takes the theme's document ground (REQ-PTB-001); no literal. */
	background-color: var(
		--nldesign-color-page-background,
		var(--utrecht-document-background-color, Canvas)
	);
	overflow: auto;
}

/*
 * The vendored nlds-app.css clears every secondary action's ground
 * (`:not(:hover, :focus-visible) { background-color: #0000 !important }`).
 * On a tinted page ground the board draws it on white (conduction/PtTickets
 * "Exporteren"), so a set may give it a ground; unset it stays clear.
 */
.pq-site .utrecht-button--secondary-action:not(:hover, :focus-visible) {
	background-color: var(
		--nldesign-website-secondary-action-background,
		transparent
	) !important;
}

body.layout-base #content.app-public {
	position: static;
	display: block;
	width: 100%;
	max-width: none;
	min-height: 100vh;
	margin: 0;
	padding: 0;
	border-radius: 0;
	background: transparent;
}

body.layout-base .pq-site {
	width: 100%;
	min-height: 100vh;
}

/* The space between a page's last block and the footer: the theme's, none
   unless a portal's tokens set it (board rijkshuisstijl/PtStart: 56px). */
.pq-site__page {
	padding-block-end: var(--nldesign-site-page-end-space, 0);
}

/* A link inside running text stays in its sentence. The vendored nlds-app.css
   makes every .utrecht-link a flex box (for links with an icon), which puts a
   link in a paragraph or an inline span on a line of its own: notices, the
   hero notice, markdown, inbox message text. Links that carry an icon keep it. */
.pq-site :is(p, span) .utrecht-link:not(:has(svg, img)) {
	display: inline;
}
/*
 * THE SIDE MENU LAYOUT (site-navigation-block). The layout row is the
 * reading column the header and footer use, split into a menu column and
 * the content. Inside it, the content's own `.container`s would add a second
 * margin, so they stretch to the column instead.
 */
.pq-site__layout--side-menu {
	max-width: 1200px;
	margin-inline: auto;
	padding-inline: 16px;
	display: grid;
	grid-template-columns: minmax(14rem, 18rem) minmax(0, 1fr);
	gap: 2rem;
	align-items: start;
}

/*
 * The e-mail prompt above a page outside `/mijn`. Its container is a direct
 * child of the column-flex `.pq-site`, where the container's auto side margins
 * stop the stretch every other container gets inside `<main>`: it shrank to
 * its text and stood off-centre. Full width up to the container's own
 * maximum, and a step down from the navigation, as in the account column.
 */
.pq-site__contact-prompt {
	box-sizing: border-box;
	width: 100%;
	padding-block-start: var(--utrecht-space-block-md, 1rem);
}

.pq-site__layout--side-menu .container {
	max-width: none;
	margin-inline: 0;
	padding-inline: 0;
}

.pq-site__aside--menu {
	padding-block: 1.5rem;
}

@media (width < 768px) {
	.pq-site__layout--side-menu {
		grid-template-columns: minmax(0, 1fr);
		gap: 0;
	}

	.pq-site__aside--menu {
		padding-block: 1rem 0;
	}
}
</style>

<style scoped>
/*
 * The account message above the content. Alert tokens only, so a portal
 * that themes its alerts themes this one; it wraps inside the column.
 */
.pq-site__account-message {
	padding-block-start: var(--utrecht-space-block-md, 16px);
}

.pq-site__account-alert {
	box-sizing: border-box;
	max-inline-size: 100%;
	overflow-wrap: anywhere;
	padding: var(--utrecht-alert-padding-block, 12px)
		var(--utrecht-alert-padding-inline, 16px);
	border: var(--utrecht-alert-border-width, 1px) solid
		var(--utrecht-alert-warning-border-color, var(--utrecht-color-orange-30));
	background-color: var(
		--utrecht-alert-warning-background-color,
		var(--utrecht-document-background-color)
	);
	color: var(--utrecht-alert-warning-color, var(--utrecht-document-color));
}

.pq-site__account-alert .utrecht-paragraph {
	margin: 0;
}

.pq-site-hero {
	display: block;
	max-width: 100%;
	height: auto;
}

/*
 * THE THEME BRIDGE. Before this block the renderer read `--pq-*` variables
 * that NOTHING EVER SET, so every portal fell through to the same hardcoded
 * fallbacks and two differently-themed portals were pixel-identical. The
 * themiq token file was already loading; it was simply never consumed.
 *
 * Each `--pq-*` is now a CHAIN, not a single lookup, because the 44 themiq
 * themes do not share one vocabulary — `vng.css` and `venray.css` have
 * literally no token name in common. A single `var(--nldesign-color-text)`
 * would theme a third of the fleet and silently miss the rest. The chain ends
 * in the original hardcoded value, so a portal with no theme, or a theme that
 * defines none of these, renders exactly as it did before.
 *
 * Portaliq still defines NO tokens of its own (ADR-086 §6). It only decides
 * which themiq token a given surface reads.
 */
.pq-site {
	/*
	 * `--nldesign-font-family` FIRST, because it is the one the themes
	 * actually define. Measured: `vng.css` contains ZERO occurrences of
	 * `--nldesign-typography-sans-serif-font-family` and defines
	 * `--nldesign-font-family: 'Avenir', …, Roboto, …`. So this chain resolved
	 * to `system-ui` on every themed portal — the theme was loaded, consumed
	 * for colour, and silently ignored for type.
	 *
	 * This is the disjoint-vocabulary problem the comment above describes,
	 * caught in the block that was written to avoid it: I picked a token name
	 * without checking it against a real theme file.
	 */
	/*
	 * `--utrecht-document-font-family` FIRST, because that is the name the
	 * NLDS component CSS and the generated token sets actually agree on, and
	 * because WITHOUT it the portal inherits Nextcloud's own theme font.
	 *
	 * MEASURED on :8080: the vng token resolved correctly to `'Avenir',
	 * sans-serif` at the portal root, no loaded stylesheet set a font on
	 * `.logo-text` at all, and the heading still rendered in **Marianne** —
	 * inherited from Nextcloud's `lasuite.css`. A themed portal was wearing
	 * the host platform's typeface while every token was present and correct.
	 * The `--nldesign-*` names below stay as the fallback chain for themes
	 * that only define those.
	 */
	--pq-font-family: var(
		--utrecht-document-font-family,
		var(
			--nldesign-font-family,
			var(--nldesign-typography-sans-serif-font-family, system-ui, sans-serif)
		)
	);
	--pq-text-color: var(
		--nldesign-color-text,
		var(--nldesign-color-black, #1a1a1a)
	);
	--pq-heading-color: var(
		--nldesign-color-primary,
		var(--nldesign-color-text, #1a1a1a)
	);
	--pq-border-color: var(--nldesign-color-border, #d0d0d0);
	--pq-muted-color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, #6b6b6b)
	);
	--pq-link-color: var(
		--nldesign-color-link,
		var(--nldesign-color-primary, #0b5cab)
	);
	/*
	 * NO GLOBAL FONT. The design system assigns type PER COMPONENT:
	 * measured on the reference, `.logo-text` is Avenir 36/700 while
	 * `.ac-c-navigation__label` is Roboto 16/500 — two families on one
	 * page, both token-driven. A blanket family here overrode the nav
	 * with Avenir 600 and left the bar 1px short of the reference.
	 *
	 * This declaration existed to beat Nextcloud's own `lasuite.css`
	 * (Marianne) while the portal rendered inside the NC shell. It does
	 * not render there any more, so the workaround outlived its cause.
	 */
	/*
	 * NO DOCUMENT COLOUR. This is the THIRD rule of this shape removed from
	 * this renderer, after `.pq-site :any-link` and MarkdownBlock's heading
	 * colour, and it failed the same way.
	 *
	 * It set `#333` on the whole portal. The design system does not: measured
	 * on the reference, `html`, `body` and every ancestor of a card are
	 * rgb(0, 0, 0) — the browser default — and text that should be grey gets
	 * there through `utrecht-paragraph`, per element, on a known surface.
	 *
	 * Inheriting #333 instead put card headings at rgb(51, 51, 51) against the
	 * design's rgb(0, 0, 0). The description matched only by coincidence: #333
	 * is what `utrecht-paragraph` sets anyway, so the blanket rule looked
	 * right everywhere it happened to agree and was wrong everywhere else.
	 */
	/*
	 * The portal's own page ground (`--nldesign-color-page-background`, the
	 * same token body.layout-base reads) comes before the document ground:
	 * the site body never carries layout-base, so without it a set's ground
	 * (mijn-conduction #eef2f8, board conduction/PtTickets) never showed.
	 */
	background: var(
		--pq-bg-color,
		var(
			--nldesign-color-page-background,
			var(--utrecht-document-background-color, Canvas)
		)
	);
	min-height: 100vh;

	/*
	 * FULL BLEED. Nextcloud's `#content` gives the app a padded, inset
	 * column — correct for an app, wrong for a portal that is supposed to
	 * BE the page. Measured against the reference: its container is
	 * 1280x…@0 while ours rendered 1235 wide starting 50px down, so every
	 * band (header, nav, footer) was narrower and lower than the design.
	 * Reset the inherited box rather than fighting it per-element.
	 */
	margin: 0;
	padding: 0;
	width: 100%;
	max-width: none;
}

/*
 * THERE IS DELIBERATELY NO BLANKET LINK COLOUR HERE.
 *
 * `.pq-site :any-link { color: var(--pq-link-color) }` used to sit at this
 * spot. One selector, every anchor on the portal, one colour — and because a
 * scoped style loads last it beat every context-specific rule the design
 * system has.
 *
 * MEASURED in the footer: `nlds-app.css` says `.ac-footer a { color: inherit }`
 * so footer links take the band's white; ours computed rgb(0, 68, 136) against
 * a rgb(0, 69, 137) background. Those two colours are one step apart. The links
 * were not merely off-brand, they were INVISIBLE — a contrast failure on a
 * government portal, produced by a rule whose whole purpose was to make links
 * look right.
 *
 * The design system already colours links per context — `.ac-footer a`,
 * `.ac-c-navigation__*`, `.utrecht-link` — each against the background it
 * actually sits on, which is the only way contrast can be reasoned about. A
 * portal-wide override cannot know that background and so cannot be correct.
 *
 * `--pq-link-color` is still defined above and still used by `MarkdownBlock`,
 * which renders body copy on a known light surface.
 */

/*
 * The `.pq-site__skip` rules that sat here are gone with the element they
 * styled. They were a hand-rolled `left: -9999px` / `position: static on
 * focus` pair, and they could never have applied to the skip link's new home
 * anyway: these styles are SCOPED, so they carry a `data-v-*` attribute
 * selector that markup emitted by `templates/site.php` does not have.
 *
 * `@utrecht/skip-link-css` — already imported by `main.js` — does the job
 * properly. MEASURED on the server-rendered link: `position: fixed`, parked at
 * y=-1440 while unfocused and snapping to y=0 on focus. The off-left trick
 * this file used is the older, worse version of that; some screen readers
 * treat a far-off-screen element as decorative.
 */

/*
 * NO LAYOUT HERE. These elements now also carry the reference implementation's
 * `ac-header` / `ac-app-main` / `ac-footer` classes, and `nlds-app.css` styles
 * them. Anything this file says about their box wins — scoped styles carry a
 * data-attribute and load last — so every rule below was silently overriding
 * the design system it was supposed to be adopting.
 *
 * MEASURED, ours against the reference, before this block was removed:
 *
 *     .ac-header                 padding  0        <- 24px 20px   (this file)
 *     .ac-header__navigation-main  width  1280px   <- 1232px      (consequence)
 *     .ac-app-main               width    1280px   <- 1088px, max-width 1088
 *     .ac-footer                 padding  0        <- 24px 16px
 *
 * Every delta traced back here, not to a missing rule in the vendored CSS. So
 * the fix is deletion: let the design system own the layout, and keep this
 * file for what is genuinely portal-specific.
 */

dt {
	font-weight: 600;
	margin-top: 0.75rem;
}

dd {
	margin: 0.25rem 0 0;
}

/*
 * THE BREADCRUMB IS ONE LINE.
 *
 * `nlds-app.css` carries no rule for `.ac-breadcrumb`, so its list items were
 * block-level and the separator dropped onto a line of its own — a three-line
 * trail where the reference has one.
 */
.ac-breadcrumb__list {
	display: flex;
	align-items: center;
	flex-wrap: wrap;
	gap: 8px;
	list-style: none;
	margin: 0;
	padding: 0;
}

.ac-breadcrumb__item {
	display: flex;
	align-items: center;
	gap: 8px;
}
</style>
