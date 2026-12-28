# YSE UUIDv5 Seeded Service

## Introduction

This module gives new content a UUID that is made from the value of a field,
called the seed. The same content type and seed always give the same UUID, so
the same person or thing has the same UUID on every site and after every
import.

- The settings are separate for each content type.
- The seed can be an identifier, such as an ORCID or NetID, or a plain field.
- Other modules can add plugins that read the seed in another way.

Only new content is changed. Existing content keeps its UUID.

## Requirements

- Drupal 11.5 or later, with the core Field and Node modules
- PHP 8.3 or later
- The `symfony/uid` library, which Composer installs

To use identifiers as seeds, also install
[Typed Identifier](https://github.com/slattery/typed_identifier).

Sites on Drupal 10 should stay on version 0.8.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/yse_uuidv5_seeded_presave:^3.0
drush pm:install yse_uuidv5_seeded_presave
```

When updating from version 0.8, read [CHANGELOG.md](CHANGELOG.md) first.

## Configuration

Edit a content type at *Structure > Content types*, and open *New Node UUIDv5
Assignment*. A new content type must be saved before a field can be selected.

| Setting | What it does |
|---|---|
| Enable | Turns seeds on for this content type |
| UUID seed field | The field with the seed |
| Seed extraction plugin | How the seed is read from the field |

People need the *Administer content types* permission.

### Plugins

- **Typed Identifier Seed** uses one identifier of a Typed Identifier field. Put
  the types in order: the first type that the content has is used. If it has
  several identifiers of that type, the last one is used. The uniqueness scope
  of the field must be *Bundle*. Generic identifiers are left out by default.
- **Default Field Seed** uses the values of a text, whole number or email field,
  joined with hyphens. These fields do not check that their values are unique,
  so choose one that identifies the content.

### Values that were already used

Two nodes can not have the same UUID. If the seed of new content gives a UUID
that another node already has, the new content is not saved:

- Forms and JSON:API show a message with the ID of the other node.
- Migrations mark the row as failed, record the reason and continue with the
  next row. To see them, run `drush migrate:messages (migration)`.
- Other code gets an `EntityStorageException`. Scripts that save many nodes must
  catch it, or they stop at the first duplicate.

This can happen even if the field checks for unique values:

- The UUID never changes after the content is created. If an identifier is
  removed from a node, it stays in use until that node is deleted.
- The type of the identifier is not part of the seed. A NetID and a UPI with the
  same value give the same UUID.

### Good to know

- Content without a seed gets a normal, random UUID, and a warning is logged.
- A UUID that other code sets on new content is replaced, for example by an
  import or JSON:API.
- Every UUID that is made is logged with its seed. If seeds are sensitive, keep
  this in mind for who can read the log.

With the core Help module installed, see also
`/admin/help/yse_uuidv5_seeded_presave`.

## Adding a plugin

Create a class in `src/Plugin/UUIDSeed` of your module that implements
`UUIDSeedInterface`, then clear caches:

```php
<?php

namespace Drupal\my_module\Plugin\UUIDSeed;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\yse_uuidv5_seeded_presave\Attribute\UUIDSeed;
use Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed\DefaultSeed;

/**
 * Uses a text field in lowercase as the seed.
 */
#[UUIDSeed(
  id: 'my_module_lowercase',
  label: new TranslatableMarkup('Lowercase text'),
  field_types: ['string'],
)]
class LowercaseSeed extends DefaultSeed {

  /**
   * {@inheritdoc}
   */
  public function getSeed(EntityInterface $entity, string $field_name): ?string {
    $seed = parent::getSeed($entity, $field_name);
    return $seed === NULL ? NULL : mb_strtolower($seed);
  }

}
```

Leave out `field_types` to support all fields. For plugins with settings, see
`TypedIdentifierSeed`. Its values are in the form state under `yse_uuidv5`,
`plugin_configuration`, `config`.

The UUID is version 5, with the nil UUID as namespace and `(content type):(seed)`
as name.

## Maintainers

- [slattery](https://github.com/slattery)
