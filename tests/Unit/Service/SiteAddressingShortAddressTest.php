<?php

/**
 * SiteAddressingShortAddressTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\SiteAddressing;
use OCP\IRequest;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Where an old `?route=` or `?record=` address moves to on a host that serves
 * the site at its root (short-paths-for-pages-and-records REQ-SRH-007).
 *
 * @spec openspec/changes/short-paths-for-pages-and-records/specs/portal-settings/spec.md#requirement-old-addresses-must-redirect-to-the-short-path-on-a-root-host-req-srh-007
 */
class SiteAddressingShortAddressTest extends TestCase {

	/**
	 * The verified domain of a host that serves the site at its root.
	 */
	private const ROOT_DOMAIN = ['hostname' => 'zuiddrecht.nl', 'verified' => true, 'servedAtRoot' => true];


	/**
	 * The page becomes the path, the record its last segment, and only
	 * `lang` stays of the query.
	 *
	 * @return void
	 */
	public function testAnOldAddressMovesToItsShortPath(): void {
		$addressing = $this->addressing(domain: self::ROOT_DOMAIN);

		$this->assertSame('/bestuur/besluiten', $addressing->shortAddress($this->request(['route' => '/bestuur/besluiten', 'portal' => 'zuiddrecht']), 'zuiddrecht'));
		$this->assertSame('/bestuur/besluiten', $addressing->shortAddress($this->request(['route' => 'bestuur/besluiten/']), ''));
		$this->assertSame(
			'/bestuur/besluiten/0b6f3c1e-8f1a-4c55-9a3e-2b7d1c0e9f11?lang=en',
			$addressing->shortAddress($this->request(['route' => '/bestuur/besluiten', 'record' => '0b6f3c1e-8f1a-4c55-9a3e-2b7d1c0e9f11', 'lang' => 'en', 'utm_source' => 'mail']), '')
		);
	}//end testAnOldAddressMovesToItsShortPath()


	/**
	 * A record without a route sits under the page the host opens on; with no
	 * such page there is nothing to sit under, and the address stays.
	 *
	 * @return void
	 */
	public function testARecordWithoutARouteSitsUnderTheLandingPageOrStays(): void {
		$landing = $this->addressing(domain: self::ROOT_DOMAIN + ['landingRoute' => '/nieuws']);
		$this->assertSame('/nieuws/abc', $landing->shortAddress($this->request(['record' => 'abc']), ''));

		$this->assertNull($this->addressing(domain: self::ROOT_DOMAIN)->shortAddress($this->request(['record' => 'abc']), ''));
	}//end testARecordWithoutARouteSitsUnderTheLandingPageOrStays()


	/**
	 * Every segment is encoded and empty ones are dropped, so the answer is
	 * always a path on the same host.
	 *
	 * @return void
	 */
	public function testTheShortAddressNeverLeavesTheHost(): void {
		$addressing = $this->addressing(domain: self::ROOT_DOMAIN);

		$this->assertSame('/evil.example/x', $addressing->shortAddress($this->request(['route' => '//evil.example/x']), ''));
		$this->assertSame('/a%5Cb/c%3Fd%23e', $addressing->shortAddress($this->request(['route' => '/a\\b/c?d#e']), ''));
		$this->assertSame('/afval/x%2F..%2Fy', $addressing->shortAddress($this->request(['route' => '/afval', 'record' => 'x/../y']), ''));
	}//end testTheShortAddressNeverLeavesTheHost()


	/**
	 * A host that does not serve the site at its root, an address without
	 * `?route=` or `?record=`, and an overlong value all stay where they are.
	 *
	 * @return void
	 */
	public function testEverythingElseStays(): void {
		$long = ['route' => '/bestuur/besluiten'];
		$this->assertNull($this->addressing(domain: null)->shortAddress($this->request($long), 'zuiddrecht'));
		$this->assertNull($this->addressing(domain: ['hostname' => 'zuiddrecht.nl', 'verified' => true])->shortAddress($this->request($long), ''));
		$this->assertNull($this->addressing(domain: ['hostname' => 'zuiddrecht.nl', 'verified' => true, 'servedAtRoot' => 'yes'])->shortAddress($this->request($long), ''));

		$root = $this->addressing(domain: self::ROOT_DOMAIN);
		$this->assertNull($root->shortAddress($this->request(['portal' => 'zuiddrecht', 'lang' => 'en']), 'zuiddrecht'));
		$this->assertNull($root->shortAddress($this->request(['route' => ['/a']]), ''));
		$this->assertNull($root->shortAddress($this->request(['route' => '/' . str_repeat('a', 600)]), ''));
		$this->assertNull($root->shortAddress($this->request(['route' => '/afval', 'record' => str_repeat('b', 600)]), ''));
	}//end testEverythingElseStays()


	/**
	 * Addressing whose resolver answers one serving domain.
	 *
	 * @param array<string, mixed>|null $domain The domain, or null for none.
	 *
	 * @return SiteAddressing
	 */
	private function addressing(?array $domain): SiteAddressing {
		$resolver = $this->createMock(PortalResolver::class);
		$resolver->method('servingDomain')->willReturn($domain);

		$urlGenerator = $this->createMock(IURLGenerator::class);
		$urlGenerator->method('linkToRoute')->willReturn('/index.php/apps/portaliq/site');

		return new SiteAddressing($resolver, $urlGenerator);
	}//end addressing()


	/**
	 * A request on `zuiddrecht.nl` with the given query parameters.
	 *
	 * @param array<string, mixed> $params The parameters.
	 *
	 * @return IRequest
	 */
	private function request(array $params): IRequest {
		$request = $this->createMock(IRequest::class);
		$request->method('getServerHost')->willReturn('zuiddrecht.nl');
		$request->method('getParam')->willReturnCallback(
			static fn (string $key, $default = null) => ($params[$key] ?? $default)
		);

		return $request;
	}//end request()
}//end class
