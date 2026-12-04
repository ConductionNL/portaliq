<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\InboxFormActionNormaliser;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * An inbox collection's `formAction` names a create action of the same
 * contribution, or it goes.
 *
 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t1
 */
class InboxFormActionNormaliserTest extends TestCase {

	private const ACTIONS = [
		['id' => 'bookConferenceSlotAsPupil', 'type' => 'create', 'register' => 'learniq', 'schema' => 'conference-signup', 'fields' => ['slotId', 'notes']],
		['id' => 'withdraw', 'type' => 'update', 'register' => 'learniq', 'schema' => 'conference-signup', 'fields' => ['lifecycle']],
	];

	private function inbox(mixed $formAction, string $kind='inbox'): array {
		return [['id' => 'studentConferenceNotices', 'kind' => $kind, 'register' => 'learniq', 'schema' => 'conference-invitation', 'formAction' => $formAction]];
	}

	public function testKeepsACreateActionOfTheContribution(): void {
		$out = (new InboxFormActionNormaliser())->resolve(collections: $this->inbox('bookConferenceSlotAsPupil'), actions: self::ACTIONS);
		$this->assertSame('bookConferenceSlotAsPupil', $out[0]['formAction']);
	}//end testKeepsACreateActionOfTheContribution()

	public function testDropsAnythingElse(): void {
		foreach (['withdraw', 'unknown', 7, null, ['bookConferenceSlotAsPupil']] as $declared) {
			$out = (new InboxFormActionNormaliser())->resolve(collections: $this->inbox($declared), actions: self::ACTIONS);
			$this->assertArrayNotHasKey('formAction', $out[0], json_encode($declared));
			$this->assertSame('studentConferenceNotices', $out[0]['id'], 'the collection stays');
		}
	}//end testDropsAnythingElse()

	public function testOnlyAnInboxCollectionCarriesOne(): void {
		$out = (new InboxFormActionNormaliser())->resolve(collections: $this->inbox('bookConferenceSlotAsPupil', 'list'), actions: self::ACTIONS);
		$this->assertArrayNotHasKey('formAction', $out[0]);
	}//end testOnlyAnInboxCollectionCarriesOne()

	public function testTheWholeManifestKeepsIt(): void {
		$out = (new PortalManifestNormaliser())->normalise([
			'collections' => $this->inbox('bookConferenceSlotAsPupil'),
			'actions' => self::ACTIONS,
		]);
		$this->assertSame('bookConferenceSlotAsPupil', $out['collections'][0]['formAction']);
	}//end testTheWholeManifestKeepsIt()
}//end class
