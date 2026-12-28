<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_uuidv5_seeded_presave\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;

/**
 * Base class: a content type with identifiers and text to use as seeds.
 */
abstract class SeedTestBase extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'node',
    'dblog',
    'typed_identifier',
    'yse_uuidv5_seeded_presave',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installSchema('dblog', ['watchdog']);
    $this->installConfig(['system', 'filter', 'node', 'typed_identifier']);
    $this->setUpCurrentUser(['uid' => 2], ['access content', 'administer content types']);
    NodeType::create(['type' => 'profile', 'name' => 'Profile'])->save();
    $this->createField('field_ids', 'typed_identifier', ['uniqueness_scope' => 'bundle']);
    $this->createField('field_code', 'string');
  }

  /**
   * Adds a field to a content type.
   */
  protected function createField(string $name, string $type, array $settings = [], string $bundle = 'profile'): void {
    if (!FieldStorageConfig::loadByName('node', $name)) {
      FieldStorageConfig::create([
        'field_name' => $name,
        'entity_type' => 'node',
        'type' => $type,
        'cardinality' => -1,
      ])->save();
    }
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'bundle' => $bundle,
      'label' => $name,
      'settings' => $settings,
    ])->save();
  }

  /**
   * Saves the settings of this module for a content type.
   */
  protected function configure(array $settings, string $bundle = 'profile'): void {
    $type = NodeType::load($bundle);
    $settings += [
      'enabled' => TRUE,
      'field_name' => 'field_ids',
      'plugin_id' => 'typed_identifier',
      'plugin_configuration' => [],
    ];
    foreach ($settings as $key => $value) {
      $type->setThirdPartySetting('yse_uuidv5_seeded_presave', $key, $value);
    }
    $type->save();
  }

  /**
   * Creates and saves a node, by default a profile.
   */
  protected function createProfile(array $values = []): NodeInterface {
    $node = Node::create($values + ['type' => 'profile', 'title' => 'Profile']);
    $node->save();
    return $node;
  }

  /**
   * Turns pairs of a type and a value into field values.
   */
  protected function ids(array ...$pairs): array {
    return array_map(fn (array $pair): array => [
      'itemtype' => $pair[0],
      'itemvalue' => $pair[1],
    ], $pairs);
  }

  /**
   * Returns the messages that the module has logged, without placeholders.
   *
   * @return string[]
   *   The messages, oldest first.
   */
  protected function getLog(): array {
    return $this->container->get('database')->select('watchdog', 'w')
      ->fields('w', ['message'])
      ->condition('type', 'yse_uuidv5_seeded_presave')
      ->orderBy('wid')
      ->execute()
      ->fetchCol();
  }

}
