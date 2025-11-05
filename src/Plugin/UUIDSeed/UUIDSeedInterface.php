<?php

namespace Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed;

use Drupal\Component\Plugin\ConfigurableInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Plugin\PluginFormInterface;

/**
 * Interface for UUIDSeed plugins.
 *
 * Plugins implementing this interface extract seed values from entity fields.
 * These seed values are used to generate UUIDv5 identifiers. Plugins are now
 * configurable and can provide configuration forms.
 */
interface UUIDSeedInterface extends ConfigurableInterface, PluginFormInterface {

  /**
   * Extract a seed value from an entity field.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity to extract the seed from.
   * @param string $field_name
   *   The name of the field to extract the seed from.
   *
   * @return string|null
   *   The seed value, or NULL if no seed could be extracted.
   */
  public function getSeed(EntityInterface $entity, string $field_name): ?string;

}
