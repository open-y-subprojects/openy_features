<?php

declare(strict_types=1);

namespace Drupal\Tests\openy_media_video\Kernel;

use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Utility\UpdateException;
use Drupal\Core\Entity\Entity\EntityViewMode;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests openy_media_video_update_10002() on the state of an old site.
 *
 * The old state is a media type on the video_embed_field source with a field
 * of that type, its displays and a stored URL. The module that provided the
 * field type and the source is then taken out of the module list, as it is on
 * a site whose code no longer holds the package.
 */
#[Group('openy_media_video')]
#[RunTestsInSeparateProcesses]
class OembedUpdateTest extends KernelTestBase {

  private const FIELD = 'field_media_video_embed_field';

  private const URL = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'image',
    'media',
    'openy_media_video_legacy',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $module_dir = dirname(__DIR__, 3);
    require_once $module_dir . '/openy_media_video.install';
    require_once $module_dir . '/openy_media_video.module';
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installConfig(['field', 'system', 'image', 'file', 'media']);
  }

  /**
   * Tests the conversion of the media type, field, displays and data.
   *
   * Saving a media type makes core run a config query with a NULL value
   * (mb_strtolower() deprecation in Condition.php), which is not ours.
   */
  #[IgnoreDeprecations]
  public function testUpdateConvertsVideoMedia(): void {
    $this->createOldState();
    $this->disableModules(['openy_media_video_legacy']);
    $this->assertOldFieldTypeCannotBeLoaded();

    openy_media_video_update_10002();
    openy_media_video_update_10003();

    $this->assertMediaType();
    $this->assertFieldStorage();
    $this->assertFieldAndDisplays();
    $this->assertEquals(self::URL, $this->storedUrl());
    $this->assertArrayNotHasKey('media', \Drupal::entityDefinitionUpdateManager()->getChangeSummary(), 'The media storage needs no schema update.');

    $before = $this->config('media.type.video')->getRawData();
    openy_media_video_update_10002();
    openy_media_video_update_10003();
    $this->assertSame($before, $this->config('media.type.video')->getRawData(), 'A second run changes nothing.');
  }

  /**
   * Tests that a field of the old type outside media stops the update.
   */
  public function testUpdateStopsOnOtherEntityType(): void {
    FieldStorageConfig::create([
      'field_name' => 'field_other_video',
      'entity_type' => 'user',
      'type' => 'video_embed_field',
    ])->save();
    $this->disableModules(['openy_media_video_legacy']);

    $this->expectException(UpdateException::class);
    $this->expectExceptionMessage('field.storage.user.field_other_video');
    openy_media_video_update_10002();
  }

  /**
   * Tests that the video iframe keeps frameborder 1 and nothing else changes.
   */
  public function testIframeKeepsFrameborder(): void {
    $media = $this->createStub(MediaInterface::class);
    $display = $this->createStub(EntityViewDisplayInterface::class);

    $build = [self::FIELD => [0 => ['#type' => 'html_tag', '#tag' => 'iframe', '#attributes' => ['width' => 854]]]];
    openy_media_video_media_view_alter($build, $media, $display);
    $this->assertSame(['width' => 854, 'frameborder' => 1], $build[self::FIELD][0]['#attributes']);

    $link = [self::FIELD => [0 => ['#type' => 'link', '#title' => 'Video']]];
    $expected = $link;
    openy_media_video_media_view_alter($link, $media, $display);
    $this->assertSame($expected, $link);

    $other = ['name' => ['#markup' => 'x']];
    openy_media_video_media_view_alter($other, $media, $display);
    $this->assertSame(['name' => ['#markup' => 'x']], $other);
  }

  /**
   * Builds the state of a site before the update.
   */
  private function createOldState(): void {
    $this->config('media.type.video')->setData([
      'langcode' => 'en',
      'status' => TRUE,
      'dependencies' => ['module' => ['video_embed_media']],
      'id' => 'video',
      'label' => 'Video',
      'description' => '',
      'source' => 'video_embed_field',
      'queue_thumbnail_downloads' => FALSE,
      'new_revision' => TRUE,
      'source_configuration' => ['source_field' => self::FIELD],
      'field_map' => ['id' => 'field_media_video_id', 'source_name' => 'field_media_source'],
    ])->save();
    \Drupal::service('entity_type.bundle.info')->clearCachedBundles();

    FieldStorageConfig::create([
      'field_name' => self::FIELD,
      'entity_type' => 'media',
      'type' => 'video_embed_field',
    ])->save();
    FieldConfig::create([
      'field_name' => self::FIELD,
      'entity_type' => 'media',
      'bundle' => 'video',
      'label' => 'Video URL',
      'required' => TRUE,
      'settings' => ['allowed_providers' => []],
    ])->save();
    $this->makeConfigNameTheOldModule();
    $this->createOldDisplays();
    $this->storeUrl();
  }

  /**
   * Gives the storage and the field the module and dependency of the package.
   */
  private function makeConfigNameTheOldModule(): void {
    $this->config('field.storage.media.' . self::FIELD)
      ->set('module', 'video_embed_field')
      ->set('dependencies.module', ['media', 'video_embed_field'])
      ->save();
    $this->config('field.field.media.video.' . self::FIELD)
      ->set('dependencies.module', ['video_embed_field'])
      ->save();
  }

  /**
   * Writes the form display and two view displays of the old formatter.
   */
  private function createOldDisplays(): void {
    EntityViewMode::create(['id' => 'media.embedded_full', 'targetEntityType' => 'media'])->save();
    $this->config('core.entity_form_display.media.video.default')
      ->setData($this->oldDisplay('default', 'video_embed_field_textfield', []))
      ->save();
    $settings = ['responsive' => TRUE, 'width' => 854, 'height' => 480, 'autoplay' => TRUE];
    foreach (['default', 'embedded_full'] as $mode) {
      $this->config("core.entity_view_display.media.video.$mode")
        ->setData($this->oldDisplay($mode, 'video_embed_field_video', $settings, ['label' => 'hidden']))
        ->save();
    }
  }

  /**
   * Returns the data of a display that holds the field with an old plugin.
   */
  private function oldDisplay(string $mode, string $plugin_id, array $settings, array $extra = []): array {
    return [
      'langcode' => 'en',
      'status' => TRUE,
      'id' => "media.video.$mode",
      'targetEntityType' => 'media',
      'bundle' => 'video',
      'mode' => $mode,
      'dependencies' => [
        'config' => ['field.field.media.video.' . self::FIELD, 'media.type.video'],
        'module' => ['video_embed_field'],
      ],
      'content' => [
        self::FIELD => [
          'type' => $plugin_id,
          'weight' => 1,
          'region' => 'content',
          'settings' => $settings,
          'third_party_settings' => [],
        ] + $extra,
      ],
      'hidden' => [],
    ];
  }

  /**
   * Stores a URL in the field tables, as an item of an old site is.
   */
  private function storeUrl(): void {
    $row = [
      'bundle' => 'video',
      'deleted' => 0,
      'entity_id' => 1,
      'revision_id' => 1,
      'langcode' => 'en',
      'delta' => 0,
      self::FIELD . '_value' => self::URL,
    ];
    $database = \Drupal::database();
    $database->insert('media__' . self::FIELD)->fields($row)->execute();
    $database->insert('media_revision__' . self::FIELD)->fields($row)->execute();
  }

  /**
   * Returns the URL stored in the field table.
   */
  private function storedUrl(): string {
    return (string) \Drupal::database()
      ->select('media__' . self::FIELD, 'f')
      ->fields('f', [self::FIELD . '_value'])
      ->condition('entity_id', 1)
      ->execute()
      ->fetchField();
  }

  /**
   * Asserts that the field type of the old package is gone.
   */
  private function assertOldFieldTypeCannotBeLoaded(): void {
    $this->assertFalse(\Drupal::service('plugin.manager.field.field_type')->hasDefinition('video_embed_field'));
    $this->assertFalse(\Drupal::service('plugin.manager.media.source')->hasDefinition('video_embed_field'));
  }

  /**
   * Asserts the media type source, thumbnails, field map and dependencies.
   */
  private function assertMediaType(): void {
    $media_type = $this->config('media.type.video');
    $this->assertSame('oembed:video', $media_type->get('source'));
    $this->assertSame('public://oembed_thumbnails', $media_type->get('source_configuration.thumbnails_directory'));
    $this->assertSame(self::FIELD, $media_type->get('source_configuration.source_field'));
    $this->assertSame(['provider_name' => 'field_media_source'], $media_type->get('field_map'));
    $this->assertNotContains('video_embed_media', $media_type->get('dependencies.module') ?? []);
  }

  /**
   * Asserts the storage, its last installed definition and the schema.
   */
  private function assertFieldStorage(): void {
    $storage = FieldStorageConfig::loadByName('media', self::FIELD);
    $this->assertSame('string', $storage->getType());
    $this->assertSame('core', $storage->getTypeProvider());
    $this->assertSame(256, $storage->getSetting('max_length'));
    $this->assertNotContains('video_embed_field', $storage->getDependencies()['module'] ?? []);

    $installed = \Drupal::service('entity.last_installed_schema.repository')->getLastInstalledFieldStorageDefinitions('media');
    $this->assertSame('string', $installed[self::FIELD]->getType());
    $this->assertSame(256, $installed[self::FIELD]->getSetting('max_length'));
  }

  /**
   * Asserts the field, the form display and the view displays.
   */
  private function assertFieldAndDisplays(): void {
    $field = FieldConfig::loadByName('media', 'video', self::FIELD);
    $this->assertSame('string', $field->getType());
    $this->assertNotContains('video_embed_field', $field->getDependencies()['module'] ?? []);

    $form = $this->config('core.entity_form_display.media.video.default');
    $this->assertSame('oembed_textfield', $form->get('content.' . self::FIELD . '.type'));
    $this->assertSame(['size' => 60, 'placeholder' => ''], $form->get('content.' . self::FIELD . '.settings'));
    $this->assertNotContains('video_embed_field', $form->get('dependencies.module') ?? []);

    foreach (['default', 'embedded_full'] as $mode) {
      $view = $this->config("core.entity_view_display.media.video.$mode");
      $this->assertSame('oembed', $view->get('content.' . self::FIELD . '.type'));
      $this->assertSame(
        ['max_width' => 854, 'max_height' => 480, 'loading' => ['attribute' => 'lazy']],
        $view->get('content.' . self::FIELD . '.settings'),
        'The width and height become the maximum size; autoplay and responsive are dropped.'
      );
      $this->assertNotContains('video_embed_field', $view->get('dependencies.module') ?? []);
    }
  }

}
