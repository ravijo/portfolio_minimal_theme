<?php

/**
 * @file
 * Post update functions for Portfolio Minimal Theme.
 */

/**
 * Move block placements to the renamed regions.
 *
 * Run database updates before rebuilding caches: a cache rebuild disables any
 * block whose region no longer exists and moves it to the default region.
 */
function portfolio_minimal_theme_post_update_rename_regions(): void {
  $renamed_regions = [
    'main_menu' => 'primary_menu',
    'user_menu' => 'secondary_menu',
    'aboutme' => 'about_me',
    'myworks' => 'my_works',
    'keyskills' => 'key_skills',
  ];

  /** @var \Drupal\block\BlockInterface[] $blocks */
  $blocks = \Drupal::entityTypeManager()
    ->getStorage('block')
    ->loadByProperties(['theme' => 'portfolio_minimal_theme']);

  foreach ($blocks as $block) {
    $region = $block->getRegion();
    if (isset($renamed_regions[$region])) {
      $block->setRegion($renamed_regions[$region])->save();
    }
  }
}

/**
 * Rename content-authored CSS classes to the theme's Drupal 11 names.
 *
 * The theme styles classes that are typed into Views settings and into block
 * and node bodies, not emitted by its templates. This renames them in:
 * - every View's class settings (row, column, wrapper, list and CSS class
 *   fields);
 * - the "home_recent_news" View, which is switched to an HTML list (unless it
 *   already is one) so that it produces the wrapper/list/item markup the news
 *   scroller is styled on;
 * - the body of every custom block and node, inside class attributes only.
 * Changed nodes and custom blocks get a new revision.
 *
 * Safe on sites that are already converted: nothing is saved unless an old
 * class name is found or the news View is not yet an HTML list.
 */
function portfolio_minimal_theme_post_update_rename_content_classes(): string {
  $renamed = [
    'read_more' => 'read-more',
    'btn' => 'button',
    'recent-news-home' => 'recent-news',
    'wrapper-class' => 'recent-news__wrapper',
    'list-class' => 'recent-news__list',
    'row-class' => 'recent-news__item',
    'project-list' => 'projects__list',
    'project-item' => 'projects__item',
    'award-list' => 'awards__list',
    'award-item' => 'awards__item',
    'portfolio-list' => 'portfolio__item',
    'menu-publications-list' => 'menu-publications__list',
    'minimal' => 'js-animate',
    // animate.css v3 names; WOW.js adds animate__animated itself.
    'animated' => '',
    'bounceIn' => 'animate__bounceIn',
    'bounceInDown' => 'animate__bounceInDown',
    'bounceInUp' => 'animate__bounceInUp',
  ];

  // Renames whole class tokens in a space-separated class list. Values without
  // a renamed token, or with Twig replacement tokens such as "{{ type }}", are
  // returned unchanged.
  $rename_tokens = static function (string $classes) use ($renamed): string {
    $tokens = preg_split('/\s+/', trim($classes), -1, PREG_SPLIT_NO_EMPTY);
    if (str_contains($classes, '{') || !array_intersect($tokens, array_keys($renamed))) {
      return $classes;
    }
    $tokens = array_map(static fn(string $t): string => $renamed[$t] ?? $t, $tokens);
    return implode(' ', array_unique(array_filter($tokens)));
  };

  // Applies $rename_tokens to every string value whose key mentions "class".
  $rename_in_config = static function (array &$data) use (&$rename_in_config, $rename_tokens): bool {
    $changed = FALSE;
    foreach ($data as $key => &$value) {
      if (is_array($value)) {
        $changed = $rename_in_config($value) || $changed;
      }
      elseif (is_string($value) && $value !== '' && str_contains((string) $key, 'class')) {
        $new = $rename_tokens($value);
        if ($new !== $value) {
          $value = $new;
          $changed = TRUE;
        }
      }
    }
    return $changed;
  };

  $updated = [];
  $config_factory = \Drupal::configFactory();

  // Views.
  foreach ($config_factory->listAll('views.view.') as $name) {
    $config = $config_factory->getEditable($name);
    $displays = $config->get('display') ?? [];
    $changed = $rename_in_config($displays);

    // An HTML list already has its class fields renamed above; only other
    // styles (for example "Unformatted list") are converted.
    if ($name === 'views.view.home_recent_news') {
      foreach ($displays as &$display) {
        $style_type = $display['display_options']['style']['type'] ?? NULL;
        if ($style_type !== NULL && $style_type !== 'html_list') {
          $display['display_options']['style'] = [
            'type' => 'html_list',
            'options' => [
              'grouping' => [],
              'row_class' => 'recent-news__item',
              'default_row_class' => FALSE,
              'type' => 'ul',
              'wrapper_class' => 'recent-news__wrapper',
              'class' => 'recent-news__list',
            ],
          ];
          $changed = TRUE;
        }
      }
      unset($display);
    }

    if ($changed) {
      $config->set('display', $displays)->save();
      $updated[] = $name;
    }
  }

  // Custom block and node bodies.
  $entity_type_manager = \Drupal::entityTypeManager();
  foreach (['block_content', 'node'] as $entity_type_id) {
    if (!$entity_type_manager->hasDefinition($entity_type_id)) {
      continue;
    }
    $storage = $entity_type_manager->getStorage($entity_type_id);
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('body.value', 'class=', 'CONTAINS')
      ->execute();

    foreach ($storage->loadMultiple($ids) as $entity) {
      $changed = FALSE;
      foreach ($entity->getTranslationLanguages() as $langcode => $language) {
        $translation = $entity->getTranslation($langcode);
        $body = $translation->get('body')->getValue();
        foreach ($body as &$item) {
          $new = preg_replace_callback(
            '/(\bclass=")([^"]*)(")/',
            static fn(array $m): string => $m[1] . $rename_tokens($m[2]) . $m[3],
            $item['value'] ?? '',
          );
          if ($new !== ($item['value'] ?? '')) {
            $item['value'] = $new;
            $changed = TRUE;
          }
        }
        unset($item);
        $translation->set('body', $body);
      }
      if ($changed) {
        $entity->setNewRevision(TRUE);
        $entity->setRevisionLogMessage('Renamed CSS classes for portfolio_minimal_theme.');
        $entity->save();
        $updated[] = "$entity_type_id:" . $entity->id();
      }
    }
  }

  return $updated
    ? 'Renamed content CSS classes in: ' . implode(', ', $updated) . '.'
    : 'No content CSS classes needed renaming.';
}

/**
 * Show page titles on inner pages and hide the news image field label.
 *
 * - Inner pages had no <h1>: page.html.twig does not print the title, and no
 *   "Page title" block was placed. This places one in the content region,
 *   right after the breadcrumb, on every page except the front page, where the
 *   site name is the <h1>. If an enabled page title block already exists in
 *   this theme, nothing is changed; a disabled one is re-enabled instead of
 *   adding a second.
 * - News articles printed a stray "Image" label above the picture. The label
 *   of the image field on the news display is hidden if it is still shown
 *   above the field.
 */
function portfolio_minimal_theme_post_update_page_title_and_news_image_label(): string {
  $done = [];
  $entity_type_manager = \Drupal::entityTypeManager();
  $theme = 'portfolio_minimal_theme';

  $block_storage = $entity_type_manager->getStorage('block');
  $title_blocks = $block_storage->loadByProperties([
    'theme' => $theme,
    'plugin' => 'page_title_block',
  ]);
  $enabled = array_filter($title_blocks, static fn($block) => $block->status());

  if (!$enabled) {
    // Directly after the breadcrumb block, if there is one in the content
    // region.
    $weight = -11;
    $breadcrumbs = $block_storage->loadByProperties([
      'theme' => $theme,
      'region' => 'content',
      'plugin' => 'system_breadcrumb_block',
    ]);
    foreach ($breadcrumbs as $breadcrumb) {
      $weight = $breadcrumb->getWeight() + 1;
    }
    $visibility = [
      'id' => 'request_path',
      'negate' => TRUE,
      'pages' => '<front>',
    ];

    $block = $title_blocks ? reset($title_blocks) : $block_storage->create([
      'id' => $theme . '_page_title',
      'theme' => $theme,
      'plugin' => 'page_title_block',
      'settings' => [
        'id' => 'page_title_block',
        'label' => 'Page title',
        'label_display' => '0',
        'provider' => 'core',
      ],
    ]);
    $block->setRegion('content');
    $block->setWeight($weight);
    $block->setVisibilityConfig('request_path', $visibility);
    $block->setStatus(TRUE);
    $block->save();
    $done[] = 'placed page title block ' . $block->id();
  }

  $display = $entity_type_manager->getStorage('entity_view_display')->load('node.news.default');
  if ($display) {
    $component = $display->getComponent('field_image');
    if ($component && ($component['label'] ?? '') === 'above') {
      $component['label'] = 'hidden';
      $display->setComponent('field_image', $component)->save();
      $done[] = 'hid the field_image label on node.news.default';
    }
  }

  return $done ? 'Done: ' . implode('; ', $done) . '.' : 'Nothing to change.';
}

/**
 * Add logo image styles and give the projects "Read more" link real text.
 *
 * - Creates the image styles the theme uses to serve the logo at the size it
 *   is displayed (WebP, never upscaled): 100px for the 50px inner-page logo,
 *   300px and 600px for the front page. Existing styles are left as they are.
 * - In the "projects" View, the "Link to content" field showed the text
 *   "Here", which Lighthouse reports as non-descriptive link text. It now
 *   reads "Read more" with the project title as visually hidden text, as core
 *   does for node "Read more" links. Only changed while the text is "Here".
 */
function portfolio_minimal_theme_post_update_logo_styles_and_read_more_links(): string {
  $done = [];
  $entity_type_manager = \Drupal::entityTypeManager();

  if ($entity_type_manager->hasDefinition('image_style')) {
    $style_storage = $entity_type_manager->getStorage('image_style');
    foreach ([100, 300, 600] as $size) {
      $id = 'portfolio_minimal_theme_logo_' . $size;
      if ($style_storage->load($id)) {
        continue;
      }
      /** @var \Drupal\image\ImageStyleInterface $style */
      $style = $style_storage->create([
        'name' => $id,
        'label' => "Portfolio Minimal Theme logo ({$size}px)",
      ]);
      $style->addImageEffect([
        'id' => 'image_scale',
        'weight' => 1,
        'data' => ['width' => $size, 'height' => $size, 'upscale' => FALSE],
      ]);
      $style->addImageEffect([
        'id' => 'image_convert',
        'weight' => 2,
        'data' => ['extension' => 'webp'],
      ]);
      $style->save();
      $done[] = "created image style $id";
    }
  }

  $config = \Drupal::configFactory()->getEditable('views.view.projects');
  $path = 'display.default.display_options.fields.view_node';
  $field = $config->get($path);
  if ($field && ($field['text'] ?? '') === 'Here' && empty($field['alter']['alter_text'])) {
    $field['label'] = '';
    $field['element_label_colon'] = FALSE;
    $field['output_url_as_text'] = TRUE;
    $field['alter']['alter_text'] = TRUE;
    $field['alter']['text'] = 'Read more<span class="visually-hidden"> about {{ title|striptags|trim }}</span>';
    $field['alter']['make_link'] = TRUE;
    $field['alter']['path'] = '{{ view_node }}';
    $config->set($path, $field)->save();
    $done[] = 'gave the projects "Read more" links descriptive text';
  }

  return $done ? 'Done: ' . implode('; ', $done) . '.' : 'Nothing to change.';
}
