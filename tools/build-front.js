/**
 * Construit les bundles front (CSS + JS) minifiés : public/frontend/amerce/{css/front.min.css,js/front.min.js}.
 * Usage : npm run build:front   (à relancer après toute modification des sources listées ci-dessous)
 */
const fs = require('fs');
const path = require('path');
const CleanCSS = require('clean-css');
const { minify } = require('terser');
const { PurgeCSS } = require('purgecss');

const root = path.join(__dirname, '..');
const amerce = path.join(root, 'public/frontend/amerce');
// fast-glob (PurgeCSS) exige des séparateurs « / », y compris sous Windows.
const glob = (...parts) => path.join(...parts).split(path.sep).join('/');
const read = (f) => fs.readFileSync(path.join(amerce, f), 'utf8');

// Les polices sont intégrées au bundle (une requête bloquante de moins) ; leurs chemins sont réécrits par rapport à css/.
const fontCss = [
    ['fonts/fonts.css', 'url("', 'url("../fonts/'],
    ['icon/icomoon/style.css', "url('fonts/", "url('../icon/icomoon/fonts/"],
];
const css = [
    'css/bootstrap.min.css',
    'css/swiper-bundle.min.css',
    'css/styles.css',
    'css/adjia.css',
];
const js = [
    'js/plugin/bootstrap.min.js',
    'js/plugin/jquery.min.js',
    'js/plugin/swiper-bundle.min.js',
    'js/plugin/count-down.js',
    'js/plugin/wow.min.js',
    'js/carousel.js',
    'js/main.js',
    'js/adjia.js',
    'js/quote.js',
    'js/a11y.js',
];

(async () => {
    // CSS : concaténation, retrait des @import (bootstrap-select inutilisé), minification, purge des sélecteurs jamais utilisés.
    const source = fontCss.map(([f, from, to]) => read(f).split(from).join(to)).concat(css.map(read)).join('\n').replace(/@import url\([^)]*\);?/g, '').replace(/@charset "[^"]*";/g, '');
    const minified = new CleanCSS({ level: 1 }).minify(source);
    if (minified.errors.length) throw new Error(minified.errors.join('\n'));

    const purged = await new PurgeCSS().purge({
        content: [
            glob(root, 'resources/views/front/**/*.php'),
            glob(root, 'resources/views/components/**/*.php'),
            glob(root, 'resources/views/errors/*.php'),
            glob(root, 'app/**/*.php'),
            ...js.filter((f) => !f.includes('/plugin/') || /count-down|wow/.test(f)).map((f) => glob(amerce, f)),
            glob(amerce, 'js/pages/*.js'),
        ],
        css: [{ raw: minified.styles }],
        safelist: {
            standard: [/^swiper/, /^offcanvas/, /^modal/, /^show$/, /^fade$/, /^collapse/, /^dropdown/, /^active$/, /^is-/, /^has-/, /^wow$/, /^animated$/, /^pswp/, /^tooltip/, /^tf-/, /^sticky/, /^header-/, /^scroll/, /^loaded$/, /^open/, /^visually-hidden/],
            deep: [/swiper/, /modal/, /offcanvas/, /dropdown/],
            greedy: [/data-/],
        },
        keyframes: true,
        fontFace: true,
        variables: false,
    });
    const finalCss = purged[0].css;
    fs.writeFileSync(path.join(amerce, 'css/front.min.css'), finalCss);

    const code = {};
    js.forEach((f) => { code[f] = read(f); });
    const out = await minify(code, { compress: true, mangle: true, format: { comments: false } });
    fs.writeFileSync(path.join(amerce, 'js/front.min.js'), out.code);

    const kb = (n) => (n / 1024).toFixed(0) + ' Ko';
    console.log('CSS source ' + kb(source.length) + ' -> minifié ' + kb(minified.styles.length) + ' -> purgé ' + kb(finalCss.length));
    console.log('JS  front.min.js ' + kb(out.code.length));
})();
