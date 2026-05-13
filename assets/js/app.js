(() => {
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const header = document.querySelector('[data-header]');
  const navToggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('[data-nav]');
  const mobileCta = document.querySelector('.mobile-cta');
  const forms = Array.from(document.querySelectorAll('[data-lead-form]'));

  const setNavOpen = (isOpen) => {
    if (!nav || !navToggle) return;
    nav.classList.toggle('is-open', isOpen);
    navToggle.setAttribute('aria-expanded', String(isOpen));
  };

  navToggle?.addEventListener('click', () => {
    const isOpen = navToggle.getAttribute('aria-expanded') === 'true';
    setNavOpen(!isOpen);
  });

  nav?.addEventListener('click', (event) => {
    if (event.target instanceof HTMLAnchorElement) {
      setNavOpen(false);
    }
  });

  document.addEventListener('click', (event) => {
    if (!nav || !navToggle || !nav.classList.contains('is-open')) return;
    const target = event.target;
    if (target instanceof Node && !nav.contains(target) && !navToggle.contains(target)) {
      setNavOpen(false);
    }
  });

  const currentUrl = window.location.href;
  const utmParams = new URLSearchParams();
  new URLSearchParams(window.location.search).forEach((value, key) => {
    if (key.startsWith('utm_') || key === 'yclid') {
      utmParams.set(key, value);
    }
  });

  forms.forEach((form) => {
    const pageUrl = form.querySelector('input[name="page_url"]');
    const utm = form.querySelector('input[name="utm"]');
    if (pageUrl) pageUrl.value = currentUrl;
    if (utm) utm.value = utmParams.toString();
  });

  const revealItems = Array.from(document.querySelectorAll('.reveal'));
  if (prefersReducedMotion || !('IntersectionObserver' in window)) {
    revealItems.forEach((item) => item.classList.add('is-visible'));
  } else {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    revealItems.forEach((item) => observer.observe(item));
  }

  const scrollToLead = () => {
    document.querySelector('#footer-lead-form')?.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth' });
  };

  document.querySelectorAll('[data-symptom]').forEach((button) => {
    button.addEventListener('click', () => {
      const text = button.getAttribute('data-symptom') || '';
      const targetForm = document.querySelector('#footer-lead-form') || forms[forms.length - 1] || forms[0];
      const textarea = targetForm?.querySelector('textarea[name="message"]');
      if (textarea instanceof HTMLTextAreaElement) {
        const current = textarea.value.trim();
        textarea.value = current ? `${current}\n${text}` : text;
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
      }
      scrollToLead();
      textarea?.focus({ preventScroll: true });
    });
  });

  document.querySelectorAll('[data-service]').forEach((button) => {
    button.addEventListener('click', () => {
      const service = button.getAttribute('data-service') || '';
      forms.forEach((form) => {
        const select = form.querySelector('select[name="service"]');
        if (select instanceof HTMLSelectElement) {
          const option = Array.from(select.options).find((item) => item.text === service || item.value === service);
          if (option) select.value = option.value;
        }
      });
      scrollToLead();
    });
  });

  document.querySelectorAll('[data-accordion] details').forEach((details) => {
    details.addEventListener('toggle', () => {
      if (!details.open) return;
      document.querySelectorAll('[data-accordion] details').forEach((item) => {
        if (item !== details) item.removeAttribute('open');
      });
    });
  });

  const getField = (form, name) => form.querySelector(`[name="${CSS.escape(name)}"]`);
  const getError = (form, name) => form.querySelector(`[data-error-for="${CSS.escape(name)}"]`);

  const setError = (form, name, message) => {
    const field = getField(form, name);
    const error = getError(form, name);
    const wrapper = field?.closest('.field');
    wrapper?.classList.toggle('is-invalid', Boolean(message));
    if (field) {
      field.setAttribute('aria-invalid', message ? 'true' : 'false');
    }
    if (error) {
      error.textContent = message || '';
    }
  };

  const clearErrors = (form) => {
    ['name', 'phone', 'car', 'message', 'privacy_agree', 'communication_agree'].forEach((name) => setError(form, name, ''));
  };

  const validateForm = (form) => {
    clearErrors(form);
    const errors = {};
    const name = getField(form, 'name')?.value.trim() || '';
    const phone = getField(form, 'phone')?.value.trim() || '';
    const message = getField(form, 'message')?.value.trim() || '';
    const privacy = getField(form, 'privacy_agree')?.checked;
    const communication = getField(form, 'communication_agree')?.checked;
    const digits = phone.replace(/\D+/g, '');

    if (name.length < 2) {
      errors.name = 'Укажите имя.';
    }

    if (!/^[0-9+\-\s()]{7,40}$/.test(phone) || digits.length < 10 || digits.length > 15) {
      errors.phone = 'Укажите телефон в понятном формате.';
    }

    if (message.length < 10) {
      errors.message = 'Опишите проблему хотя бы в нескольких словах.';
    }

    if (!privacy) {
      errors.privacy_agree = 'Дайте согласие на обработку персональных данных.';
    }

    if (!communication) {
      errors.communication_agree = 'Подтвердите ознакомление с Политикой обработки персональных данных.';
    }

    Object.entries(errors).forEach(([nameKey, messageText]) => setError(form, nameKey, messageText));
    return errors;
  };

  const showStatus = (form, message, type = '') => {
    const status = form.querySelector('.form-status');
    if (!status) return;
    status.classList.remove('is-success', 'is-error');
    if (type) status.classList.add(`is-${type}`);
    status.textContent = message;
  };

  forms.forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      const clientErrors = validateForm(form);
      if (Object.keys(clientErrors).length > 0) {
        const firstInvalid = form.querySelector('[aria-invalid="true"]');
        if (firstInvalid instanceof HTMLElement) firstInvalid.focus();
        showStatus(form, 'Проверьте поля формы.', 'error');
        return;
      }

      form.classList.add('is-loading');
      const submit = form.querySelector('button[type="submit"]');
      const originalText = submit?.querySelector('span')?.textContent || '';
      if (submit instanceof HTMLButtonElement) {
        submit.disabled = true;
        const span = submit.querySelector('span');
        if (span) span.textContent = 'Отправляем...';
      }
      showStatus(form, '');

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: {
            Accept: 'application/json',
          },
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok || !data.ok) {
          if (data.errors && typeof data.errors === 'object') {
            Object.entries(data.errors).forEach(([name, message]) => setError(form, name, String(message)));
            const firstInvalid = form.querySelector('[aria-invalid="true"]');
            if (firstInvalid instanceof HTMLElement) firstInvalid.focus();
          }
          throw new Error(data.message || 'Не удалось отправить заявку.');
        }

        form.reset();
        forms.forEach((otherForm) => {
          if (otherForm !== form) clearErrors(otherForm);
        });
        showStatus(form, data.message || 'Заявка отправлена. Скоро с вами свяжутся.', 'success');
      } catch (error) {
        showStatus(form, error instanceof Error ? error.message : 'Не удалось отправить заявку. Позвоните в сервис напрямую.', 'error');
      } finally {
        form.classList.remove('is-loading');
        if (submit instanceof HTMLButtonElement) {
          submit.disabled = false;
          const span = submit.querySelector('span');
          if (span) span.textContent = originalText;
        }
      }
    });
  });

  if (header) {
    let lastScroll = window.scrollY;
    window.addEventListener('scroll', () => {
      const current = window.scrollY;
      header.classList.toggle('is-scrolled', current > 8);
      mobileCta?.classList.toggle('is-visible', current > 260);
      lastScroll = current;
    }, { passive: true });
    header.classList.toggle('is-scrolled', lastScroll > 8);
    mobileCta?.classList.toggle('is-visible', lastScroll > 260);
  }
})();
