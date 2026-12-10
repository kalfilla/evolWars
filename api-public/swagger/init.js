const root = document.documentElement;
const toggle = document.querySelector('#theme-toggle');
const setTheme = theme => {
  root.dataset.theme = theme;
  localStorage.setItem('ew.swagger.theme', theme);
  toggle.setAttribute('aria-pressed', String(theme === 'dark'));
  toggle.textContent = theme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro';
};
setTheme(localStorage.getItem('ew.swagger.theme') || 'dark');
toggle.addEventListener('click', () => setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'));

SwaggerUIBundle({
  dom_id: '#swagger-ui',
  url: '/api/doc.json',
  deepLinking: true,
  persistAuthorization: false,
  validatorUrl: null,
});

// Name the generated selector so assistive technology can announce its purpose.
const labelServerSelector = new MutationObserver(() => {
  const server = document.querySelector('#servers');
  if (!server) return;
  server.setAttribute('aria-label', 'API server');
  labelServerSelector.disconnect();
});
labelServerSelector.observe(document.querySelector('#swagger-ui'), { childList: true, subtree: true });
