<?php

/**
 * BindingJourneyAuthor: a saved form binding names the journey buildiq
 * authored for its form (buildiq form-journey-for-a-bound-form T04).
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\Intake\BindingJourneyAuthor;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A stand-in for buildiq's form journey author: records its calls, answers what it is told.
 */
class FakeFormJourneyAuthor {
	/**
	 * The calls, as [formId, destination].
	 *
	 * @var array<int, array{0: string, 1: array<string, mixed>}>
	 */
	public array $calls = [];

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed>|null $answer What author() answers; null throws.
	 */
	public function __construct(private readonly ?array $answer) {
	}//end __construct()

	/**
	 * Author the form's journey.
	 *
	 * @param string               $formId      The form.
	 * @param array<string, mixed> $destination The destination.
	 *
	 * @return array<string, mixed>
	 */
	public function author(string $formId, array $destination = []): array {
		$this->calls[] = [$formId, $destination];
		if ($this->answer === null) {
			throw new RuntimeException('OpenRegister refused the write.');
		}

		return $this->answer;
	}//end author()
}//end class

/**
 * The journey a saved binding names.
 *
 * @covers \OCA\Portaliq\Service\Intake\BindingJourneyAuthor
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
class BindingJourneyAuthorTest extends TestCase {

	private const JOURNEY = '5b1f0c2e-8d4a-4f1e-9a63-2c7d1e0b9f44';

	private const DESTINATION = ['register' => 'dossiq', 'schema' => 'case', 'fields' => ['title' => 'omschrijving'], 'fixed' => ['kind' => 'melding']];

	private const BINDING = [
		'route'       => 'melding',
		'typeId'      => 'melding-openbare-ruimte',
		'audience'    => 'resident',
		'destination' => (self::DESTINATION + ['subjectField' => 'initiator']),
	];

	/**
	 * Buildiq gets the form and the destination, and the answered journey is named.
	 *
	 * @return void
	 */
	public function testASavedBindingNamesTheJourneyBuildiqAuthoredForItsForm(): void {
		$author = new FakeFormJourneyAuthor(answer: ['journeyRef' => self::JOURNEY, 'journey' => [], 'findings' => []]);

		$filled = $this->journeys(author: $author, form: ['uuid' => 'form-1'])->withJourney(binding: self::BINDING);

		$this->assertSame(expected: self::JOURNEY, actual: $filled['journeyRef']);
		$this->assertSame(
			expected: [['form-1', self::DESTINATION]],
			actual: $author->calls,
			message: 'buildiq gets the form and the binding\'s destination, without the portal-only keys'
		);
		$this->assertSame(
			expected: self::BINDING,
			actual: array_diff_key($filled, ['journeyRef' => true]),
			message: 'nothing else of the binding changes'
		);
	}//end testASavedBindingNamesTheJourneyBuildiqAuthoredForItsForm()

	/**
	 * A journey the administrator set is kept and buildiq is not asked.
	 *
	 * @return void
	 */
	public function testAJourneyTheAdministratorSetStays(): void {
		$author  = new FakeFormJourneyAuthor(answer: ['journeyRef' => 'other', 'findings' => []]);
		$binding = (self::BINDING + ['journeyRef' => self::JOURNEY]);

		$kept = $this->journeys(author: $author, form: ['uuid' => 'form-1'])->withJourney(binding: $binding);

		$this->assertSame(expected: $binding, actual: $kept);
		$this->assertSame(expected: [], actual: $author->calls);
	}//end testAJourneyTheAdministratorSetStays()

	/**
	 * An external intake or a form outside buildiq asks for no journey.
	 *
	 * @return void
	 */
	public function testAnExternalOrForeignFormAsksNoJourney(): void {
		$author   = new FakeFormJourneyAuthor(answer: ['journeyRef' => self::JOURNEY, 'findings' => []]);
		$journeys = $this->journeys(author: $author, form: ['uuid' => 'form-1']);

		foreach ([['intakeKind' => 'external'], ['formRegister' => 'openforms']] as $kind) {
			$binding = (self::BINDING + $kind);
			$this->assertSame(expected: $binding, actual: $journeys->withJourney(binding: $binding));
		}

		$this->assertSame(expected: [], actual: $author->calls);
	}//end testAnExternalOrForeignFormAsksNoJourney()

	/**
	 * Findings, a refusal or no published form leave the binding without a journey.
	 *
	 * @return void
	 */
	public function testFindingsARefusalOrNoFormLeaveTheBindingWithoutDrafts(): void {
		$findings = new FakeFormJourneyAuthor(answer: ['journeyRef' => null, 'findings' => [['code' => 'required-unmapped']]]);
		$refusing = new FakeFormJourneyAuthor(answer: null);
		$unused   = new FakeFormJourneyAuthor(answer: ['journeyRef' => self::JOURNEY, 'findings' => []]);

		$withFindings = $this->journeys(author: $findings, form: ['uuid' => 'form-1'])->withJourney(binding: self::BINDING);
		$refused      = $this->journeys(author: $refusing, form: ['uuid' => 'form-1'])->withJourney(binding: self::BINDING);
		$noForm       = $this->journeys(author: $unused, form: null)->withJourney(binding: self::BINDING);

		$this->assertArrayNotHasKey(key: 'journeyRef', array: $withFindings);
		$this->assertArrayNotHasKey(key: 'journeyRef', array: $refused);
		$this->assertArrayNotHasKey(key: 'journeyRef', array: $noForm);
		$this->assertSame(expected: [], actual: $unused->calls, message: 'without a published form buildiq is not asked');
	}//end testFindingsARefusalOrNoFormLeaveTheBindingWithoutDrafts()

	/**
	 * Without buildiq installed the container is not asked and the binding saves as it was.
	 *
	 * @return void
	 */
	public function testWithoutBuildiqTheBindingSavesAsItWas(): void {
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->expects($this->never())->method('get');
		$bindings = $this->createMock(originalClassName: PortalFormBindingResolverInterface::class);
		$bindings->method('publishedForm')->willReturn(value: ['uuid' => 'form-1']);

		$journeys = new BindingJourneyAuthor(
			container: $container,
			bindings: $bindings,
			logger: $this->createMock(originalClassName: LoggerInterface::class),
			authorContract: 'OCA\\Buildiq\\Kernel\\Contracts\\NoSuchAuthorInterface'
		);

		$this->assertSame(expected: self::BINDING, actual: $journeys->withJourney(binding: self::BINDING));
	}//end testWithoutBuildiqTheBindingSavesAsItWas()

	/**
	 * The service over a fake author and a resolver answering one form.
	 *
	 * @param FakeFormJourneyAuthor     $author The fake author.
	 * @param array<string, mixed>|null $form   The published form, or none.
	 *
	 * @return BindingJourneyAuthor
	 */
	private function journeys(FakeFormJourneyAuthor $author, ?array $form): BindingJourneyAuthor {
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturn(value: $author);
		$bindings = $this->createMock(originalClassName: PortalFormBindingResolverInterface::class);
		$bindings->method('publishedForm')->willReturn(value: $form);

		return new BindingJourneyAuthor(
			container: $container,
			bindings: $bindings,
			logger: $this->createMock(originalClassName: LoggerInterface::class),
			authorContract: FakeFormJourneyAuthor::class
		);
	}//end journeys()

	/**
	 * A resolver that throws, a container that cannot build the author, and
	 * an author without an `author` method each leave the binding as it was.
	 *
	 * @return void
	 */
	public function testAFailingResolverOrAnUnbuildableAuthorLeavesTheBindingAsItWas(): void {
		$logger = $this->createMock(originalClassName: LoggerInterface::class);
		$logger->expects($this->exactly(2))->method('info')->willReturnCallback(
			function (string $message, array $context): void {
				$this->assertContains(
					needle: [$message, $context],
					haystack: [
						['Portaliq: no form to author a journey for', ['reason' => 'register offline']],
						['Portaliq: buildiq\'s journey author cannot be built', ['reason' => 'not wired']],
					]
				);
			}
		);
		$failing = $this->createMock(originalClassName: PortalFormBindingResolverInterface::class);
		$failing->method('publishedForm')->willThrowException(new RuntimeException('register offline'));
		$author = new FakeFormJourneyAuthor(answer: ['journeyRef' => self::JOURNEY, 'findings' => []]);
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturn(value: $author);

		$noForm = new BindingJourneyAuthor(container: $container, bindings: $failing, logger: $logger, authorContract: FakeFormJourneyAuthor::class);
		$this->assertSame(expected: self::BINDING, actual: $noForm->withJourney(binding: self::BINDING));
		$this->assertSame(expected: [], actual: $author->calls);

		$bindings = $this->createMock(originalClassName: PortalFormBindingResolverInterface::class);
		$bindings->method('publishedForm')->willReturn(value: ['uuid' => 'form-1']);
		$unbuildable = $this->createMock(originalClassName: ContainerInterface::class);
		$unbuildable->method('get')->willThrowException(new RuntimeException('not wired'));
		$journeys = new BindingJourneyAuthor(container: $unbuildable, bindings: $bindings, logger: $logger, authorContract: FakeFormJourneyAuthor::class);
		$this->assertSame(expected: self::BINDING, actual: $journeys->withJourney(binding: self::BINDING));

		$methodless = $this->createMock(originalClassName: ContainerInterface::class);
		$methodless->method('get')->willReturn(value: new \stdClass());
		$journeys = new BindingJourneyAuthor(
			container: $methodless,
			bindings: $bindings,
			logger: $this->createMock(originalClassName: LoggerInterface::class),
			authorContract: FakeFormJourneyAuthor::class
		);
		$this->assertSame(expected: self::BINDING, actual: $journeys->withJourney(binding: self::BINDING));
	}//end testAFailingResolverOrAnUnbuildableAuthorLeavesTheBindingAsItWas()

	/**
	 * A binding without a destination authors its journey with an empty one.
	 *
	 * @return void
	 */
	public function testABindingWithoutADestinationAuthorsWithAnEmptyOne(): void {
		$author  = new FakeFormJourneyAuthor(answer: ['journeyRef' => self::JOURNEY, 'findings' => []]);
		$binding = ['route' => 'melding', 'destination' => 'not a destination'];

		$saved = $this->journeys(author: $author, form: ['id' => 'form-2'])->withJourney(binding: $binding);

		$this->assertSame(expected: self::JOURNEY, actual: $saved['journeyRef']);
		$this->assertSame(expected: [['form-2', []]], actual: $author->calls);
	}//end testABindingWithoutADestinationAuthorsWithAnEmptyOne()
}//end class
