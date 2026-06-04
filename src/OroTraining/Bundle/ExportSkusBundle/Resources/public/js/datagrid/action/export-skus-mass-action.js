define(function(require) {
    'use strict';

    const MassAction = require('oro/datagrid/action/mass-action');

    const ExportSkusMassAction = MassAction.extend({
        constructor: function ExportSkusMassAction(options) {
            ExportSkusMassAction.__super__.constructor.call(this, options);
        },

        _onAjaxSuccess: function(data, textStatus, jqXHR) {
            if (data.successful && data.redirectUrl) {
                window.location.href = data.redirectUrl;
            }
            ExportSkusMassAction.__super__._onAjaxSuccess.call(this, data, textStatus, jqXHR);
        }
    });

    return ExportSkusMassAction;
});
