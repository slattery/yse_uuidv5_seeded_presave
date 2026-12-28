<?php

namespace Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\yse_uuidv5_seeded_presave\Attribute\UUIDSeed;

/**
 * Manager for UUIDSeed plugins.
 *
 * @method \Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed\UUIDSeedInterface createInstance($plugin_id, array $configuration = [])
 */
class UUIDSeedManager extends DefaultPluginManager {

  /**
   * Constructs a UUIDSeedManager object.
   *
   * @param \Traversable $namespaces
   *   An object that implements \Traversable which contains the root paths
   *   keyed by the corresponding namespace to look for plugin implementations.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache_backend
   *   Cache backend instance to use.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler to invoke the alter hook with.
   */
  public function __construct(\Traversable $namespaces, CacheBackendInterface $cache_backend, ModuleHandlerInterface $module_handler) {
    parent::__construct(
      'Plugin/UUIDSeed',
      $namespaces,
      $module_handler,
      UUIDSeedInterface::class,
      UUIDSeed::class,
      // For plugins in other modules that still use annotations.
      'Drupal\yse_uuidv5_seeded_presave\Annotation\UUIDSeed',
    );

    $this->setCacheBackend($cache_backend, 'yse_uuidv5_seeded_presave_uuid_seed_plugins');
  }

  /**
   * Returns the plugins that support a given field type.
   *
   * @param string $field_type
   *   The field type (e.g., 'string', 'typed_identifier').
   *
   * @return array
   *   Array of plugin definitions that support this field type.
   */
  public function getPluginsByFieldType(string $field_type): array {
    $plugins = [];
    foreach ($this->getDefinitions() as $plugin_id => $definition) {
      $supported_types = $definition['field_types'] ?? [];
      if (empty($supported_types) || in_array($field_type, $supported_types, TRUE)) {
        $plugins[$plugin_id] = $definition;
      }
    }
    return $plugins;
  }

}
