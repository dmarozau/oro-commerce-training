define(function(require) {
    'use strict';

    const BaseComponent = require('oroui/js/app/components/base/component');

    const $ = require('jquery');

    const ScrollTopComponent = BaseComponent.extend({
        /**
         * List of options that can be passed via data-page-component-options attribute.
         */
        optionNames: BaseComponent.prototype.optionNames.concat(['scrollThreshold']),

        /**
         * Scroll distance in pixels before the button becomes visible.
         */
        scrollThreshold: 300,

        $button: null,

        initialize(options) {

            // Call the parent class initialize to ensure BaseComponent sets up its own state
            // (e.g. marks the component as not disposed, stores options, etc.).
            ScrollTopComponent.__super__.initialize.call(this, options);

            // Find the button rendered in the Twig template within this component's source element.
            this.$button = $(options._sourceElement).find('.scroll-top-btn');

            // Bind _onScroll to this component instance so that `this` inside the method
            // always refers to the component, not the window object that triggers the event.
            this._onScroll = this._onScroll.bind(this);

            $(window).on('scroll.scroll-top', this._onScroll);

            this.$button.on('click.scroll-top', () => {
                $('html, body').animate({scrollTop: 0}, 300);
            });
        },

        _onScroll() {
            const isVisible = $(window).scrollTop() > this.scrollThreshold;
            this.$button.toggle(isVisible);
        },

        dispose() {
            if (this.disposed) {
                return;
            }

            // 1. Detach the scroll handler from window to stop receiving scroll events.
            //    Passing this._onScroll ensures only our specific handler is removed,
            //    leaving any other scroll handlers with the same namespace untouched.
            $(window).off('scroll.scroll-top', this._onScroll);

            // 2. Detach the click handler only — do NOT call .remove() here.
            //    The button is rendered by the Twig template as part of the page layout;
            //    its DOM removal is handled by the framework during page navigation.
            this.$button.off('click.scroll-top');

            // 3. Release the JS reference so the jQuery wrapper can be garbage-collected.
            this.$button = null;

            // 4. Call the parent dispose to let BaseComponent perform its own cleanup
            //    (marks the component as disposed, triggers 'dispose' event, etc.).
            ScrollTopComponent.__super__.dispose.call(this);
        }
    });

    return ScrollTopComponent;
});
