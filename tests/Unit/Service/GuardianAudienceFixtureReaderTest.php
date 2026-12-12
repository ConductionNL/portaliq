<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\GuardianAccountDirectory;
use OCA\Portaliq\Service\GuardianAudienceFixtureReader;
use OCA\Portaliq\Service\LeafGuardianAudienceReader;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Tests the interim audience-source seam: degrades to empty without
 * OpenRegister or a matching row (never an error), resolves a matching row's
 * shape, and enumerates guardians matching a target for the preflight.
 *
 * @spec openspec/changes/news-and-newsletter-authoring/design.md#audience-source-seam
 */
class GuardianAudienceFixtureReaderTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * @param array<int, array<string, mixed>> $rows Rows `findAll` returns.
	 */
	private function fakeObjectService(array $rows): object {
		return new class($rows) {
			/**
			 * @param array<int, array<string, mixed>> $rows
			 */
			public function __construct(
				private array $rows,
			) {
			}//end __construct()

			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				return $this;
			}//end setSchema()

			/**
			 * @param array<string, mixed> $config
			 *
			 * @return array<int, array<string, mixed>>
			 */
			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				$filters = $config['filters'] ?? [];
				if (isset($filters['guardianRef']) === true) {
					return array_values(array_filter($this->rows, fn (array $r): bool => ($r['guardianRef'] ?? null) === $filters['guardianRef']));
				}

				return $this->rows;
			}//end findAll()
		};
	}//end fakeObjectService()

	private function container(object $objectService): ContainerInterface {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			function (string $id) use ($objectService) {
				if ($id === self::OS) {
					return $objectService;
				}

				throw new RuntimeException('no service: ' . $id);
			}
		);

		return $container;
	}//end container()

	public function testReturnsEmptyAudienceWhenOpenRegisterUnavailable(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('OR not installed'));

		$reader = new GuardianAudienceFixtureReader($container, $this->createMock(LoggerInterface::class));
		$audience = $reader->resolveAudience('guardian-anna-devries');

		$this->assertSame('', $audience['schoolRef']);
		$this->assertSame([], $audience['groupRefs']);
	}//end testReturnsEmptyAudienceWhenOpenRegisterUnavailable()

	public function testReturnsEmptyAudienceForAGuardianWithNoFixtureRow(): void {
		$os = $this->fakeObjectService([
			['guardianRef' => 'guardian-anna-devries', 'schoolRef' => 'school-a', 'groupRefs' => ['groep-5a'], 'childRefs' => ['child-1'], 'photoConsent' => []],
		]);

		$reader = new GuardianAudienceFixtureReader($this->container($os), $this->createMock(LoggerInterface::class));
		$audience = $reader->resolveAudience('guardian-jan-smit');

		$this->assertSame([], $audience['groupRefs']);
		$this->assertSame([], $audience['childRefs']);
	}//end testReturnsEmptyAudienceForAGuardianWithNoFixtureRow()

	/**
	 * Without a fixture row the school app's own audience answers; a fixture
	 * row still wins (news-audience-from-the-school-app).
	 *
	 * @spec openspec/changes/news-audience-from-the-school-app/tasks.md#T1
	 */
	public function testWithoutAFixtureRowTheSchoolAppAnswers(): void {
		$os = $this->fakeObjectService([
			['guardianRef' => 'guardian-anna-devries', 'schoolRef' => 'school-a', 'groupRefs' => ['groep-5a'], 'childRefs' => ['child-1'], 'photoConsent' => []],
		]);
		$leaf = $this->createMock(LeafGuardianAudienceReader::class);
		$leaf->method('resolveAudience')->willReturn(['schoolRef' => 'school-w', 'groupRefs' => ['groep-7'], 'childRefs' => ['vera'], 'photoConsent' => []]);

		$reader = new GuardianAudienceFixtureReader($this->container($os), $this->createMock(LoggerInterface::class), $leaf);

		$this->assertSame('school-w', $reader->resolveAudience('guardian-from-the-portal')['schoolRef']);
		$this->assertSame('school-a', $reader->resolveAudience('guardian-anna-devries')['schoolRef']);
	}//end testWithoutAFixtureRowTheSchoolAppAnswers()

	public function testResolvesAMatchingRow(): void {
		$os = $this->fakeObjectService([
			['guardianRef' => 'guardian-anna-devries', 'schoolRef' => 'school-a', 'groupRefs' => ['groep-5a'], 'childRefs' => ['child-1'], 'photoConsent' => ['child-1' => ['news' => true]]],
		]);

		$reader = new GuardianAudienceFixtureReader($this->container($os), $this->createMock(LoggerInterface::class));
		$audience = $reader->resolveAudience('guardian-anna-devries');

		$this->assertSame('school-a', $audience['schoolRef']);
		$this->assertSame(['groep-5a'], $audience['groupRefs']);
		$this->assertTrue($audience['photoConsent']['child-1']['news']);
	}//end testResolvesAMatchingRow()

	public function testChildPhotoConsentFailsClosedForAnUnknownChildOrPurpose(): void {
		$os = $this->fakeObjectService([
			['guardianRef' => 'g1', 'childRefs' => ['child-1'], 'photoConsent' => ['child-1' => ['news' => true]]],
		]);

		$reader = new GuardianAudienceFixtureReader($this->container($os), $this->createMock(LoggerInterface::class));

		$this->assertTrue($reader->childPhotoConsentGranted('child-1'));
		$this->assertFalse($reader->childPhotoConsentGranted('child-unknown'));
		$this->assertFalse($reader->childPhotoConsentGranted('child-1', 'website'), 'a different purpose is not granted just because news is');
	}//end testChildPhotoConsentFailsClosedForAnUnknownChildOrPurpose()

	public function testChildPhotoConsentIsWithheldWhenOneGuardianWithholds(): void {
		$granting = ['guardianRef' => 'g1', 'childRefs' => ['child-1'], 'photoConsent' => ['child-1' => ['news' => true]]];
		$withholding = ['guardianRef' => 'g2', 'childRefs' => ['child-1'], 'photoConsent' => ['child-1' => ['news' => false]]];

		foreach ([[$granting, $withholding], [$withholding, $granting]] as $rows) {
			$reader = new GuardianAudienceFixtureReader($this->container($this->fakeObjectService($rows)), $this->createMock(LoggerInterface::class));
			$this->assertFalse($reader->childPhotoConsentGranted('child-1'), 'the row order must not decide the consent');
		}
	}//end testChildPhotoConsentIsWithheldWhenOneGuardianWithholds()

	public function testGuardiansMatchingEnumeratesEveryMatchingRowOnce(): void {
		$os = $this->fakeObjectService([
			['guardianRef' => 'guardian-anna-devries', 'schoolRef' => 'school-a', 'groupRefs' => ['groep-5a'], 'childRefs' => ['child-1']],
			['guardianRef' => 'guardian-piet-bakker', 'schoolRef' => 'school-a', 'groupRefs' => ['groep-3b'], 'childRefs' => ['child-2']],
			['guardianRef' => 'guardian-fatima-elamrani', 'schoolRef' => 'school-b', 'groupRefs' => ['groep-4c'], 'childRefs' => ['child-3']],
		]);

		$reader = new GuardianAudienceFixtureReader($this->container($os), $this->createMock(LoggerInterface::class));
		$matched = $reader->guardiansMatching(['groupRefs' => ['groep-5a']]);

		$this->assertSame(['guardian-anna-devries'], $matched);
	}//end testGuardiansMatchingEnumeratesEveryMatchingRowOnce()

	/**
	 * Guardians without a fixture row are resolved through the school app, so
	 * the newsletter preflight and the emergency push reach real guardians
	 * (guardian-enumeration-from-the-school-app).
	 *
	 * @spec openspec/changes/guardian-enumeration-from-the-school-app/tasks.md#T2
	 */
	public function testGuardiansMatchingAddsTheGuardiansTheSchoolAppResolves(): void {
		$os = $this->fakeObjectService([
			['guardianRef' => 'guardian-anna-devries', 'schoolRef' => 'school-a', 'groupRefs' => ['groep-7'], 'childRefs' => ['child-1']],
			['guardianRef' => 'guardian-piet-bakker', 'schoolRef' => 'school-a', 'groupRefs' => ['groep-5'], 'childRefs' => ['child-2']],
		]);
		$directory = $this->createMock(GuardianAccountDirectory::class);
		$directory->expects($this->once())->method('guardiansMatching')
			->with(['groupRefs' => ['groep-7']], ['guardian-anna-devries', 'guardian-piet-bakker'])
			->willReturn(['fatima']);

		$reader = new GuardianAudienceFixtureReader($this->container($os), $this->createMock(LoggerInterface::class), null, $directory);

		$this->assertSame(['guardian-anna-devries', 'fatima'], $reader->guardiansMatching(['groupRefs' => ['groep-7']]));
	}//end testGuardiansMatchingAddsTheGuardiansTheSchoolAppResolves()

	/**
	 * Without OpenRegister's fixture, the school app still answers.
	 *
	 * @spec openspec/changes/guardian-enumeration-from-the-school-app/tasks.md#T2
	 */
	public function testWithoutTheFixtureTheSchoolAppStillAnswers(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('OR not installed'));
		$directory = $this->createMock(GuardianAccountDirectory::class);
		$directory->method('guardiansMatching')->with(['schoolRef' => 'school-w'], [])->willReturn(['fatima']);

		$reader = new GuardianAudienceFixtureReader($container, $this->createMock(LoggerInterface::class), null, $directory);

		$this->assertSame(['fatima'], $reader->guardiansMatching(['schoolRef' => 'school-w']));
	}//end testWithoutTheFixtureTheSchoolAppStillAnswers()

	public function testGuardianReachesGroup(): void {
		$os = $this->fakeObjectService([['guardianRef' => 'guardian-anna-devries', 'groupRefs' => ['groep-5a']]]);
		$reader = new GuardianAudienceFixtureReader($this->container($os), $this->createMock(LoggerInterface::class));

		$this->assertTrue($reader->guardianReachesGroup('guardian-anna-devries', 'groep-5a'));
		$this->assertFalse($reader->guardianReachesGroup('guardian-anna-devries', 'groep-9z'));
		$this->assertFalse($reader->guardianReachesGroup('guardian-unknown', 'groep-5a'));
	}//end testGuardianReachesGroup()

	public function testEmptyRefsAndAnUnreachableFixtureFailClosed(): void {
		$throwing = new class {
			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				return $this;
			}//end setSchema()

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				throw new RuntimeException('database down');
			}//end findAll()
		};
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->atLeastOnce())->method('warning');
		$reader = new GuardianAudienceFixtureReader($this->container($throwing), $logger);

		$this->assertSame(['schoolRef' => '', 'groupRefs' => [], 'childRefs' => [], 'photoConsent' => []], $reader->resolveAudience(''));
		$this->assertSame([], $reader->resolveAudience('g1')['groupRefs']);
		$this->assertFalse($reader->guardianReachesGroup('g1', ''));
		$this->assertFalse($reader->childPhotoConsentGranted(''));
		$this->assertFalse($reader->childPhotoConsentGranted('child-1'), 'an unreadable fixture grants nothing');
	}//end testEmptyRefsAndAnUnreachableFixtureFailClosed()

	public function testAMalformedRowGrantsNothingAndMalformedConsentIsDropped(): void {
		$reader = new GuardianAudienceFixtureReader($this->container($this->fakeObjectService([])), $this->createMock(LoggerInterface::class));
		$malformed = new class {
			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				return $this;
			}//end setSchema()

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				return [
					'not-a-row',
					['guardianRef' => 'g1', 'childRefs' => ['child-1'], 'photoConsent' => [0 => ['news' => true], 'child-1' => ['news' => true, 3 => true, 'web' => 'yes']]],
				];
			}//end findAll()
		};
		$reader = new GuardianAudienceFixtureReader($this->container($malformed), $this->createMock(LoggerInterface::class));

		$this->assertSame(['schoolRef' => '', 'groupRefs' => [], 'childRefs' => [], 'photoConsent' => []], $reader->resolveAudience('g1'), 'the first row is not an object');
		$this->assertTrue($reader->childPhotoConsentGranted('child-1'), 'the malformed row is skipped');
		$this->assertFalse($reader->childPhotoConsentGranted('child-1', 'web'), 'only a literal true grants');
	}//end testAMalformedRowGrantsNothingAndMalformedConsentIsDropped()

	public function testPhotoConsentGrantedReadsTheGuardiansOwnAudience(): void {
		$os = $this->fakeObjectService([
			['guardianRef' => 'g1', 'childRefs' => ['child-1'], 'photoConsent' => ['child-1' => ['news' => true]]],
			['guardianRef' => 'g2', 'childRefs' => ['child-2'], 'photoConsent' => 'garbage'],
		]);
		$reader = new GuardianAudienceFixtureReader($this->container($os), $this->createMock(LoggerInterface::class));

		$this->assertTrue($reader->photoConsentGranted('g1', 'child-1'));
		$this->assertFalse($reader->photoConsentGranted('g1', 'child-1', 'website'));
		$this->assertFalse($reader->photoConsentGranted('g2', 'child-2'), 'a non-map consent is withheld');
		$this->assertSame([], $reader->resolveAudience('g2')['photoConsent']);
	}//end testPhotoConsentGrantedReadsTheGuardiansOwnAudience()
}//end class
