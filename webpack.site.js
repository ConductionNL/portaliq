// SPDX-License-Identifier: EUPL-1.2
//
// Build for the built-in SITE renderer, the Vue replacement for the retired
// React portal (ADR-084).
//
// Standalone on purpose, the same way the React portal's build was: this
// bundle must boot at a PUBLIC origin, so it cannot inherit
// @nextcloud/webpack-vue-config's assumptions about Nextcloud globals and
// asset paths.
//
// `output.clean` is FALSE here, and that is load-bearing while several
// bundles share js/. webpack.config.js documents what happens otherwise: an
// admin-only rebuild wipes the sibling bundle and the page then serves a bare
// <div> with a 404 on its script and NO console error.

const fs = require('fs')
const path = require('path')
const { VueLoaderPlugin } = require('vue-loader')
const webpack = require('webpack')

const isDev = process.env.NODE_ENV === 'development'

const site = {
	mode: isDev ? 'development' : 'production',
	devtool: isDev ? 'cheap-source-map' : 'source-map',
	entry: {
		'portaliq-site': path.join(__dirname, 'src', 'site', 'main.js'),
	},
	output: {
		path: path.join(__dirname, 'js'),
		filename: '[name].js',
		// The site's lazy chunks carry its prefix, so the admin build's
		// `clean.keep` (webpack.config.js) can tell them from its own files.
		chunkFilename: 'portaliq-site-[name].js',
		clean: false,
	},
	resolve: {
		extensions: ['.js', '.vue'],
		alias: {
			'@site': path.resolve(__dirname, 'src', 'site'),
		},
		// The editor mounts @nextcloud/vue, whose upload picker reaches
		// @nextcloud/files -> is-svg -> @file-type/xml -> sax. sax requires
		// Node's `stream` inside a try/catch for its SAXStream only, and
		// @file-type/xml uses the plain `sax.parser`, so an empty module is
		// correct and costs no bytes.
		fallback: {
			stream: false,
		},
	},
	module: {
		rules: [
			{
				test: /\.vue$/,
				loader: 'vue-loader',
			},
			{
				test: /\.css$/,
				use: [
					'style-loader',
					// NO CSS SOURCE MAPS IN PRODUCTION. css-loader follows
					// `devtool`, and with `source-map` it inlined every scoped
					// style's map INTO the JavaScript, sources included: each
					// .vue file's whole source text sat in the visitor's entry,
					// once per style block (App.vue twice, about 46 KiB in
					// total). Measured while adding the editor loader
					// (portal-in-place-editing): a comment added to App.vue
					// cost the visitor twice its length. The JavaScript keeps
					// its own external .map.
					{ loader: 'css-loader', options: { sourceMap: isDev } },
					// THE SHEETS LOSE THEIR LAYOUT WHITESPACE. style-loader puts
					// every sheet inside the JavaScript as a string, which terser
					// cannot shorten, so the indentation and plain comments of
					// the Utrecht sheets and of every scoped style travelled to
					// each first visit. scripts/css-whitespace-loader.js takes out
					// only that (licence comments and quoted text stay) and runs
					// first, before css-loader makes the sheet a string. First the
					// embed's alone (#3974); the site entry since site-content S18
					// read 415 KiB against its 400 KiB with nextcloud-vue dev.73
					// and marked 18.4.
					path.join(__dirname, 'scripts', 'css-whitespace-loader.js'),
				],
			},
			{
				test: /\.(png|jpe?g|gif|svg|woff2?)$/,
				type: 'asset/inline',
			},
			// THE BUILDIQ SQUARE STAYS OUT OF THE VISITOR'S ENTRY. The site
			// loads it on demand (SiteBuildiqSquare, only for a session that
			// may edit), but nextcloud-vue's `public` barrel re-exports it and
			// the library declares every `.vue` side-effectful, so the barrel
			// import of the entry's own blocks (WidgetGrid, HeroBlock,
			// FooterColumns) kept it there: about 5 KiB of every first visit
			// (site-content S18). Only the component module itself is marked
			// free of side effects; its style part (a query on the same file)
			// still loads with it in the lazy chunk.
			{
				test: /[\\/]@conduction[\\/]nextcloud-vue[\\/]src[\\/]public[\\/]components[\\/]CnBuildiqSquare\.vue$/,
				resourceQuery: { not: [/type=/] },
				sideEffects: false,
			},
		],
	},
	plugins: [
		new VueLoaderPlugin(),
		// nextcloud-vue's `visibleWhen.js` (the one condition grammar, used by
		// the intake form and the embed frame) imports Nextcloud client
		// packages for paths a public page never takes. Inside that folder they
		// become a stub, so a public origin does not download them.
		new webpack.NormalModuleReplacementPlugin(
			/^@nextcloud\/(capabilities|router|auth)$/,
			(resource) => {
				if (
					/@conduction[\\/]nextcloud-vue[\\/]src[\\/]utils/.test(
						resource.context || '',
					)
				) {
					resource.request = path.join(
						__dirname,
						'src',
						'site',
						'lib',
						'nextcloudStub.js',
					)
				}
			},
		),
		// Vue 3 reads these at build time; without them the runtime logs a
		// warning on every boot about an undefined feature flag.
		new webpack.DefinePlugin({
			__VUE_OPTIONS_API__: JSON.stringify(true),
			__VUE_PROD_DEVTOOLS__: JSON.stringify(false),
			__VUE_PROD_HYDRATION_MISMATCH_DETAILS__: JSON.stringify(false),
		}),
	],
	performance: {
		// A public, first-visit, mobile-visited surface pays for every byte,
		// unlike an in-Nextcloud SPA behind a login. `hints: 'error'` makes
		// this a budget rather than a suggestion — a warning in a build log is
		// something nobody reads twice.
		//
		// 410 KiB, up from 400, since @conduction/nextcloud-vue 3.2.0. The
		// library's `cnRenderMarkdown` (MarkdownBlock) now uses the app's own
		// marked 18 instead of a nested marked 12, and marked 18 minifies to
		// 43.7 KB against 35.0 KB. Measured on the same build: development
		// 396 KiB, the bump 404 KiB, with no other module in the entry growing.
		// The markdown renderer draws the body of every markdown page, so
		// loading it on demand would delay the content itself.
		//
		// 412 KiB, up from 410, since operate-maintenance-notice. The entry sat
		// 182 bytes under 410 KiB (419,658 B measured on development 19a7019),
		// and mounting the notices adds 1,274 B (420,932 B). The notice
		// component and its alert styles load on demand, only when a notice
		// runs; what stays in the entry is the mount point and its loader.
		//
		// 420 KiB, up from 412, with the build-all merge of development. The
		// entry measured 415 KiB on CI (the budget failed at 412 KiB): the
		// catalogue kind/audience facets, the news article template and the
		// school-board blocks all render on first paint, so none of them can
		// load on demand without delaying the content itself.
		//
		// 424 KiB, up from 420, with site-accessibility-statement. The page
		// itself and its line-building (statementLines.js) load on demand; what
		// stays in the entry is the route, the footer link, the router branch
		// and the page's strings in the en and nl bundles the translator reads.
		// Measured: 421 KiB locally and 423 KiB on CI before moving the lines
		// out of the entry, about 1.7 KiB less after.
		//
		// 428 KiB, up from 424, with sign-in-with-an-email-link. Measured
		// 426.4 KiB (436,666 B) with the form, the link page (WayInLink) and
		// the sign-in form already loading on demand. What stays in the entry
		// is first-paint by design: `captureEmailLink` has to run before
		// anything reads the address bar (the mailed link leaves it at once,
		// M4), the ways-in resolver's e-mail-link branch decides which sign-in
		// the first screen offers, and its strings sit in the translator the
		// first screen reads.
		//
		// 431 KiB, up from 428, on 2026-10-13 with the Zuiddrecht demo stack:
		// the site at the root of a portal host (#1542, #1544) and the link to
		// make a Nextcloud account (#1546). Measured 428.8 KiB (439,091 B)
		// with the five PRs merged on development c40ae81e; the budget is the
		// next whole KiB above that plus 2 KiB. What stays in the entry is
		// first-paint by design: siteAddress.js reads the route from the
		// address bar before anything renders and writes every link in the
		// addressing of this host, and the registration link sits on the
		// sign-in screen a visitor sees first.
		//
		// 433 KiB, up from 431, on 2026-11-17 with dataset-views-on-the-public-page.
		// Development measured 440,961 B, 383 B under 431 KiB; the views add
		// 1,044 B (442,005 B). The views, their charts and the map load on
		// demand, only for a publication whose tables carry views; what stays
		// in the entry is the check that decides to load them and the views'
		// strings in the en and nl bundles the translator reads. The budget is
		// the next whole KiB above the measurement plus 1 KiB.
		//
		// 400 KiB, down from 433, on 2026-11-30 (portal-theme-blocks-and-
		// contributed-pages task 1): the markdown renderer (marked and
		// DOMPurify) left the entry for its own chunk, which `main.js` asks for
		// at boot so it travels beside the page's content request. Measured on
		// development af98f06e: the entry 432,093 B before, 351,640 B after; the
		// markdown chunk 81,129 B. A lazy chunk keeps the 433 KiB asset limit.
		//
		// Still 400 KiB on 2026-12-01, with the first load back inside it: the
		// markdown chunk is asked for at boot, so site-content S18 (which sums
		// every portaliq script a first visit transfers against this number)
		// read 437,789 B on development 62dbe727. The signed-in area
		// (AccountArea, with ResidentMenu and WaysIn) and the article block now
		// load on demand, as they render only on `/mijn`, where a page needs a
		// sign-in, or on a page that names an article. Measured: entry
		// 351,934 B -> 322,058 B; S18's first load 408,177 B.
		hints: isDev ? false : 'error',
		maxAssetSize: 433 * 1024,
		maxEntrypointSize: 400 * 1024,
	},
}

/**
 * THE EDITOR IS ITS OWN BUNDLE, not a chunk of the site (portal-in-place-editing,
 * REQ-PIE-007).
 *
 * A dynamic import inside the site bundle was tried first and measured: the
 * editor uses nearly all of Vue, and a module shared with a lazy chunk can no
 * longer be tree-shaken or scope-hoisted in the entry, so the ENTRY grew from
 * 408.5 KiB to 428.6 KiB with none of the editor in it. A separate bundle with
 * its own Vue leaves the visitor's entry exactly as it was. The site loads this
 * file with a script tag only when an editor chooses "Deze pagina bewerken"
 * (`src/site/lib/loadSiteEditor.js`) and mounts it in place of the page.
 *
 * No size budget: an editor on the Nextcloud origin loads it, never a visitor.
 * Its chunk files carry their own prefix and its runtime its own global, so the
 * two builds that share js/ can never overwrite or adopt each other's chunks.
 */
const editor = {
	...site,
	entry: {
		'portaliq-site-editor': path.join(
			__dirname,
			'src',
			'editor',
			'siteEditorMain.js',
		),
	},
	output: {
		...site.output,
		chunkFilename: 'portaliq-site-editor-[name].js',
		uniqueName: 'portaliqSiteEditor',
	},
	// The editor mounts @nextcloud/vue components, which read these build-time
	// globals; without them every mount logs "The library was used without
	// setting / replacing the appName". webpack.config.js re-adds them for the
	// admin bundles for the same reason. The visitor's entry mounts none.
	plugins: [
		...site.plugins,
		new webpack.DefinePlugin({
			appName: JSON.stringify('portaliq'),
			appVersion: JSON.stringify(require('./package.json').version),
		}),
	],
	performance: {
		hints: false,
	},
}

/**
 * THE EMBED FRAME IS ITS OWN BUNDLE TOO (site-reaches-portal-parity REQ-SRP-047).
 *
 * templates/embed.php frames one intake form on somebody else's website. It
 * used to load the whole React portal for that; it now loads `src/embed/main.js`
 * only: Vue, the frame, the form and the Utrecht CSS it uses, and not the
 * site. Own chunk prefix and runtime global, for the reason the
 * editor gives above.
 *
 * Its own budget, well under the site's: a visitor of a municipality's page
 * downloads this for one form.
 */
const embed = {
	...site,
	entry: {
		'portaliq-embed': path.join(__dirname, 'src', 'embed', 'main.js'),
	},
	output: {
		...site.output,
		chunkFilename: 'portaliq-embed-[name].js',
		uniqueName: 'portaliqEmbed',
	},
	// The embed's CSS travels inside its JavaScript, and css-loader does not
	// minify: the layout whitespace and the plain comments of the Utrecht
	// sheets were 6,552 B of this entry (172,026 B -> 165,474 B on webpack
	// 5.111.1). The site's own `.css` rule runs scripts/css-whitespace-loader.js,
	// so the embed shares the site's rules as they are.
	module: site.module,
	performance: {
		hints: isDev ? false : 'error',
		// 164 KiB, was 160: nextcloud-vue 2.81's token resolver (resolveFilterTokens,
		// sentinelTokens, userGroupsPeek) is ~2 KiB larger in the same import chain,
		// and the embed entry measured 161.5 KiB with the axios stub (so with or
		// without it). Raise again only with a reason.
		//
		// 166 KiB, was 164, since nextcloud-vue 2.165 (#1850): resolveFilterTokens
		// grew 2.1 KB of source and visibleWhen gained the `@context.` condition
		// read. The entry measured 168,024 B, 88 B over 164 KiB, with no portaliq
		// module in it changed.
		//
		// 167 KiB, was 166 (29 Nov 2026, intake-conditional-questions-and-drafts
		// T07): "Save and continue later" in the frame. The draft block, its
		// client and its words load as their own 7 KiB chunk, fetched only by a
		// form that keeps drafts; the entry grew 1,065 B for the connection, the
		// lazy load and the restore (169,604 B on development, 170,669 B with it).
		//
		// 168 KiB, was 167 (7 Dec 2026, nextcloud-vue 2.312.0-dev.33 -> dev.57):
		// dev.57 depends on @nextcloud/dialogs 8, which needs vue ^3.5.44, so
		// Vue moves 3.5.43 -> 3.5.44, its lowest allowed patch. The embed's Vue
		// runtime grew 1,250 B (170,760 B -> 172,010 B) with no portaliq module
		// changed. With Vue 3.5.47 the build reported 169 KiB.
		maxAssetSize: 168 * 1024,
		maxEntrypointSize: 168 * 1024,
	},
}

/**
 * THE JOURNEY IS ITS OWN BUNDLE TOO (leges-step-in-the-portal-journey task 4).
 *
 * A journey page mounts nextcloud-vue's CnJourney, which renders with
 * @nextcloud/vue: as a lazy chunk of the site it measured 1.28 MiB, with one
 * module (@nextcloud/vue's l10n chunk, 504 KiB) above the site's 433 KiB
 * asset limit on its own. Like the editor it is a separate bundle with its own
 * Vue, loaded with a script tag only when a resident opens a journey page in
 * the signed-in area (`src/site/journey/loadJourneyBundle.js`); the visitor's
 * entry and its chunks stay exactly as they were. Own chunk prefix and runtime
 * global, for the reason the editor gives above.
 *
 * No size budget, as the editor: only a signed-in resident who opens a journey
 * loads it, never a first visit.
 */
const journey = {
	...site,
	entry: {
		'portaliq-journey': path.join(__dirname, 'src', 'journey', 'journeyMain.js'),
	},
	output: {
		...site.output,
		chunkFilename: 'portaliq-journey-[name].js',
		uniqueName: 'portaliqJourney',
	},
	// CnJourney mounts @nextcloud/vue components, which read these build-time
	// globals (see the editor above).
	plugins: [
		...site.plugins,
		new webpack.DefinePlugin({
			appName: JSON.stringify('portaliq'),
			appVersion: JSON.stringify(require('./package.json').version),
		}),
	],
	performance: {
		hints: false,
	},
}

/**
 * THE SERVICE WORKER SHIPS IN js/ AS WELL (parent-pwa-installability).
 *
 * src/shared/serviceWorker.js is hand-written, unbundled JavaScript that
 * PortalManifestController serves as it is. The release package leaves src/
 * out (the shared release workflow rsyncs with --exclude='/src'), so every
 * appstore install answered /portal/sw.js with an empty 200: no shell cache
 * and no install prompt, while dev and CI, which have src/, looked fine.
 *
 * This copies the file byte for byte into js/, which the package carries,
 * under a name the admin build's `clean.keep` keeps. It is an asset, not an
 * entry: bundling it would wrap it in the webpack runtime. Only the site
 * build emits it; the editor, the embed and the journey builds share js/ and need it once.
 */
const SERVICE_WORKER_SOURCE = path.join(
	__dirname,
	'src',
	'shared',
	'serviceWorker.js',
)
const SERVICE_WORKER_ASSET = 'portaliq-site-sw.js'

class ServiceWorkerAsset {
	apply(compiler) {
		compiler.hooks.thisCompilation.tap('ServiceWorkerAsset', (compilation) => {
			compilation.fileDependencies.add(SERVICE_WORKER_SOURCE)
			compilation.hooks.processAssets.tap(
				{
					name: 'ServiceWorkerAsset',
					stage: webpack.Compilation.PROCESS_ASSETS_STAGE_ADDITIONAL,
				},
				() => {
					compilation.emitAsset(
						SERVICE_WORKER_ASSET,
						new webpack.sources.RawSource(
							fs.readFileSync(SERVICE_WORKER_SOURCE),
						),
						// Tells Terser to leave it alone: the worker ships as written.
						{ minimized: true },
					)
				},
			)
		})
	}
}

// A new array, assigned after the editor, the embed and the journey copied theirs, so only
// the site compilation carries the plugin.
site.plugins = [...site.plugins, new ServiceWorkerAsset()]

module.exports = [site, editor, embed, journey]
