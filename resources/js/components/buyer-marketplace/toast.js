/** Shows the app's bottom alert, stacked with recent ones. Type is empty for success, 'removed' or 'error'. */
export function showToast(message, { name, type, parent = document.body } = {}) {
    document.dispatchEvent(new CustomEvent('success-toast', { detail: { message, name, type, parent, stack: true } }));
}
