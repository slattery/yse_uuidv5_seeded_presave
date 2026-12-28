<?php

namespace Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\PluginBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\yse_uuidv5_seeded_presave\Attribute\UUIDSeed;

/**
 * Uses the values of a plain field as the seed, joined with hyphens.
 */
#[UUIDSeed(
  id: 'default',
  label: new TranslatableMarkup('Default Field Seed'),
  field_types: ['string', 'string_long', 'text', 'text_long', 'integer', 'email'],
)]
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
    if (!$entity instanceof FieldableEntityInterface || !$entity->hasField($field_name)) {
      return NULL;
    }
    $seed = implode('-', array_column($entity->get($field_name)->getValue(), 'value'));
    return $seed !== '' ? $seed : NULL;
  }

}
