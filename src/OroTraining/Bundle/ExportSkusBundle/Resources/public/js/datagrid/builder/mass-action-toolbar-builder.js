define(function(require) {
    'use strict';

    /**
     * Enables the ToolbarMassActionPlugin for grids that have mass actions.
     * Without this builder, the mass action button is never shown in the toolbar.
     */
    const massActionToolbarBuilder = {
        processDatagridOptions: function(deferred, options) {
            const massActions = options.metadata && options.metadata.massActions;
            if (massActions && Object.keys(massActions).length > 0) {
                options.themeOptions = options.themeOptions || {};
                options.themeOptions.showMassActionOnToolbar = true;
            }
            deferred.resolve();
        }
    };

    return massActionToolbarBuilder;
});
