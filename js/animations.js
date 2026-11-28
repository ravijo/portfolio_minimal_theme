/**
 * @file
 * Scroll-triggered entrance animations.
 *
 * Adds animate__animated to elements with the js-animate class when they
 * enter the viewport, using IntersectionObserver. The keyframes are in
 * css/components/animations.css.
 */

(function (Drupal, once) {
  // Animate only when the browser supports it and the visitor has not asked
  // for reduced motion. Otherwise js-animate elements are simply shown.
  const animate = 'IntersectionObserver' in window &&
    !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // One observer for the page: adds animate__animated when any part of an
  // element enters the viewport.
  const observer = animate ? new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('animate__animated');
        observer.unobserve(entry.target);
      }
    });
  }) : null;

  if (animate) {
    // Enables the "hidden until in view" rule in css/components/animations.css.
    document.documentElement.classList.add('pmt-animate');
  }

  function addClasses(context, selector, classes) {
    context.querySelectorAll(selector).forEach((element) => {
      element.classList.add(...classes);
    });
  }

  Drupal.behaviors.portfolioMinimalThemeAnimations = {
    attach(context) {
      // Inner pages: drop the template-set animations (site header), then
      // animate the main content blocks only.
      context.querySelectorAll('body:not(.path-frontpage) div.js-animate').forEach((element) => {
        element.classList.remove('js-animate');
      });

      // Animation classes for the front page sections and inner content.
      addClasses(context, '.front-section .region .block > div', ['js-animate']);
      addClasses(context, '.region-about-me .block > div', ['animate__bounceIn']);
      addClasses(context, '.projects .projects__list .projects__item', ['js-animate', 'animate__bounceInDown']);
      addClasses(context, '.region-key-skills .publications', ['animate__bounceInUp']);
      addClasses(context, '.region-education .block > div', ['animate__bounceIn']);
      addClasses(context, '.region-contact .block > div', ['animate__bounceInUp']);
      addClasses(context, '.main-content .block', ['js-animate', 'animate__bounceInDown']);

      if (observer) {
        once('portfolio-minimal-animate', '.js-animate', context).forEach((element) => {
          observer.observe(element);
        });
      }
    },
  };
})(Drupal, once);
