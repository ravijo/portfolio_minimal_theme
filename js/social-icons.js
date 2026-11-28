/**
 * @file
 * Hides footer social icons that have no URL.
 *
 * page.html.twig already skips icons whose theme setting is empty; this also
 * catches links rendered with an empty href.
 */

(function (Drupal) {
  Drupal.behaviors.portfolioMinimalThemeSocialIcons = {
    attach(context) {
      context.querySelectorAll('.social-icons li').forEach((item) => {
        const link = item.querySelector('a');
        if (!link || !link.getAttribute('href')) {
          item.hidden = true;
        }
      });
    },
  };
})(Drupal);
