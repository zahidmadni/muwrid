// Shows the mobile number only for installments, and words the waiting text for the chosen way to pay.
document.querySelectorAll('[data-checkout]').forEach(form => {
  const phone = form.querySelector('[data-phone]');
  const update = () => {
    const method = form.querySelector('input[name="method"]:checked')?.value;
    form.dataset.busyLabel = method === 'wallet' ? form.dataset.processing : form.dataset.opening;
    if (!phone) return;
    const needed = method === 'tabby' || method === 'tamara';
    phone.hidden = !needed;
    phone.querySelector('input').disabled = !needed;
    phone.querySelector('input').required = needed;
  };
  form.addEventListener('change', update);
  update();
});
