module.exports = {
  '/api/**': { target: process.env.EVOLWARS_API_ORIGIN || 'http://127.0.0.1:8083', changeOrigin: true },
};
