/**
 * @file
 * Inserts a placeholder at the cursor in a message template.
 */
((Drupal) => {
  const placeholders = [
    '{site_name}',
    '{customer_name}',
    '{order_number}',
    '{order_total}',
    '{order_status}',
    '{tracking_link}',
    '{customer_phone}',
  ];

  Drupal.behaviors.whats360Placeholders = {
    attach(context) {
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
            const start = textarea.selectionStart || 0;
            const end = textarea.selectionEnd || 0;
            const value = textarea.value;
            textarea.value = value.slice(0, start) + placeholder + value.slice(end);
            textarea.focus();
            textarea.selectionStart = start + placeholder.length;
            textarea.selectionEnd = start + placeholder.length;
          });
          bar.appendChild(button);
        });
        textarea.parentNode.insertBefore(bar, textarea);
      });
    },
  };
})(Drupal);
