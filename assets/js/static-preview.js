document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || !form.matches('[data-lead-form]')) {
    return;
  }

  event.preventDefault();
  event.stopPropagation();
  event.stopImmediatePropagation();

  const status = form.querySelector('.form-status');
  if (status) {
    status.textContent = 'Это статическая демо-версия на GitHub Pages. PHP-обработчик заявок находится в репозитории и работает на PHP-хостинге.';
    status.className = 'form-status is-error';
  }
}, true);
