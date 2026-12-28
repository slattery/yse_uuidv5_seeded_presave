<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_uuidv5_seeded_presave\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests UUIDs that are made from plain fields.
 */
#[Group('yse_uuidv5_seeded_presave')]
#[RunTestsInSeparateProcesses]
class DefaultSeedTest extends SeedTestBase {

  /**
   * Tests text fields with one and more values.
   */
  public function testText(): void {
    $this->configure(['field_name' => 'field_code', 'plugin_id' => 'default']);
    // The same as for the identifier "abc12".
    $this->assertSame('26f1bbd0-2af7-54fa-aeb4-9dd3bb5d9b02', $this->createProfile(['field_code' => 'abc12'])->uuid());
    $uuids = [];
    foreach ([['a', 'b'], ['b', 'a'], ['a', 'c']] as $values) {
      $uuids[] = $this->createProfile(['field_code' => $values])->uuid();
    }
    $this->assertCount(3, array_unique($uuids));
    $this->assertSame(['5', '5', '5'], array_map(fn (string $uuid): string => $uuid[14], $uuids));
    $this->assertSame('4', $this->createProfile()->uuid()[14]);
  }

  /**
   * Tests that zero is a value.
   */
  public function testZero(): void {
    $this->createField('field_number', 'integer');
    $this->configure(['field_name' => 'field_number', 'plugin_id' => 'default']);
    $this->assertSame('5', $this->createProfile(['field_number' => 0])->uuid()[14]);
  }

  /**
   * Tests a field that the plugin does not support.
   */
  public function testTypedIdentifier(): void {
    $this->configure(['plugin_id' => 'default']);
    $node = $this->createProfile(['field_ids' => $this->ids(['netid', 'a1'], ['upi', '1'])]);
    $this->assertSame('4', $node->uuid()[14]);
  }

}
