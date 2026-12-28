<?php

declare(strict_types=1);

namespace Drupal\yse_uuidv5_seeded_presave\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint as ConstraintAttribute;
use Symfony\Component\Validator\Constraint;

/**
 * Checks that the UUID made from the seed of new content is not in use.
 */
#[ConstraintAttribute(
  id: 'YseUniqueSeededUuid',
  label: new TranslatableMarkup('Unique seeded UUID', options: ['context' => 'Validation']),
  type: ['entity:node'],
)]
class UniqueSeededUuid extends Constraint {

  /**
   * The message if other content has the UUID.
   *
   * @var string
   */
  public $message = 'The value %seed was already used to create other content (ID @id), so this content can not get its own UUID. Use another value, or edit the other content.';

}
