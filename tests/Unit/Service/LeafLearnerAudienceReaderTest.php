<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Service\DeclaredAudienceRows;
use OCA\Portaliq\Service\LeafLearnerAudienceReader;
use OCA\Portaliq\Service\PortalObjectReader;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A pupil's own audience comes from the collections the school app declares
 * in its student contribution under `learnerAudience`.
 *
 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
 */
class LeafLearnerAudienceReaderTest extends TestCase {

	/**
	 * Her school and her groups come from the declared collections, read for
	 * her in the student audience; she targets no children.
	 *
	 * @return void
	 */
	public function testTheDeclaredCollectionsGiveHerSchoolAndGroups(): void {
		$registry = $this->createMock(originalClassName: PortalContributionRegistry::class);
		$registry->expects($this->once())->method('aggregateFor')
			->with($this->callback(callback: static fn (array $subject): bool => $subject['subjectRef'] === 'noor' && $subject['audience'] === 'student'))
			->willReturn(['contributions' => [['app' => 'other', 'collections' => []], $this->learniq()]]);

		$reads = [];
		$reader = $this->createMock(originalClassName: PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			static function (mixed ...$args) use (&$reads): array {
				// Register, schema, scope field, subject, organisation, limit, claim, app; then via and audience.
				$reads[] = [$args[1], $args[2], $args[3]];
				if ($args[1] === 'learner-profile') {
					return [['id' => 'noor', 'schoolId' => 'school-zuiddrecht']];
				}

				return [['id' => 'e-1', 'cohortId' => '3havo'], ['id' => 'e-2', 'cohortId' => 'econ-3'], ['id' => 'e-3', 'cohortId' => '3havo'], ['id' => 'e-4']];
			}
		);

		$leaf = new LeafLearnerAudienceReader(
			declared: new DeclaredAudienceRows(registry: $registry, reader: $reader, logger: $this->createMock(originalClassName: LoggerInterface::class))
		);

		$this->assertSame(
			expected: ['schoolRef' => 'school-zuiddrecht', 'groupRefs' => ['3havo', 'econ-3'], 'childRefs' => [], 'photoConsent' => []],
			actual: $leaf->resolveAudience(subjectRef: 'noor')
		);
		$this->assertSame(
			expected: [['learner-profile', 'id', 'noor'], ['enrolment', 'learnerRef', 'noor']],
			actual: $reads
		);
	}//end testTheDeclaredCollectionsGiveHerSchoolAndGroups()

	/**
	 * No declaration, nothing read, a failed lookup or no subject is no audience.
	 *
	 * @return void
	 */
	public function testNothingResolvedIsNoAudience(): void {
		$registry = $this->createMock(originalClassName: PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturnOnConsecutiveCalls(
			['contributions' => [['app' => 'other', 'collections' => []]]],
			['contributions' => [$this->learniq()]],
			$this->throwException(exception: new RuntimeException(message: 'registry down'))
		);
		$reader = $this->createMock(originalClassName: PortalObjectReader::class);
		$reader->method('readCollection')->willReturn([]);
		$leaf = new LeafLearnerAudienceReader(
			declared: new DeclaredAudienceRows(registry: $registry, reader: $reader, logger: $this->createMock(originalClassName: LoggerInterface::class))
		);

		$this->assertNull(actual: $leaf->resolveAudience(subjectRef: 'noor'));
		$this->assertNull(actual: $leaf->resolveAudience(subjectRef: 'noor'));
		$this->assertNull(actual: $leaf->resolveAudience(subjectRef: 'noor'));
		$this->assertNull(actual: $leaf->resolveAudience(subjectRef: ''));
	}//end testNothingResolvedIsNoAudience()

	/**
	 * Groups alone are an audience; a declared collection the contribution
	 * does not carry reads nothing.
	 *
	 * @return void
	 */
	public function testGroupsAloneAreAnAudience(): void {
		$contribution = $this->learniq();
		$contribution['learnerAudience']['school']['collection'] = 'missing';
		$registry = $this->createMock(originalClassName: PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => [$contribution]]);
		$reader = $this->createMock(originalClassName: PortalObjectReader::class);
		$reader->expects($this->once())->method('readCollection')->willReturn([['cohortId' => '3havo']]);

		$leaf = new LeafLearnerAudienceReader(
			declared: new DeclaredAudienceRows(registry: $registry, reader: $reader, logger: $this->createMock(originalClassName: LoggerInterface::class))
		);

		$this->assertSame(
			expected: ['schoolRef' => '', 'groupRefs' => ['3havo'], 'childRefs' => [], 'photoConsent' => []],
			actual: $leaf->resolveAudience(subjectRef: 'noor')
		);
	}//end testGroupsAloneAreAnAudience()

	/**
	 * A declared source without a field reads nothing: only the groups
	 * collection is asked.
	 *
	 * @return void
	 */
	public function testASourceWithoutAFieldReadsNothing(): void {
		$contribution = $this->learniq();
		unset($contribution['learnerAudience']['school']['field']);
		$registry = $this->createMock(originalClassName: PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => [$contribution]]);
		$reader = $this->createMock(originalClassName: PortalObjectReader::class);
		$reader->expects($this->once())->method('readCollection')->willReturn([['cohortId' => '3havo']]);

		$leaf = new LeafLearnerAudienceReader(
			declared: new DeclaredAudienceRows(registry: $registry, reader: $reader, logger: $this->createMock(originalClassName: LoggerInterface::class))
		);

		$this->assertSame(
			expected: ['schoolRef' => '', 'groupRefs' => ['3havo'], 'childRefs' => [], 'photoConsent' => []],
			actual: $leaf->resolveAudience(subjectRef: 'noor')
		);
	}//end testASourceWithoutAFieldReadsNothing()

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
