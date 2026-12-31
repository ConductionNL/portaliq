<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\Intake\DestinationIntake;
use OCA\Portaliq\Service\Intake\DestinationMapping;
use OCA\Portaliq\Service\Intake\DestinationSubmit;
use OCA\Portaliq\Service\Intake\SubmitFailureLog;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\FormSubmitFake;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IAppConfig;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * submit-creates-the-case-directly REQ-PIFO-004/005/007, through the real
 * DestinationSubmit and DestinationMapping: what reaches OpenRegister, how
 * a refusal comes back per field, and what stops a binding being published.
 * The publish check runs OpenRegister's REAL FormDestinationValidator over
 * the REAL dossiq `case` schema when openregister#4563 is on the autoload path.
 *
 * @covers \OCA\Portaliq\Service\Intake\DestinationIntake
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md
 * @uses \OCA\Portaliq\Service\Intake\DestinationMapping
 * @uses \OCA\Portaliq\Kernel\LocalEndpoint
 * @uses \OCA\Portaliq\Service\Intake\DestinationSubmit
 * @uses \OCA\Portaliq\Listener\RegisterProposalLeavesListener
 * @uses \OCA\Portaliq\Service\Proposals\ProposalLabels
 * @uses \OCA\Portaliq\Service\ActionAuthService
 * @uses \OCA\Portaliq\Service\PortalFieldProjector
 * @uses \OCA\Portaliq\Service\PortalFilteredRows
 * @uses \OCA\Portaliq\Service\PortalObjectReader
 * @uses \OCA\Portaliq\Service\PortalObjectWriter
 * @uses \OCA\Portaliq\Service\PortalSchemaReader
 * @uses \OCA\Portaliq\Service\Proposals\ChangeProposalsProvider
 * @uses \OCA\Portaliq\Service\Proposals\ProposalQueueReader
 * @uses \OCA\Portaliq\Service\Proposals\ProposalService
 * @uses \OCA\Portaliq\Service\Proposals\ReviewerObjectWriter
 * @uses \OCA\Portaliq\Service\Tasks\PortalCaseAccessGuard
 * @uses   \OCA\Portaliq\Service\Intake\DestinationRules
 * @uses   \OCA\Portaliq\Service\Intake\SubmitFailureLog
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenComparison
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenLocal
 * @uses \OCA\Portaliq\Service\Intake\DestinationAnswerFit
 * @uses \OCA\Portaliq\Service\Intake\AccountStampedValues
 * @uses \OCA\Portaliq\Service\Identity\PortalAccountLookup
 * @uses \OCA\Portaliq\Kernel\DestinationRefusal
 */
class DestinationIntakeTest extends TestCase {

	private const TYPE_ID = '0b5c1e9e-4f3a-4b8e-9c7d-2a1f0e6d5c4b';

	public function testASubmitSendsTheMappedAnswersAndTheServerValuesAndWritesNothingInPortaliq(): void {
		$fake   = new FormSubmitFake(outcome: ['reference' => '2026-0042', 'id' => 'u-1', 'receivedAt' => '2026-10-11T09:00:00+00:00', 'confirmation' => []]);
		$result = $this->intake(fake: $fake)->submit(
			binding: $this->binding(),
			render: ['fields' => $this->fields()],
			answers: ['title' => 'Bezwaar tegen besluit', 'description' => 'Ik ben het er niet mee eens.'],
			subjectRef: 'sub-123',
			server: ['externalReference' => 'AANVRAAG-ABC12345', 'statements' => [['key' => 'truth']]],
			idempotencyKey: 'k'
		);

		$this->assertTrue($result['ok']);
		$call = $fake->calls[0];
		$this->assertSame(['register' => 'dossiq', 'schema' => 'case'], $call['destination']);
		$this->assertSame(self::TYPE_ID, $call['mapping']['fixed']['caseType']);
		$this->assertSame('sub-123', $call['mapping']['fixed']['portalSubject']);
		$this->assertSame('AANVRAAG-ABC12345', $call['mapping']['fixed']['externalReference']);
		$this->assertArrayNotHasKey('statements', $call['mapping']['fixed']);
		$this->assertSame('gemeente-x/bezwaar', $call['scope']);
		$this->assertSame('k', $call['idempotencyKey']);
		// The only writer is OpenRegister's submit service: one call, nothing else.
		$this->assertCount(1, $fake->calls);
	}//end testASubmitSendsTheMappedAnswersAndTheServerValuesAndWritesNothingInPortaliq()

	/**
	 * A field the form does not declare never reaches the destination: the
	 * mapping OpenRegister's submit service writes through names only the
	 * declared fields, so an extra `isAdmin` in the body has no property to land on.
	 *
	 * @spec openspec/specs/landing-page-provisioning/spec.md#scenario-a-field-not-declared-on-the-form-is-dropped-never-persisted
	 */
	public function testAFieldTheFormDoesNotDeclareHasNoPlaceInTheMapping(): void {
		$fake = new FormSubmitFake(outcome: ['reference' => 'r', 'id' => 'u-1', 'receivedAt' => '2026-10-11T09:00:00+00:00', 'confirmation' => []]);
		$this->intake(fake: $fake)->submit(
			binding: $this->binding(),
			render: ['fields' => $this->fields()],
			answers: ['title' => 'Bezwaar', 'description' => 'Toelichting', 'isAdmin' => true]
		);

		$this->assertCount(1, $fake->calls);
		$mapped = array_map(static fn (array $field): string => (string)($field['name'] ?? ''), (array)$fake->calls[0]['mapping']['fields']);
		$this->assertContains('title', $mapped);
		$this->assertContains('description', $mapped);
		$this->assertNotContains('isAdmin', $mapped);
		$this->assertArrayNotHasKey('isAdmin', $fake->calls[0]['mapping']['fixed']);
	}//end testAFieldTheFormDoesNotDeclareHasNoPlaceInTheMapping()

	public function testADestinationRefusalComesBackOnTheField(): void {
		$fake   = new FormSubmitFake(outcome: FormSubmitFake::refusal(status: 422, findings: [['property' => 'title', 'code' => 'enum', 'message' => 'Kies een waarde uit de lijst.']]));
		$result = $this->intake(fake: $fake)->submit(binding: $this->binding(), render: ['fields' => $this->fields()], answers: ['title' => 'x']);

		$this->assertSame(422, $result['status']);
		$this->assertSame(['title' => 'Kies een waarde uit de lijst.'], $result['errors']);
	}//end testADestinationRefusalComesBackOnTheField()

	public function testABindingWithoutADestinationRefusesAndCallsNothing(): void {
		$fake   = new FormSubmitFake(outcome: ['reference' => 'r']);
		$result = $this->intake(fake: $fake)->submit(binding: ['portal' => 'gemeente-x'], render: ['fields' => []], answers: []);

		$this->assertSame(503, $result['status']);
		$this->assertSame([], $fake->calls);
	}//end testABindingWithoutADestinationRefusesAndCallsNothing()

	public function testAnExternalBindingHasNothingToCheckAndAMissingDestinationIsAFinding(): void {
		$intake = $this->intake(fake: new FormSubmitFake());

		$this->assertSame([], $intake->check(binding: [], render: ['kind' => 'external']));
		$this->assertSame(DestinationIntake::NO_DESTINATION, $intake->check(binding: ['portal' => 'x'], render: [])[0]['code']);
		$this->assertSame(
			expected: [['property' => '', 'code' => DestinationIntake::NO_DESTINATION, 'message' => 'This form does not say which register and schema its answers go to.']],
			actual: $intake->check(binding: ['portal' => 'x'], render: [])
		);
	}//end testAnExternalBindingHasNothingToCheckAndAMissingDestinationIsAFinding()

	/**
	 * A valid app endpoint is no schema finding; one that leaves this
	 * instance, or neither form, stays destination-missing.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T3
	 */
	public function testAnEndpointDestinationIsNoFindingAndAForeignOneIsMissing(): void {
		$intake = $this->intake(fake: new FormSubmitFake());

		$local   = ['destination' => ['endpoint' => '/index.php/apps/stackiq/api/intake/register']];
		$foreign = ['destination' => ['endpoint' => 'https://example.org/register']];
		$neither = ['destination' => ['bodyKey' => 'x']];

		$this->assertSame(expected: [], actual: $intake->check(binding: $local, render: ['fields' => $this->fields()]));
		$this->assertSame(expected: DestinationIntake::NO_DESTINATION, actual: $intake->check(binding: $foreign, render: [])[0]['code']);
		$this->assertSame(expected: DestinationIntake::NO_DESTINATION, actual: $intake->check(binding: $neither, render: [])[0]['code']);
	}//end testAnEndpointDestinationIsNoFindingAndAForeignOneIsMissing()

	public function testADestinationThatCannotBeCheckedIsNotValid(): void {
		$findings = $this->intake(fake: new FormSubmitFake())->check(binding: $this->binding(), render: ['fields' => $this->fields()]);

		$this->assertSame(DestinationIntake::UNCHECKED, $findings[0]['code']);
		$this->assertSame(expected: '', actual: $findings[0]['property']);
		$this->assertStringContainsString(needle: 'could not be checked', haystack: $findings[0]['message']);
	}//end testADestinationThatCannotBeCheckedIsNotValid()

	public function testTheRealValidatorAcceptsABindingThatFitsTheDossiqCase(): void {
		$findings = $this->intake(fake: new FormSubmitFake(), realValidator: true)->check(binding: $this->binding(), render: ['fields' => $this->fields()]);

		$this->assertSame([], $findings);
	}//end testTheRealValidatorAcceptsABindingThatFitsTheDossiqCase()

	public function testTheRealValidatorNamesTheRequiredCaseTypeABindingLeavesOut(): void {
		$binding = $this->binding();
		unset($binding['typeId']);

		$findings = $this->intake(fake: new FormSubmitFake(), realValidator: true)->check(binding: $binding, render: ['fields' => $this->fields()]);

		$this->assertContains(['property' => 'caseType', 'code' => 'required-unmapped'], array_map(static fn (array $f): array => ['property' => $f['property'], 'code' => $f['code']], $findings));
	}//end testTheRealValidatorNamesTheRequiredCaseTypeABindingLeavesOut()

	/**
	 * The intake over the real DestinationSubmit and DestinationMapping.
	 *
	 * @param FormSubmitFake $fake          OpenRegister's submit service.
	 * @param bool           $realValidator Hand out OpenRegister's real validator and the real case schema.
	 *
	 * @return DestinationIntake
	 */
	/**
	 * A destination that does not answer gives the submit an error code and
	 * one evidence line; a refused field and an accepted submit do not.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
	 */
	public function testAnUnansweredSubmitGetsAnErrorCodeAndALogLine(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains(string: 'gemeente-x/bezwaar answered 503'));
		$failures = new SubmitFailureLog(
			appConfig: $this->createMock(IAppConfig::class),
			logger: $logger,
			time: $this->createMock(ITimeFactory::class)
		);

		$result = $this->intake(fake: new FormSubmitFake(outcome: new \RuntimeException('down')), failures: $failures)
			->submit(binding: $this->binding(), render: ['fields' => $this->fields()], answers: ['title' => 'x']);

		$this->assertSame(expected: 503, actual: $result['status']);
		$this->assertMatchesRegularExpression(pattern: '/^OF-[0-9A-F]{4}$/', string: $result['code']);
	}//end testAnUnansweredSubmitGetsAnErrorCodeAndALogLine()

	/**
	 * A refused field, an accepted submit and a missing destination without a log are not logged failures.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
	 */
	public function testARefusalAndASuccessCarryNoErrorCode(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->never())->method('warning');
		$failures = new SubmitFailureLog(
			appConfig: $this->createMock(IAppConfig::class),
			logger: $logger,
			time: $this->createMock(ITimeFactory::class)
		);

		$refused = $this->intake(fake: new FormSubmitFake(outcome: FormSubmitFake::refusal(status: 422, findings: [])), failures: $failures)
			->submit(binding: $this->binding(), render: ['fields' => $this->fields()], answers: ['title' => 'x']);
		$accepted = $this->intake(fake: new FormSubmitFake(outcome: ['reference' => 'r', 'id' => 'u']), failures: $failures)
			->submit(binding: $this->binding(), render: ['fields' => $this->fields()], answers: ['title' => 'x']);
		$noLog = $this->intake(fake: new FormSubmitFake(outcome: new \RuntimeException('down')))
			->submit(binding: $this->binding(), render: ['fields' => $this->fields()], answers: ['title' => 'x']);

		$this->assertArrayNotHasKey(key: 'code', array: $refused);
		$this->assertArrayNotHasKey(key: 'code', array: $accepted);
		$this->assertSame(expected: 503, actual: $noLog['status']);
		$this->assertArrayNotHasKey(key: 'code', array: $noLog);
	}//end testARefusalAndASuccessCarryNoErrorCode()

	/**
	 * A binding without a destination is a failure too: it is logged with a code.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
	 */
	public function testABindingWithoutADestinationIsALoggedFailure(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains(string: 'The form names no destination.'));
		$failures = new SubmitFailureLog(
			appConfig: $this->createMock(IAppConfig::class),
			logger: $logger,
			time: $this->createMock(ITimeFactory::class)
		);

		$result = $this->intake(fake: new FormSubmitFake(outcome: ['reference' => 'r']), failures: $failures)
			->submit(binding: ['portal' => 'gemeente-x'], render: ['fields' => []], answers: []);

		$this->assertSame(expected: 503, actual: $result['status']);
		$this->assertStringStartsWith(prefix: 'OF-', string: $result['code']);
	}//end testABindingWithoutADestinationIsALoggedFailure()

	public function testASignedInSubmitStampsTheAccountsValuesTheDestinationNames(): void {
		$fake     = new FormSubmitFake(outcome: ['reference' => 'r', 'id' => 'u-1']);
		$accounts = $this->getMockBuilder(PortalAccountLookup::class)->disableOriginalConstructor()->onlyMethods(['bySubjectRef'])->getMock();
		$accounts->expects($this->once())->method('bySubjectRef')->with('sub-123')->willReturn(['claims' => ['portaliq' => ['kvkNumber' => '12345678']]]);
		$schemas  = $this->createMock(PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn(json_decode((string)file_get_contents(__DIR__ . '/../../../Fixtures/dossiq-case-schema-d179.json'), true)['schema']);
		$intake   = new DestinationIntake(
			submitter: new DestinationSubmit($fake->container([]), $this->createMock(LoggerInterface::class)),
			mapping: new DestinationMapping(),
			schemas: $schemas,
			accounts: $accounts
		);
		$binding  = $this->binding();
		$binding['destination']['fromAccount'] = ['kvkNummer' => 'claims.portaliq.kvkNumber'];

		$result = $intake->submit(binding: $binding, render: ['fields' => $this->fields()], answers: ['title' => 'x'], subjectRef: 'sub-123');

		$this->assertTrue($result['ok']);
		$this->assertSame('12345678', $fake->calls[0]['mapping']['fixed']['kvkNummer']);
	}//end testASignedInSubmitStampsTheAccountsValuesTheDestinationNames()

	public function testTheRefusalOfASubmissionIsTheDestinationsAnswer(): void {
		$this->assertSame(['body' => ['error' => 'form_not_submittable'], 'status' => 404], DestinationIntake::refusal(submitted: ['status' => 404]));
		$this->assertSame(['body' => ['error' => 'try_again_later'], 'status' => 503], DestinationIntake::refusal(submitted: null));
	}//end testTheRefusalOfASubmissionIsTheDestinationsAnswer()

	/**
	 * The intake over the fake submit service and the dossiq case schema.
	 *
	 * @param FormSubmitFake        $fake          The submit service.
	 * @param bool                  $realValidator Whether OpenRegister's real validator checks the binding.
	 * @param SubmitFailureLog|null $failures      The failure log, or none.
	 *
	 * @return DestinationIntake The intake.
	 */
	private function intake(FormSubmitFake $fake, bool $realValidator = false, ?SubmitFailureLog $failures = null): DestinationIntake {
		$schema  = json_decode((string)file_get_contents(__DIR__ . '/../../../Fixtures/dossiq-case-schema-d179.json'), true)['schema'];
		$schemas = $this->createMock(PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn($schema);

		$more = [];
		if ($realValidator === true) {
			$more = $this->realValidator(schema: $schema);
		}

		return new DestinationIntake(
			submitter: new DestinationSubmit($fake->container($more), $this->createMock(LoggerInterface::class)),
			mapping: new DestinationMapping(),
			schemas: $schemas,
			failures: $failures
		);
	}//end intake()

	/**
	 * OpenRegister's real validator and a schema mapper answering the real case schema.
	 *
	 * @param array<string, mixed> $schema The case schema.
	 *
	 * @return array<string, object>
	 */
	private function realValidator(array $schema): array {
		if (class_exists('OCA\\OpenRegister\\Service\\Form\\FormDestinationValidator') === false || class_exists('OCA\\OpenRegister\\Db\\Schema') === false) {
			$this->markTestSkipped('OpenRegister with FormDestinationValidator (openregister#4563) is not on the autoload path; set PORTALIQ_OPENREGISTER_LIB.');
		}

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array $params = []): string => vsprintf($text, $params));

		$entity = new \OCA\OpenRegister\Db\Schema();
		$entity->hydrate(array_merge($schema, ['slug' => 'case']));

		$mapper = new class($entity) {
			public function __construct(private object $entity) {
			}

			public function findBySlug(string $slug, int $limit, int $offset, bool $_rbac, bool $_multitenancy): array {
				return [$this->entity];
			}
		};

		return [
			'OCA\\OpenRegister\\Service\\Form\\FormDestinationValidator' => new \OCA\OpenRegister\Service\Form\FormDestinationValidator($l10n, new \OCA\OpenRegister\Service\Form\FormFieldRules()),
			'OCA\\OpenRegister\\Db\\SchemaMapper' => $mapper,
		];
	}//end realValidator()

	/**
	 * A binding into the dossiq case, as the repair step leaves it.
	 *
	 * @return array<string, mixed>
	 */
	private function binding(): array {
		return [
			'portal' => 'gemeente-x',
			'route' => 'bezwaar',
			'typeSchema' => 'caseType',
			'typeId' => self::TYPE_ID,
			'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject'],
		];
	}//end binding()

	/**
	 * A bezwaar form's fields, as the shared runtime renders them.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function fields(): array {
		return [
			['name' => 'title', 'type' => 'text', 'label' => 'Onderwerp', 'required' => true, 'maxLength' => 255],
			['name' => 'description', 'type' => 'textarea', 'label' => 'Toelichting'],
		];
	}//end fields()
}//end class
