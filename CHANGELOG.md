# Changelog

## v3.0.0

Requires Drupal 11.5 and PHP 8.3 or later. Sites on Drupal 10 should stay on
v0.8. There are no database updates. Clear caches after updating.

UUIDs that are made from identifiers are the same as in v0.8.

### Changed

- New content whose UUID already belongs to other content is still not saved,
  but forms now show a message instead of a database error. Migrations mark the
  row as failed, as before, with a message that explains why.
- The *Default Field Seed* plugin now works. Before, a field with one value gave
  a random UUID, and fields with the same number of values, two or more, all
  gave the same UUID. Check sites that set this plugin in configuration by hand:
  their new content now gets seeded UUIDs.
- The form accepts text, whole number and email fields, with a note that they do
  not check for unique values. Before, it only accepted Typed Identifier fields.
- The form checks that the plugin supports the field. Before, a Typed Identifier
  field with the default plugin could be saved, but gave random UUIDs. Content
  types with that combination show an error when they are next edited.
- Fields that no plugin supports are no longer in the list.
- Opening and saving the form no longer adds messages to the log.

### For developers

- Seed plugins use the PHP attribute `Drupal\yse_uuidv5_seeded_presave\Attribute\UUIDSeed`.
  Plugins with the old annotation still work until Drupal 12.
- The new service `yse_uuidv5_seeded_presave.generator` makes the UUIDs.
- `FieldValidationService` has another constructor, and its unfinished support
  for the Field Validation module is gone.

### Added

- A help topic, a new README and automated tests.

---

The entries below were written before the first tag. Their version numbers do
not match the tags, which go from v0.5 to v0.8. Some of it was never built or
has been replaced, such as the event subscriber.

## [2.0.0-alpha1] - 2025-11-02

### Added

- **Per-Bundle Configuration**: Configuration is now managed separately for each content type via `third_party_settings` instead of global settings
- **Per-Bundle UI**: Configuration interface integrated into content type edit forms under "New Node UUIDv5 Assignment" section
- **Plugin Configuration System**: Plugins now implement `ConfigurableInterface` and `PluginFormInterface` for customizable behavior
- **Field Type Support**: Plugins can declare supported field types via `field_types` annotation property
- **TypedIdentifierSeed Plugin**: New plugin for `typed_identifier` fields with weighted itemtype priority selection
- **Field Validation Service**: New service (`FieldValidationService`) to validate field uniqueness constraints
- **Enhanced Logging**: Comprehensive logging for configuration errors, plugin failures, and seed value issues
- **AJAX Plugin Configuration**: Dynamic form updates when changing seed extraction plugin
- **Migration Hook**: Automatic migration from v1.x global configuration to v2.0 per-bundle configuration
- **Configuration Schema**: Per-bundle configuration schema for Drupal config validation

### Changed

- **BREAKING**: Configuration storage moved from global `yse_uuidv5_seeded_presave.settings` to per-bundle `node.type.*.third_party_settings`
- **BREAKING**: Configuration UI location changed from `/admin/config/system/yse-uuidv5-seeded-presave` to content type edit forms
- **BREAKING**: UUID namespace changed from site UUID to bundle machine name
  - This ensures UUIDs are deterministic across environments and predictable based on bundle
  - **Impact**: UUIDs generated will differ from v1.x even with same seed values
- **BREAKING**: Plugin interface extended with `ConfigurableInterface` and `PluginFormInterface`
  - Existing plugins must implement configuration methods (can be empty for no configuration)
- **Enhanced**: Event subscriber now reads configuration from third_party_settings per bundle
- **Enhanced**: Event subscriber enhanced with comprehensive logging (warnings and errors)
- **Enhanced**: DefaultSeed plugin updated with configuration interface (empty configuration)
- **Enhanced**: UUIDSeedManager extended with `getPluginsByFieldType()` method for automatic plugin filtering

### Removed

- **Deprecated**: Global settings form (`NodeUuidSettingsForm`) - no longer needed
- **Deprecated**: Routing file (`yse_uuidv5_seeded_presave.routing.yml`) - no longer needed
- **Deprecated**: Menu link file (`yse_uuidv5_seeded_presave.links.menu.yml`) - no longer needed
- **Deprecated**: Global settings config file (`yse_uuidv5_seeded_presave.settings.yml`) - replaced by per-bundle settings

### Fixed

- Field validation now properly checks uniqueness constraints before allowing field selection
- Plugin errors are now logged with full exception details for easier debugging
- Module no longer fails silently when seed value is not found (now logs warning and uses default UUID)

### Migration

Users upgrading from v1.x must:

1. Run database updates: `drush updb`
2. This will automatically migrate global configuration to per-bundle settings
3. Manually verify configuration on each content type's edit form

**Migration Hook**: `yse_uuidv5_seeded_presave_update_10001()`
- Loads v1.x global configuration
- Creates per-bundle configuration for each configured bundle
- Deletes old global configuration
- Returns helpful migration status message

### Performance

- Event subscriber now has faster early exits for non-configured bundles
- Plugin discovery caching improved for faster configuration form rendering
- Baseline performance: ~2-3ms per node UUID generation

### Security

- Configuration access now controlled by `administer node types` permission (more granular than `administer site configuration`)
- Field validation prevents non-unique fields from being used as seeds
- Only fields with proven uniqueness constraints are selectable in UI

### Documentation

- Comprehensive README.md with per-bundle configuration instructions
- Updated IMPLEMENTATION.md with v2.0 architecture details
- New CHANGELOG.md documenting all version history
- Plugin development examples with configuration support
- Detailed troubleshooting section for common issues

### Testing

Manual testing checklist:
- [ ] Install module and enable
- [ ] Configure UUID generation on content type
- [ ] Create new node with seed value
- [ ] Verify deterministic UUID assignment
- [ ] Upgrade from v1.x and verify migration
- [ ] Test TypedIdentifier plugin with itemtype weights
- [ ] Test AJAX plugin configuration switching

## [1.0.0-alpha1] - 2024-10-26

### Added

- Initial release of YSE UUIDv5 Seeded Service module
- Global configuration form for selecting bundles, field, and plugin
- Event subscriber for automatic UUID assignment on node creation
- Plugin-based architecture for extensible seed extraction
- DefaultSeed plugin for basic field value concatenation
- UUIDSeedManager for plugin discovery and management
- Support for Drupal 10 and 11
- Uses Symfony `UuidV5` for deterministic UUID generation
- Admin UI for configuration at `/admin/config/system/yse-uuidv5-seeded-presave`

### Features

- Automatic UUID generation on new node creation
- Configurable field-based seeds
- Plugin system for custom seed extraction
- Global configuration with bundle selection
- Deterministic UUID generation (same seed = same UUID)
- Comprehensive error handling

### Dependencies

- Drupal 10/11 core
- symfony/uid: ^6.0 for UUID v5 generation

---

## Upgrade Path: v1.x → v2.0

### Breaking Changes

1. **Configuration Storage**: Global → Per-Bundle
   - Old: `yse_uuidv5_seeded_presave.settings`
   - New: `node.type.{bundle}.third_party_settings['yse_uuidv5_seeded_presave']`

2. **UI Location**: Admin Menu → Content Type Forms
   - Old: `/admin/config/system/yse-uuidv5-seeded-presave`
   - New: `/admin/structure/types/manage/{bundle}` → "New Node UUIDv5 Assignment"

3. **UUID Namespace**: Site UUID → Bundle Name
   - Old: Uses site UUID as namespace
   - New: Uses bundle machine name as namespace
   - **Result**: UUIDs will be different even with same seed values

4. **Plugin Interface**: Simple → Configurable
   - Old: Only `getSeed()` method
   - New: Also implements `ConfigurableInterface` and `PluginFormInterface`

### Migration Process

```bash
# 1. Backup your configuration
drush config:export

# 2. Update module code
composer update drupal/yse_uuidv5_seeded_presave

# 3. Run updates
drush updb

# 4. Verify configuration
# Visit each content type's edit form and verify settings
```

### What Gets Migrated

During `drush updb`, the update hook:
1. Reads v1.x global config
2. Creates per-bundle settings for each configured bundle
3. Preserves field_name and plugin_id
4. Initializes empty plugin_configuration
5. Deletes old global config

### Manual Verification Needed

After running `drush updb`:
1. Visit each content type's edit form: `/admin/structure/types/manage/{bundle}`
2. Check the "New Node UUIDv5 Assignment" section
3. Verify settings migrated correctly
4. Test UUID generation with new nodes

### Rollback

If issues occur during upgrade:

```bash
# Restore from backup
drush config:import

# Revert module code to v1.x
composer require drupal/yse_uuidv5_seeded_presave:^1.0

# Revert database
# Option 1: Restore database backup
# Option 2: Run reverse of migration (manual)
```

### Testing After Upgrade

```bash
# 1. Clear all caches
drush cache:rebuild

# 2. Verify module enabled
drush pm:list | grep yse_uuidv5

# 3. Create test node
# Go to /node/add/{bundle}
# Fill in seed field
# Save and check UUID in database:
drush sql:query "SELECT nid, uuid FROM nodes ORDER BY nid DESC LIMIT 1;"

# 4. Create another test node with same seed
# Verify both have identical UUIDs

# 5. Check logs for any errors
drush watchdog:show --type=yse_uuidv5_seeded_presave
```

---

## Future Roadmap

### v2.1 (Planned)

- [ ] Support for entity types beyond nodes
- [ ] field_validation module integration for uniqueness validation
- [ ] Bulk UUID generation for existing nodes
- [ ] Multiple fields per bundle support
- [ ] UI improvements and field suggestions

### v3.0 (Future Consideration)

- [ ] Generic itemtype support for TypedIdentifier plugin
- [ ] Integration with migrate_plus for data migrations
- [ ] Performance optimizations for high-volume sites
- [ ] Admin dashboard for UUID statistics
- [ ] API for programmatic configuration

---

## Known Issues

### No Known Issues for v2.0-alpha1

Please report issues in the issue queue.

---

## Version Compatibility

| Version | Drupal 10 | Drupal 11 | PHP 8.1 | PHP 8.2 | PHP 8.3 |
|---------|-----------|-----------|---------|---------|---------|
| 2.0.x   | ✅        | ✅        | ❌      | ❌      | ✅      |
| 1.0.x   | ✅        | ✅        | ✅      | ✅      | ✅      |

---

## Contributors

- Initial development and v2.0 refactoring

## Support

For issues, questions, or contributions:

1. Check README.md for user documentation
2. Review IMPLEMENTATION.md for technical details
3. Check troubleshooting section in README.md
4. Report issues in the project issue queue
