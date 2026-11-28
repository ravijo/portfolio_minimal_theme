/**
 * @file
 * Recent news ticker.
 *
 * Appends a copy of the news list directly below the original so the
 * scrolling in css/components/recent-news.css loops without a gap. The copy
 * is hidden from assistive technology and keyboard focus. Attached only where
 * the home_recent_news View renders (see portfolio_minimal_theme.theme).
 */

(function (Drupal, once) {
  Drupal.behaviors.portfolioMinimalThemeRecentNews = {
    attach(context) {
      once('portfolio-minimal-news-ticker', '.recent-news__wrapper', context).forEach((wrapper) => {
        const list = wrapper.querySelector('.recent-news__list');
        if (!list) {
          return;
        }
        const copy = list.cloneNode(true);
        copy.classList.add('recent-news__list--copy');
        copy.setAttribute('aria-hidden', 'true');
        copy.querySelectorAll('a').forEach((link) => {
          link.setAttribute('tabindex', '-1');
        });
        wrapper.appendChild(copy);
        wrapper.classList.add('recent-news__wrapper--ticker');
      });
    },
  };
})(Drupal, once);
