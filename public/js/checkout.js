// Shows the buyer details only for installments, and words the waiting text for the chosen way to pay.
document.querySelectorAll('[data-checkout]').forEach(form => {
  const details = form.querySelector('[data-installments]');
  const update = () => {
    const method = form.querySelector('input[name="method"]:checked')?.value;
    form.dataset.busyLabel = method === 'wallet' ? form.dataset.processing : form.dataset.opening;
    if (!details) return;
    const needed = method === 'tabby' || method === 'tamara';
    details.hidden = !needed;
    details.querySelectorAll('input').forEach(input => {
      input.disabled = !needed;
      input.required = needed;
    });
  };
  form.addEventListener('change', update);
  update();
});
