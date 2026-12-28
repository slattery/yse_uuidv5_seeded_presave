<?php

declare(strict_types=1);

namespace Drupal\yse_uuidv5_seeded_presave\Plugin\Validation\Constraint;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\node\NodeInterface;
use Drupal\yse_uuidv5_seeded_presave\Service\SeededUuidGenerator;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * Validates the UniqueSeededUuid constraint.
 */
class UniqueSeededUuidValidator extends ConstraintValidator implements ContainerInjectionInterface {

  use AutowireTrait;

  public function __construct(
    protected SeededUuidGenerator $generator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    if (!$constraint instanceof UniqueSeededUuid) {
      throw new UnexpectedTypeException($constraint, UniqueSeededUuid::class);
    }
    if (!$value instanceof NodeInterface || !$value->isNew()) {
      return;
    }
    $field_name = $this->generator->getSettings($value->bundle())['field_name'] ?? '';
    if (!$field_name || !$value->hasField($field_name) || $value->get($field_name)->isEmpty()) {
      return;
    }

    // Fields can change their values when they are saved. Typed identifiers,
    // for example, turn web addresses into identifiers.
    $node = clone $value;
    $node->get($field_name)->preSave();
    $seed = $this->generator->getSeed($node);
    if ($seed === NULL) {
      return;
    }
    $id = $this->generator->findNode($this->generator->createUuid($node->bundle(), $seed));
    if ($id !== NULL) {
      $this->context->buildViolation($constraint->message, ['%seed' => $seed, '@id' => $id])
        ->atPath($field_name)
        ->addViolation();
    }
  }

}
