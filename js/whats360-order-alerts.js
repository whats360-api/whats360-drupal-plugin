/**
 * @file
 * Placeholder buttons and the AI draft button for message templates.
 */
((Drupal, drupalSettings) => {
  const placeholders = [
    '{site_name}',
    '{customer_name}',
    '{order_number}',
    '{order_total}',
    '{order_status}',
    '{tracking_link}',
    '{customer_phone}',
  ];

  const insertAtCursor = (textarea, text) => {
    const start = textarea.selectionStart || 0;
    const end = textarea.selectionEnd || 0;
    const value = textarea.value;
    textarea.value = value.slice(0, start) + text + value.slice(end);
    textarea.focus();
    textarea.selectionStart = start + text.length;
    textarea.selectionEnd = start + text.length;
  };

  const draftButton = (textarea, settings) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button button--small whats360-ai-button';
    button.textContent = Drupal.t('Write a draft');
    const status = document.createElement('span');
    status.className = 'whats360-ai-status';
    button.addEventListener('click', async (event) => {
      event.preventDefault();
      const previous = textarea.value;
      status.textContent = Drupal.t('Drafting…');
      button.disabled = true;
      try {
        const body = new URLSearchParams();
        body.append('event', textarea.dataset.whats360Event || '');
        body.append('token', settings.aiToken);
        const response = await fetch(settings.aiUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: body.toString(),
          credentials: 'same-origin',
        });
        const data = await response.json();
        if (data.ok && data.text) {
          textarea.value = data.text;
          status.textContent = Drupal.t('Draft placed in the box. Nothing was saved or sent.');
          const undo = document.createElement('button');
          undo.type = 'button';
          undo.className = 'button button--small';
          undo.textContent = Drupal.t('Restore the previous text');
          undo.addEventListener('click', (e) => {
            e.preventDefault();
            textarea.value = previous;
            undo.remove();
          });
          status.after(undo);
        } else {
          status.textContent = Drupal.t('No draft: @reason', { '@reason': data.error || 'error' });
        }
      } catch (e) {
        status.textContent = Drupal.t('No draft: the request failed.');
      } finally {
        button.disabled = false;
      }
    });
    textarea.parentNode.insertBefore(button, textarea);
    textarea.parentNode.insertBefore(status, textarea);
  };

  Drupal.behaviors.whats360Placeholders = {
    attach(context) {
      const settings = (drupalSettings.whats360OrderAlerts) || {};
      context.querySelectorAll('textarea.whats360-template').forEach((textarea) => {
        if (textarea.dataset.whats360Ready) {
          return;
        }
        textarea.dataset.whats360Ready = '1';
        const bar = document.createElement('div');
        bar.className = 'whats360-placeholder-bar';
        placeholders.forEach((placeholder) => {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'button button--small';
          button.textContent = placeholder;
          button.addEventListener('click', (event) => {
            event.preventDefault();
            insertAtCursor(textarea, placeholder);
          });
          bar.appendChild(button);
        });
        textarea.parentNode.insertBefore(bar, textarea);
        if (settings.aiEnabled) {
          draftButton(textarea, settings);
        }
      });
    },
  };
})(Drupal, drupalSettings);
