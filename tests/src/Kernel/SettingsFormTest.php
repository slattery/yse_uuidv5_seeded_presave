<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_uuidv5_seeded_presave\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the settings on the form of a content type.
 */
#[Group('yse_uuidv5_seeded_presave')]
#[RunTestsInSeparateProcesses]
class SettingsFormTest extends SeedTestBase {

  /**
   * Submits the form of a content type.
   *
   * @return string[]
   *   The errors, without HTML.
   */
  protected function submit(array $values, ?string $bundle = 'profile'): array {
    $form = $this->container->get('entity_type.manager')
      ->getFormObject('node_type', $bundle ? 'edit' : 'add')
      ->setEntity($bundle ? NodeType::load($bundle) : NodeType::create([]));
    $form_state = (new FormState())->setValues([
      'name' => 'Name',
      'type' => $bundle ?? 'fresh',
      'title_label' => 'Title',
      'yse_uuidv5' => $values,
      'op' => 'Save',
    ]);
    $this->container->get('form_builder')->submitForm($form, $form_state);
    return array_map(fn ($error): string => strip_tags((string) $error), $form_state->getErrors());
  }

  /**
   * Returns the saved settings.
   */
  protected function getSettings(string $bundle = 'profile'): array {
    return $this->container->get('entity_type.manager')->getStorage('node_type')
      ->loadUnchanged($bundle)->getThirdPartySettings('yse_uuidv5_seeded_presave');
  }

  /**
   * Tests a typed identifier field.
   */
  public function testTypedIdentifier(): void {
    $values = [
      'enabled' => TRUE,
      'field_name' => 'field_ids',
      'plugin_id' => 'typed_identifier',
      'plugin_configuration' => [
        'config' => ['itemtype_weights' => ['orcid' => ['weight' => -3]], 'exclude_generic' => TRUE],
      ],
    ];
    $this->assertSame([], $this->submit($values));
    $settings = $this->getSettings();
    $this->assertTrue($settings['enabled']);
    $this->assertSame('field_ids', $settings['field_name']);
    $this->assertSame('typed_identifier', $settings['plugin_id']);
    $this->assertSame(-3, (int) $settings['plugin_configuration']['itemtype_weights']['orcid']);
    $this->assertTrue($settings['plugin_configuration']['exclude_generic']);
    // Opening and saving the form does not fill the log.
    $this->assertSame([], $this->getLog());

    // The default plugin can't read this field.
    $errors = $this->submit(['plugin_id' => 'default'] + $values);
    $this->assertSame(['The selected plugin does not support field field_ids. Select one of: Typed Identifier Seed.'], array_values($errors));

    $field = FieldConfig::loadByName('node', 'profile', 'field_ids');
    $this->assertInstanceOf(FieldConfig::class, $field);
    $field->setSetting('uniqueness_scope', 'entity')->save();
    $errors = $this->submit($values);
    $this->assertStringContainsString('uniqueness scope', reset($errors));
  }

  /**
   * Tests plain fields, and that the form warns about them.
   */
  public function testPlainField(): void {
    $this->createField('field_flag', 'boolean');
    $form = $this->container->get('entity.form_builder')->getForm(NodeType::load('profile'), 'edit');
    $select = $form['yse_uuidv5']['field_name'];
    $this->assertEqualsCanonicalizing(['', 'field_ids', 'field_code'], array_keys($select['#options']));
    $this->assertStringContainsString('only Typed Identifier fields check', (string) $select['#description']);

    $this->assertSame([], $this->submit(['enabled' => TRUE, 'field_name' => 'field_code', 'plugin_id' => 'default']));
    $this->assertSame('field_code', $this->getSettings()['field_name']);
    $this->assertSame('26f1bbd0-2af7-54fa-aeb4-9dd3bb5d9b02', $this->createProfile(['field_code' => 'abc12'])->uuid());
    $this->assertCount(1, $this->submit([
      'enabled' => TRUE,
      'field_name' => 'field_code',
      'plugin_id' => 'typed_identifier',
    ]));
  }

  /**
   * Tests a missing field, and content types that do not use seeds.
   */
  public function testNoField(): void {
    $errors = $this->submit(['enabled' => TRUE, 'field_name' => '', 'plugin_id' => 'default']);
    $this->assertSame(['You must select a field when UUIDv5 generation is enabled.'], array_values($errors));
    $this->assertSame([], $this->submit(['enabled' => NULL, 'field_name' => '', 'plugin_id' => 'default']));
    $this->assertFalse($this->getSettings()['enabled']);
    $this->assertSame([], $this->submit(['enabled' => NULL, 'plugin_id' => 'default'], NULL));
    $this->assertFalse($this->getSettings('fresh')['enabled']);
  }

  /**
   * Tests the form without the Typed Identifier module.
   */
  public function testWithoutTypedIdentifier(): void {
    FieldConfig::loadByName('node', 'profile', 'field_ids')->delete();
    $this->disableModules(['typed_identifier']);
    $this->configure(['plugin_id' => 'typed_identifier']);
    $form = $this->container->get('entity.form_builder')->getForm(NodeType::load('profile'), 'edit');
    $this->assertArrayHasKey('warning', $form['yse_uuidv5']['plugin_configuration']['config']);
  }

}
