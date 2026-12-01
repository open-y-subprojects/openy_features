<?php

namespace Drupal\openy_media_video\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Url;

/**
 * Plugin implementation of the video link formatter.
 *
 * @FieldFormatter(
 *   id = "openy_video_link",
 *   label = @Translation("Video link"),
 *   field_types = {
 *     "string"
 *   }
 * )
 */
class VideoLinkFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition) {
    return $field_definition->getName() === 'field_media_video_embed_field';
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $element = [];
    $title = $items->getEntity()->get('name')->value;

    foreach ($items as $delta => $item) {
      $element[$delta] = [
        '#title' => $title,
        '#type' => 'link',
        '#url' => Url::fromUri($item->get('value')->getValue()),
        '#attributes' => ['target' => '_blank'],
      ];
    }

    return $element;
  }

}
