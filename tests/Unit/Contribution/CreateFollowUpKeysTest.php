<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\CreateFollowUpKeys;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A create action's follow-up is kept whole or dropped whole (create-action-follow-up).
 *
 * @spec openspec/changes/create-action-follow-up/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-run-a-row-action-on-the-record-it-wrote
 */
#[CoversClass(CreateFollowUpKeys::class)]
class CreateFollowUpKeysTest extends TestCase {
	/**
	 * A hand-in action with the given follow-up.
	 *
	 * @param mixed  $followUp The declared follow-up.
	 * @param string $type     The action type.
	 *
	 * @return array<string, mixed>
	 */
	private function action(mixed $followUp, string $type = 'create'): array {
		return ['id' => 'createSubmission', 'type' => $type, 'followUp' => $followUp];
	}//end action()

	/**
	 * A sound follow-up on a create is kept, trimmed, unknown keys dropped.
	 *
	 * @return void
	 */
	public function testSoundFollowUpIsKept(): void {
		$out = (new CreateFollowUpKeys())->normalise(
			action: $this->action(
				followUp: [
					'action' => 'handIn',
					'collection' => 'studentSubmissions',
					'skipLabel' => ' Save as draft ',
					'note' => 'Only you see a draft.',
					'endpoint' => '/x',
				]
			)
		);

		$this->assertSame(
			expected: ['action' => 'handIn', 'collection' => 'studentSubmissions', 'skipLabel' => 'Save as draft', 'note' => 'Only you see a draft.'],
			actual: $out['followUp']
		);
	}//end testSoundFollowUpIsKept()

	/**
	 * The note is optional.
	 *
	 * @return void
	 */
	public function testNoteIsOptional(): void {
		$out = (new CreateFollowUpKeys())->normalise(
			action: $this->action(followUp: ['action' => 'handIn', 'collection' => 'c', 'skipLabel' => 'Save', 'note' => 3])
		);

		$this->assertSame(expected: ['action' => 'handIn', 'collection' => 'c', 'skipLabel' => 'Save'], actual: $out['followUp']);
	}//end testNoteIsOptional()

	/**
	 * Every malformed declaration is dropped whole; the action stays.
	 *
	 * @return void
	 */
	public function testMalformedFollowUpIsDropped(): void {
		$cases = [
			$this->action(followUp: 'handIn'),
			$this->action(followUp: ['action' => 'handIn', 'collection' => 'c', 'skipLabel' => 'Save'], type: 'update'),
			$this->action(followUp: ['action' => 'hand in', 'collection' => 'c', 'skipLabel' => 'Save']),
			$this->action(followUp: ['action' => 'handIn', 'collection' => '../c', 'skipLabel' => 'Save']),
			$this->action(followUp: ['action' => 'handIn', 'collection' => 'c', 'skipLabel' => '  ']),
			$this->action(followUp: ['action' => 'handIn', 'collection' => 'c', 'skipLabel' => str_repeat(string: 'x', times: 301)]),
			$this->action(followUp: ['action' => 'createSubmission', 'collection' => 'c', 'skipLabel' => 'Save']),
		];
		foreach ($cases as $index => $action) {
			$out = (new CreateFollowUpKeys())->normalise(action: $action);
			$this->assertArrayNotHasKey(key: 'followUp', array: $out, message: 'case '.$index);
			$this->assertSame(expected: 'createSubmission', actual: $out['id']);
		}
	}//end testMalformedFollowUpIsDropped()

	/**
	 * An action without the key is left as it is.
	 *
	 * @return void
	 */
	public function testActionWithoutFollowUpIsUnchanged(): void {
		$action = ['id' => 'a', 'type' => 'create'];

		$this->assertSame(expected: $action, actual: (new CreateFollowUpKeys())->normalise(action: $action));
	}//end testActionWithoutFollowUpIsUnchanged()
}//end class
