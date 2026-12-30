<?php

/**
 * Portaliq Portal Organisation Config Service
 *
 * Resolves the white-label `RUNTIME_CONFIG` PortalPageController hands
 * the public, unauthenticated site (portal-white-label-runtime-config):
 * the visitor has no bearer yet, so the tenant is identified by a `?org={slug}`
 * query parameter (design.md, option 2 — no routing rework) and resolved
 * against OpenRegister's own Organisation entity (ADR-022 — no new parallel
 * client; the same entity every session's `organisation` claim already points
 * at). Per-tenant PORTAL presentation overrides (theme, logo, feature flags,
 * allowed embed origins) that Organisation itself does not carry live in this
 * app's own config (`IAppConfig`), keyed by the Organisation's uuid.
 *
 * Fails closed to a safe, NEUTRAL default on every unresolved path (no `org`
 * param, unknown slug, OpenRegister unavailable) — NEVER another tenant's
 * branding, and NEVER `frame-ancestors: *`.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#1.2
 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#3.1
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T01
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalOrganisationConfigServiceInterface;
use OCA\Portaliq\Service\Notifications\MessageBoxOffer;
use OCA\Portaliq\Service\Signin\LoginProviders;
use OCP\IAppConfig;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Resolves per-tenant white-label presentation for the public portal shell,
 * AND (portal-oidc-broker-login) per-organisation OIDC broker configuration —
 * replacing the `idp` placeholder this change removes the last dependency on.
 *
 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#1.2
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T01
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) The total is the sum of small private steps; each method stays under the method thresholds.
 */
class PortalOrganisationConfigService implements PortalOrganisationConfigServiceInterface {
	/**
	 * OpenRegister's Organisation mapper (core entity — ADR-022, no new
	 * parallel client; the same entity every session's `organisation` claim
	 * already points at).
	 */
	private const ORGANISATION_MAPPER = 'OCA\\OpenRegister\\Db\\OrganisationMapper';

	/**
	 * IAppConfig key prefix for a per-organisation presentation override
	 * blob (JSON), keyed by the Organisation's uuid.
	 */
	private const CONFIG_KEY_PREFIX = 'org_presentation_';

	/**
	 * The safe, neutral default — used whenever no tenant can be resolved.
	 * NEVER another tenant's branding, NEVER a permissive embed policy.
	 *
	 * @var array<string, mixed>
	 */
	private const NEUTRAL_DEFAULT = [
		'organisationName' => 'Portaliq',
		'organisationSlug' => '',
		'organisationId' => '',
		'theme' => 'default',
		'logo' => null,
		'featureFlags' => [],
		'allowedEmbedOrigins' => [],
		// Portal-wide (not per-tenant) SPA config — kept here so the
		// resolved shape is always complete, regardless of which branch
		// (neutral default vs. a resolved Organisation) produced it.
		'apiBase' => '/index.php/apps/portaliq/portal/api',
		'audience' => 'supplier',
		'locale' => 'nl',
		// Portal-oidc-broker-login: replaces the `idp` placeholder. NEVER
		// includes a secret — provider + label only, for the SPA's login
		// buttons.
		'oidcProviders' => [],
		// Change signin-session-idle-warning-and-sso D5: the provider the portal SPA
		// tries a silent sign-in with once per browser session, or '' for off.
		'silentSignIn' => '',
		// Change portal-signin-on-its-own-address: the organisation the login
		// buttons start with, and whether the dev login is offered.
		'signinOrganisation' => '',
		'devLogin' => false,
	];

	/**
	 * Locales the site ships a translation bundle for
	 * (`src/shared/i18n/{locale}.json`). Anything else falls back to `nl`
	 * (the current de-facto default) — never a blank/unsupported locale.
	 */
	private const SUPPORTED_LOCALES = ['nl', 'en'];

	/**
	 * The provider presets this app understands (portal-oidc-broker-login).
	 */
	private const OIDC_PROVIDERS = ['digid', 'eherkenning', 'eidas', 'generic'];

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For resolving OpenRegister's mapper.
	 * @param IAppConfig $appConfig Per-organisation presentation
	 *                              + OIDC broker config
	 *                              overrides.
	 * @param LoggerInterface $logger The logger.
	 * @param OidcClaimMapperService $claimMapper Merges a provider preset with the
	 *                                            org's raw OIDC override
	 *                                            (portal-oidc-broker-login).
	 * @param LoginProviders $loginProviders The login buttons per route
	 *                                       (signin-integriq-broker-login).
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly IAppConfig $appConfig,
		private readonly LoggerInterface $logger,
		private readonly OidcClaimMapperService $claimMapper,
		private readonly LoginProviders $loginProviders = new LoginProviders(),
	) {
	}//end __construct()

	/**
	 * Resolve the white-label presentation for a tenant, by slug.
	 *
	 * An empty slug, an unknown slug, or an unreachable OpenRegister all
	 * resolve to the same neutral default (design.md) — never a 500, never
	 * another tenant's branding.
	 *
	 * @param string $orgSlug The `?org=` query parameter value (may be empty).
	 * @param string $locale The resolved visitor locale (portal-spa-i18n-locale-support),
	 *                       e.g. from `Accept-Language`; an unsupported value
	 *                       falls back to `nl`.
	 *
	 * @return array<string, mixed> `{organisationName, organisationSlug, organisationId, theme,
	 *                              logo, featureFlags, allowedEmbedOrigins,
	 *                              apiBase, audience, locale, oidcProviders,
	 *                              silentSignIn}`.
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T09
	 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#1.2
	 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#1.3
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-the-public-site-must-render-its-own-words-through-a-locale-aware-translation-layer
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T01
	 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-organisation-filter-reads-the-organisations-name
	 */
	public function resolve(string $orgSlug, string $locale = 'nl'): array {
		$locale = $this->normaliseLocale(locale: $locale);

		$organisation = null;
		if ($orgSlug !== '') {
			$organisation = $this->findOrganisationBySlug(slug: $orgSlug);
		}

		if ($organisation === null) {
			return $this->neutralConfig(locale: $locale);
		}

		return $this->organisationConfig(organisation: $organisation, orgSlug: $orgSlug, locale: $locale);
	}//end resolve()

	/**
	 * The neutral default configuration, in the given locale.
	 *
	 * @param string $locale The normalised locale.
	 *
	 * @return array<string, mixed>
	 */
	private function neutralConfig(string $locale): array {
		$default = self::NEUTRAL_DEFAULT;
		$default['locale'] = $locale;
		return $default;
	}//end neutralConfig()

	/**
	 * The configuration of one found organisation, with its presentation overrides applied.
	 *
	 * @param array{uuid: string, name: string} $organisation The organisation.
	 * @param string                            $orgSlug      Its slug.
	 * @param string                            $locale       The normalised locale.
	 *
	 * @return array<string, mixed>
	 */
	private function organisationConfig(array $organisation, string $orgSlug, string $locale): array {
		$uuid = $organisation['uuid'];
		$overrides = $this->presentationOverrides(organisationUuid: $uuid);
		$providers = $this->configuredOidcProviders(orgSlug: $orgSlug, organisationUuid: $uuid, overrides: $overrides);

		return [
			'organisationName' => $this->organisationName(name: $organisation['name']),
			'organisationSlug' => $orgSlug,
			// The id a public search names the organisation by
			// (woo-search-names-the-organisation).
			'organisationId' => $organisation['uuid'],
			'theme' => (string)($overrides['theme'] ?? self::NEUTRAL_DEFAULT['theme']),
			'logo' => ($overrides['logo'] ?? self::NEUTRAL_DEFAULT['logo']),
			'featureFlags' => $this->featureFlagsOf(overrides: $overrides),
			'allowedEmbedOrigins' => $this->allowedEmbedOrigins(overrides: $overrides),
			'apiBase' => self::NEUTRAL_DEFAULT['apiBase'],
			'audience' => (string)($overrides['audience'] ?? self::NEUTRAL_DEFAULT['audience']),
			'locale' => $locale,
			// Portal-oidc-broker-login: SECRET-FREE — provider + label only.
			'oidcProviders' => $providers,
			'silentSignIn' => $this->loginProviders->silentProvider(overrides: $overrides, providers: $providers),
		];
	}//end organisationConfig()

	/**
	 * The organisation's name, or the neutral default's when it has none.
	 *
	 * @param string $name The stored name.
	 *
	 * @return string
	 */
	private function organisationName(string $name): string {
		if ($name === '') {
			return self::NEUTRAL_DEFAULT['organisationName'];
		}

		return $name;
	}//end organisationName()

	/**
	 * The feature flags of the presentation overrides, or none.
	 *
	 * @param array<string, mixed> $overrides The overrides.
	 *
	 * @return array<mixed>
	 */
	private function featureFlagsOf(array $overrides): array {
		if (is_array(($overrides['featureFlags'] ?? null)) === true) {
			return $overrides['featureFlags'];
		}

		return [];
	}//end featureFlagsOf()

	/**
	 * The organisation's government message box channel: the integriq digital
	 * post source to send over and the label residents read, or null when the
	 * organisation does not offer the channel.
	 *
	 * Both values must be non-empty text. Half a configuration is no channel,
	 * so an organisation that set only one of them sends nothing and shows its
	 * residents no choice (REQ-MBC-001).
	 *
	 * @param string $orgSlug The organisation slug.
	 *
	 * @return array{sourceId: string, label: string}|null
	 *
	 * @spec openspec/specs/portal-message-box-channel/spec.md#requirement-the-organisation-turns-the-channel-on-req-mbc-001
	 */
	public function messageBox(string $orgSlug): ?array {
		$uuid = '';
		if ($orgSlug !== '') {
			$uuid = (string)($this->findOrganisationBySlug(slug: $orgSlug)['uuid'] ?? '');
		}

		return (new MessageBoxOffer())->from(raw: ($this->presentationOverrides(organisationUuid: $uuid)['messageBox'] ?? null));
	}//end messageBox()

	/**
	 * Resolve the FULL per-organisation OIDC broker config for one provider —
	 * issuer/clientId/clientSecret/scopes/claimMap/loaMap merged with the
	 * provider's preset. NEVER call this from a path that returns to the SPA
	 * (it carries the client secret) — only `SessionController`'s server-side
	 * OIDC start/callback handlers use it.
	 *
	 * Fails closed to null on: an unknown org slug, an unconfigured provider,
	 * a missing required field (`issuer`/`clientId`/`clientSecret`), or an
	 * unrecognised provider preset — `oidcStart()`/`oidcCallback()` treat null
	 * identically to every other fail-closed path (same generic error).
	 *
	 * @param string $orgSlug The `?org=` slug.
	 * @param string $provider One of `digid|eherkenning|eidas|generic`.
	 *
	 * @return array<string, mixed>|null The merged OIDC config, or null.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T01
	 * @spec openspec/specs/supplier-portal/spec.md#oidc-start-builds-a-state-nonce-pkce-authorization-request
	 */
	public function resolveOidcConfig(string $orgSlug, string $provider): ?array {
		if ($this->isOidcRequest(orgSlug: $orgSlug, provider: $provider) === false) {
			return null;
		}

		$organisation = $this->findOrganisationBySlug(slug: $orgSlug);
		if ($organisation === null) {
			return null;
		}

		$rawConfig = $this->providerOidcConfig(organisation: $organisation, provider: $provider);
		if ($rawConfig === null) {
			return null;
		}

		return $this->withClientSecret(rawConfig: $rawConfig, organisation: $organisation, provider: $provider);
	}//end resolveOidcConfig()

	/**
	 * Whether a slug is named and the provider is an OIDC one.
	 *
	 * @param string $orgSlug  The `?org=` slug.
	 * @param string $provider The provider.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T01
	 */
	private function isOidcRequest(string $orgSlug, string $provider): bool {
		return $orgSlug !== '' && in_array($provider, self::OIDC_PROVIDERS, true) === true;
	}//end isOidcRequest()

	/**
	 * The organisation's configured OIDC settings for one provider, without
	 * the secret, or null when there are none.
	 *
	 * @param array<string, mixed> $organisation The organisation.
	 * @param string               $provider     The provider.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T01
	 */
	private function providerOidcConfig(array $organisation, string $provider): array|null {
		$overrides = $this->presentationOverrides(organisationUuid: $organisation['uuid']);
		$oidc = ($overrides['oidc'] ?? null);
		if (is_array($oidc) === false) {
			return null;
		}

		$rawConfig = ($oidc[$provider] ?? null);
		if (is_array($rawConfig) === false) {
			return null;
		}

		return $rawConfig;
	}//end providerOidcConfig()

	/**
	 * The provider's settings with the secret read from its own entry and
	 * the preset applied, or null when a required field is missing.
	 *
	 * @param array<string, mixed> $rawConfig    The configured settings.
	 * @param array<string, mixed> $organisation The organisation.
	 * @param string               $provider     The provider.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#oidc-start-builds-a-state-nonce-pkce-authorization-request
	 */
	private function withClientSecret(array $rawConfig, array $organisation, string $provider): array|null {
		// The secret NEVER lives in the (non-sensitive) presentation-override
		// blob — it is read from its OWN `sensitive`-flagged IAppConfig entry,
		// keyed by organisation + provider, and injected here ONLY for this
		// server-side-only resolution path.
		$rawConfig['clientSecret'] = $this->oidcClientSecret(organisationUuid: $organisation['uuid'], provider: $provider);

		if ($this->hasRequiredOidcFields(rawConfig: $rawConfig) === false) {
			return null;
		}

		return $this->claimMapper->applyPreset(provider: $provider, rawConfig: $rawConfig);
	}//end withClientSecret()

	/**
	 * Whether this organisation is permitted to start a login with this
	 * provider — a SECRET-FREE policy question.
	 *
	 * Separated from {@see resolveOidcConfig()} deliberately. That method
	 * answers two questions at once and returns null for both: "is this
	 * org+provider allowed" and "give me the client secret". A public entry
	 * point should state its authorisation decision on its own, before any
	 * secret-bearing resolution, so the policy has a name, can be tested
	 * alone, and is legible to a reader who does not follow the resolver two
	 * frames down.
	 *
	 * Grants nothing new: it is exactly the conditions `resolveOidcConfig()`
	 * already applied — the provider must be in the closed
	 * {@see self::OIDC_PROVIDERS} allow-list, the organisation must resolve,
	 * and it must have declared this provider. Callers still fail closed on
	 * the resolver afterwards, so a change here cannot widen access on its
	 * own.
	 *
	 * @param string $orgSlug  The `?org=` slug.
	 * @param string $provider One of `digid|eherkenning|eidas|generic`.
	 *
	 * @return bool Whether a login may be started.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#oidc-start-builds-a-state-nonce-pkce-authorization-request
	 */
	public function isLoginProviderAllowed(string $orgSlug, string $provider): bool {
		if ($orgSlug === '' || in_array($provider, self::OIDC_PROVIDERS, true) === false) {
			return false;
		}

		$organisation = $this->findOrganisationBySlug(slug: $orgSlug);
		if ($organisation === null) {
			return false;
		}

		$overrides = $this->presentationOverrides(organisationUuid: $organisation['uuid']);
		$oidc = ($overrides['oidc'] ?? null);
		if (is_array($oidc) === false) {
			return false;
		}

		return is_array(($oidc[$provider] ?? null));
	}//end isLoginProviderAllowed()

	/**
	 * An organisation's uuid and its presentation override, for the sign-in
	 * route (signin-integriq-broker-login), or null when the slug names no
	 * organisation. No secret lives in the override.
	 *
	 * @param string $orgSlug The organisation slug.
	 *
	 * @return array{uuid: string, overrides: array<string, mixed>}|null
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-organisation-chooses-the-login-route-per-provider-req-bel-001
	 */
	public function presentationFor(string $orgSlug): ?array {
		$organisation = $this->findOrganisationBySlug(slug: $orgSlug);
		if ($organisation === null) {
			return null;
		}

		return ['uuid' => $organisation['uuid'], 'overrides' => $this->presentationOverrides(organisationUuid: $organisation['uuid'])];
	}//end presentationFor()

	/**
	 * Replace an organisation's presentation override. The caller has
	 * resolved the uuid through `presentationFor()`.
	 *
	 * @param string               $organisationUuid The organisation's uuid.
	 * @param array<string, mixed> $overrides        The whole override.
	 *
	 * @return bool Whether it was written.
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-organisation-chooses-the-login-route-per-provider-req-bel-001
	 */
	public function writePresentation(string $organisationUuid, array $overrides): bool {
		return $this->appConfig->setValueString(
			AppIdentity::APP_ID,
			self::CONFIG_KEY_PREFIX . $organisationUuid,
			(string)json_encode($overrides, JSON_UNESCAPED_SLASHES)
		);
	}//end writePresentation()

	/**
	 * Store an organisation's OIDC client secret for one provider, via a
	 * DEDICATED `sensitive`-flagged `IAppConfig` entry — NEVER inside the
	 * (non-sensitive) presentation-override JSON blob, and NEVER in the
	 * OpenRegister register (design.md).
	 *
	 * @param string $organisationUuid The Organisation's uuid.
	 * @param string $provider One of `digid|eherkenning|eidas|generic`.
	 * @param string $clientSecret The secret to store.
	 *
	 * @return bool Whether the value was written.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T01
	 */
	public function setOidcClientSecret(string $organisationUuid, string $provider, string $clientSecret): bool {
		if ($organisationUuid === '' || in_array($provider, self::OIDC_PROVIDERS, true) === false) {
			return false;
		}

		return $this->appConfig->setValueString(
			AppIdentity::APP_ID,
			$this->oidcSecretKey(organisationUuid: $organisationUuid, provider: $provider),
			$clientSecret,
			false,
			true
		);
	}//end setOidcClientSecret()

	/**
	 * Read an organisation's OIDC client secret for one provider, or '' when
	 * unset — NEVER returned by any endpoint or passed to the SPA.
	 *
	 * @param string $organisationUuid The Organisation's uuid.
	 * @param string $provider One of `digid|eherkenning|eidas|generic`.
	 *
	 * @return string
	 */
	private function oidcClientSecret(string $organisationUuid, string $provider): string {
		$key = $this->oidcSecretKey(organisationUuid: $organisationUuid, provider: $provider);

		return $this->appConfig->getValueString(AppIdentity::APP_ID, $key, '');
	}//end oidcClientSecret()

	/**
	 * The dedicated (sensitive) IAppConfig key for one org+provider's secret.
	 *
	 * @param string $organisationUuid The Organisation's uuid.
	 * @param string $provider The provider preset.
	 *
	 * @return string
	 */
	private function oidcSecretKey(string $organisationUuid, string $provider): string {
		return 'oidc_secret_' . $organisationUuid . '_' . $provider;
	}//end oidcSecretKey()

	/**
	 * Whether a raw per-provider OIDC override carries the three fields every
	 * broker config needs (`issuer`, `clientId`, `clientSecret`) — a provider
	 * override missing any of these is treated as "not configured".
	 *
	 * @param array<string, mixed> $rawConfig The raw override.
	 *
	 * @return bool
	 */
	private function hasRequiredOidcFields(array $rawConfig): bool {
		foreach (['issuer', 'clientId', 'clientSecret'] as $field) {
			if (is_string(($rawConfig[$field] ?? null)) === false || $rawConfig[$field] === '') {
				return false;
			}
		}

		return true;
	}//end hasRequiredOidcFields()

	/**
	 * The org's configured OIDC providers, SECRET-FREE (provider + label
	 * only) — what the SPA's login buttons are built from. Reuses
	 * `resolveOidcConfig()` (the SAME full-resolution + validation path
	 * `oidcStart()` uses) so "configured" can never drift between the two —
	 * a provider only appears here when `resolveOidcConfig()` would actually
	 * succeed for it. The secret itself is never placed in the returned shape.
	 *
	 * Each entry says its route: a provider the organisation routes to
	 * integriq's broker is listed only when that route is complete
	 * (signin-integriq-broker-login REQ-BEL-001).
	 *
	 * @param string               $orgSlug          The `?org=` slug.
	 * @param string               $organisationUuid The organisation's uuid.
	 * @param array<string, mixed> $overrides        Its presentation override.
	 *
	 * @return array<int, array{provider: string, label: string, route: string}>
	 */
	private function configuredOidcProviders(string $orgSlug, string $organisationUuid, array $overrides): array {
		return $this->loginProviders->list(
			overrides: $overrides,
			brokerSecret: $this->appConfig->getValueString(AppIdentity::APP_ID, LoginProviders::SECRET_KEY_PREFIX . $organisationUuid, ''),
			oidcConfig: fn (string $provider): ?array => $this->resolveOidcConfig(orgSlug: $orgSlug, provider: $provider)
		);
	}//end configuredOidcProviders()

	/**
	 * Normalise a raw locale value (e.g. the first `Accept-Language` tag) to
	 * one of `SUPPORTED_LOCALES`; anything else falls back to `nl` (the
	 * current de-facto default) — never an unsupported/blank locale.
	 *
	 * @param string $locale The raw locale candidate.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-the-public-site-must-render-its-own-words-through-a-locale-aware-translation-layer
	 */
	private function normaliseLocale(string $locale): string {
		$short = strtolower(substr($locale, 0, 2));
		if (in_array($short, self::SUPPORTED_LOCALES, true) === true) {
			return $short;
		}

		return 'nl';
	}//end normaliseLocale()

	/**
	 * Normalise the `allowedEmbedOrigins` override to a list of non-empty
	 * strings. A malformed or absent override yields the empty list — the
	 * CSP builder treats that as `frame-ancestors 'none'`, never `'*'`.
	 *
	 * @param array<string, mixed> $overrides The raw per-organisation overrides.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/archive/2026-11-24-portal-white-label-runtime-config/tasks.md#3.2
	 */
	private function allowedEmbedOrigins(array $overrides): array {
		$raw = ($overrides['allowedEmbedOrigins'] ?? []);
		if (is_array($raw) === false) {
			return [];
		}

		// Only non-empty text: anything else is dropped, never coerced.
		return array_values(array_diff(array_filter($raw, 'is_string'), ['']));
	}//end allowedEmbedOrigins()

	/**
	 * Read the per-organisation presentation override blob from IAppConfig,
	 * or an empty array when unset/malformed (falls back to defaults).
	 *
	 * @param string $organisationUuid The Organisation's uuid.
	 *
	 * @return array<string, mixed>
	 */
	private function presentationOverrides(string $organisationUuid): array {
		if ($organisationUuid === '') {
			return [];
		}

		$json = $this->appConfig->getValueString(
			AppIdentity::APP_ID,
			self::CONFIG_KEY_PREFIX . $organisationUuid,
			'{}'
		);

		try {
			$decoded = json_decode($json, associative: true, depth: 512, flags: JSON_THROW_ON_ERROR);
		} catch (\JsonException $e) {
			return [];
		}

		if (is_array($decoded) === false) {
			return [];
		}

		return $decoded;
	}//end presentationOverrides()

	/**
	 * Resolve an Organisation by slug via OpenRegister's own mapper. Never
	 * throws — an unknown slug or an unreachable/absent OpenRegister both
	 * return null (fail-closed to the neutral default upstream).
	 *
	 * @param string $slug The organisation slug.
	 *
	 * @return array{uuid: string, name: string}|null
	 *
	 * @spec openspec/changes/portal-acts-for-its-organisation/specs/portal-tenancy/spec.md#requirement-a-portal-read-or-write-runs-as-its-organisation-req-pao-001
	 */
	public function findOrganisationBySlug(string $slug): ?array {
		$mapper = $this->organisationMapper();
		if ($mapper === null || method_exists($mapper, 'findBySlug') === false) {
			return null;
		}

		try {
			$organisation = $mapper->findBySlug($slug);
			if (is_object($organisation) === false) {
				return null;
			}

			// OpenRegister's Organisation is a Nextcloud `Entity`: its `getUuid()`
			// / `getName()` accessors are MAGIC (`__call`), so `method_exists()`
			// reports them as absent even though the calls work — gating on
			// method_exists here rejected EVERY organisation, silently killing
			// white-label + OIDC resolution. Call the accessors directly inside
			// the try instead; a genuinely broken entity throws and fails closed.
			$uuid = (string)$organisation->getUuid();
			$name = (string)($organisation->getName() ?? '');
		} catch (Throwable $e) {
			// Unknown slug (DoesNotExistException) or any other lookup
			// failure — both resolve to "no tenant found" upstream.
			$this->logger->debug('Portaliq: organisation slug not resolved', ['slug' => $slug, 'reason' => $e->getMessage()]);
			return null;
		}

		return [
			'uuid' => $uuid,
			'name' => $name,
		];
	}//end findOrganisationBySlug()

	/**
	 * Resolve OpenRegister's OrganisationMapper, or null when unavailable
	 * (OpenRegister not installed, or the container cannot construct it).
	 *
	 * @return object|null
	 */
	private function organisationMapper(): ?object {
		try {
			$mapper = $this->container->get(self::ORGANISATION_MAPPER);
		} catch (Throwable $e) {
			$this->logger->debug('Portaliq: OrganisationMapper unavailable', ['reason' => $e->getMessage()]);
			return null;
		}

		if (is_object($mapper) === true) {
			return $mapper;
		}

		return null;
	}//end organisationMapper()
}//end class
