<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_uuidv5_seeded_presave\Kernel;

use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Form\FormState;
use Drupal\migrate\MigrateExecutable;
use Drupal\migrate\Plugin\MigrateIdMapInterface;
use Drupal\migrate\Plugin\MigrationInterface;
use Drupal\node\Entity\Node;
use Drupal\yse_uuidv5_seeded_presave\Exception\DuplicateUuidException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests new content whose UUID already belongs to other content.
 */
#[Group('yse_uuidv5_seeded_presave')]
#[RunTestsInSeparateProcesses]
class DuplicateTest extends SeedTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['migrate'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->configure([]);
  }

  /**
   * Returns the number of nodes.
   */
  protected function countNodes(): int {
    return (int) $this->container->get('entity_type.manager')->getStorage('node')
      ->getQuery()->accessCheck(FALSE)->count()->execute();
  }

  /**
   * Tests that saving in code stops with a clear message.
   */
  public function testSave(): void {
    $first = $this->createProfile(['field_ids' => $this->ids(['netid', 'abc12'])]);
    // The identifier is free again, but the UUID is not.
    $first->set('field_ids', $this->ids(['netid', 'def34']))->save();
    try {
      $this->createProfile(['title' => 'Second', 'field_ids' => $this->ids(['netid', 'abc12'])]);
      $this->fail('The duplicate was saved.');
    }
    catch (EntityStorageException $e) {
      $this->assertInstanceOf(DuplicateUuidException::class, $e->getPrevious());
      $this->assertSame('Skipped new profile "Second": the seed "abc12" gives UUID 26f1bbd0-2af7-54fa-aeb4-9dd3bb5d9b02, which node 1 already has.', $e->getMessage());
    }
    $this->assertSame(1, $this->countNodes());
    // The database can still be used.
    $this->createProfile(['field_ids' => $this->ids(['netid', 'ghi56'])]);
    $this->assertSame(2, $this->countNodes());
  }

  /**
   * Tests that a migration skips duplicates and imports all other rows.
   */
  public function testMigration(): void {
    $rows = [];
    foreach (['aa1', 'bb2', 'aa1', 'aa1', 'cc3'] as $i => $netid) {
      $rows[] = ['id' => $i + 1, 'ids' => $this->ids(['netid', $netid])];
    }
    $migration = $this->container->get('plugin.manager.migration')->createStubMigration([
      'id' => 'profiles',
      'source' => [
        'plugin' => 'embedded_data',
        'data_rows' => $rows,
        'ids' => ['id' => ['type' => 'integer']],
      ],
      'process' => ['title' => 'id', 'field_ids' => 'ids'],
      'destination' => ['plugin' => 'entity:node', 'default_bundle' => 'profile'],
    ]);
    $this->assertSame(MigrationInterface::RESULT_COMPLETED, (new MigrateExecutable($migration))->import());

    $this->assertSame(3, $this->countNodes());
    $map = $migration->getIdMap();
    $this->assertSame(2, $map->errorCount());
    foreach ([1 => FALSE, 2 => FALSE, 3 => TRUE, 4 => TRUE, 5 => FALSE] as $id => $failed) {
      $status = (int) $map->getRowBySource(['id' => $id])['source_row_status'];
      $this->assertSame($failed ? MigrateIdMapInterface::STATUS_FAILED : MigrateIdMapInterface::STATUS_IMPORTED, $status);
    }
    $messages = array_column(iterator_to_array($map->getMessages(), FALSE), 'message');
    $this->assertCount(2, $messages);
    $this->assertStringContainsString('Skipped new profile "3": the seed "aa1"', $messages[0]);
    $this->assertStringNotContainsString('SQL', $messages[0]);
  }

  /**
   * Tests validation, which forms and JSON:API use.
   */
  public function testValidation(): void {
    $this->createProfile(['field_ids' => $this->ids(['netid', 'abc12'])]);
    $new = Node::create(['type' => 'profile', 'title' => 'New']);
    // Another type with the same value is unique for the field, not as a seed.
    $this->configure(['plugin_configuration' => ['exclude_generic' => FALSE]]);
    $new->set('field_ids', $this->ids(['generic', 'abc12']));
    $violations = $new->validate();
    $this->assertCount(1, $violations);
    $this->assertSame('field_ids', $violations->get(0)->getPropertyPath());
    $this->assertStringContainsString('was already used to create other content (ID 1)', (string) $violations->get(0)->getMessage());

    // Values are compared as they are stored, without changing the new node.
    $this->createProfile(['field_ids' => $this->ids(['orcid', '0000-0002-1825-0097'])])
      ->set('field_ids', [])->save();
    $url = $this->ids(['orcid', 'https://orcid.org/0000-0002-1825-0097']);
    $new->set('field_ids', $url);
    $this->assertCount(1, $new->validate());
    $this->assertSame($url[0]['itemvalue'], $new->get('field_ids')->itemvalue);

    // Existing content, content without a seed and other types are fine.
    $this->assertCount(0, Node::load(1)->validate());
    $this->assertCount(0, $new->set('field_ids', [])->validate());
    $this->configure(['enabled' => FALSE]);
    $this->assertCount(0, $new->set('field_ids', $url)->validate());
    $this->assertSame([], preg_grep('/No seed|incomplete|Failed/', $this->getLog()));
  }

  /**
   * Tests that the node form shows a message.
   */
  public function testNodeForm(): void {
    $this->configure(['field_name' => 'field_code', 'plugin_id' => 'default']);
    $this->container->get('entity_display.repository')->getFormDisplay('node', 'profile')
      ->setComponent('field_code', ['type' => 'string_textfield'])->save();
    $this->setUpCurrentUser([], ['access content', 'create profile content']);
    $submit = function (string $code): array {
      $form = $this->container->get('entity_type.manager')->getFormObject('node', 'default')
        ->setEntity(Node::create(['type' => 'profile']));
      $form_state = (new FormState())->setValues([
        'title' => [['value' => 'Title']],
        'field_code' => [['value' => $code]],
        'op' => 'Save',
      ]);
      $this->container->get('form_builder')->submitForm($form, $form_state);
      return array_map(fn ($error): string => strip_tags((string) $error), $form_state->getErrors());
    };
    $this->assertSame([], $submit('one'));
    $errors = $submit('one');
    $this->assertCount(1, $errors);
    $this->assertStringContainsString('The value one was already used', reset($errors));
    $this->assertSame([], $submit('two'));
    $this->assertSame(2, $this->countNodes());
  }

}
