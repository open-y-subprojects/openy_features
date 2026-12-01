<?php

declare(strict_types=1);

namespace Drupal\openy_media_video_legacy\Plugin\media\Source;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\Attribute\MediaSource;
use Drupal\media\MediaSourceBase;

/**
 * The media source of video_embed_media, without metadata.
 */
#[MediaSource(
  id: 'video_embed_field',
  label: new TranslatableMarkup('Video Embed Field'),
  description: new TranslatableMarkup('Legacy source of the test state.'),
  allowed_field_types: ['video_embed_field'],
)]
class LegacyVideoEmbedSource extends MediaSourceBase {

  /**
   * {@inheritdoc}
   */
  public function getMetadataAttributes() {
    return [];
  }

}
