(() => {
  if (!('serviceWorker' in navigator) || !window.isSecureContext) return;
  window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' }).catch(() => {}));
  const button = document.getElementById('bytapos-install');
  const banner = document.getElementById('bytapos-install-banner');
  const dismiss = document.getElementById('bytapos-install-dismiss');
  const guide = document.getElementById('bytapos-ios-install');
  if (!button || !banner || !dismiss) return;
  const standalone = () => navigator.standalone === true || window.matchMedia('(display-mode: standalone)').matches;
  const ios = /iPad|iPhone|iPod/.test(navigator.userAgent) ||
    (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const wasDismissed = () => {
    try { return sessionStorage.getItem('bytapos-install-dismissed') === '1'; } catch (_) { return false; }
  };
  const showBanner = () => {
    if (!standalone() && !wasDismissed()) banner.hidden = false;
  };
  let installPrompt = null;
  if (ios) showBanner();
  // En las páginas internas, dejar la instalación al navegador sin mostrar un segundo aviso.
  if (!ios && document.currentScript?.hasAttribute('data-native-install')) return;
  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    showBanner();
  });
  button.addEventListener('click', async () => {
    if (standalone()) { banner.hidden = true; return; }
    if (ios && guide) {
      guide.showModal();
      return;
    }
    if (!installPrompt) return;
    const prompt = installPrompt;
    installPrompt = null;
    banner.hidden = true;
    try {
      await prompt.prompt();
      await prompt.userChoice;
    } catch (_) {
      // A new browser install event is required before retrying.
    }
  });
  if (guide) {
    guide.addEventListener('close', () => button.focus());
  }
  window.addEventListener('appinstalled', () => {
    banner.hidden = true;
    installPrompt = null;
    if (guide && guide.open) guide.close();
  });
  dismiss.addEventListener('click', () => {
    banner.hidden = true;
    try { sessionStorage.setItem('bytapos-install-dismissed', '1'); } catch (_) { /* Storage may be blocked. */ }
  });
})();
