/**
 * O script `npm run lint` já existia no package.json, mas sem arquivo de
 * configuração o ESLint aborta. Esta é a configuração correspondente aos
 * plugins que já estavam em devDependencies.
 */
module.exports = {
  root: true,
  env: { browser: true, es2022: true, node: true },
  extends: [
    'eslint:recommended',
    'plugin:react/recommended',
    'plugin:react/jsx-runtime',
    'plugin:react-hooks/recommended',
  ],
  // O backend Laravel tem o próprio ecossistema e não é lintado por aqui.
  ignorePatterns: ['dist', 'Ximoveis-tcc-main'],
  parserOptions: { ecmaVersion: 'latest', sourceType: 'module' },
  settings: { react: { version: '18.3' } },
  plugins: ['react-refresh'],
  rules: {
    'react-refresh/only-export-components': ['warn', { allowConstantExport: true }],
  },
}
