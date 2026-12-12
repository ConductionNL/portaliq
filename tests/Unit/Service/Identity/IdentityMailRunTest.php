<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\IdentityMailRun;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The mail run names the portal it mails for by its trimmed slug, and no
 * portal names nothing.
 *
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-every-way-in-sends-its-secret-by-mail-req-iwi-001
 */
#[CoversClass(IdentityMailRun::class)]
class IdentityMailRunTest extends TestCase {

	/**
	 * The slug is trimmed; a missing portal or slug is ''.
	 *
	 * @return void
	 */
	public function testThePortalSlugIsTrimmedAndEmptyWithoutAPortal(): void {
		$this->assertSame('gemeente-x', $this->slugOf(portal: ['slug' => '  gemeente-x ']));
		$this->assertSame('', $this->slugOf(portal: null));
		$this->assertSame('', $this->slugOf(portal: ['title' => 'Gemeente X']));
	}//end testThePortalSlugIsTrimmedAndEmptyWithoutAPortal()

	/**
	 * The slug of a run over the given portal.
	 *
	 * @param array<string, mixed>|null $portal The portal.
	 *
	 * @return string
	 */
	private function slugOf(?array $portal): string {
		return (new IdentityMailRun(template: 'magic-link', keys: [], email: 'anna@example.org', portal: $portal, name: 'Anna', link: 'https://portal.example/l', details: []))->portalSlug();
	}//end slugOf()
}//end class
