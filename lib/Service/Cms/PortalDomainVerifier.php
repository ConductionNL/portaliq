<?php

/**
 * Portaliq Portal Domain Verifier (portal-cms-admin-ui)
 *
 * The record a tenant publishes to prove it controls a hostname, and the
 * check that reads it. A domain serves only once `verified` is true. "The
 * record is not there yet" is the normal first answer, so the check can be
 * run again without adding the domain again.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-3
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use Closure;
use OCA\Portaliq\Kernel\Contracts\PortalDomainVerifierInterface;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

/**
 * Shows and checks the TXT record of a portal's domains.
 *
 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-3
 */
class PortalDomainVerifier implements PortalDomainVerifierInterface {
	public const PENDING = 'pending';

	private const REGISTER = 'portaliq';

	private const SCHEMA = 'portal';

	public const PREFIX = '_portaliq-verify.';

	/**
	 * How many re-checks in a row must find the record gone before a
	 * verified domain is unbound (portal-scoping-and-auth Task 2).
	 *
	 * @var int
	 */
	public const UNBIND_AFTER = 3;

	/**
	 * The TXT lookup: a record name in, the record values out.
	 *
	 * @var Closure(string): array<int, string>
	 */
	private readonly Closure $lookup;

	/**
	 * The certificate probe: a host name in, the certificate's end as a
	 * timestamp out, or null when the host gave none.
	 *
	 * @var Closure(string): (int|null)
	 */
	private readonly Closure $probe;

	/**
	 * Constructor.
	 *
	 * @param ScopedCollectionReaderInterface $reader The portal reader.
	 * @param PortalObjectWriter $writer The portal writer.
	 * @param LoggerInterface    $logger The logger.
	 * @param Closure|null       $lookup Resolves a TXT name to its values; DNS by default.
	 * @param Closure|null       $probe  Reads the end of a host's certificate as a timestamp; a TLS connection to port 443 by default.
	 */
	public function __construct(
		private readonly ScopedCollectionReaderInterface $reader,
		private readonly PortalObjectWriter $writer,
		private readonly LoggerInterface $logger,
		?Closure $lookup = null,
		?Closure $probe = null,
	) {
		$this->probe = ($probe ?? static fn (string $host): ?int => (new TlsCertificateProbe())->endOf(host: $host));
		$this->lookup = ($lookup ?? static function (string $name): array {
			// A failed lookup warns; the handler swallows it so the miss reads as no record.
			set_error_handler(static fn (): bool => true);
			try {
				$records = dns_get_record($name, DNS_TXT);
			} finally {
				restore_error_handler();
			}

			// A lookup that failed is not an answer: it throws, so a periodic
			// re-check never reads a resolver outage as a removed record.
			if (is_array($records) === false) {
				throw new RuntimeException('TXT lookup failed for ' . $name);
			}

			return array_map(static fn (array $record): string => (string)($record['txt'] ?? ''), $records);
		});
	}//end __construct()

	/**
	 * The record each domain of a portal must publish. A domain with no token
	 * yet gets one now, and it is kept.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return array<int, array<string, mixed>>|null Per domain: hostname, name, value, verified, the certificate dates,
	 *                                               servedAtRoot and landingRoute.
	 *                                               Null for an unknown portal.
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-3
	 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/tasks.md#t8
	 */
	public function records(string $slug): ?array {
		$portal = $this->portal(slug: $slug);
		if ($portal === null) {
			return null;
		}

		[$domains, $changed] = $this->tokened(portal: $portal);
		if ($changed === true && $this->save(portal: $portal, domains: $domains) === false) {
			return null;
		}

		return $this->recordViews(domains: $domains);
	}//end records()

	/**
	 * The portal's domains, each with a verification token; a domain without one gets one now.
	 *
	 * @param array<string, mixed> $portal The portal row.
	 *
	 * @return array{0: array<int, array<string, mixed>>, 1: bool} The domains, and whether a token was added.
	 */
	private function tokened(array $portal): array {
		$domains = $this->domains(portal: $portal);
		$changed = false;
		foreach ($domains as $i => $domain) {
			if (trim((string)($domain['verificationToken'] ?? '')) === '') {
				$domains[$i]['verificationToken'] = 'portaliq-site-verification=' . bin2hex(random_bytes(16));
				$changed = true;
			}
		}

		return [$domains, $changed];
	}//end tokened()

	/**
	 * The record each domain must publish, with its verification and certificate state.
	 *
	 * @param array<int, array<string, mixed>> $domains The domains.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function recordViews(array $domains): array {
		return array_map(
			static fn (array $domain): array => [
				'hostname' => (string)$domain['hostname'],
				'name' => self::PREFIX . $domain['hostname'],
				'value' => (string)$domain['verificationToken'],
				'verified' => (($domain['verified'] ?? false) === true),
				'certificateValidUntil' => ($domain['certificateValidUntil'] ?? null),
				'certificateCheckedAt' => ($domain['certificateCheckedAt'] ?? null),
				// How the host is served (site-at-the-root-of-a-portal-host), so the
				// Domains list can show it.
				'servedAtRoot' => (($domain['servedAtRoot'] ?? false) === true),
				'landingRoute' => (string)($domain['landingRoute'] ?? ''),
			],
			$domains
		);
	}//end recordViews()

	/**
	 * Check one domain's record. A record that is not there yet leaves the
	 * domain pending and changes nothing, so the check can run again.
	 *
	 * @param string $slug     The portal slug.
	 * @param string $hostname The domain to check; it must be one of the portal's own.
	 *
	 * @return string|null `verified`, `pending`, or `not_found` for a domain the portal does not list;
	 *                     null when the portal is unknown or the save failed.
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/tasks.md#task-3
	 */
	public function verify(string $slug, string $hostname): ?string {
		if ($this->records(slug: $slug) === null) {
			return null;
		}

		$portal  = $this->portal(slug: $slug);
		$domains = $this->domains(portal: $portal ?? []);
		foreach ($domains as $i => $domain) {
			if (strtolower((string)$domain['hostname']) !== strtolower($hostname)) {
				continue;
			}

			return $this->verifyDomain(portal: $portal, domains: $domains, index: $i);
		}

		return self::NOT_FOUND;
	}//end verify()

	/**
	 * Mark one listed domain verified when its record is published, and save.
	 *
	 * @param array<string, mixed>|null        $portal  The portal row.
	 * @param array<int, array<string, mixed>> $domains The portal's domains.
	 * @param int                              $index   The position of the domain to check.
	 *
	 * @return string|null `verified` or `pending`; null when the save failed.
	 */
	private function verifyDomain(array|null $portal, array $domains, int $index): string|null {
		if ($this->published(domain: $domains[$index]) === false) {
			return self::PENDING;
		}

		$domains[$index]['verified']   = true;
		$domains[$index]['verifiedAt'] = gmdate('c');
		$domains[$index]            = $this->withCertificate(domain: $domains[$index]);

		if ($portal === null || $this->save(portal: $portal, domains: $domains) === false) {
			return null;
		}

		return self::VERIFIED;
	}//end verifyDomain()

	/**
	 * The domain with the end of its certificate and the moment it was looked
	 * at. A host that gives no certificate keeps the earlier end date and only
	 * updates the moment.
	 *
	 * @param array<string, mixed> $domain The domain entry.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-10-12-portal-domains-and-editors/tasks.md#t03
	 */
	private function withCertificate(array $domain): array {
		$until = null;
		try {
			$until = ($this->probe)((string)$domain['hostname']);
		} catch (Throwable $e) {
			$this->logger->info('Portaliq: certificate probe failed', ['reason' => $e->getMessage()]);
		}

		if ($until !== null) {
			$domain['certificateValidUntil'] = gmdate('c', $until);
		}

		$domain['certificateCheckedAt'] = gmdate('c');

		return $domain;
	}//end withCertificate()

	/**
	 * Whether the domain's record is published with this portal's token.
	 *
	 * @param array<string, mixed> $domain The domain entry.
	 *
	 * @return bool
	 */
	private function published(array $domain): bool {
		return $this->recordState(domain: $domain) === true;
	}//end published()

	/**
	 * Whether the domain's record is published with this portal's token, or
	 * null when the lookup itself failed and so says nothing either way.
	 *
	 * @param array<string, mixed> $domain The domain entry.
	 *
	 * @return bool|null
	 */
	private function recordState(array $domain): ?bool {
		try {
			$values = ($this->lookup)(self::PREFIX . $domain['hostname']);
		} catch (Throwable $e) {
			$this->logger->info('Portaliq: domain record lookup failed', ['reason' => $e->getMessage()]);
			return null;
		}

		return in_array((string)$domain['verificationToken'], array_map('trim', $values), true);
	}//end recordState()

	/**
	 * Re-check every verified domain of a portal, and unbind the ones whose
	 * record has been gone for UNBIND_AFTER re-checks in a row.
	 *
	 * Only a domain verified through its record (one that carries a token) is
	 * re-checked; a domain an administrator marked verified without one is
	 * left as it is. A failed lookup changes nothing, so a resolver outage
	 * never unbinds a domain. A re-check that finds the record resets the
	 * count. Nothing is written when nothing changed.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return array{unbound: array<int, string>, missing: array<int, string>}|null The hostnames unbound now and the ones
	 *                                                                             found missing but not yet unbound;
	 *                                                                             null for an unknown portal or a failed save.
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-custom-domain-must-be-verified-before-it-serves
	 */
	public function reverify(string $slug): ?array {
		$portal = $this->portal(slug: $slug);
		if ($portal === null) {
			return null;
		}

		[$domains, $result, $changed] = $this->recheckedDomains(domains: $this->domains(portal: $portal));
		if ($changed === true && $this->save(portal: $portal, domains: $domains) === false) {
			return null;
		}

		return $result;
	}//end reverify()

	/**
	 * Re-check every domain that was verified through its record.
	 *
	 * @param array<int, array<string, mixed>> $domains The portal's domain entries.
	 *
	 * @return array{0: array<int, array<string, mixed>>, 1: array<string, array<int, string>>, 2: bool} The entries,
	 *                                                                    what was found, whether anything changed.
	 */
	private function recheckedDomains(array $domains): array {
		$result  = ['unbound' => [], 'missing' => []];
		$changed = false;
		foreach ($domains as $i => $domain) {
			if ($this->isRecheckable(domain: $domain) === false) {
				continue;
			}

			[$domains[$i], $outcome] = $this->rechecked(domain: $domain);
			if ($outcome !== null) {
				$result[$outcome][] = (string)$domain['hostname'];
			}

			$changed = ($changed === true || $domains[$i] !== $domain);
		}

		return [$domains, $result, $changed];
	}//end recheckedDomains()

	/**
	 * Whether a domain entry is verified and still carries its verification token.
	 *
	 * @param array<string, mixed> $domain The domain entry.
	 *
	 * @return bool True when a re-check applies.
	 */
	private function isRecheckable(array $domain): bool {
		return ($domain['verified'] ?? false) === true && trim((string)($domain['verificationToken'] ?? '')) !== '';
	}//end isRecheckable()

	/**
	 * One verified domain after a re-check, and what the re-check found.
	 *
	 * @param array<string, mixed> $domain The verified domain entry.
	 *
	 * @return array{0: array<string, mixed>, 1: string|null} The entry, and `unbound`, `missing` or null (found, or no answer).
	 */
	private function rechecked(array $domain): array {
		$state  = $this->recordState(domain: $domain);
		$misses = (int)($domain['reverifyMisses'] ?? 0);
		if ($state === null) {
			return [$domain, null];
		}

		if ($state === true) {
			if ($misses !== 0) {
				$domain['reverifyMisses'] = 0;
			}

			return [$domain, null];
		}

		$misses++;
		if ($misses < self::UNBIND_AFTER) {
			$domain['reverifyMisses'] = $misses;
			return [$domain, 'missing'];
		}

		$domain['verified']       = false;
		$domain['reverifyMisses'] = 0;
		$domain['unboundAt']      = gmdate('c');

		return [$domain, 'unbound'];
	}//end rechecked()

	/**
	 * The portal row by slug.
	 *
	 * @param string $slug The slug.
	 *
	 * @return array<string, mixed>|null
	 */
	private function portal(string $slug): ?array {
		if (preg_match('/^[a-z0-9][a-z0-9-]{0,62}$/', $slug) !== 1) {
			return null;
		}

		$rows = $this->reader->readCollection(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: 'slug',
			subjectRef: $slug,
			organisation: '',
			limit: 5
		);
		foreach ($rows as $row) {
			if (($row['slug'] ?? '') === $slug) {
				return $row;
			}
		}

		return null;
	}//end portal()

	/**
	 * The portal's domain entries that name a host.
	 *
	 * @param array<string, mixed> $portal The portal row.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function domains(array $portal): array {
		$out = [];
		foreach ((array)($portal['domains'] ?? []) as $domain) {
			$host = null;
			if (is_array($domain) === true) {
				$host = ($domain['hostname'] ?? null);
			}

			if (is_string($host) === true && preg_match('/^[A-Za-z0-9]([A-Za-z0-9.-]{0,251}[A-Za-z0-9])?$/', $host) === 1) {
				$out[] = $domain;
			}
		}

		return $out;
	}//end domains()

	/**
	 * Write the domains back.
	 *
	 * @param array<string, mixed>             $portal  The portal row.
	 * @param array<int, array<string, mixed>> $domains The domains.
	 *
	 * @return bool
	 */
	private function save(array $portal, array $domains): bool {
		$id = (string)($portal['uuid'] ?? $portal['id'] ?? ($portal['@self']['uuid'] ?? ($portal['@self']['id'] ?? '')));
		if ($id === '') {
			return false;
		}

		return $this->writer->updateObject(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: '',
			subjectRef: '',
			organisation: '',
			id: $id,
			data: ['domains' => $domains]
		) !== null;
	}//end save()
}//end class
