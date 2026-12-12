<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use DateTimeImmutable;
use OCA\Portaliq\Service\Identity\PortalAccountActivationService;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\Security\ISecureRandom;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The activation link's refusals: a token that cannot be stored is no link, an
 * empty or foreign token opens nothing, and an account that cannot be written
 * or named stays pending.
 *
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-you-can-create-an-account-where-the-portal-allows-it-req-iwi-002
 */
#[CoversClass(PortalAccountActivationService::class)]
#[UsesClass(PortalAccountLookup::class)]
class PortalAccountActivationServiceFailuresTest extends TestCase {

	/** @var ScopedCollectionReaderInterface&MockObject */
	private ScopedCollectionReaderInterface $reader;

	/** @var PortalObjectWriter&MockObject */
	private PortalObjectWriter $writer;

	protected function setUp(): void {
		$this->reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$this->writer = $this->createMock(PortalObjectWriter::class);
	}//end setUp()

	private function service(): PortalAccountActivationService {
		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturn('token-1');

		return new PortalAccountActivationService(reader: $this->reader, writer: $this->writer, random: $random);
	}//end service()

	/**
	 * A pending, self-registered account holding the hash of `token-1`.
	 *
	 * @param array<string, mixed> $extra Fields to add or override.
	 *
	 * @return array<string, mixed>
	 */
	private static function pending(array $extra = []): array {
		return $extra + [
			'uuid' => 'acc-1',
			'subjectRef' => 'sub-1',
			'organisation' => 'gemeente-x',
			'status' => PortalAccountService::STATUS_PENDING,
			'provisionedBy' => PortalAccountService::SELF_REGISTRATION,
			'activationTokenHash' => hash('sha256', 'token-1'),
			'activationExpiresAt' => '2026-12-10T00:00:00+00:00',
		];
	}//end pending()

	public function testATokenThatCannotBeStoredIsNoLink(): void {
		$this->reader->method('readCollection')->willReturn([self::pending()]);
		$this->writer->expects($this->once())->method('updateObject')
			->with('portaliq', 'portalAccount', '', '', '', 'acc-1', $this->callback(static fn (array $data): bool => $data['activationTokenHash'] === hash('sha256', 'token-1')))
			->willReturn(null);

		$this->assertNull($this->service()->issue(subjectRef: 'sub-1', now: new DateTimeImmutable('2026-12-08T00:00:00+00:00')));
	}//end testATokenThatCannotBeStoredIsNoLink()

	public function testAnEmptyTokenOpensNothingAndReadsNothing(): void {
		$this->reader->expects($this->never())->method('readCollection');
		$this->writer->expects($this->never())->method('updateObject');

		$this->assertNull($this->service()->activate(token: ''));
	}//end testAnEmptyTokenOpensNothingAndReadsNothing()

	public function testARowNotHoldingTheHashIsPassedOver(): void {
		$this->reader->method('readCollection')->willReturn([
			'not-a-row',
			self::pending(['uuid' => 'acc-0', 'activationTokenHash' => hash('sha256', 'other')]),
			self::pending(),
		]);
		$this->writer->expects($this->once())->method('updateObject')
			->with('portaliq', 'portalAccount', '', '', '', 'acc-1', $this->anything())
			->willReturn(['uuid' => 'acc-1']);

		$this->assertSame(
			['organisation' => 'gemeente-x', 'subjectRef' => 'sub-1', 'displayName' => ''],
			$this->service()->activate(token: 'token-1', now: new DateTimeImmutable('2026-12-08T00:00:00+00:00'))
		);
	}//end testARowNotHoldingTheHashIsPassedOver()

	public function testAnAccountThatCannotBeWrittenStaysPending(): void {
		$this->reader->method('readCollection')->willReturn([self::pending()]);
		$this->writer->expects($this->once())->method('updateObject')->willReturn(null);

		$this->assertNull($this->service()->activate(token: 'token-1', now: new DateTimeImmutable('2026-12-08T00:00:00+00:00')));
	}//end testAnAccountThatCannotBeWrittenStaysPending()

	public function testAnAccountWithoutAnIdentifierIsNotActivated(): void {
		$row = self::pending();
		unset($row['uuid']);
		$this->reader->method('readCollection')->willReturn([$row]);
		$this->writer->expects($this->never())->method('updateObject');

		$this->assertNull($this->service()->activate(token: 'token-1', now: new DateTimeImmutable('2026-12-08T00:00:00+00:00')));
	}//end testAnAccountWithoutAnIdentifierIsNotActivated()
}//end class
