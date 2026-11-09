/**
 * Copies third-party assets out of node_modules.
 *
 * Fonts go to assets/fonts/. Prism core and each language go to
 * assets/js/vendor/, so a post loads only the languages it uses.
 */
import { copyFileSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const modules = join(root, 'node_modules');

const fonts = [
  ['@fontsource-variable/texturina/files/texturina-latin-standard-normal.woff2', 'texturina-latin.woff2'],
  ['@fontsource-variable/texturina/files/texturina-latin-ext-standard-normal.woff2', 'texturina-latin-ext.woff2'],
  ['@fontsource/jetbrains-mono/files/jetbrains-mono-latin-400-normal.woff2', 'jetbrains-mono-latin-400.woff2'],
  ['@fontsource/jetbrains-mono/files/jetbrains-mono-latin-700-normal.woff2', 'jetbrains-mono-latin-700.woff2'],
  ['@fontsource/jetbrains-mono/files/jetbrains-mono-latin-ext-400-normal.woff2', 'jetbrains-mono-latin-ext-400.woff2'],
  ['@fontsource/jetbrains-mono/files/jetbrains-mono-latin-ext-700-normal.woff2', 'jetbrains-mono-latin-ext-700.woff2'],
];

const fontDir = join(root, 'assets/fonts');
mkdirSync(fontDir, { recursive: true });
for (const [from, to] of fonts) {
  copyFileSync(join(modules, from), join(fontDir, to));
}

const files = {
  core: ['core', 'markup', 'clike'],
  css: ['css'],
  javascript: ['javascript'],
  typescript: ['typescript'],
  bash: ['bash'],
  json: ['json'],
  php: ['markup-templating', 'php'],
  diff: ['diff'],
  yaml: ['yaml'],
  sql: ['sql'],
};

const prismDir = join(root, 'assets/js/vendor');
mkdirSync(prismDir, { recursive: true });

function component(name) {
  return readFileSync(join(modules, `prismjs/components/prism-${name}.min.js`), 'utf8');
}

for (const [file, components] of Object.entries(files)) {
  const source = components.map(component).join('\n');

  const prefix = 'core' === file ? 'window.Prism=window.Prism||{};window.Prism.manual=true;\n' : '';

  writeFileSync(join(prismDir, `prism-${file}.min.js`), prefix + source);
}

console.log(`vendor: ${fonts.length} fonts, ${Object.keys(files).length} Prism files`);
