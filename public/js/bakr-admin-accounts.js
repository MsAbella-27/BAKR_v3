// BAKR — Admin › Accounts: the filter selects (scholarship, campus, sort) apply as soon as they change.
// Without JavaScript the <noscript> Apply button submits the same form.
document.querySelectorAll('.ac-filters select[data-autosubmit]').forEach((select) => {
  select.addEventListener('change', () => {
    if (select.form) select.form.requestSubmit ? select.form.requestSubmit() : select.form.submit();
  });
});

// Deactivate (owner, 2026-12-03): a row's Deactivate opens the red #confirm-deactivate with that account's name,
// e-mail (and provider) instead of sending at once. Cancel takes the focus, so Enter or a double tap never
// deactivates; for a provider account "Deactivate" stays off until the tick box is ticked (it is also `required`).
// Without JavaScript or <dialog>, the row's own form is sent as before.
(() => {
  const dialog = document.getElementById('confirm-deactivate');
  const form = dialog?.querySelector('[data-deactivate-form]');
  if (!dialog || !form || typeof dialog.showModal !== 'function') return;
  const go = form.querySelector('[data-deactivate-go]');
  const check = form.querySelector('[data-deactivate-check]');
  const cancel = form.querySelector('[data-deactivate-cancel]');
  const sync = () => { if (check && go) go.disabled = !check.checked; };
  check?.addEventListener('change', sync);

  document.addEventListener('submit', (event) => {
    const row = event.target instanceof HTMLFormElement ? event.target.closest('form[data-deactivate-name]') : null;
    if (!row) return;
    event.preventDefault();
    form.action = row.action;
    dialog.querySelector('[data-deactivate-who]').textContent = row.dataset.deactivateName || 'this account';
    dialog.querySelector('[data-deactivate-email]').textContent = row.dataset.deactivateEmail || '';
    dialog.querySelectorAll('[data-deactivate-org]').forEach((el) => { el.textContent = row.dataset.deactivateOrg || 'provider'; });
    if (check) check.checked = false;
    sync();
    dialog.showModal();
    cancel?.focus();
  });
})();
