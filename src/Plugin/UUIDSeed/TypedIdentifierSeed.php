<?php

namespace Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\PluginBase;
use Drupal\yse_uuidv5_seeded_presave\Annotation\UUIDSeed;

/**
 * Typed Identifier seed plugin.
 *
 * When using module yse_uuidv5_seeded_presave, allow seed to be sourced
 * from a properly configured typed identifier field.
 *
 * Extracts seed values from typed_identifier fields using weighted
 * itemtype priority. Supports custom itemtype ranking for seed selection.
 *
 * TODO: Move to submodule that lists both modules as dependencies
 *
 * @UUIDSeed(
 *   id = "typed_identifier",
 *   label = @Translation("Typed Identifier Seed"),
 *   field_types = {"typed_identifier"}
 * )
 */
class TypedIdentifierSeed extends PluginBase implements UUIDSeedInterface {

  /**
   * {@inheritdoc}
   */
  public function getConfiguration() {
    // Always merge with defaults to ensure all keys exist.
    return $this->configuration + $this->defaultConfiguration();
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
    return [
      'itemtype_weights' => [],
      'exclude_generic' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $config = $this->getConfiguration();

    $form['info'] = [
      '#markup' => $this->t('Configure which identifier types to use as seeds and their priority order. Lower weights are checked first.'),
    ];

    // Get enabled itemtypes from field settings.
    // Note: This is context-dependent and would need to be passed via form_state
    // or retrieved from the entity/bundle being configured.
    $enabled_itemtypes = $this->getEnabledItemtypes($form_state);

    if (empty($enabled_itemtypes)) {
      $form['warning'] = [
        '#markup' => '<div class="messages messages--warning">' .
          $this->t('No identifier types are enabled for this field. Configure the field settings first.') .
          '</div>',
      ];
      return $form;
    }

    $form['itemtype_weights'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Identifier Type'),
        $this->t('Weight'),
      ],
      '#empty' => $this->t('No identifier types available.'),
      '#tabledrag' => [
        [
          'action' => 'order',
          'relationship' => 'sibling',
          'group' => 'itemtype-weight',
        ],
      ],
    ];

    $weights = $config['itemtype_weights'] ?? [];

    // Sort by weight.
    uasort($enabled_itemtypes, function ($a, $b) use ($weights) {
      $weight_a = $weights[$a['id']] ?? 0;
      $weight_b = $weights[$b['id']] ?? 0;
      return $weight_a <=> $weight_b;
    });

    foreach ($enabled_itemtypes as $itemtype_id => $itemtype_info) {
      // Skip 'generic' if configured to exclude.
      if ($config['exclude_generic'] && $itemtype_id === 'generic') {
        continue;
      }

      $form['itemtype_weights'][$itemtype_id]['label'] = [
        '#plain_text' => $itemtype_info['label'],
      ];

      $form['itemtype_weights'][$itemtype_id]['weight'] = [
        '#type' => 'weight',
        '#title' => $this->t('Weight for @type', ['@type' => $itemtype_info['label']]),
        '#title_display' => 'invisible',
        '#default_value' => $weights[$itemtype_id] ?? 0,
        '#attributes' => ['class' => ['itemtype-weight']],
      ];

      $form['itemtype_weights'][$itemtype_id]['#attributes']['class'][] = 'draggable';
    }

    $form['exclude_generic'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Exclude generic identifier type'),
      '#description' => $this->t('When checked, the "generic" identifier type will not be used for seed generation.'),
      '#default_value' => $config['exclude_generic'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {
    // No validation needed currently.
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValue(['yse_uuidv5', 'plugin_configuration', 'config']);

    \Drupal::logger('yse_uuidv5_seeded_presave')->notice('TypedIdentifierSeed submitConfigurationForm - values: @values', [
      '@values' => json_encode($values),
    ]);

    $itemtype_weights = [];
    if (isset($values['itemtype_weights'])) {
      foreach ($values['itemtype_weights'] as $itemtype_id => $row) {
        $itemtype_weights[$itemtype_id] = $row['weight'];
      }
    }

    $this->configuration['itemtype_weights'] = $itemtype_weights;
    $this->configuration['exclude_generic'] = !empty($values['exclude_generic']);

    \Drupal::logger('yse_uuidv5_seeded_presave')->notice('TypedIdentifierSeed configuration set: @config', [
      '@config' => json_encode($this->configuration),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getSeed(EntityInterface $entity, string $field_name): ?string {
    if (!$entity->hasField($field_name) || $entity->get($field_name)->isEmpty()) {
      return NULL;
    }

    $config = $this->getConfiguration();
    $weights = $config['itemtype_weights'] ?? [];
    $exclude_generic = $config['exclude_generic'] ?? TRUE;

    // Get all typed_identifier values.
    $field_items = $entity->get($field_name)->getValue();

    // Build array of available itemtype => itemvalue.
    $available_items = [];
    foreach ($field_items as $item) {
      $itemtype = $item['itemtype'] ?? '';
      $itemvalue = $item['itemvalue'] ?? '';

      if (empty($itemtype) || empty($itemvalue)) {
        continue;
      }

      // Skip generic if configured.
      if ($exclude_generic && $itemtype === 'generic') {
        continue;
      }

      $available_items[$itemtype] = $itemvalue;
    }

    if (empty($available_items)) {
      return NULL;
    }

    // Sort available items by weight.
    uksort($available_items, function ($a, $b) use ($weights) {
      $weight_a = $weights[$a] ?? 999;
      $weight_b = $weights[$b] ?? 999;
      return $weight_a <=> $weight_b;
    });

    // Return the first (lowest weight) itemvalue.
    return reset($available_items);
  }

  /**
   * Gets enabled itemtypes from field configuration.
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @return array
   *   Array of enabled itemtypes with id and label.
   */
  protected function getEnabledItemtypes(FormStateInterface $form_state): array {
    // This is a simplified implementation.
    // In practice, you'd need to:
    // 1. Get the bundle from form_state
    // 2. Get the field_name from form_state
    // 3. Load the field config
    // 4. Read allowed_identifier_types setting
    // 5. Load plugin manager and get labels

    // For now, return all available types from plugin manager.
    if (\Drupal::hasService('plugin.manager.typed_identifier.identifier_type')) {
      $plugin_manager = \Drupal::service('plugin.manager.typed_identifier.identifier_type');
      $definitions = $plugin_manager->getDefinitions();

      $itemtypes = [];
      foreach ($definitions as $id => $definition) {
        $itemtypes[$id] = [
          'id' => $id,
          'label' => $definition['label'] ?? $id,
        ];
      }

      return $itemtypes;
    }

    return [];
  }

}
