<?php

namespace Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;

/**
 * Manager for UUIDSeed plugins.
 *
 * Handles discovery and instantiation of UUIDSeed plugins. Uses annotation-based
 * discovery to find all available seed extraction plugins in the system.
 */
class UUIDSeedManager extends DefaultPluginManager {

  /**
   * Constructs a UUIDSeedManager object.
   *
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler service.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cache_backend
   *   The cache backend service.
   */
  public function __construct(
    ModuleHandlerInterface $module_handler,
    CacheBackendInterface $cache_backend
  ) {
    parent::__construct(
      'Plugin/UUIDSeed',
      $module_handler,
      'Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed\UUIDSeedInterface',
      'Drupal\yse_uuidv5_seeded_presave\Annotation\UUIDSeed'
    );

    $this->setCacheBackend($cache_backend, 'yse_uuidv5_seeded_presave_uuid_seed_plugins');
  }

  /**
   * Get plugins that support a given field type.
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
