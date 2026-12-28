<?php

declare(strict_types=1);

namespace Drupal\yse_uuidv5_seeded_presave\Exception;

/**
 * Thrown before saving content whose UUID already belongs to other content.
 */
class DuplicateUuidException extends \RuntimeException {}
