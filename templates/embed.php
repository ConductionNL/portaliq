<?php
// SPDX-License-Identifier: EUPL-1.2
//
// THE EMBED FRAME (embedded-intake-form, site-reaches-portal-parity REQ-SRP-047).
//
// THIS TEMPLATE EMITS THE WHOLE DOCUMENT, like site.php, and it has to.
//
// PortalEmbedController renders it with `RENDER_AS_BLANK`, which is no layout
// at all. This file used to call `Util::addScript()` and hand the payload over
// through the initial-state channel, and both of those are printed by a
// Nextcloud LAYOUT. With none, the frame served exactly one line: an empty
// `<div id="portaliq-embed">`, with no script and no data. Measured on the
// integration instance on 2026-10-01. The route, its CSP and its refusals
// all worked; nothing ever ran in the frame.
//
// So the frame links its own bundle (`portaliq-embed`, the small Vue entry in
// src/embed/, not the site and not the React portal) through core's
// `emit_script_tag()`, which stamps the CSP nonce, and passes the boot data in
// a JSON block that is DATA, not code. It carries the form to render and
// NOTHING about a visitor: the frame never reads a session.

declare(strict_types=1);

/** @var array $_ */
$appId = OCA\Portaliq\AppInfo\Application::APP_ID;
$url = \OCP\Server::get(\OCP\IURLGenerator::class);
$appManager = \OCP\Server::get(\OCP\App\IAppManager::class);

// The page language from the visitor's browser, Dutch unless it asks for
// English: the frame's own sentences exist in those two.
$locale = substr(\OCP\Server::get(\OCP\L10N\IFactory::class)->findLanguage($appId), 0, 2);
if ($locale !== 'en') {
    $locale = 'nl';
}

// Cache-buster from the built file's own mtime, for the reason site.php gives.
$bundle = 'js/' . $appId . '-embed.js';
$bundleFile = $appManager->getAppPath($appId) . '/' . $bundle;
$bundleUrl = $url->linkTo($appId, $bundle) . '?v=' . urlencode(is_file($bundleFile) ? (string)filemtime($bundleFile) : '0');

$config = [
    'payload' => (array)($_['embed'] ?? []),
    'submitUrl' => $url->linkToRoute('portaliq.portalEmbed.submit'),
    // The portal API base the draft routes hang under ("Save and continue
    // later", intake-conditional-questions-and-drafts REQ-ICQ-005).
    'apiBase' => preg_replace('#/intake/drafts$#', '', $url->linkToRoute('portaliq.portalIntakeDraft.save')),
    'locale' => $locale,
];
?><!DOCTYPE html>
<html lang="<?php p($locale); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?php p($locale === 'en' ? 'Form' : 'Formulier'); ?></title>
</head>
<body>
    <!--
        THE SKIP LINK (WCAG 2.4.1), for the reason site.php gives: this
        template owns the document, so the bypass belongs in the response, not
        in the bundle. First element in <body>, so it is the first tab stop in
        the frame. The target is the mount point, which the bundle fills.
        Static Dutch copy, like site.php's skip link: the link text has to be
        literal markup, which is also what the link-text check reads.
    -->
    <a id="skip-link"
       class="utrecht-skip-link utrecht-skip-link--visible-on-focus"
       href="#portaliq-embed">Direct naar het formulier</a>

    <script type="application/json" id="portaliq-embed-config"><?php
        print_unescaped(json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
    ?></script>

    <div id="portaliq-embed" data-min-height="<?php p($_['minHeight'] ?? 480); ?>"></div>

    <?php emit_script_tag($bundleUrl); ?>
</body>
</html>
