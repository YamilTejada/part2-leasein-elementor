/** @file Validates contact form fields and submits them to the PHP endpoint. */

(() => {
  'use strict';

  const LIMITS = Object.freeze({
    NAME_MIN: 2,
    NAME_MAX: 100,
    EMAIL_MAX: 150,
    MESSAGE_MAX: 1000,
  });

  // Allow Unicode letters, whitespace, apostrophes, periods, and hyphens in names.
  const NAME_PATTERN = /^[\p{L}\s.'-]+$/u;
  const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  const sanitizeSingleLine = (value) =>
    String(value ?? '')
      .replace(/[\u0000-\u001F\u007F]/g, '')
      .replace(/\s+/g, ' ')
      .trim();

  const sanitizeMessage = (value) =>
    String(value ?? '')
      .replace(/\r\n?/g, '\n')
      .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/g, '')
      .trim();

  const validators = {
    nombre(rawValue) {
      const value = sanitizeSingleLine(rawValue);
      if (value.length === 0) {
        return 'El nombre es obligatorio.';
      }
      if (value.length < LIMITS.NAME_MIN) {
        return `El nombre debe tener al menos ${LIMITS.NAME_MIN} caracteres.`;
      }
      if (value.length > LIMITS.NAME_MAX) {
        return `El nombre no puede superar los ${LIMITS.NAME_MAX} caracteres.`;
      }
      if (!NAME_PATTERN.test(value)) {
        return 'Ingresa un nombre válido.';
      }
      return '';
    },

    email(rawValue) {
      const value = sanitizeSingleLine(rawValue);
      if (value.length === 0) {
        return 'El correo electrónico es obligatorio.';
      }
      if (value.length > LIMITS.EMAIL_MAX) {
        return `El correo electrónico no puede superar los ${LIMITS.EMAIL_MAX} caracteres.`;
      }
      if (!EMAIL_PATTERN.test(value)) {
        return 'Ingresa un correo electrónico válido.';
      }
      return '';
    },

    mensaje(rawValue) {
      const value = sanitizeMessage(rawValue);
      if (value.length === 0) {
        return 'El mensaje es obligatorio.';
      }
      if (value.length > LIMITS.MESSAGE_MAX) {
        return `El mensaje no puede superar los ${LIMITS.MESSAGE_MAX} caracteres.`;
      }
      return '';
    },
  };

  const initContactForm = () => {
    const form = document.getElementById('ec-contact-form');
    if (!form) {
      return;
    }

    const endpoint = form.dataset.endpoint || form.getAttribute('action') || 'api/save_contact.php';
    const statusBox = document.getElementById('ec-form-status');
    const submitBtn = document.getElementById('ec-submit-btn');
    const submitLabel = submitBtn?.querySelector('.ec-btn__label');
    const messageTooltip = document.getElementById('ec-message-tooltip');

    const fields = {
      nombre: {
        input: document.getElementById('ec-name'),
        error: document.getElementById('ec-error-name'),
      },
      email: {
        input: document.getElementById('ec-email'),
        error: document.getElementById('ec-error-email'),
      },
      mensaje: {
        input: document.getElementById('ec-message'),
        error: document.getElementById('ec-error-message'),
      },
    };

    const showStatus = (type, message) => {
      if (!statusBox) return;
      statusBox.className = `ec-status ec-status--${type}`;
      statusBox.textContent = message;
      statusBox.hidden = false;
    };

    const hideStatus = () => {
      if (!statusBox) return;
      statusBox.hidden = true;
      statusBox.textContent = '';
      statusBox.className = 'ec-status';
    };

    const setFieldError = (fieldName, message) => {
      const field = fields[fieldName];
      if (!field?.input || !field?.error) return;

      const hasError = Boolean(message);
      field.input.classList.toggle('ec-input--error', hasError);
      field.input.setAttribute('aria-invalid', String(hasError));
      field.error.textContent = message;
      field.error.hidden = !hasError;
    };

    const clearAllErrors = () => {
      Object.keys(fields).forEach((name) => setFieldError(name, ''));
    };

    const setLoading = (isLoading) => {
      if (!submitBtn) return;
      submitBtn.disabled = isLoading;
      submitBtn.classList.toggle('ec-btn--loading', isLoading);
      if (submitLabel) {
        submitLabel.textContent = isLoading ? 'Enviando...' : 'Enviar';
      }
    };

    const toggleMessageTooltip = (visible) => {
      if (!messageTooltip) return;
      messageTooltip.classList.toggle('ec-tooltip--visible', visible);
      messageTooltip.setAttribute('aria-hidden', String(!visible));
    };

    const validateField = (fieldName) => {
      const field = fields[fieldName];
      if (!field?.input) return true;
      const errorMessage = validators[fieldName](field.input.value);
      setFieldError(fieldName, errorMessage);
      return errorMessage === '';
    };

    const validateForm = () => {
      let firstInvalidInput = null;
      let allValid = true;

      Object.keys(fields).forEach((name) => {
        const isValid = validateField(name);
        if (!isValid) {
          allValid = false;
          if (!firstInvalidInput) {
            firstInvalidInput = fields[name].input;
          }
        }
      });

      if (firstInvalidInput) {
        firstInvalidInput.focus();
      }
      return allValid;
    };

    Object.keys(fields).forEach((name) => {
      const input = fields[name].input;
      if (!input) return;

      input.addEventListener('blur', () => {
        if (name === 'nombre' || name === 'email') {
          input.value = sanitizeSingleLine(input.value);
        }
        if (input.value.length > 0 || input.classList.contains('ec-input--error')) {
          validateField(name);
        }
        if (name === 'mensaje') {
          toggleMessageTooltip(false);
        }
      });

      input.addEventListener('input', () => {
        if (input.classList.contains('ec-input--error')) {
          validateField(name);
        }
        if (statusBox && !statusBox.hidden && statusBox.classList.contains('ec-status--error')) {
          hideStatus();
        }
      });
    });

    const messageInput = fields.mensaje.input;
    if (messageInput) {
      messageInput.addEventListener('input', () => {
        toggleMessageTooltip(messageInput.value.length > 0);
      });

      messageInput.addEventListener('focus', () => {
        if (messageInput.value.length > 0) {
          toggleMessageTooltip(true);
        }
      });
    }

    // The endpoint redirects native form submissions back to this page.
    const params = new URLSearchParams(window.location.search);
    if (params.get('sent') === '1') {
      showStatus('success', 'Gracias por contactarnos');
    }

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      hideStatus();

      if (!validateForm()) {
        showStatus('error', 'Por favor, corrige los campos marcados en rojo antes de enviar.');
        return;
      }

      const payload = {
        nombre: sanitizeSingleLine(fields.nombre.input.value),
        email: sanitizeSingleLine(fields.email.input.value).toLowerCase(),
        mensaje: sanitizeMessage(fields.mensaje.input.value),
      };

      setLoading(true);

      try {
        const response = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
          },
          body: JSON.stringify(payload),
        });

        let data = null;
        try {
          data = await response.json();
        } catch {
          data = null;
        }

        if (response.status !== 201 || data?.ok !== true) {
          if (response.status === 422 && data?.errors && typeof data.errors === 'object') {
            let focused = false;
            Object.entries(data.errors).forEach(([fieldName, message]) => {
              if (fields[fieldName]) {
                setFieldError(fieldName, String(message));
                if (!focused) {
                  fields[fieldName].input.focus();
                  focused = true;
                }
              }
            });
          }

          showStatus(
            'error',
            data?.message || 'No se pudo enviar el formulario. Inténtalo de nuevo en unos segundos.'
          );
          return;
        }

        clearAllErrors();
        form.reset();
        toggleMessageTooltip(false);
        showStatus('success', data?.message || 'Gracias por contactarnos');
      } catch {
        showStatus(
          'error',
          'No se pudo conectar con el servidor. Inténtalo de nuevo más tarde.'
        );
      } finally {
        setLoading(false);
      }
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initContactForm);
  } else {
    initContactForm();
  }
})();
