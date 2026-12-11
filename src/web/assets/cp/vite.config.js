import fs from 'node:fs';
import fsPromises from 'node:fs/promises';
import { createRequire } from 'node:module';
import path from 'node:path';
import { defineConfig, loadEnv } from 'vite';

import { copyAndOptimizeIcons } from './scripts/build-icons.mjs';
import { writeCpMessages } from './scripts/collect-messages.mjs';

// Vite Plugins
import ReactPlugin from '@vitejs/plugin-react';
import TailwindPlugin from '@tailwindcss/vite';
import TailwindShadowDOM from 'vite-plugin-tailwind-shadowdom';

const cpBundleDirectories = {
    'formie-widgets': 'widgets',
    'formie-forms-index': 'forms',
    'formie-submissions': 'submissions',
    'formie-sent-notifications': 'sent-notifications',
    'formie-plugin-settings': 'plugin-settings',
    'formie-defaults': 'defaults',
    'formie-field-palette': 'field-palette',
    'formie-form-group-settings': 'form-group-settings',
    'formie-reports': 'reports',
    'formie-tiptap': 'tiptap',
};

const require = createRequire(import.meta.url);
// Use locked dependencies so advisory scans cover the standalone dashboard
// scripts too. Chart's unbundled build avoids embedding an obsolete Moment.
const widgetVendorFiles = {
    'Chart.min.js': 'chartjs-v2/dist/Chart.min.js',
    'moment-with-locales.min.js': 'moment/min/moment-with-locales.min.js',
    'chartjs-adapter-moment.min.js': 'chartjs-adapter-moment/dist/chartjs-adapter-moment.min.js',
    'deepmerge.js': 'deepmerge/dist/umd.js',
    'Chart.LICENSE.md': 'chartjs-v2/LICENSE.md',
    'moment.LICENSE': 'moment/LICENSE',
    'chartjs-adapter-moment.LICENSE.md': 'chartjs-adapter-moment/LICENSE.md',
    'deepmerge.LICENSE.txt': 'deepmerge/license.txt',
};

const getCpBundleDirectory = (bundleName) => {
    return cpBundleDirectories[bundleName] ?? null;
};

const copyWidgetsVendorFiles = () => ({
    name: 'copy-widgets-vendor-files',
    apply: 'build',
    async closeBundle() {
        const destinationDir = path.resolve('./dist/widgets/js/vendor');

        await fsPromises.mkdir(destinationDir, { recursive: true });

        await Promise.all(Object.entries(widgetVendorFiles).map(([fileName, packagePath]) => {
            return fsPromises.copyFile(require.resolve(packagePath), path.join(destinationDir, fileName));
        }));
    },
});

const copyIntegrationIcons = () => ({
    name: 'copy-integration-icons',
    apply: 'build',
    async closeBundle() {
        await copyAndOptimizeIcons();
    },
});

// The messages the scripts translate, for the PHP side to register in the page's language.
const writeTranslatableMessages = () => ({
    name: 'write-translatable-messages',
    apply: 'build',
    async closeBundle() {
        await writeCpMessages({
            sourceDir: path.resolve('./src'),
            translationsFile: path.resolve('../../../translations/en/formie.php'),
            packageDirs: Object.keys(require('./package.json').dependencies ?? {})
                .filter((name) => name.startsWith('@verbb/plugin-kit-'))
                .map((name) => path.join(path.dirname(require.resolve(`${name}/package.json`)), 'dist')),
            outputFile: path.resolve('./dist/messages.json'),
        });
    },
});

// Before a Plugin Kit release, package.json can link the Kit to a local checkout, which escapes Formie's npm overrides
// and brings the checkout's own node_modules with it. The build then keeps the link's path and dedupes every Kit package
// and the TipTap packages those overrides pin, so each resolves once from Formie's tree, as an npm install of the Kit
// does, instead of as second copies from the checkout.
const isPluginKitLinked = () => {
    return fs.lstatSync(path.resolve('./node_modules/@verbb/plugin-kit-web'), { throwIfNoEntry: false })?.isSymbolicLink() ?? false;
};

const getLinkedPluginKitDedupe = () => {
    const kitPackages = Object.keys(require('./package.json').dependencies ?? {}).filter((name) => name.startsWith('@verbb/plugin-kit-'));
    const tiptapPackages = Object.keys(require('../../../../package.json').overrides ?? {}).filter((name) => name.startsWith('@tiptap/'));

    return [...kitPackages, ...tiptapPackages];
};

const parseServerPort = (value, fallback) => {
    const port = Number.parseInt(value || '', 10);

    return Number.isInteger(port) ? port : fallback;
};

export const createManualChunkName = (id) => {
    // Workspace packages resolve to their real source path rather than their
    // node_modules symlink. Keep both forms in the shared browser chunk so lazy
    // field modules never import an application entry back into itself.
    const isFormieBrowserPackagePath = id.includes('/node_modules/@verbb/formie-browser/')
        || id.includes('/packages/formie-browser/');
    const isKitPackagePath = id.includes('plugin-kit-repo/') || id.includes('@verbb/plugin-kit-');

    if (!id.includes('node_modules') && !isFormieBrowserPackagePath && !isKitPackagePath) {
        return null;
    }

    if (isFormieBrowserPackagePath) {
        return 'formie-browser';
    }

    // Kit React facades + WC components + register must share one chunk.
    if (
        (
            (id.includes('plugin-kit-web') || id.includes('plugin-kit-repo/plugin-kit-web'))
            && (
                id.includes('/components/')
                || id.includes('/register')
                || id.includes('/plugin-kit')
            )
        )
        || id.includes('/node_modules/@verbb/plugin-kit-react/')
        || id.includes('plugin-kit-repo/plugin-kit-react')
    ) {
        return 'plugin-kit';
    }

    if (id.includes('/node_modules/@verbb/plugin-kit-forms/')) {
        return 'plugin-kit-forms';
    }

    if (
        id.includes('/node_modules/@verbb/plugin-kit-core/')
        || id.includes('plugin-kit-repo/plugin-kit-core')
    ) {
        return 'plugin-kit-core';
    }

    if (id.includes('/node_modules/lit/')) {
        return 'lit';
    }

    if (
        id.includes('/node_modules/@dnd-kit/') ||
        id.includes('/node_modules/@preact/signals-core/')
    ) {
        return 'dndkit';
    }

    if (
        id.includes('/node_modules/react/') ||
        id.includes('/node_modules/react-dom/')
    ) {
        return 'react-vendor';
    }

    if (
        id.includes('/node_modules/lodash-es/') ||
        id.includes('/node_modules/jexl/') ||
        id.includes('/node_modules/flat/')
    ) {
        return 'data-utils';
    }

    return null;
};

export default defineConfig(async ({ command, mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const devServerPublicUrl = (env.FORMIE_CP_DEV_SERVER_PUBLIC || 'http://localhost:3900/').replace(/\/$/, '');
    const devServerHost = env.FORMIE_CP_DEV_SERVER_HOST || 'localhost';
    const devServerPort = parseServerPort(env.FORMIE_CP_DEV_SERVER_PORT, 3900);
    const previewServerPort = parseServerPort(env.FORMIE_CP_PREVIEW_PORT, 4390);
    const hmrProtocol = env.FORMIE_CP_DEV_SERVER_HMR_PROTOCOL || 'ws';
    const pluginKitLinked = isPluginKitLinked();

    // Kit packages come from npm. Do not force-alias `@tiptap/*` / `@codemirror/*` —
    // plugin-kit-react nests matching TipTap versions, and aliasing an older core
    // breaks `@tiptap/react` (e.g. missing `isNodeViewSelected`).
    const optimizeDepsInclude = [
        'lodash-es',
        'react',
        'react-dom',
        'lit',
        '@verbb/plugin-kit-core',
        '@verbb/plugin-kit-forms',
        '@verbb/plugin-kit-react',
        'jexl',
    ];

    return {
        // CP production bundles are published under Craft's cpresources path, so
        // build with a relative base to keep lazy chunks resolving beside the
        // published entrypoint instead of hard-coding `/dist/...`.
        base: '',

        // Vitest 4 runs through Vite 6's esbuild transform, while the CP build
        // and dev server use Vite 8's Oxc transform from @vitejs/plugin-react.
        ...(mode === 'test' ? {
            esbuild: {
                jsx: 'automatic',
            },
        } : {}),

        build: {
            outDir: './dist',
            emptyOutDir: true,
            manifest: 'manifest.json',
            sourcemap: false,
            chunkSizeWarningLimit: 3500,
            rollupOptions: {
                // Craft may append buildId to page URLs; keep shared exports out of those entries.
                preserveEntrySignatures: 'strict',
                input: {
                    'formie-form-builder': path.resolve('./src/form-builder/formie-form-builder.js'),
                    'formie-forms-index': path.resolve('./src/forms/js/formie-forms-index.js'),
                    'formie-new-form': path.resolve('./src/new-form/formie-new-form.js'),
                    'formie-integration-connect': path.resolve('./src/integration-connect/formie-integration-connect.js'),
                    'formie-widgets': path.resolve('./src/widgets/js/formie-widgets.js'),
                    'formie-submissions': path.resolve('./src/submissions/js/formie-submissions.js'),
                    'formie-sent-notifications': path.resolve('./src/sent-notifications/js/formie-sent-notifications.js'),
                    'formie-plugin-settings': path.resolve('./src/plugin-settings/js/formie-plugin-settings.js'),
                    'formie-defaults': path.resolve('./src/defaults/formie-defaults.js'),
                    'formie-field-palette': path.resolve('./src/field-palette/formie-field-palette.js'),
                    'formie-form-group-settings': path.resolve('./src/form-group-settings/formie-form-group-settings.js'),
                    'formie-reports': path.resolve('./src/reports/formie-reports.js'),
                    'formie-delivery': path.resolve('./src/delivery/formie-delivery.js'),
                    'formie-tiptap': path.resolve('./src/tiptap/formie-tiptap.js'),
                    'formie-empty-states': path.resolve('./src/empty-states/formie-empty-states.js'),
                },
                output: {
                    entryFileNames: (chunkInfo) => {
                        const bundleDirectory = getCpBundleDirectory(chunkInfo.name);

                        if (bundleDirectory) {
                            return `${bundleDirectory}/js/[name].js`;
                        }

                        return 'assets/[name]-[hash].js';
                    },
                    chunkFileNames: 'assets/[name]-[hash].js',
                    assetFileNames: (assetInfo) => {
                        const assetFileName = assetInfo.names?.[0] ?? assetInfo.name ?? '';
                        const assetBaseName = path.basename(assetFileName, path.extname(assetFileName));
                        const bundleDirectory = getCpBundleDirectory(assetBaseName);

                        if (bundleDirectory) {
                            return `${bundleDirectory}/css/[name][extname]`;
                        }

                        return 'assets/[name]-[hash][extname]';
                    },
                    sourcemapExcludeSources: true,
                    manualChunks: createManualChunkName,
                },
            },
        },

        // Optional plugin-local HMR only — Craft must set FORMIE_USE_VITE_DEV_SERVER=true.
        // Kit comes from npm — bump @verbb/plugin-kit-* and reinstall to pick up kit changes.
        server: {
            origin: devServerPublicUrl,
            host: devServerHost,
            port: devServerPort,
            strictPort: true,
            cors: true,
            hmr: {
                // The CP can run behind local HTTPS proxies, so keep HMR explicit.
                protocol: hmrProtocol,
            },
        },

        preview: {
            host: devServerHost,
            port: previewServerPort,
            strictPort: true,
            cors: true,
        },

        plugins: [
            // React support
            // https://github.com/vitejs/vite-plugin-react
            ReactPlugin({
                jsxRuntime: 'automatic',
            }),

            // Copy legacy vendor files expected by the widgets asset bundle.
            copyWidgetsVendorFiles(),

            // Integration sidebar icons are static SVGs served from dist/icons/.
            copyIntegrationIcons(),

            // Messages for Craft.t() in the control panel's language.
            writeTranslatableMessages(),

            // Tailwind CSS
            // https://github.com/tailwindlabs/tailwindcss-vite
            TailwindPlugin(),

            // Fix Tailwind in ShadowRoot
            // https://github.com/Alletkla/vite-plugin-tailwind-shadowdom
            TailwindShadowDOM(),
        ],

        resolve: {
            preserveSymlinks: pluginKitLinked,

            alias: [
                { find: '@form-builder', replacement: path.resolve('./src/form-builder') },
                { find: '@new-form', replacement: path.resolve('./src/new-form') },
                { find: '@defaults', replacement: path.resolve('./src/defaults') },
                { find: '@field-palette', replacement: path.resolve('./src/field-palette') },
                { find: '@form-group-settings', replacement: path.resolve('./src/form-group-settings') },
                { find: '@reports', replacement: path.resolve('./src/reports') },
                { find: '@utils', replacement: path.resolve('./src/utils') },

                // React 19 already provides useSyncExternalStore. Some package dependencies
                // still import the legacy shim entry, which Vite resolves to CJS files during dev.
                { find: /^use-sync-external-store\/shim(?:\/index\.js)?$/, replacement: path.resolve('./src/shims/use-sync-external-store-shim.js') },
                { find: /^use-sync-external-store\/shim\/with-selector(?:\.js)?$/, replacement: path.resolve('./src/shims/use-sync-external-store-with-selector.js') },
            ],
            // Keep React / Lit / kit icons on one singleton across the CP graph.
            dedupe: [
                'react',
                'react-dom',
                'zustand',
                'lit',
                '@lit/react',
                '@lit/reactive-element',
                'lit-element',
                'lit-html',
                '@verbb/plugin-kit-icons',
                '@verbb/plugin-kit-web',
                '@verbb/plugin-kit-core',
                '@dnd-kit/abstract',
                '@dnd-kit/dom',
                '@dnd-kit/react',
                ...(pluginKitLinked ? getLinkedPluginKitDedupe() : []),
            ],
        },

        optimizeDeps: {
            include: optimizeDepsInclude,
        },

        test: {
            environment: 'node',
            include: ['src/**/*.test.js'],

            // Node would load a linked Kit from the checkout with its own dependencies, so let Vite resolve it instead.
            ...(pluginKitLinked ? { server: { deps: { inline: [/@verbb\/plugin-kit-/] } } } : {}),
        },
    };
});
