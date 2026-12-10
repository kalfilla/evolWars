module.exports = {
  '/api/**': { target: process.env.EVOLWARS_API_ORIGIN || 'http://127.0.0.1:8083', changeOrigin: true },
  '/content/**': { target: process.env.EVOLWARS_CONTENT_ORIGIN || 'http://127.0.0.1:8084', changeOrigin: true },
};
