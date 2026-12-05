/*!
 * TwentyTwenty — before/after image comparison slider
 * Copyright 2018 ZURB — https://github.com/zurb/twentytwenty
 *
 * Upstream README states the MIT License; the repository's LICENSE.md is the
 * ISC License. Both are permissive and GPL-compatible.
 *
 * MODIFIED for PixSwipr Lite, which maintains this copy: wrapper classes,
 * click-to-move and hover-move options, per-slider labels, layer-based clipping
 * and keyboard support. Not upstream's build.
 *
 * A few lines of the sizing fallback, the handle of style 1 and the orientation
 * change come from the copy in "Ultimate Before After Image Slider & Gallery -
 * BEAF" (https://wordpress.org/plugins/beaf-before-and-after-gallery/),
 * copyright Themefic, GPLv2 or later. See THIRD-PARTY-NOTICES.txt.
 */
(function ($) {

  // A name of its own: other plugins bring the same library as $.fn.twentytwenty.
  $.fn.pixswiprTwentyTwenty = function (options) {
    var options = $.extend({
      default_offset_pct: 0.5,
      orientation: 'horizontal',
      before_label: 'Before',
      after_label: 'After',
      no_overlay: false,
      move_slider_on_hover: false,
      move_with_handle_only: true,
      click_to_move: false
    }, options);

    return this.each(function () {
      var sliderPct = options.default_offset_pct;
      var container = $(this);
      // PixSwipr: the value comes from the page, so it is one of two words and
      // never built into markup.
      var sliderOrientation = options.orientation === 'vertical' ? 'vertical' : 'horizontal';
      var beforeDirection = (sliderOrientation === 'vertical') ? 'down' : 'left';
      var afterDirection = (sliderOrientation === 'vertical') ? 'up' : 'right';

      /*
       * PixSwipr: wrap only when the template has not already provided the
       * wrapper. Wrapping detaches the container — images included — and a
       * detached lazy image's pending load is aborted and never restarted,
       * which left in-viewport sliders blank whenever init won the race
       * against the image request.
       */
      if (!container.parent().hasClass("twentytwenty-wrapper")) {
        container.wrap("<div class='twentytwenty-wrapper pixswipr-twentytwenty-wrapper'></div>").parent().addClass("twentytwenty-" + sliderOrientation);
      }
      if (!options.no_overlay) {
        container.append("<div class='twentytwenty-overlay'></div>");
        var overlay = container.find(".twentytwenty-overlay");

        // PixSwipr: the labels are the author's text, so they are set as
        // attributes and never built into markup.
        overlay.append($("<div class='twentytwenty-before-label'></div>").attr("data-content", options.before_label));
        overlay.append($("<div class='twentytwenty-after-label'></div>").attr("data-content", options.after_label));
      }
      var beforeImg = container.find("img:first");
      var afterImg = container.find("img:last");

      /*
       * PixSwipr: the wipe is clipped on wrapper layers rather than on the
       * images themselves. Upstream sets `clip: rect()` directly on each
       * <img>; `clip` is deprecated, `clip-path` is not, and inset
       * percentages resolve against container space so the layers survive a
       * resize without recalculation.
       */
      var beforeLayer = $();
      var afterLayer = $();

      if (beforeImg.length && afterImg.length && !beforeImg.parent().hasClass("pixswipr-clip-layer")) {
        beforeImg.wrap("<div class='pixswipr-clip-layer pixswipr-clip-layer--before'></div>");
        afterImg.wrap("<div class='pixswipr-clip-layer pixswipr-clip-layer--after'></div>");
      }

      beforeLayer = beforeImg.parent(".pixswipr-clip-layer");
      afterLayer = afterImg.parent(".pixswipr-clip-layer");

      container.append("<div class='twentytwenty-handle'></div>");
      var slider = container.find(".twentytwenty-handle");

      if (container.hasClass('design-1')) {
        slider.wrapInner("<div class='handle-trnasf'></div>");
      }

      slider.append("<span class='twentytwenty-" + beforeDirection + "-arrow'></span>");
      slider.append("<span class='twentytwenty-" + afterDirection + "-arrow'></span>");
      container.addClass("twentytwenty-container");
      beforeImg.addClass("twentytwenty-before");
      afterImg.addClass("twentytwenty-after");

      var calcOffset = function (dimensionPct) {
        var w = beforeImg.width();
        var h = beforeImg.height();

        if (w == 0 && h == 0) {
          var imageHeight = container.find('img:first').prop('naturalHeight');
          var imageWidth = container.find('img:first').prop('naturalWidth');

          w = imageWidth;
          h = imageHeight;
          container.css("height", dimensionPct * h + "px");
        } else {
          container.css("height", h + "px");
        }
        container.css('max-width', w + 'px');
        return {
          w: w + "px",
          h: h + "px",
          cw: (dimensionPct * w) + "px",
          ch: (dimensionPct * h) + "px",
          // PixSwipr: the raw fraction, for the percentage-based clip-path.
          pct: dimensionPct
        };
      };

      var adjustContainer = function (offset) {
        // PixSwipr: percentages, so the layers stay correct through resize.
        var pct = Math.max(0, Math.min(100, offset.pct * 100));

        if (sliderOrientation === 'vertical') {
          beforeLayer.css("clip-path", "inset(0 0 " + (100 - pct) + "% 0)");
          afterLayer.css("clip-path", "inset(" + pct + "% 0 0 0)");
        } else {
          beforeLayer.css("clip-path", "inset(0 " + (100 - pct) + "% 0 0)");
          afterLayer.css("clip-path", "inset(0 0 0 " + pct + "%)");
        }
        container.css("height", offset.h);
      };

      var adjustSlider = function (pct) {
        var offset = calcOffset(pct);
        slider.css((sliderOrientation === "vertical") ? "top" : "left", (sliderOrientation === "vertical") ? offset.ch : offset.cw);
        slider.attr("aria-valuenow", Math.round(pct * 100));
        adjustContainer(offset);
      };

      // Return the number specified or the min/max number if it outside the range given.
      var minMaxNumber = function (num, min, max) {
        return Math.max(min, Math.min(max, num));
      };

      // Calculate the slider percentage based on the position.
      var getSliderPercentage = function (positionX, positionY) {
        var sliderPercentage = (sliderOrientation === 'vertical') ?
          (positionY - offsetY) / imgHeight :
          (positionX - offsetX) / imgWidth;

        return minMaxNumber(sliderPercentage, 0, 1);
      };

      $(window).on("resize.twentytwenty", function (e) {
        adjustSlider(sliderPct);
      });

      var offsetX = 0;
      var offsetY = 0;
      var imgWidth = 0;
      var imgHeight = 0;

      /**
       * Handles the start of a move event.
       *
       * @param {Object} e - The event object.
       */
      var onMoveStart = function (e) {
        if (((e.distX > e.distY && e.distX < -e.distY) || (e.distX < e.distY && e.distX > -e.distY)) && sliderOrientation !== 'vertical') {
          e.preventDefault();
        }
        else if (((e.distX < e.distY && e.distX < -e.distY) || (e.distX > e.distY && e.distX > -e.distY)) && sliderOrientation === 'vertical') {
          e.preventDefault();
        }
        container.addClass("active");
        offsetX = container.offset().left;
        offsetY = container.offset().top;
        imgWidth = beforeImg.width();
        imgHeight = beforeImg.height();
      };
      var onMove = function (e) {
        if (container.hasClass("active")) {
          sliderPct = getSliderPercentage(e.pageX, e.pageY);
          adjustSlider(sliderPct);
        }
      };
      var onMoveEnd = function () {
        container.removeClass("active");
      };

      var moveTarget = options.move_with_handle_only ? slider : container;
      moveTarget.on("movestart", onMoveStart);
      moveTarget.on("move", onMove);
      moveTarget.on("moveend", onMoveEnd);

      if (options.move_slider_on_hover) {
        container.on("mouseenter", onMoveStart);
        container.on("mousemove", onMove);
        container.on("mouseleave", onMoveEnd);
      }

      slider.on("touchmove", function (e) {
        e.preventDefault();
      });

      container.find("img").on("mousedown", function (event) {
        event.preventDefault();
      });

      if (options.click_to_move) {
        container.on('click', function (e) {
          offsetX = container.offset().left;
          offsetY = container.offset().top;
          imgWidth = beforeImg.width();
          imgHeight = beforeImg.height();

          sliderPct = getSliderPercentage(e.pageX, e.pageY);
          adjustSlider(sliderPct);
        });
      }

      // Keyboard accessibility: the handle is a focusable ARIA slider.
      slider.attr({
        "tabindex": "0",
        "role": "slider",
        "aria-orientation": sliderOrientation,
        "aria-valuemin": "0",
        "aria-valuemax": "100",
        "aria-valuenow": Math.round(sliderPct * 100),
        "aria-label": options.before_label + " / " + options.after_label
      });

      slider.on("keydown", function (e) {
        var step = e.shiftKey ? 0.1 : 0.02;
        var pct = null;

        switch (e.key) {
          case "ArrowLeft":
          case "ArrowUp":
            pct = sliderPct - step;
            break;
          case "ArrowRight":
          case "ArrowDown":
            pct = sliderPct + step;
            break;
          case "Home":
            pct = 0;
            break;
          case "End":
            pct = 1;
            break;
        }

        if (pct === null) {
          return;
        }

        e.preventDefault();
        offsetX = container.offset().left;
        offsetY = container.offset().top;
        sliderPct = minMaxNumber(pct, 0, 1);
        adjustSlider(sliderPct);
      });

      $(window).trigger("resize.twentytwenty");

      window.addEventListener("orientationchange", function () {
        $(window).trigger("resize.twentytwenty");
      });
    });
  };
})(jQuery);
