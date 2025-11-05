<?php

namespace Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\PluginBase;
use Drupal\yse_uuidv5_seeded_presave\Annotation\UUIDSeed;

/**
 * Default field seed plugin.
 *
 * Extracts seed values from entity fields by concatenating all field values
 * with hyphen separators. Works with single-value and multi-value fields.
 *
 * TODO: add field unigueness checks with dependencies
 *
 * @UUIDSeed(
 *   id = "default",
 *   label = @Translation("Default Field Seed"),
 *   field_types = {"string", "string_long", "text", "text_long", "integer", "email"}
 * )
 */
class DefaultSeed extends PluginBase implements UUIDSeedInterface {

  /**
   * {@inheritdoc}
   */
  public function getConfiguration() {
    return $this->configuration;
  }

  /**
   * {@inheritdoc}
   */
  public function setConfiguration(array $configuration) {
    $this->configuration = $configuration + $this->defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    // Default plugin has no configuration.
    $form['info'] = [
      '#markup' => $this->t('This plugin has no additional configuration.'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {
    // No validation needed.
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    // No configuration to save.
  }

  /**
   * {@inheritdoc}
   */
  public function getSeed(EntityInterface $entity, string $field_name): ?string {
    if (!$entity->hasField($field_name) || $entity->get($field_name)->isEmpty()) {
      return NULL;
    }

    $field = $entity->get($field_name);
    $seed_value = implode('-', array_map(fn($item) => (string) $item->value, $field->getValue()));
    return $seed_value !== '' ? $seed_value : NULL;
  }

}
