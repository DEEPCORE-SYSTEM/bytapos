(() => {
  if (!('serviceWorker' in navigator) || !window.isSecureContext) return;
  window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
  const button = document.getElementById('bytapos-install');
  const banner = document.getElementById('bytapos-install-banner');
  const dismiss = document.getElementById('bytapos-install-dismiss');
  if (!button || !banner || !dismiss) return;
  let installPrompt = null;
  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    if (sessionStorage.getItem('bytapos-install-dismissed') !== '1') banner.hidden = false;
  });
  button.addEventListener('click', async () => {
    if (!installPrompt) return;
    banner.hidden = true;
    await installPrompt.prompt();
    await installPrompt.userChoice;
    installPrompt = null;
  });
  window.addEventListener('appinstalled', () => {
    banner.hidden = true;
    installPrompt = null;
  });
  dismiss.addEventListener('click', () => {
    banner.hidden = true;
    sessionStorage.setItem('bytapos-install-dismissed', '1');
  });
})();
