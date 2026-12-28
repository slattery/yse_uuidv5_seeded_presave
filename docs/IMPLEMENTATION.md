# YSE UUIDv5 Seeded Service - Implementation Guide (v2.0)

> These are old design notes from November 2025, kept for reference. Parts of
> them are no longer true: there is no event subscriber, and plugins use PHP
> attributes. See [README.md](../README.md) for how the module works now.

**Status**: v2.0 Implementation Complete
**Date**: November 2025
**Version**: 2.0.0-alpha1

## Overview

This document provides technical details about the yse_uuidv5_seeded_presave module v2.0, including the major architectural changes from v1.x, design decisions, file structure, and implementation details.

## Major Changes from v1.x to v2.0

### Configuration Architecture (BREAKING CHANGE)

**v1.x (Global)**: Single global configuration for all bundles
```yaml
# yse_uuidv5_seeded_presave.settings
bundles: [article, page]
field_name: field_external_id
plugin_id: default
```

**v2.0 (Per-Bundle)**: Separate configuration per content type
```yaml
# node.type.article (third_party_settings)
yse_uuidv5_seeded_presave:
  enabled: true
  field_name: field_external_id
  plugin_id: default
  plugin_configuration: []

# node.type.page (third_party_settings)
yse_uuidv5_seeded_presave:
  enabled: false
  field_name: ''
  plugin_id: 'default'
  plugin_configuration: []
```

### UI Migration

**v1.x**: Dedicated admin form at `/admin/config/system/yse-uuidv5-seeded-presave`

**v2.0**: Per-content-type configuration integrated into content type edit forms

### Plugin System Enhancement

**v1.x**: Plugins could only extract seeds (read-only)

**v2.0**: Plugins are now fully configurable:
- Implement `ConfigurableInterface` for state management
- Implement `PluginFormInterface` for configuration forms
- Support per-bundle plugin configuration
- Field type filtering via `field_types` annotation property

### Namespace Change for UUID Generation

**v1.x**: Used site UUID as namespace
```php
$namespace = \Drupal::config('system.site')->get('uuid');
```

**v2.0**: Uses bundle machine name as namespace
```php
$namespace = $bundle; // e.g., 'article', 'page'
```

This ensures consistent, predictable UUIDs per bundle.

## What This Module Does

When a new node is created:

1. Check if the node's bundle has UUIDv5 generation enabled (via third_party_settings)
2. If not enabled, continue normally (no UUID assignment)
3. If enabled:
   - Load the configured seed field and plugin
   - Use the plugin to extract a seed value from the field
   - Generate a UUIDv5 using bundle name as namespace and seed as name
   - Assign the generated UUID to the node
   - Continue with normal save

This ensures deterministic, reproducible UUID generation.

## Architecture Overview

```
Content Type Edit Form
  ↓
hook_form_node_type_form_alter()
  ├─ Read third_party_settings
  ├─ Load available fields via FieldValidationService
  ├─ Load plugins via UUIDSeedManager
  ├─ AJAX for plugin configuration
  └─ Submit: Save third_party_settings

Node Save Event
  ↓
EntityPresaveEvent (PRE_SAVE)
  ↓
NodeUuidSubscriber::onEntityPresave()
  ├─ Check if bundle enabled via third_party_settings
  ├─ Load configured plugin
  ├─ Get seed value from plugin
  ├─ Generate UUIDv5 (namespace = bundle, name = seed)
  └─ Set UUID on entity
```

## File Structure

```
yse_uuidv5_seeded_presave/
├── README.md (user-facing documentation)
├── IMPLEMENTATION.md (this file)
├── CHANGELOG.md (version history)
├── composer.json (dependencies)
├── yse_uuidv5_seeded_presave.info.yml (module metadata)
├── yse_uuidv5_seeded_presave.module (form hooks)
├── yse_uuidv5_seeded_presave.services.yml (service definitions)
├── yse_uuidv5_seeded_presave.install (update hooks)
├── config/
│   └── schema/
│       └── yse_uuidv5_seeded_presave.schema.yml (per-bundle config schema)
└── src/
    ├── Annotation/
    │   └── UUIDSeed.php (plugin annotation with field_types)
    ├── EventSubscriber/
    │   └── NodeUuidSubscriber.php (presave event listener)
    ├── Service/
    │   └── FieldValidationService.php (field validation logic)
    └── Plugin/
        └── UUIDSeed/
            ├── UUIDSeedInterface.php (plugin interface - now configurable)
            ├── UUIDSeedManager.php (plugin discovery + field type filtering)
            ├── DefaultSeed.php (default plugin with config support)
            └── TypedIdentifierSeed.php (typed_identifier plugin with itemtype weights)
```

## Key Components

### 1. Form Alter Hook (yse_uuidv5_seeded_presave.module)

**Responsibility**: Add UUIDv5 configuration to content type forms

**Key Functions**:
- `yse_uuidv5_seeded_presave_form_node_type_form_alter()` - Adds section to content type form
- `yse_uuidv5_seeded_presave_plugin_config_ajax()` - AJAX callback for plugin configuration reload
- `yse_uuidv5_seeded_presave_node_type_form_validate()` - Validates field and plugin configuration
- `yse_uuidv5_seeded_presave_node_type_form_submit()` - Saves configuration to third_party_settings

**How it works**:
1. Checks if form is for node_type entity
2. Gets current settings from `third_party_settings` via `getThirdPartySetting()`
3. Uses `FieldValidationService` to load eligible fields
4. Uses `UUIDSeedManager` to load available plugins
5. Creates AJAX-enabled form for plugin selection
6. On validation: checks field exists, validates uniqueness, validates plugin config
7. On submit: saves all settings back to `third_party_settings` via `setThirdPartySetting()`

### 2. Event Subscriber (src/EventSubscriber/NodeUuidSubscriber.php)

**Responsibility**: Generate and assign UUIDs during node presave

**Constructor dependencies**:
- `EntityTypeManagerInterface` - Load node type config
- `UUIDSeedManager` - Instantiate configured plugin
- `LoggerChannelFactoryInterface` - Log errors and warnings

**Execution flow**:
1. Intercepts `EntityTypeEvents::PRE_SAVE` events
2. Returns early if not a new node or not a node entity
3. Loads node type and checks if UUIDv5 generation is enabled
4. Gets configuration (field_name, plugin_id, plugin_configuration) from third_party_settings
5. Creates plugin instance with configuration
6. Calls `plugin->getSeed()` to extract seed value
7. Generates UUIDv5 using bundle name as namespace
8. Sets UUID on entity
9. Logs warnings/errors for debugging

**Logging**:
- **Warning**: When enabled but configuration incomplete
- **Error**: When plugin creation fails with exception message
- **Warning**: When no seed value found (graceful degradation)

### 3. Field Validation Service (src/Service/FieldValidationService.php)

**Responsibility**: Validate fields can be used as UUID seeds

**Public methods**:
- `validateField()` - Main validation method, returns array with `valid` and `errors` keys
- `getAvailableFields()` - Get list of eligible fields for a bundle

**Validation rules**:
1. Field storage must exist
2. Field must be attached to the bundle
3. Field must have uniqueness constraints:
   - `typed_identifier` with `uniqueness_scope = bundle`
   - OR field_validation rule with unique+bundle scope (TODO)

**Fields excluded**:
- Base fields (nid, uuid, etc.)

### 4. Plugin System

#### Plugin Interface (src/Plugin/UUIDSeed/UUIDSeedInterface.php)

Now extends both `ConfigurableInterface` and `PluginFormInterface`:

```php
interface UUIDSeedInterface extends ConfigurableInterface, PluginFormInterface {
  public function getSeed(EntityInterface $entity, string $field_name): ?string;
}
```

**Methods from ConfigurableInterface**:
- `getConfiguration()` - Get current plugin configuration
- `setConfiguration(array $configuration)` - Set configuration
- `defaultConfiguration()` - Get default config structure

**Methods from PluginFormInterface**:
- `buildConfigurationForm()` - Build form for plugin configuration
- `validateConfigurationForm()` - Validate submitted form
- `submitConfigurationForm()` - Process submitted form

#### Plugin Manager (src/Plugin/UUIDSeed/UUIDSeedManager.php)

Extended to support field type filtering:

```php
public function getPluginsByFieldType(string $field_type): array
```

This method returns only plugins that support the given field type, allowing automatic plugin suggestion in forms.

#### Default Plugin (src/Plugin/UUIDSeed/DefaultSeed.php)

Implements full configuration interface:

**Field types supported**: string, string_long, text, text_long, integer, email

**Configuration**: No configuration needed (empty form)

**Seed extraction**:
- Checks field exists and has values
- Concatenates all field values with hyphens
- Returns NULL if field empty

#### TypedIdentifier Plugin (src/Plugin/UUIDSeed/TypedIdentifierSeed.php)

Specialized plugin for `typed_identifier` fields:

**Field types**: typed_identifier only

**Configuration options**:
- `itemtype_weights` - Weight/priority for each itemtype
- `exclude_generic` - Whether to skip 'generic' itemtype

**Seed extraction**:
1. Gets all typed_identifier values from field
2. Filters by `exclude_generic` setting
3. Sorts by configured weights
4. Returns first (highest priority) itemvalue

**Configuration form**:
- Table with draggable rows for weight ordering
- Checkbox to exclude generic type
- AJAX-updated when plugin selected

#### Plugin Annotation (src/Annotation/UUIDSeed.php)

Now includes `field_types` property:

```php
/**
 * @UUIDSeed(
 *   id = "default",
 *   label = @Translation("Default Field Seed"),
 *   field_types = {"string", "string_long", "text"}
 * )
 */
```

Empty array means supports all field types.

### 5. Configuration Schema (config/schema/yse_uuidv5_seeded_presave.schema.yml)

Defines third_party_settings structure for all node types:

```yaml
node.type.*.third_party.yse_uuidv5_seeded_presave:
  type: mapping
  mapping:
    enabled:
      type: boolean
    field_name:
      type: string
    plugin_id:
      type: string
    plugin_configuration:
      type: sequence
      sequence:
        type: ignore
```

### 6. Install/Update Hooks (yse_uuidv5_seeded_presave.install)

**Migration function**: `yse_uuidv5_seeded_presave_update_10001()`

Migrates v1.x global config to v2.0 per-bundle config:

1. Loads old global settings if they exist
2. Iterates through configured bundles
3. Loads each NodeType entity
4. Calls `setThirdPartySetting()` with migrated data
5. Deletes old global config
6. Returns status message

This ensures zero downtime upgrades.

### 7. Service Registration (yse_uuidv5_seeded_presave.services.yml)

Three services registered:

```yaml
yse_uuidv5_seeded_presave.field_validation:
  class: FieldValidationService
  arguments: [entity_type.manager, module_handler]

yse_uuidv5_seeded_presave.node_uuid_subscriber:
  class: NodeUuidSubscriber
  arguments: [entity_type.manager, plugin.manager.uuid_seed, logger.factory]
  tags: [event_subscriber]

plugin.manager.yse_uuidv5_seeded_presave_uuid_seed:
  class: UUIDSeedManager
  arguments: [module_handler, cache.discovery]
  tags: [default_plugin_manager]
```

## UUID Generation Details

### Deterministic UUID v5

Uses `Symfony\Component\Uid\UuidV5`:

**Formula**:
```
namespace = bundle machine name
name = seed value from field
uuid = hash(namespace + name)
```

**Example**:
```
Bundle: article
Seed: external-id-12345
Namespace: article
UUID v5 = hash("article" + "external-id-12345")
```

**Determinism guarantee**:
- Same seed in same bundle → always same UUID
- Different seed → different UUID
- Different bundle → different UUID (even with same seed)

### Why Bundle as Namespace?

v1.x used site UUID. v2.0 uses bundle name for:
1. **Predictability**: Bundle name is constant, site UUID might change
2. **Consistency**: Same seed produces same UUID across environments
3. **Semantics**: UUID reflects the entity type it identifies

## Security Considerations

1. **Configuration access**: Controlled by `administer node types` permission
2. **No sensitive data**: Module doesn't expose field values or UUIDs beyond normal operation
3. **Plugin validation**: All plugins must implement typed interface (type-safe)
4. **Field selection**: Only fields with uniqueness constraints are selectable
5. **Logging**: Errors logged, not exposed to users

## Performance

### Event Subscriber Impact

Subscriber runs on **every entity presave**:

```php
// Early exits minimize overhead
if ($entity->getEntityTypeId() !== 'node' || !$entity->isNew()) {
  return;
}
$enabled = $node_type->getThirdPartySetting(...);
if (!$enabled) return;
```

**Performance**: ~2-3ms per new node with UUID generation

### Caching

- **Plugin discovery**: Cached in `yse_uuidv5_seeded_presave_uuid_seed_plugins`
- **Configuration**: Cached by Drupal's config system
- **Node type**: Cached by entity system

Clear caches after adding plugins: `drush cache:rebuild`

## Testing Checklist

### Installation
- [ ] Enable module: `drush en yse_uuidv5_seeded_presave`
- [ ] Clear caches: `drush cache:rebuild`
- [ ] Verify enabled: `drush pm:list | grep yse_uuidv5`

### Configuration
- [ ] Open content type edit form
- [ ] See "New Node UUIDv5 Assignment" section
- [ ] Enable UUID generation checkbox
- [ ] Select eligible field (with uniqueness constraint)
- [ ] Select plugin (Default or TypedIdentifier)
- [ ] Save form

### Functionality
- [ ] Create new node with seed field filled
- [ ] Verify node has UUID assigned
- [ ] Create another node with same seed
- [ ] Verify both have identical UUIDs
- [ ] Create node without seed value
- [ ] Verify default UUID assigned and warning logged
- [ ] Create node of different bundle
- [ ] Verify UUID generation respects per-bundle config

### Migration (for v1.x upgrades)
- [ ] Run `drush updb`
- [ ] Check migration message
- [ ] Verify each content type has settings configured
- [ ] Test UUID generation still works

### TypedIdentifier Plugin
- [ ] Configure content type with typed_identifier field
- [ ] Select TypedIdentifier plugin
- [ ] Set itemtype weights
- [ ] Create node with multiple identifiers
- [ ] Verify correct one used as seed (by weight)

## Known Limitations

1. **Node-only**: Currently only supports nodes
2. **Per-bundle**: No support for different fields per bundle (single field per bundle)
3. **No historical**: Doesn't generate UUIDs for existing nodes
4. **field_validation integration**: Not yet implemented (TODO)

## Extending the Module

### Creating Custom Plugins

1. Create `src/Plugin/UUIDSeed/MyCustomSeed.php`
2. Extend `PluginBase` and implement `UUIDSeedInterface`
3. Add `@UUIDSeed` annotation with unique `id` and `field_types`
4. Implement required methods
5. Clear caches: `drush cache:rebuild`
6. Plugin appears in content type form

### Example Custom Plugin

See README.md for complete example.

## Dependencies

**Drupal Core**:
- system, node, field, config, entity

**Composer**:
- symfony/uid: ^6.0

**No contrib dependencies**

## Version History

- **2.0.0-alpha1** (November 2025)
  - Per-bundle configuration via third_party_settings
  - Configurable plugins with form support
  - TypedIdentifier plugin with weighted itemtypes
  - Field validation service
  - Migration hook from v1.x
  - Enhanced logging

- **1.0.0-alpha1** (October 2024)
  - Global configuration
  - Basic plugin system
  - Default seed extraction plugin
  - Admin form UI

## Support

1. Check README.md for user documentation
2. Review CHANGELOG.md for version-specific changes
3. Check module logs: `drush watchdog:show --type=yse_uuidv5_seeded_presave`
4. Review troubleshooting in README.md
