<?php

namespace Drupal\yse_uuidv5_seeded_presave\Annotation;

use Drupal\Component\Annotation\Plugin;

/**
 * Defines a UUIDSeed plugin annotation.
 *
 * @Annotation
 */
class UUIDSeed extends Plugin {

  /**
   * The plugin ID.  Could be expected to mirror field type.
   *
   * @var string
   */
  public $id;

  /**
   * The human-readable label of the plugin.
   *
   * @var \Drupal\Core\Annotation\Translation
   *
   * @ingroup plugin_translatable
   */
  public $label;

  /**
   * Supported field types.
   *
   * Array of field types this plugin supports (e.g., ['string', 'integer']).
   * Empty array means all field types are supported.
   *
   * @var array
   */
  public $field_types = [];

}
