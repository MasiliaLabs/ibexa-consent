const path = require('path');

module.exports = (Encore) => {
    Encore.addEntry('ibexa-admin-ui-masilia-consent-react-js', [
        path.resolve(__dirname, '../public/admin/consent/index.tsx'),
    ]);
    Encore.addEntry('ibexa-admin-ui-masilia-consent-react-css', [
        path.resolve(__dirname, '../public/admin/consent/consent.scss'),
    ]);
};
