# YSE UUIDv5 Seeded Service

A Drupal 10/11 module that automatically assigns UUIDv5 identifiers to nodes on creation, using field values as seed data.

## Features

- **Automatic UUID Generation**: Assigns UUIDv5 to nodes when they are created
- **Per-Bundle Configuration**: Configure UUID generation separately for each content type
- **Configurable Field-Based Seeds**: Use any field on your node as the UUID seed value
- **Plugin-Based Architecture**: Extensible seed extraction with support for custom plugins
- **Plugin Configuration**: Some plugins support additional configuration (e.g., weighted itemtype selection)
- **Field Validation**: Automatic validation of field uniqueness constraints
- **Symfony UID Support**: Uses `symfony/uid` for modern UUID v5 generation

## Installation

1. Place this module in your `modules` directory (e.g., `modules/custom/yse_uuidv5_seeded_presave`)
2. Install dependencies: `composer require symfony/uid`
3. Enable the module: `drush en yse_uuidv5_seeded_presave`
4. For upgrades from v1.x: Run `drush updb` to migrate configuration

## Configuration

Configuration for UUID generation is managed **per content type** on the content type edit form.

### Configuring UUID Generation for a Content Type

1. Navigate to **Structure > Content Types > [Your Content Type]**
2. Look for the **"New Node UUIDv5 Assignment"** section in the additional settings
3. Configure the following:

#### Enable UUID Generation
Checkbox to enable/disable automatic UUID generation for this content type.

#### UUID Seed Field
Select which field to use as the UUID seed value. Only fields with proven uniqueness constraints are available:
- **typed_identifier** field with bundle-scoped uniqueness
- Fields with bundle-scoped uniqueness validation rules (via field_validation module)

#### Seed Extraction Plugin
Choose the plugin that extracts the seed value:
- **Default Field Seed** - Concatenates all field values with hyphens (works with single and multi-value fields)
- **Typed Identifier Seed** - For `typed_identifier` fields, supports weighted itemtype priority

#### Plugin Configuration
Some plugins provide additional configuration options (e.g., weight ordering for itemtypes). These appear dynamically based on the selected plugin.

## How It Works

1. When a new node is created matching a bundle with UUIDv5 generation enabled
2. The configured seed extraction plugin extracts a value from the specified field
3. A UUIDv5 is generated using:
   - **Namespace**: The bundle machine name (e.g., `article`, `page`)
   - **Name**: The seed value from the field
4. The generated UUID is assigned to the node before it is saved

### UUID Generation Example

If the bundle is `article` and the seed value is `external-id-12345`, the module generates a deterministic UUID v5 from this combination. Any node in the `article` bundle with the same seed value will always have the same UUID.

## Plugin Development

You can create custom seed extraction plugins by implementing the `@UUIDSeed` annotation and the `UUIDSeedInterface`.

### Example Custom Plugin with Configuration

```php
<?php

namespace Drupal\my_module\Plugin\UUIDSeed;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\PluginBase;
use Drupal\yse_uuidv5_seeded_presave\Annotation\UUIDSeed;
use Drupal\yse_uuidv5_seeded_presave\Plugin\UUIDSeed\UUIDSeedInterface;

/**
 * Custom seed extraction plugin.
 *
 * @UUIDSeed(
 *   id = "custom_seed",
 *   label = @Translation("Custom Seed Extraction"),
 *   field_types = {"string", "string_long"}
 * )
 */
class CustomSeed extends PluginBase implements UUIDSeedInterface {

  /**
   * {@inheritdoc}
   */
  public function getConfiguration() {
    return $this->configuration;
  }

  /**
   * {@inheritdoc}
   */
  public function setConfiguration(array $configuration) {
    $this->configuration = $configuration + $this->defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return ['prefix' => ''];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['prefix'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Seed prefix'),
      '#default_value' => $this->configuration['prefix'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {}

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    $this->configuration['prefix'] = $form_state->getValue(['yse_uuidv5', 'plugin_configuration', 'config', 'prefix']);
  }

  /**
   * {@inheritdoc}
   */
  public function getSeed(EntityInterface $entity, string $field_name): ?string {
    if (!$entity->hasField($field_name) || $entity->get($field_name)->isEmpty()) {
      return NULL;
    }
    $value = $entity->get($field_name)->value;
    return $this->configuration['prefix'] ? $this->configuration['prefix'] . '-' . $value : $value;
  }
}
```

**Key points:**
- Place this file at `src/Plugin/UUIDSeed/CustomSeed.php` in your module
- Must implement both `UUIDSeedInterface` and `PluginBase`
- Add `field_types` annotation to limit which field types work with this plugin
- Configuration methods are used when plugin settings are saved from the admin form
- After adding the plugin, clear caches: `drush cache:rebuild`

## Architecture

### Components

- **Event Subscriber** (`NodeUuidSubscriber`) - Listens to entity presave events and assigns UUIDs
- **Plugin Manager** (`UUIDSeedManager`) - Discovers and manages seed extraction plugins
- **Plugin Interface** (`UUIDSeedInterface`) - Contract for seed extraction plugins (now configurable)
- **Default Plugin** (`DefaultSeed`) - Built-in plugin for basic field extraction
- **TypedIdentifier Plugin** (`TypedIdentifierSeed`) - Plugin for typed_identifier fields with weighted itemtypes
- **Field Validation Service** (`FieldValidationService`) - Validates field uniqueness constraints
- **Form Hooks** - Per-bundle configuration added to content type edit forms
- **Configuration** - Per-bundle third_party_settings (no longer global)

## Requirements

- PHP 8.3+
- Drupal 10 or 11
- `symfony/uid` package (installed via composer)

## Troubleshooting

### No UUID assigned to new nodes

1. Verify the module is enabled: `drush pm:list | grep yse_uuidv5_seeded_presave`
2. Check configuration: Visit the content type edit form and enable UUID generation in the "New Node UUIDv5 Assignment" section
3. Verify the field exists and is selected: The field selector shows only eligible fields
4. Check the field has a value when the node is created
5. Look at Drupal logs for any errors: `drush watchdog:show --type=yse_uuidv5_seeded_presave --count=20`

### UUID generation failing

- Ensure `symfony/uid` is installed: `composer show symfony/uid`
- Verify the seed extraction plugin is available in the content type form
- Check logs for plugin instantiation errors
- Clear caches to refresh plugin discovery: `drush cache:rebuild`

### v1.x to v2.0 Migration Issues

After upgrading from v1.x, run the update hook:
```bash
drush updb
```

This automatically migrates global configuration to per-bundle settings. Verify settings were migrated correctly on each content type's edit form.

## Configuration Storage

- **v2.0**: Per-bundle third_party_settings in node type config (stored in `node.type.*` config entities)
- **v1.x**: Global settings in `yse_uuidv5_seeded_presave.settings` (deprecated, auto-migrated)

## Services

The following services are registered:

- `yse_uuidv5_seeded_presave.field_validation` - Field validation service
- `yse_uuidv5_seeded_presave.node_uuid_subscriber` - Event subscriber for UUID assignment
- `plugin.manager.yse_uuidv5_seeded_presave_uuid_seed` - Plugin manager for seed extraction

## Permissions

This module uses the following permissions:

- `administer node types` - Required to configure UUID generation per content type (uses core permission)

## API Reference

### Event Hook Integration

This module listens to `Drupal\Core\Entity\EntityTypeEvents::PRE_SAVE` events and operates before nodes are inserted into the database.

### Configuration Keys

```yaml
yse_uuidv5_seeded_presave.settings:
  bundles: []          # Array of node bundle machine names
  field_name: ''       # Machine name of the field to use as seed
  plugin_id: 'default' # ID of the seed extraction plugin
```

## Next Steps

1. Read **[IMPLEMENTATION.md](IMPLEMENTATION.md)** for detailed technical architecture and troubleshooting
2. For custom development, see the plugin example above
3. For configuration details, visit the admin settings page

## Support

For issues or questions:

1. Check the admin settings page to verify configuration
2. Review logs: `drush watchdog:show --type=yse_uuidv5_seeded_presave`
3. Consult [IMPLEMENTATION.md](IMPLEMENTATION.md) for technical details
