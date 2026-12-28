<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_uuidv5_seeded_presave\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing, updating and uninstalling the module.
 */
#[Group('yse_uuidv5_seeded_presave')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'field', 'text', 'node'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('user', ['users_data']);
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
  }

  /**
   * Tests that uninstalling removes the settings from content types.
   */
  public function testInstallUninstall(): void {
    for ($i = 0; $i < 2; $i++) {
      \Drupal::service('module_installer')->install(['yse_uuidv5_seeded_presave']);
      $this->assertSame([], NodeType::load('page')->getThirdPartySettings('yse_uuidv5_seeded_presave'));
      NodeType::load('page')->setThirdPartySetting('yse_uuidv5_seeded_presave', 'enabled', TRUE)->save();
      \Drupal::service('module_installer')->uninstall(['yse_uuidv5_seeded_presave']);
      $this->assertFalse(\Drupal::moduleHandler()->moduleExists('yse_uuidv5_seeded_presave'));
      $this->assertNull($this->config('node.type.page')->get('third_party_settings.yse_uuidv5_seeded_presave'));
    }
  }

  /**
   * Tests the update of the settings of version 1.
   */
  public function testUpdate10001(): void {
    \Drupal::service('module_installer')->install(['yse_uuidv5_seeded_presave']);
    \Drupal::moduleHandler()->loadInclude('yse_uuidv5_seeded_presave', 'install');
    $this->assertStringContainsString('No legacy configuration', (string) yse_uuidv5_seeded_presave_update_10001());
    // The old settings have no config schema any more.
    \Drupal::service('config.storage')->write('yse_uuidv5_seeded_presave.settings', [
      'bundles' => ['page', 'gone'],
      'field_name' => 'field_code',
      'plugin_id' => 'default',
    ]);
    \Drupal::configFactory()->reset();
    $this->assertStringContainsString('1 bundle', (string) yse_uuidv5_seeded_presave_update_10001());
    $this->assertSame([
      'enabled' => TRUE,
      'field_name' => 'field_code',
      'plugin_id' => 'default',
      'plugin_configuration' => [],
    ], NodeType::load('page')->getThirdPartySettings('yse_uuidv5_seeded_presave'));
    $this->assertTrue(\Drupal::config('yse_uuidv5_seeded_presave.settings')->isNew());
  }

}
