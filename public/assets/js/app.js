document.getElementById('sidebarToggle')?.addEventListener('click', () => {
  document.querySelector('.sidebar')?.classList.toggle('open');
});

document.getElementById('themeToggle')?.addEventListener('click', () => {
  const html = document.documentElement;
  const next = html.dataset.bsTheme === 'dark' ? 'light' : 'dark';
  html.dataset.bsTheme = next;
  document.cookie = `forja_theme=${next}; path=/; max-age=31536000; samesite=lax`;
});
