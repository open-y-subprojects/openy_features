// babel.config.js
module.exports = {
  presets: [
    // No core-js polyfills: the script uses NodeList.forEach, which every
    // browser of Drupal 11 and 12 has, and 'usage' injected 50 core-js
    // modules (1.5 KB became 11 KB).
    ['@vue/app', {
      useBuiltIns: false
    }]
  ]
}
