const mix = require('laravel-mix');

require('./nova.mix');

mix
  .setPublicPath('dist')
  .js('resources/js/field.js', 'js')
  .vue({ version: 3 })
  .css('resources/css/field.css', 'css')
  .nova('hal8/badgebuilder')
  .webpackConfig({
    resolve: {
      alias: {
        vue$: 'vue/dist/vue.esm-bundler.js',
      },
      modules: [
        __dirname + '/node_modules', // Local node_modules
        'node_modules',
      ],
    },
    externals: {
      '@inertiajs/inertia': 'commonjs @inertiajs/inertia', // Treat as external
      vuex: 'commonjs vuex', // Treat as external
    },
  });
