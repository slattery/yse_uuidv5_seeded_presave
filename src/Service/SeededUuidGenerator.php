<?php

declare(strict_types=1);

namespace Drupal\yse_uuidv5_seeded_presave\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\NodeInterface;
use Drupal\node\NodeTypeInterface;
use Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed\UUIDSeedManager;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

/**
 * Makes UUIDs for content from the value of a field.
 */
class SeededUuidGenerator {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'plugin.manager.yse_uuidv5_seeded_presave_uuid_seed')]
    protected UUIDSeedManager $seedManager,
    #[Autowire(service: 'logger.channel.yse_uuidv5_seeded_presave')]
    protected LoggerInterface $logger,
  ) {}

  /**
   * Returns the settings of a content type.
   *
   * @param string $bundle
   *   The content type.
   *
   * @return array|null
   *   An array with field_name, plugin_id and plugin_configuration, or NULL if
   *   this content type gets normal UUIDs.
   */
  public function getSettings(string $bundle): ?array {
    $type = $this->entityTypeManager->getStorage('node_type')->load($bundle);
    if (!$type instanceof NodeTypeInterface) {
      return NULL;
    }
    $settings = $type->getThirdPartySettings('yse_uuidv5_seeded_presave');
    if (empty($settings['enabled'])) {
      return NULL;
    }
    return $settings + [
      'field_name' => '',
      'plugin_id' => 'default',
      'plugin_configuration' => [],
    ];
  }

  /**
   * Returns the seed of a node.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node, with its field values as they are stored.
   *
   * @return string|null
   *   The seed, or NULL if the node gets a normal UUID. The reason is logged,
   *   unless seeds are not enabled for the content type.
   */
  public function getSeed(NodeInterface $node): ?string {
    $settings = $this->getSettings($node->bundle());
    if ($settings === NULL) {
      return NULL;
    }
    if (empty($settings['field_name']) || empty($settings['plugin_id'])) {
      $this->logger->warning('UUIDv5 enabled for bundle @bundle but configuration incomplete.', [
        '@bundle' => $node->bundle(),
      ]);
      return NULL;
    }
    try {
      $seed = $this->seedManager
        ->createInstance($settings['plugin_id'], $settings['plugin_configuration'])
        ->getSeed($node, $settings['field_name']);
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to get a seed with plugin @plugin: @message', [
        '@plugin' => $settings['plugin_id'],
        '@message' => $e->getMessage(),
      ]);
      return NULL;
    }
    if ($seed === NULL || $seed === '') {
      $this->logger->warning('No seed value found for @bundle. Using default UUID generation.', [
        '@bundle' => $node->bundle(),
      ]);
      return NULL;
    }
    return $seed;
  }

  /**
   * Makes the UUID for a seed.
   *
   * Changing this gives the same content another UUID than on other sites.
   *
   * @param string $bundle
   *   The content type.
   * @param string $seed
   *   The seed.
   *
   * @return string
   *   The UUID. It is always the same for the same content type and seed.
   */
  public function createUuid(string $bundle, string $seed): string {
    $namespace = Uuid::fromString('00000000-0000-0000-0000-000000000000');
    return Uuid::v5($namespace, "$bundle:$seed")->toRfc4122();
  }

  /**
   * Finds the node that has a UUID.
   *
   * @param string $uuid
   *   The UUID.
   *
   * @return int|null
   *   The ID of the node, even if the user may not view it, or NULL.
   */
  public function findNode(string $uuid): ?int {
    $ids = $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(FALSE)
      ->condition('uuid', $uuid)
      ->range(0, 1)
      ->execute();
    return $ids ? (int) reset($ids) : NULL;
  }

}
