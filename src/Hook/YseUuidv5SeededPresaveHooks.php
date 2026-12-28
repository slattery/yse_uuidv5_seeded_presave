<?php

declare(strict_types=1);

namespace Drupal\yse_uuidv5_seeded_presave\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for yse_uuidv5_seeded_presave.
 */
class YseUuidv5SeededPresaveHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.yse_uuidv5_seeded_presave') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'yse_uuidv5_seeded_presave.settings']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The YSE UUIDv5 Seeded Service module gives new content a UUID that is made from the value of a field, so that the same person or thing has the same UUID on every site. See <a href=":topic">Making UUIDs from a field</a> for details.', [
        ':topic' => $topic->toString(),
      ]) . '</p>';
  }

}
