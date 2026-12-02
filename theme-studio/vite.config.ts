import { defineConfig } from 'vite';
import { fileURLToPath } from 'node:url';

// Magento uses RequireJS. The self-contained, anonymous AMD module is loaded only on demand.
export default defineConfig({
    plugins: [{
        name: 'del001-studio-amd-contract',
        generateBundle(_options, bundle) {
            const entry = bundle['studio.js'];
            if (!entry || entry.type !== 'chunk' || !entry.isEntry ||
                !entry.exports.includes('mount') || !entry.exports.includes('unmount')) {
                this.error('Theme Studio AMD entry must export mount and unmount');
            }
        }
    }],
    build: {
        target: 'es2020',
        outDir: fileURLToPath(new URL('../view/adminhtml/web/js/', import.meta.url)),
        emptyOutDir: false,
        sourcemap: false,
        rollupOptions: {
            // This entry is consumed by RequireJS, not run as a standalone app.
            preserveEntrySignatures: 'strict',
            input: fileURLToPath(new URL('./src/studio.tsx', import.meta.url)),
            output: { format: 'amd', exports: 'named', entryFileNames: 'studio.js', inlineDynamicImports: true }
        }
    },
    esbuild: { legalComments: 'eof' }
});
