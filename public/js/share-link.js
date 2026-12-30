// Copies the link in data-share-link and says so.
document.addEventListener('click', async event => {
  const button = event.target.closest('[data-share-link]');
  if (!button) return;
  const copied = () => document.dispatchEvent(new CustomEvent('success-toast', { detail: button.dataset.copied }));
  try {
    await navigator.clipboard.writeText(button.dataset.shareLink);
    copied();
  } catch {
    // Browsers offer the clipboard only on https, so a plain http site selects and copies.
    const input = document.createElement('textarea');
    input.value = button.dataset.shareLink;
    input.style.cssText = 'position:fixed;opacity:0';
    document.body.append(input);
    input.select();
    if (document.execCommand('copy')) copied();
    input.remove();
  }
});
