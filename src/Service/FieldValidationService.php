<?php

namespace Drupal\yse_uuidv5_seeded_presave\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;

/**
 * Service for validating field configurations.
 */
class FieldValidationService {

  /**
   * Constructs a FieldValidationService object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   */
  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected ModuleHandlerInterface $moduleHandler,
  ) {}

  /**
   * Validates a field for use as UUID seed.
   *
   * @param string $entity_type_id
   *   The entity type ID (e.g., 'node').
   * @param string $bundle
   *   The bundle ID.
   * @param string $field_name
   *   The field machine name.
   *
   * @return array
   *   Array with 'valid' => bool and 'errors' => array of error messages.
   */
  public function validateField(string $entity_type_id, string $bundle, string $field_name): array {
    $errors = [];

    // Check field storage exists.
    $field_storage = FieldStorageConfig::loadByName($entity_type_id, $field_name);
    if (!$field_storage) {
      $errors[] = t('Field %field does not exist.', ['%field' => $field_name]);
      return ['valid' => FALSE, 'errors' => $errors];
    }

    // Check field is attached to bundle.
    $field_config = FieldConfig::loadByName($entity_type_id, $bundle, $field_name);
    if (!$field_config) {
      $errors[] = t('Field %field is not attached to this bundle.', ['%field' => $field_name]);
      return ['valid' => FALSE, 'errors' => $errors];
    }

    // Validate uniqueness requirements.
    $field_type = $field_storage->getType();
    $uniqueness_valid = $this->validateUniqueness($field_config, $field_type);

    if (!$uniqueness_valid['valid']) {
      $errors = array_merge($errors, $uniqueness_valid['errors']);
    }

    return [
      'valid' => empty($errors),
      'errors' => $errors,
      'field_type' => $field_type,
    ];
  }

  /**
   * Validates uniqueness requirements for a field.
   *
   * @param \Drupal\field\Entity\FieldConfig $field_config
   *   The field configuration.
   * @param string $field_type
   *   The field type.
   *
   * @return array
   *   Array with 'valid' => bool and 'errors' => array.
   */
  protected function validateUniqueness(FieldConfig $field_config, string $field_type): array {
    $errors = [];

    // Check typed_identifier field with bundle scope.
    if ($field_type === 'typed_identifier') {
      $settings = $field_config->getSettings();
      $uniqueness_scope = $settings['uniqueness_scope'] ?? 'entity';

      if ($uniqueness_scope === 'bundle') {
        return ['valid' => TRUE, 'errors' => []];
      }

      $errors[] = t('The typed_identifier field must have uniqueness_scope set to "bundle".');
    }

    // Check field_validation module.
    if ($this->moduleHandler->moduleExists('field_validation')) {
      if ($this->hasUniqueBundleValidation($field_config)) {
        return ['valid' => TRUE, 'errors' => []];
      }
    }

    // If we get here, neither condition passed.
    if ($field_type !== 'typed_identifier') {
      $errors[] = t('Field must either be a typed_identifier with bundle scope, or have field_validation unique rule with bundle scope.');
    }

    return ['valid' => empty($errors), 'errors' => $errors];
  }

  /**
   * Checks if field has unique bundle validation rule.
   *
   * @param \Drupal\field\Entity\FieldConfig $field_config
   *   The field configuration.
   *
   * @return bool
   *   TRUE if field has unique bundle validation.
   */
  protected function hasUniqueBundleValidation(FieldConfig $field_config): bool {
    // TODO: Implement field_validation module integration.
    // This requires loading FieldValidationRuleSet entities and checking
    // for unique_field_validation_rule with scope = 'bundle'.
    // For now, return FALSE as placeholder.
    return FALSE;
  }

  /**
   * Gets all available fields for an entity bundle.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string $bundle
   *   The bundle ID.
   *
   * @return array
   *   Array of field labels keyed by field name.
   */
  public function getAvailableFields(string $entity_type_id, ?string $bundle): array {
    if (empty($bundle)) {
      return [];
    }

    $field_definitions = \Drupal::service('entity_field.manager')
      ->getFieldDefinitions($entity_type_id, $bundle);

    $fields = [];
    foreach ($field_definitions as $field_name => $field_definition) {
      // Skip base fields (nid, uuid, etc.).
      if ($field_definition->getFieldStorageDefinition()->isBaseField()) {
        continue;
      }
      $fields[$field_name] = $field_definition->getLabel() . ' (' . $field_name . ')';
    }

    return $fields;
  }

}
