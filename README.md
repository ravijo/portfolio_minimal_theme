# portfolio_minimal_theme

A responsive, single-page style portfolio theme for Drupal 10 and 11. It started
as a port of the Drupal 7 [Portfolio Zymphonies Theme](https://www.drupal.org/project/portfolio_zymphonies_theme).

## Features

- Front page made of sections (About me, Recent news, My works, Key skills,
  Education, Awards, Resume, Contact), each a block region
- Mobile-first layout with a CSS-only mobile menu
- Social links in the footer, set in the theme settings
- No third-party requests: fonts, icons and animations are self-hosted
- Accessible: WCAG AA colour contrast, skip link, keyboard-friendly menu

## Requirements

- Drupal 10 or 11
- Drush (recommended)

## Installation

1. Place the theme in `web/themes/custom/portfolio_minimal_theme`.
2. Enable it and set it as the default theme under Appearance.
3. Place blocks in the front page regions under Block layout.

## Upgrading from 2.x

Version 3.0 renames regions and CSS classes, and moves existing blocks and
content over with update functions. Run database updates before clearing
caches:

```
drush updatedb -y
drush cache:rebuild
```

## CSS structure

CSS follows the Drupal CSS architecture:

- `css/base/` - variables, fonts, element defaults
- `css/layout/` - page structure
- `css/components/` - one file per component

## Credits

- PT Sans by ParaType, SIL Open Font License (`fonts/OFL.txt`)
- Icons from Font Awesome Free, CC BY 4.0
- Animations from animate.css, MIT License

## References

1. [Portfolio Zymphonies Theme](https://www.drupal.org/project/portfolio_zymphonies_theme)
2. [Theming Drupal](https://www.drupal.org/docs/develop/theming-drupal)
3. [CSS architecture for Drupal](https://www.drupal.org/docs/develop/standards/css/css-architecture-for-drupal-9)
4. [Twig template naming conventions](https://www.drupal.org/node/2354645)
