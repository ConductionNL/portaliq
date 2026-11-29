<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Service\LeafLearnerAudienceReader;
use OCA\Portaliq\Service\PortalObjectReader;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A pupil's own audience comes from the collections the school app declares
 * in its student contribution under `learnerAudience`.
 *
 * @spec openspec/changes/event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
 */
class LeafLearnerAudienceReaderTest extends TestCase {

	/**
	 * Her school and her groups come from the declared collections, read for
	 * her in the student audience; she targets no children.
	 */
	public function testTheDeclaredCollectionsGiveHerSchoolAndGroups(): void {
		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->expects($this->once())->method('aggregateFor')
			->with($this->callback(static fn (array $subject): bool => $subject['subjectRef'] === 'noor' && $subject['audience'] === 'student'))
			->willReturn(['contributions' => [['app' => 'other', 'collections' => []], $this->learniq()]]);

		$reads = [];
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			static function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, int $limit, string $scopeClaim, string $app, mixed $via, string $audience) use (&$reads): array {
				$reads[] = [$schema, $scopeField, $subjectRef, $scopeClaim, $audience];
				if ($schema === 'learner-profile') {
					return [['id' => 'noor', 'schoolId' => 'school-zuiddrecht']];
				}

				return [['id' => 'e-1', 'cohortId' => '3havo'], ['id' => 'e-2', 'cohortId' => 'econ-3'], ['id' => 'e-3', 'cohortId' => '3havo'], ['id' => 'e-4']];
			}
		);

		$audience = (new LeafLearnerAudienceReader($registry, $reader, $this->createMock(LoggerInterface::class)))->resolveAudience('noor');

		$this->assertSame(
			['schoolRef' => 'school-zuiddrecht', 'groupRefs' => ['3havo', 'econ-3'], 'childRefs' => [], 'photoConsent' => []],
			$audience
		);
		$this->assertSame(
			[['learner-profile', 'id', 'noor', 'learnerRef', 'student'], ['enrolment', 'learnerRef', 'noor', 'learnerRef', 'student']],
			$reads
		);
	}//end testTheDeclaredCollectionsGiveHerSchoolAndGroups()

	/**
	 * No declaration, nothing read, a failed lookup or no subject is no audience.
	 */
	public function testNothingResolvedIsNoAudience(): void {
		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturnOnConsecutiveCalls(
			['contributions' => [['app' => 'other', 'collections' => []]]],
			['contributions' => [$this->learniq()]],
			$this->throwException(new RuntimeException('registry down'))
		);
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturn([]);
		$leaf = new LeafLearnerAudienceReader($registry, $reader, $this->createMock(LoggerInterface::class));

		$this->assertNull($leaf->resolveAudience('noor'));
		$this->assertNull($leaf->resolveAudience('noor'));
		$this->assertNull($leaf->resolveAudience('noor'));
		$this->assertNull($leaf->resolveAudience(''));
	}//end testNothingResolvedIsNoAudience()

	/**
	 * Groups alone are an audience; a declared collection the contribution
	 * does not carry reads nothing.
	 */
	public function testGroupsAloneAreAnAudience(): void {
		$contribution = $this->learniq();
		$contribution['learnerAudience']['school']['collection'] = 'missing';
		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => [$contribution]]);
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->expects($this->once())->method('readCollection')->willReturn([['cohortId' => '3havo']]);

		$audience = (new LeafLearnerAudienceReader($registry, $reader, $this->createMock(LoggerInterface::class)))->resolveAudience('noor');

		$this->assertSame(['schoolRef' => '', 'groupRefs' => ['3havo'], 'childRefs' => [], 'photoConsent' => []], $audience);
	}//end testGroupsAloneAreAnAudience()

	/**
	 * A contribution shaped like learniq's student contribution.
	 *
	 * @return array<string, mixed>
	 */
	private function learniq(): array {
		return [
			'app' => 'learniq',
			'learnerAudience' => [
				'school' => ['collection' => 'studentOwnSchool', 'field' => 'schoolId'],
				'groups' => ['collection' => 'studentEnrolments', 'field' => 'cohortId'],
			],
			'collections' => [
				['id' => 'studentOwnSchool', 'register' => 'learniq', 'schema' => 'learner-profile', 'scopeField' => 'id', 'scopeClaim' => 'learnerRef'],
				['id' => 'studentEnrolments', 'register' => 'learniq', 'schema' => 'enrolment', 'scopeField' => 'learnerRef', 'scopeClaim' => 'learnerRef'],
			],
		];
	}//end learniq()
}//end class
