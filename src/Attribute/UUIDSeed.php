<?php

declare(strict_types=1);

namespace Drupal\yse_uuidv5_seeded_presave\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a seed plugin, which reads the seed of a UUID from a field.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class UUIDSeed extends Plugin {

  /**
   * Constructs a UUIDSeed attribute.
   *
   * @param string $id
   *   The plugin ID.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The human-readable name.
   * @param string[] $field_types
   *   (optional) The field types that the plugin supports, such as "string".
   *   Leave empty to support all field types.
   * @param class-string|null $deriver
   *   (optional) The deriver class.
   */
  public function __construct(
    public readonly string $id,
    public readonly TranslatableMarkup $label,
    public readonly array $field_types = [],
    public readonly ?string $deriver = NULL,
  ) {}

}
