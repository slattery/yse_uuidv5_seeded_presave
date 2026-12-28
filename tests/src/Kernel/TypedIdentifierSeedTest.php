<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_uuidv5_seeded_presave\Kernel;

use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests UUIDs that are made from typed identifiers.
 *
 * The expected UUIDs were generated with v0.8. They must never change, because
 * sites rely on getting the same UUID for the same identifier.
 */
#[Group('yse_uuidv5_seeded_presave')]
#[RunTestsInSeparateProcesses]
class TypedIdentifierSeedTest extends SeedTestBase {

  protected const NETID_ABC12 = '26f1bbd0-2af7-54fa-aeb4-9dd3bb5d9b02';
  protected const ORCID = 'd945597d-6026-50b0-ab4f-b707afeda827';

  /**
   * Tests that the first identifier is used if there are no weights.
   */
  public function testFirstIdentifier(): void {
    $this->configure([]);
    $node = $this->createProfile(['field_ids' => $this->ids(['netid', 'abc12'], ['orcid', '0000-0002-1825-0097'])]);
    $this->assertSame(self::NETID_ABC12, $node->uuid());
  }

  /**
   * Tests that the identifier with the lowest weight is used.
   */
  public function testWeights(): void {
    $this->configure(['plugin_configuration' => ['itemtype_weights' => ['netid' => 0, 'orcid' => -1]]]);
    // The seed is the identifier as it is stored, not as it was entered.
    $ids = $this->ids(['netid', 'abc12'], ['orcid', 'https://orcid.org/0000-0002-1825-0097']);
    $node = $this->createProfile(['field_ids' => $ids]);
    $this->assertSame(self::ORCID, $node->uuid());
    // Types without a weight come last.
    $node = $this->createProfile(['field_ids' => $this->ids(['upi', '12345678'], ['netid', 'abc12'])]);
    $this->assertSame(self::NETID_ABC12, $node->uuid());
  }

  /**
   * Tests that the last of several identifiers of one type is used.
   */
  public function testSeveralOfOneType(): void {
    $this->configure([]);
    $node = $this->createProfile(['field_ids' => $this->ids(['netid', 'first1'], ['netid', 'second2'])]);
    $this->assertSame('35f788d0-f52a-5bb5-9cfd-b89e950d66ef', $node->uuid());
  }

  /**
   * Tests that generic identifiers are only used if they are not excluded.
   */
  public function testGeneric(): void {
    $this->configure([]);
    $node = $this->createProfile(['field_ids' => $this->ids(['generic', 'abc12'])]);
    $this->assertSame('4', $node->uuid()[14]);
    $this->configure(['plugin_configuration' => ['exclude_generic' => FALSE]]);
    $node = $this->createProfile(['field_ids' => $this->ids(['generic', 'abc12'])]);
    $this->assertSame(self::NETID_ABC12, $node->uuid());
  }

  /**
   * Tests that a UUID that was set by other code is replaced.
   */
  public function testSuppliedUuid(): void {
    $this->configure([]);
    $node = $this->createProfile([
      'uuid' => '11111111-1111-4111-8111-111111111111',
      'field_ids' => $this->ids(['netid', 'zz9']),
    ]);
    $this->assertSame('d1f374e4-5112-5545-b928-2af4fe90abf3', $node->uuid());
  }

  /**
   * Tests that the UUID of existing content stays the same.
   */
  public function testExistingContent(): void {
    $node = $this->createProfile(['field_ids' => $this->ids(['netid', 'abc12'])]);
    $random = $node->uuid();
    $this->assertSame('4', $random[14]);
    $this->configure([]);
    $node->set('field_ids', $this->ids(['netid', 'def34']))->save();
    $this->assertSame($random, $node->uuid());
  }

  /**
   * Tests that the content type is part of the seed.
   */
  public function testContentType(): void {
    NodeType::create(['type' => 'person', 'name' => 'Person'])->save();
    $this->createField('field_ids', 'typed_identifier', ['uniqueness_scope' => 'bundle'], 'person');
    $this->configure([]);
    $this->configure([], 'person');
    $ids = ['field_ids' => $this->ids(['netid', 'abc12'])];
    $this->assertSame(self::NETID_ABC12, $this->createProfile($ids)->uuid());
    $person = $this->createProfile($ids + ['type' => 'person']);
    $this->assertSame('5', $person->uuid()[14]);
    $this->assertNotSame(self::NETID_ABC12, $person->uuid());
  }

  /**
   * Tests content that has no seed, and incomplete settings.
   */
  public function testNoSeed(): void {
    $this->configure([]);
    $this->assertSame('4', $this->createProfile()->uuid()[14]);
    $this->assertStringContainsString('No seed value found', $this->getLog()[0]);
    $this->configure(['field_name' => '']);
    $this->assertSame('4', $this->createProfile()->uuid()[14]);
    $this->assertStringContainsString('configuration incomplete', $this->getLog()[1]);
    $this->configure(['plugin_id' => 'missing']);
    $this->assertSame('4', $this->createProfile()->uuid()[14]);
    $this->configure(['enabled' => FALSE]);
    $this->assertSame('4', $this->createProfile(['field_ids' => $this->ids(['netid', 'abc12'])])->uuid()[14]);
  }

}
