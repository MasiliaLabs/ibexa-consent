const path = require('path');

/**
 * The webpack config of the cookie consent banner: a build of its own, named "consent", that gives one JavaScript file and one
 * stylesheet with everything in them (no shared runtime chunk, no vendor chunk), so a page loads the banner with a single <script>.
 *
 * In the webpack.config.js of the host project, after the config of the project itself:
 *
 *     const consentConfig = require('./vendor/masilia/ibexa-consent/src/bundle/Resources/encore/consent.config.js');
 *     module.exports = [ibexaConfig, ...customConfigs, projectConfig, consentConfig(Encore)];
 *
 * The code is TypeScript written against the React API. It is built with Preact (about 12 kB gzip instead of about 45 kB) when `preact`
 * is installed in the host (`yarn add preact`), and with the React of the host otherwise. The bundle declares the Symfony side itself
 * (the build "consent" of webpack_encore): nothing to add in config/packages.
 *
 * @param {object} Encore the Encore of the host (it is reset: call this after the config of the project is made)
 * @param {{outputPath?: string, publicPath?: string, hostNodeModules?: string}} [options]
 */
module.exports = function createConsentConfig(Encore, options = {}) {
    const hostNodeModules = options.hostNodeModules || path.resolve(process.cwd(), 'node_modules');
    const front = path.resolve(__dirname, '../public/front');

    const hasPreact = (() => {
        try {
            require.resolve('preact/package.json', { paths: [process.cwd()] });

            return true;
        } catch (e) {
            return false;
        }
    })();

    Encore.reset();
    Encore
        .setOutputPath(options.outputPath || 'public/build/consent/')
        .setPublicPath(options.publicPath || '/build/consent')
        .setManifestKeyPrefix('build/consent')
        .addEntry('masilia-consent', path.resolve(front, 'index.ts'))
        .cleanupOutputBeforeBuild()
        .disableSingleRuntimeChunk()
        .enableVersioning(Encore.isProduction())
        .enableSourceMaps(!Encore.isProduction())
        // The package is linked or installed outside the project: its own tsconfig, and no type checking here (npm run typecheck does it)
        .enableTypeScriptLoader((config) => {
            config.configFile = path.resolve(front, 'tsconfig.json');
            config.transpileOnly = true;
            config.compilerOptions = { noEmit: false };
        });

    if (hasPreact) {
        Encore.addAliases({
            react: 'preact/compat',
            'react-dom': 'preact/compat',
            'react-dom/client': 'preact/compat/client',
            'react/jsx-runtime': 'preact/jsx-runtime',
            'react/jsx-dev-runtime': 'preact/jsx-dev-runtime',
        });
    }

    const config = Encore.getWebpackConfig();
    config.name = 'consent';
    // One file: nothing is split off, nothing is shared with another build.
    config.optimization = { ...config.optimization, splitChunks: false, runtimeChunk: false };
    // The package may be linked (Composer path repository): resolve react, preact… from the host.
    config.resolve = config.resolve || {};
    const modules = config.resolve.modules || ['node_modules'];
    if (!modules.includes(hostNodeModules)) {
        config.resolve.modules = [...modules, hostNodeModules];
    }

    return config;
};
