<?php

namespace Drupal\yse_uuidv5_seeded_presave\EventSubscriber;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed\UUIDSeedManager;
use Drupal\Core\Entity\EntityTypeEvents;
use Drupal\Core\Entity\Event\EntityPresaveEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Uid\UuidV5;

/**
 * Event subscriber for automatically generating UUIDv5 on node creation.
 *
 * Listens to EntityPresaveEvent and generates UUIDs for nodes using a
 * configurable field as the seed. Configuration is per-bundle via third_party_settings.
 * The seed extraction is handled by configurable plugins.
 */
class NodeUuidSubscriber implements EventSubscriberInterface {

  /**
   * Constructs a NodeUuidSubscriber object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed\UUIDSeedManager $pluginManager
   *   The UUIDSeed plugin manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger factory.
   */
  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected UUIDSeedManager $pluginManager,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      EntityTypeEvents::PRE_SAVE => ['onEntityPresave', 0],
    ];
  }

  /**
   * Responds to entity presave event.
   *
   * Generates and assigns a UUIDv5 to the entity if it is new and the bundle
   * has UUIDv5 generation enabled via third_party_settings.
   *
   * @param \Drupal\Core\Entity\Event\EntityPresaveEvent $event
   *   The presave event.
   */
  public function onEntityPresave(EntityPresaveEvent $event): void {
    $entity = $event->getEntity();

    // Only process nodes that are new.
    if ($entity->getEntityTypeId() !== 'node' || !$entity->isNew()) {
      return;
    }

    // Get bundle configuration.
    $bundle = $entity->bundle();
    $node_type = $this->entityTypeManager->getStorage('node_type')->load($bundle);

    if (!$node_type) {
      return;
    }

    // Check if UUIDv5 is enabled for this bundle.
    $enabled = $node_type->getThirdPartySetting('yse_uuidv5_seeded_presave', 'enabled', FALSE);
    if (!$enabled) {
      return;
    }

    // Get configuration.
    $field_name = $node_type->getThirdPartySetting('yse_uuidv5_seeded_presave', 'field_name', '');
    $plugin_id = $node_type->getThirdPartySetting('yse_uuidv5_seeded_presave', 'plugin_id', 'default');
    $plugin_configuration = $node_type->getThirdPartySetting('yse_uuidv5_seeded_presave', 'plugin_configuration', []);

    if (empty($field_name) || empty($plugin_id)) {
      $this->loggerFactory->get('yse_uuidv5_seeded_presave')->warning(
        'UUIDv5 enabled for bundle @bundle but configuration incomplete.',
        ['@bundle' => $bundle]
      );
      return;
    }

    // Get the seed value using the configured plugin.
    try {
      $plugin = $this->pluginManager->createInstance($plugin_id, $plugin_configuration);
      $seed_value = $plugin->getSeed($entity, $field_name);
    } catch (\Exception $e) {
      $this->loggerFactory->get('yse_uuidv5_seeded_presave')->error(
        'Failed to create plugin @plugin: @message',
        [
          '@plugin' => $plugin_id,
          '@message' => $e->getMessage(),
        ]
      );
      return;
    }

    if (!$seed_value) {
      $this->loggerFactory->get('yse_uuidv5_seeded_presave')->warning(
        'No seed value found for @bundle. Using default UUID generation.',
        ['@bundle' => $bundle]
      );
      // Allow default UUID generation to occur.
      return;
    }

    // Generate UUIDv5 using the bundle as namespace.
    $namespace = $bundle;
    $uuid = UuidV5::fromString($namespace)->fromString($seed_value)->toRfc4122();
    $entity->set('uuid', $uuid);
  }

}
