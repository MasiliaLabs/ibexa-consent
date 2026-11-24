const path = require('path');

/**
 * Helpers to build the cookie consent with the front Encore setup of the host project:
 *
 *   const consent = require('./vendor/masilia/ibexa-consent/src/bundle/Resources/encore/masilia.config.js');
 *   consent.addEntry(Encore);                 // before Encore.getWebpackConfig()
 *   const config = Encore.getWebpackConfig();
 *   consent.patchConfig(config);              // after it
 *
 * The host needs the React preset of Encore (classic runtime) and react / react-dom 19. patchConfig() is needed because the package
 * may be linked (Composer path repository): webpack then resolves its imports (react, the polyfills Babel injects) from the real path,
 * which is outside the host project and cannot see the host's node_modules.
 */
function addEntry(Encore, entryName = 'masilia-consent') {
    Encore.addEntry(entryName, [
        path.resolve(__dirname, '../public/front/index.jsx'),
        path.resolve(__dirname, '../public/front/consent.css'),
    ]);

    return Encore;
}

function patchConfig(webpackConfig, hostNodeModules = path.resolve(process.cwd(), 'node_modules')) {
    webpackConfig.resolve = webpackConfig.resolve || {};
    const modules = webpackConfig.resolve.modules || ['node_modules'];

    if (!modules.includes(hostNodeModules)) {
        webpackConfig.resolve.modules = [...modules, hostNodeModules];
    }

    return webpackConfig;
}

module.exports = { addEntry, patchConfig };
