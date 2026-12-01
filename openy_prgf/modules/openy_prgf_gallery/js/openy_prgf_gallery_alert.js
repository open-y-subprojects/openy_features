(function ($) {
  "use strict";
  Drupal.behaviors.carousels_alert = {
    attach: function (context, settings) {
      var i = 1;
      $('.carousel', context).each(function () {
        $(this).attr('id', 'carousel' + i);
        $(this).find('.carousel-control').each(function () {
          $(this).attr('href', '#carousel' + i);
        });
        i++;
      });
    }
  };

  Drupal.behaviors.carousel_pause = {
    attach: function (context, settings) {

      $('.paragraph--type--gallery', context).on('mouseenter', function(){
        $(this).find('.carousel').carousel('pause');
      }).on('mouseleave', function(){
        $(this).find('.carousel').carousel('cycle');
      });

      $('.carousel .carousel-control').on('focus', function(){
        $(this).parent().carousel('pause');
      }).on('blur', function() {
        $(this).parent().carousel('cycle');
      });

    }
  };

})(jQuery);
