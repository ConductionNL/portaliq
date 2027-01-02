<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CaseResultLink;
use OCP\IConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * A case's result link is shown only as an https link on one of the instance's trusted
 * domains; anything else is dropped from the case and logged without the full URL.
 */
#[CoversClass(CaseResultLink::class)]
class CaseResultLinkTest extends TestCase {

	/**
	 * The logger.
	 *
	 * @var LoggerInterface&MockObject
	 */
	private LoggerInterface $logger;

	/**
	 * The filter with the given trusted domains.
	 *
	 * @param list<string> $domains The trusted_domains system value.
	 *
	 * @return CaseResultLink
	 */
	private function link(array $domains = ['portal.example', '*.gemeente.example', 'files.example:8443']): CaseResultLink {
		$config = $this->createMock(IConfig::class);
		$config->method('getSystemValue')->with('trusted_domains', [])->willReturn($domains);
		$this->logger = $this->createMock(LoggerInterface::class);

		return new CaseResultLink(config: $config, logger: $this->logger);
	}//end link()

	/**
	 * A case with the given result link.
	 *
	 * @param mixed $link The result link.
	 *
	 * @return array<string, mixed>
	 */
	private static function caseWith(mixed $link): array {
		return ['id' => 'case-1', 'title' => 'Vergunning', CaseResultLink::FIELD => $link];
	}//end caseWith()

	/**
	 * An empty or absent link leaves the case without the field and logs nothing.
	 *
	 * @return void
	 */
	public function testAnEmptyLinkIsRemovedQuietly(): void {
		$link = $this->link();
		$this->logger->expects($this->never())->method('warning');

		foreach ([null, [], ''] as $empty) {
			$this->assertSame(['id' => 'case-1', 'title' => 'Vergunning'], $link->kept(self::caseWith($empty)));
		}

		$this->assertSame(['id' => 'case-2'], $link->kept(['id' => 'case-2']));
	}//end testAnEmptyLinkIsRemovedQuietly()

	/**
	 * An https link on a trusted domain is kept with its trimmed URL and a label of at most 80 characters.
	 *
	 * @return void
	 */
	public function testAnHttpsLinkOnATrustedDomainIsKept(): void {
		$link = $this->link();
		$this->logger->expects($this->never())->method('warning');

		$kept = $link->kept(self::caseWith(['url' => ' https://portal.example/besluit/1 ', 'label' => '  '.str_repeat('é', 90).' ', 'extra' => 'x']));

		$this->assertSame(['label' => str_repeat('é', 80), 'url' => 'https://portal.example/besluit/1'], $kept[CaseResultLink::FIELD]);
		$this->assertSame('Vergunning', $kept['title']);
	}//end testAnHttpsLinkOnATrustedDomainIsKept()

	/**
	 * A link without a label keeps an empty label.
	 *
	 * @return void
	 */
	public function testALinkWithoutALabelGetsAnEmptyLabel(): void {
		$kept = $this->link()->kept(self::caseWith(['url' => 'https://PORTAL.example/x']));

		$this->assertSame(['label' => '', 'url' => 'https://PORTAL.example/x'], $kept[CaseResultLink::FIELD]);
	}//end testALinkWithoutALabelGetsAnEmptyLabel()

	/**
	 * A wildcard domain admits its subdomains but not the bare domain.
	 *
	 * @return void
	 */
	public function testAWildcardDomainAdmitsSubdomainsOnly(): void {
		$link = $this->link();

		$this->assertArrayHasKey(CaseResultLink::FIELD, $link->kept(self::caseWith(['url' => 'https://loket.gemeente.example/a'])));
		$this->assertArrayNotHasKey(CaseResultLink::FIELD, $link->kept(self::caseWith(['url' => 'https://gemeente.example/a'])));
		$this->assertArrayNotHasKey(CaseResultLink::FIELD, $link->kept(self::caseWith(['url' => 'https://evilgemeente.example/a'])));
	}//end testAWildcardDomainAdmitsSubdomainsOnly()

	/**
	 * A port must match a trusted domain that names that port.
	 *
	 * @return void
	 */
	public function testAPortMustMatchTheTrustedDomainsPort(): void {
		$link = $this->link();

		$this->assertArrayHasKey(CaseResultLink::FIELD, $link->kept(self::caseWith(['url' => 'https://files.example:8443/f'])));
		$this->assertArrayNotHasKey(CaseResultLink::FIELD, $link->kept(self::caseWith(['url' => 'https://files.example/f'])));
		$this->assertArrayNotHasKey(CaseResultLink::FIELD, $link->kept(self::caseWith(['url' => 'https://portal.example:444/x'])));
	}//end testAPortMustMatchTheTrustedDomainsPort()

	/**
	 * Plain http, credentials in the URL, an untrusted host, a malformed link and an empty
	 * trusted list are all refused.
	 *
	 * @return void
	 */
	public function testUntrustedLinksAreDropped(): void {
		$refused = [
			['url' => 'http://portal.example/x'],
			['url' => 'https://user:pass@portal.example/x'],
			['url' => 'https://attacker.example/x'],
			['url' => 'javascript:alert(1)'],
			['url' => 42],
			'https://portal.example/not-an-object',
		];
		$link    = $this->link();
		foreach ($refused as $index => $value) {
			$this->assertArrayNotHasKey(CaseResultLink::FIELD, $link->kept(self::caseWith($value)), 'case '.$index);
		}

		$this->assertArrayNotHasKey(CaseResultLink::FIELD, $this->link(domains: [''])->kept(self::caseWith(['url' => 'https://portal.example/x'])));
	}//end testUntrustedLinksAreDropped()

	/**
	 * A dropped link is logged with the case and the host, never the full URL.
	 *
	 * @return void
	 */
	public function testADroppedLinkIsLoggedWithTheCaseAndHostOnly(): void {
		$link = $this->link();
		$this->logger->expects($this->once())->method('warning')->with(
			$this->stringContains('not https on a trusted domain'),
			['case' => 'case-1', 'host' => 'attacker.example']
		);

		$link->kept(self::caseWith(['url' => 'https://attacker.example/secret?token=abc']));
	}//end testADroppedLinkIsLoggedWithTheCaseAndHostOnly()

	/**
	 * A label that is not a string is kept as an empty label.
	 *
	 * @return void
	 */
	public function testANonStringLabelGetsAnEmptyLabel(): void {
		$kept = $this->link()->kept(self::caseWith(['url' => 'https://portal.example/x', 'label' => ['nested']]));

		$this->assertSame(['label' => '', 'url' => 'https://portal.example/x'], $kept[CaseResultLink::FIELD]);
	}//end testANonStringLabelGetsAnEmptyLabel()

	/**
	 * A dropped link on a case without an id is logged by the case's uuid, and the rest of the case stays.
	 *
	 * @return void
	 */
	public function testADroppedLinkOnACaseWithoutAnIdIsLoggedByItsUuid(): void {
		$link = $this->link();
		$this->logger->expects($this->once())->method('warning')->with(
			$this->anything(),
			['case' => 'uuid-1', 'host' => 'attacker.example']
		);

		$kept = $link->kept(['uuid' => 'uuid-1', 'title' => 'Vergunning', CaseResultLink::FIELD => ['url' => 'https://attacker.example/x']]);

		$this->assertSame(['uuid' => 'uuid-1', 'title' => 'Vergunning'], $kept);
	}//end testADroppedLinkOnACaseWithoutAnIdIsLoggedByItsUuid()
}//end class
