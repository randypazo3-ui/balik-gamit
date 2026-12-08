document.addEventListener('DOMContentLoaded', () => {
  // Mobile menu
  const menuBtn = document.querySelector('.menu-btn');
  const menu = document.querySelector('.sidebar .menu');
  menuBtn?.addEventListener('click', () => {
    menuBtn.setAttribute('aria-expanded', menu.classList.toggle('open'));
  });

  // Label table cells with their column name (used by the phone card layout)
  document.querySelectorAll('table').forEach(table => {
    const heads = [...table.querySelectorAll('thead th')].map(th => th.textContent.trim());
    table.querySelectorAll('tbody tr').forEach(row => {
      [...row.cells].forEach((cell, i) => {
        if (heads[i] && !cell.hasAttribute('colspan')) cell.dataset.label = heads[i];
      });
    });
  });

  // Auto-hide success messages
  const success = document.querySelector('main > .alert.success');
  if (success) setTimeout(() => success.remove(), 4000);

  // Filters apply as soon as a dropdown changes
  document.querySelectorAll('#filter-form select').forEach(select =>
    select.addEventListener('change', () => select.form.submit()));

  // Confirmation dialog for delete forms
  const dialog = document.getElementById('confirm-dialog');
  let pendingForm = null;
  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
      event.preventDefault();
      pendingForm = form;
      document.getElementById('confirm-text').textContent = form.dataset.confirm;
      dialog.showModal();
    });
  });
  dialog?.addEventListener('click', event => {
    const answer = event.target.dataset.answer;
    if (!answer) return;
    dialog.close();
    if (answer === 'yes') pendingForm.submit(); // submit() skips the listener above
  });

  // Live table filter on the dashboard
  const tableSearch = document.getElementById('table-search');
  tableSearch?.addEventListener('input', () => {
    const term = tableSearch.value.toLowerCase();
    document.querySelectorAll('#items-table tbody tr').forEach(row => {
      const text = [...row.cells].slice(0, -1).map(c => c.textContent).join(' ').toLowerCase();
      row.hidden = !text.includes(term);
    });
  });

  // Item form: character counter, photo preview, validation
  const form = document.getElementById('item-form');
  if (!form) return;

  const description = form.elements.description;
  const counter = document.getElementById('char-count');
  const updateCount = () => counter.textContent = description.value.length;
  description.addEventListener('input', updateCount);
  updateCount();

  const imageInput = document.getElementById('image');
  const preview = document.getElementById('preview');
  imageInput.addEventListener('change', () => {
    const file = imageInput.files[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
      alert('Please choose a JPG, PNG, or WEBP image that is 2 MB or smaller.');
      imageInput.value = '';
      return;
    }
    preview.src = URL.createObjectURL(file);
    preview.hidden = false;
  });

  // Reject fields that contain only spaces
  const textFields = form.querySelectorAll('input[type="text"], textarea');
  textFields.forEach(field => field.addEventListener('input', () => field.setCustomValidity('')));
  form.querySelector('[type="submit"]').addEventListener('click', () => {
    textFields.forEach(field =>
      field.setCustomValidity(field.value && !field.value.trim() ? 'This field cannot be blank.' : ''));
  });
});
