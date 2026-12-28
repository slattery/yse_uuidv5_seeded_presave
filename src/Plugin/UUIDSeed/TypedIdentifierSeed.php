<?php

namespace Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed;

use Drupal\Component\Plugin\PluginManagerInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Plugin\PluginBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\yse_uuidv5_seeded_presave\Attribute\UUIDSeed;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Uses one identifier of a Typed Identifier field as the seed.
 *
 * The weights of the identifier types decide which one. The type itself is not
 * part of the seed.
 */
#[UUIDSeed(
  id: 'typed_identifier',
  label: new TranslatableMarkup('Typed Identifier Seed'),
  field_types: ['typed_identifier'],
)]
class TypedIdentifierSeed extends PluginBase implements UUIDSeedInterface, ContainerFactoryPluginInterface {

  /**
   * Constructs a TypedIdentifierSeed object.
   *
   * @param array $configuration
   *   The settings.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin definition.
   * @param \Drupal\Component\Plugin\PluginManagerInterface|null $identifierTypeManager
   *   The identifier types, or NULL if Typed Identifier is not installed.
   */
  final public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected ?PluginManagerInterface $identifierTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('plugin.manager.typed_identifier.identifier_type', ContainerInterface::NULL_ON_INVALID_REFERENCE),
    );
  }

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

    $enabled_itemtypes = $this->getItemtypes();

    if (empty($enabled_itemtypes)) {
      $form['warning'] = [
        '#markup' => '<div class="messages messages--warning">' .
          $this->t('No identifier types are available. Install the Typed Identifier module first.') .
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

    $itemtype_weights = [];
    if (isset($values['itemtype_weights'])) {
      foreach ($values['itemtype_weights'] as $itemtype_id => $row) {
        $itemtype_weights[$itemtype_id] = $row['weight'];
      }
    }

    $this->configuration['itemtype_weights'] = $itemtype_weights;
    $this->configuration['exclude_generic'] = !empty($values['exclude_generic']);
  }

  /**
   * {@inheritdoc}
   */
  public function getSeed(EntityInterface $entity, string $field_name): ?string {
    if (!$entity instanceof FieldableEntityInterface || !$entity->hasField($field_name)) {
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
   * Returns all identifier types, also those that the field does not allow.
   *
   * @return array[]
   *   Arrays with the 'id' and 'label', keyed by ID. Empty if the Typed
   *   Identifier module is not installed.
   */
  protected function getItemtypes(): array {
    $itemtypes = [];
    foreach ($this->identifierTypeManager?->getDefinitions() ?? [] as $id => $definition) {
      $itemtypes[$id] = ['id' => $id, 'label' => $definition['label'] ?? $id];
    }
    return $itemtypes;
  }

}
