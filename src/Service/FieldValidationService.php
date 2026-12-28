<?php

namespace Drupal\yse_uuidv5_seeded_presave\Service;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed\UUIDSeedManager;

/**
 * Checks which fields can be used as the seed of a UUID.
 */
class FieldValidationService {

  use StringTranslationTrait;

  public function __construct(
    protected EntityFieldManagerInterface $entityFieldManager,
    protected UUIDSeedManager $seedManager,
  ) {}

  /**
   * Checks whether a field and a plugin can be used together for seeds.
   *
   * @param string $entity_type_id
   *   The entity type ID, such as "node".
   * @param string $bundle
   *   The bundle.
   * @param string $field_name
   *   The machine name of the field.
   * @param string|null $plugin_id
   *   (optional) The seed plugin. By default, any plugin is enough.
   *
   * @return array
   *   An array with 'valid' (a boolean) and 'errors' (a list of messages).
   */
  public function validateField(string $entity_type_id, string $bundle, string $field_name, ?string $plugin_id = NULL): array {
    $errors = [];
    $field = $this->getFields($entity_type_id, $bundle)[$field_name] ?? NULL;
    if (!$field) {
      $errors[] = $this->t('Field %field is not attached to this bundle.', ['%field' => $field_name]);
    }
    else {
      $plugins = $this->seedManager->getPluginsByFieldType($field->getType());
      if (!$plugins) {
        $errors[] = $this->t('Field %field has a type that can not be used as a seed.', ['%field' => $field_name]);
      }
      elseif ($plugin_id !== NULL && !isset($plugins[$plugin_id])) {
        $errors[] = $this->t('The selected plugin does not support field %field. Select one of: @plugins.', [
          '%field' => $field_name,
          '@plugins' => implode(', ', array_column($plugins, 'label')),
        ]);
      }
      if ($field->getType() === 'typed_identifier' && $field->getSetting('uniqueness_scope') !== 'bundle') {
        $errors[] = $this->t('The uniqueness scope of field %field must be "Bundle". Change it in the settings of the field.', ['%field' => $field_name]);
      }
    }
    return ['valid' => !$errors, 'errors' => $errors];
  }

  /**
   * Returns the fields that a seed plugin supports.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string|null $bundle
   *   The bundle, or NULL if it has not been saved yet.
   *
   * @return string[]
   *   The labels, keyed by field name.
   */
  public function getAvailableFields(string $entity_type_id, ?string $bundle): array {
    if ($bundle === NULL || $bundle === '') {
      return [];
    }
    $fields = array_filter(
      $this->getFields($entity_type_id, $bundle),
      fn (FieldDefinitionInterface $field): bool => (bool) $this->seedManager->getPluginsByFieldType($field->getType()),
    );
    return array_map(fn (FieldDefinitionInterface $field): string => $field->getLabel() . ' (' . $field->getName() . ')', $fields);
  }

  /**
   * Returns the fields of a bundle, without base fields such as the title.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string $bundle
   *   The bundle.
   *
   * @return \Drupal\Core\Field\FieldDefinitionInterface[]
   *   The fields, keyed by name.
   */
  protected function getFields(string $entity_type_id, string $bundle): array {
    return array_filter(
      $this->entityFieldManager->getFieldDefinitions($entity_type_id, $bundle),
      fn (FieldDefinitionInterface $field): bool => !$field->getFieldStorageDefinition()->isBaseField(),
    );
  }

}
