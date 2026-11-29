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
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
class BindingJourneyAuthorTest extends TestCase {

	private const JOURNEY = '5b1f0c2e-8d4a-4f1e-9a63-2c7d1e0b9f44';

	private const BINDING = [
		'route'       => 'melding',
		'typeId'      => 'melding-openbare-ruimte',
		'audience'    => 'resident',
		'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'initiator', 'fields' => ['title' => 'omschrijving'], 'fixed' => ['kind' => 'melding']],
	];

	public function testASavedBindingNamesTheJourneyBuildiqAuthoredForItsForm(): void {
		$author = new FakeFormJourneyAuthor(answer: ['journeyRef' => self::JOURNEY, 'journey' => [], 'findings' => []]);

		$filled = $this->journeys(author: $author, form: ['uuid' => 'form-1'])->withJourney(binding: self::BINDING);

		$this->assertSame(self::JOURNEY, $filled['journeyRef']);
		$this->assertSame(
			[['form-1', ['register' => 'dossiq', 'schema' => 'case', 'fields' => ['title' => 'omschrijving'], 'fixed' => ['kind' => 'melding']]]],
			$author->calls,
			'buildiq gets the form and the binding\'s destination, without the portal-only keys'
		);
		$this->assertSame(self::BINDING, array_diff_key($filled, ['journeyRef' => true]), 'nothing else of the binding changes');
	}//end testASavedBindingNamesTheJourneyBuildiqAuthoredForItsForm()

	public function testAJourneyTheAdministratorSetStays(): void {
		$author  = new FakeFormJourneyAuthor(answer: ['journeyRef' => 'other', 'findings' => []]);
		$binding = self::BINDING + ['journeyRef' => self::JOURNEY];

		$this->assertSame($binding, $this->journeys(author: $author, form: ['uuid' => 'form-1'])->withJourney(binding: $binding));
		$this->assertSame([], $author->calls);
	}//end testAJourneyTheAdministratorSetStays()

	public function testAnExternalOrForeignFormAsksNoJourney(): void {
		$author = new FakeFormJourneyAuthor(answer: ['journeyRef' => self::JOURNEY, 'findings' => []]);
		$journeys = $this->journeys(author: $author, form: ['uuid' => 'form-1']);

		foreach ([['intakeKind' => 'external'], ['formRegister' => 'openforms']] as $kind) {
			$binding = self::BINDING + $kind;
			$this->assertSame($binding, $journeys->withJourney(binding: $binding));
		}

		$this->assertSame([], $author->calls);
	}//end testAnExternalOrForeignFormAsksNoJourney()

	public function testFindingsARefusalOrNoFormLeaveTheBindingWithoutDrafts(): void {
		$findings = new FakeFormJourneyAuthor(answer: ['journeyRef' => null, 'findings' => [['code' => 'required-unmapped']]]);
		$refusing = new FakeFormJourneyAuthor(answer: null);
		$unused   = new FakeFormJourneyAuthor(answer: ['journeyRef' => self::JOURNEY, 'findings' => []]);

		$this->assertArrayNotHasKey('journeyRef', $this->journeys(author: $findings, form: ['uuid' => 'form-1'])->withJourney(binding: self::BINDING));
		$this->assertArrayNotHasKey('journeyRef', $this->journeys(author: $refusing, form: ['uuid' => 'form-1'])->withJourney(binding: self::BINDING));
		$this->assertArrayNotHasKey('journeyRef', $this->journeys(author: $unused, form: null)->withJourney(binding: self::BINDING));
		$this->assertSame([], $unused->calls, 'without a published form buildiq is not asked');
	}//end testFindingsARefusalOrNoFormLeaveTheBindingWithoutDrafts()

	public function testWithoutBuildiqTheBindingSavesAsItWas(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->expects($this->never())->method('get');
		$bindings = $this->createMock(PortalFormBindingResolverInterface::class);
		$bindings->method('publishedForm')->willReturn(['uuid' => 'form-1']);

		$journeys = new BindingJourneyAuthor($container, $bindings, $this->createMock(LoggerInterface::class), 'OCA\\Buildiq\\Kernel\\Contracts\\NoSuchAuthorInterface');

		$this->assertSame(self::BINDING, $journeys->withJourney(binding: self::BINDING));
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
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->with(FakeFormJourneyAuthor::class)->willReturn($author);
		$bindings = $this->createMock(PortalFormBindingResolverInterface::class);
		$bindings->method('publishedForm')->willReturn($form);

		return new BindingJourneyAuthor($container, $bindings, $this->createMock(LoggerInterface::class), FakeFormJourneyAuthor::class);
	}//end journeys()
}//end class
