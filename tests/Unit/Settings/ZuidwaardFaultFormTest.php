<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * Board zuidwaard/PtFault: the fault report on Mijn Zuidwaard is
 * configuration. A signed-in client picks one of her own installations from
 * planninq's collection, and the submit files a task in the project
 * Storingen en service with the photo as a file and the other answers in the
 * description.
 *
 * @coversNothing
 *
 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-destination-may-keep-the-answers-it-has-no-place-for-as-one-summary-req-das-001
 */
class ZuidwaardFaultFormTest extends TestCase {

	private const FRAGMENT = __DIR__.'/../../../lib/Settings/example-sets/zuidwaard.d/20-fault-form.json';

	private const SITE = __DIR__.'/../../../lib/Settings/sites/mijn-zuidwaard.json';

	public function testTheFormOffersTheClientsOwnInstallationsAndAsksTheBoardsQuestions(): void {
		$form   = $this->objects()['formulier-storing-zuidwaard'];
		$fields = array_column($form['data']['fields'], null, 'name');

		$this->assertTrue($form['optional']);
		$this->assertSame(['planninq', 'task'], [$form['data']['register'], $form['data']['schema']]);
		$this->assertFalse($form['data']['isPublic']);
		$this->assertSame(['installation', 'probleem', 'foutcode', 'sinds', 'toelichting', 'photos', 'telefoon', 'wanneer'], array_keys($fields));
		$this->assertSame('clientInstallations', $fields['installation']['options']['collection']);
		$this->assertSame('planninq', $fields['installation']['options']['app']);
		$this->assertSame('cards', $fields['installation']['display']);
		$this->assertSame('In gebruik', $fields['installation']['options']['badgeLabels']['in_use']);
		$this->assertSame('uuid', $fields['installation']['format']);
		$this->assertSame('file', $fields['photos']['type']);
		$this->assertSame(5, $fields['photos']['maxItems']);
		$this->assertFalse($fields['photos']['required']);
	}

	public function testASubmitBecomesATaskForTheFaultServiceWithTheRestInItsDescription(): void {
		$binding = $this->objects()['koppeling-storing-zuidwaard'];
		$data    = $binding['data'];

		$this->assertSame(['mijn-zuidwaard', '/storing-melden'], [$data['portal'], $data['route']]);
		$this->assertSame(['planninq', 'task'], [$data['destination']['register'], $data['destination']['schema']]);
		$this->assertSame('description', $data['destination']['summaryAt']);
		$this->assertSame('{{lookup:storingsdienst}}', $data['destination']['fixed']['project']);
		$this->assertSame('{{lookup:teplannen}}', $data['destination']['fixed']['column']);
		$this->assertSame(['{{lookup:storing}}'], $data['destination']['fixed']['labels']);
		$this->assertSame('{{lookup:storingsdienst}}', $binding['lookups']['teplannen']['where']['project']);
		$this->assertSame(['key' => 'SRV', 'title' => 'Storingen en service'], $binding['lookups']['storingsdienst']['where']);
	}

	public function testThePageHoldsTheFormBesideTheBoardsAsideInBothLanguages(): void {
		$site  = json_decode((string)file_get_contents(self::SITE), true);
		$pages = array_values(array_filter($site['pages'], static fn (array $page): bool => $page['route'] === '/storing-melden'));

		$this->assertCount(2, $pages);
		foreach ($pages as $page) {
			$first = $page['body']['widgets'][0];
			$this->assertSame('intakeForm', $first['widgetKey']);
			$this->assertSame('/storing-melden', $first['props']['route']);
			$this->assertSame(8, $first['gridWidth']);
			$this->assertStringNotContainsString('—', json_encode($page, JSON_UNESCAPED_UNICODE));
		}
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function objects(): array {
		$set = json_decode((string)file_get_contents(self::FRAGMENT), true);
		$this->assertSame('zuidwaard', $set['set']);

		return array_column($set['objects'], null, 'key');
	}
}
