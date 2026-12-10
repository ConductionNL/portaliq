<?php

/**
 * Unit tests for EnsurePortalFileTags.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-the-residents-own-uploads-stay-visible-and-nothing-else-from-the-folder-req-cdc-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Repair;

use OCA\Portaliq\Repair\EnsurePortalFileTags;
use OCP\Migration\IOutput;
use OCP\SystemTag\ISystemTag;
use OCP\SystemTag\ISystemTagManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The file tags a portal upload needs exist before the first upload.
 */
class EnsurePortalFileTagsTest extends TestCase {

	/**
	 * A tag with a name.
	 *
	 * @param string $name The name.
	 *
	 * @return ISystemTag
	 */
	private function tag(string $name): ISystemTag {
		$tag = $this->createMock(originalClassName: ISystemTag::class);
		$tag->method('getName')->willReturn($name);
		return $tag;
	}//end tag()

	/**
	 * The step names what it does in the upgrade output.
	 *
	 * @return void
	 */
	public function testTheStepNamesWhatItDoes(): void {
		$step = new EnsurePortalFileTags(tags: $this->createMock(originalClassName: ISystemTagManager::class));

		$this->assertSame('Create the file tags portal uploads carry', $step->getName());
	}//end testTheStepNamesWhatItDoes()

	/**
	 * A missing tag is created, user visible and assignable.
	 *
	 * @return void
	 */
	public function testAMissingTagIsCreated(): void {
		$tags = $this->createMock(originalClassName: ISystemTagManager::class);
		// A tag whose name only contains the searched one does not count.
		$tags->method('getAllTags')->willReturn([$this->tag(name: 'portal:from-applicant-old')]);
		$tags->expects($this->once())
			->method('createTag')
			->with('portal:from-applicant', true, true)
			->willReturn($this->tag(name: 'portal:from-applicant'));

		(new EnsurePortalFileTags(tags: $tags))->run(output: $this->createMock(originalClassName: IOutput::class));
	}//end testAMissingTagIsCreated()

	/**
	 * A tag that exists is left alone.
	 *
	 * @return void
	 */
	public function testAnExistingTagIsLeftAlone(): void {
		$tags = $this->createMock(originalClassName: ISystemTagManager::class);
		$tags->method('getAllTags')->willReturn([$this->tag(name: 'portal:from-applicant')]);
		$tags->expects($this->never())->method('createTag');

		(new EnsurePortalFileTags(tags: $tags))->run(output: $this->createMock(originalClassName: IOutput::class));
	}//end testAnExistingTagIsLeftAlone()

	/**
	 * A refused creation is a warning, never a failed upgrade.
	 *
	 * @return void
	 */
	public function testARefusedCreationIsAWarning(): void {
		$tags = $this->createMock(originalClassName: ISystemTagManager::class);
		$tags->method('getAllTags')->willReturn([]);
		$tags->method('createTag')->willThrowException(new RuntimeException('forbidden'));
		$output = $this->createMock(originalClassName: IOutput::class);
		$output->expects($this->once())->method('warning')->with($this->stringContains(string: 'portal:from-applicant'));

		(new EnsurePortalFileTags(tags: $tags))->run(output: $output);
	}//end testARefusedCreationIsAWarning()

	/**
	 * The step runs on a fresh install as well as after a migration.
	 *
	 * A fresh `occ app:enable` runs only the install steps, and a resident's
	 * upload arrives on a request without a Nextcloud user, where Nextcloud
	 * refuses to create a tag. Listed under post-migration only, the tag never
	 * existed on a new instance and every upload stayed out of "Sent by you".
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-the-residents-own-uploads-stay-visible-and-nothing-else-from-the-folder-req-cdc-004
	 */
	public function testTheStepRunsOnInstallAndAfterAMigration(): void {
		// From a string: inside Nextcloud the libxml entity loader refuses file
		// loads, so simplexml_load_file() answers false there.
		$info = simplexml_load_string(data: (string)file_get_contents(filename: __DIR__.'/../../../appinfo/info.xml'));
		$this->assertNotFalse(condition: $info, message: 'appinfo/info.xml parses');
		$steps = static fn (string $phase): array => array_map(
			'strval',
			$info->xpath('/info/repair-steps/'.$phase.'/step')
		);

		$this->assertContains(needle: EnsurePortalFileTags::class, haystack: $steps('install'));
		$this->assertContains(needle: EnsurePortalFileTags::class, haystack: $steps('post-migration'));
	}//end testTheStepRunsOnInstallAndAfterAMigration()
}//end class
