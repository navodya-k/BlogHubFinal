// BlogHub client-side interactions

document.addEventListener('DOMContentLoaded', () => {
  // Mobile navigation
  const mobileToggle = document.getElementById('mobile-toggle');
  const navMenu = document.getElementById('nav-menu');

  if (mobileToggle && navMenu) {
    mobileToggle.addEventListener('click', () => {
      navMenu.classList.toggle('active');

      const icon = mobileToggle.querySelector('i');

      if (icon) {
        icon.className = navMenu.classList.contains('active')
          ? 'fa-solid fa-xmark'
          : 'fa-solid fa-bars';
      }
    });
  }

  // Delete confirmation
  const deleteButtons = document.querySelectorAll('.js-confirm-delete');

  deleteButtons.forEach((button) => {
    button.addEventListener('click', (event) => {
      const confirmMessage =
        button.getAttribute('data-confirm') ||
        'Are you sure you want to delete this item?';

      if (!confirm(confirmMessage)) {
        event.preventDefault();
      }
    });
  });

  // Cover image preview
  const imageInput = document.getElementById('cover_image');
  const imagePreview = document.getElementById('image-preview');

  if (imageInput && imagePreview) {
    imageInput.addEventListener('change', function () {
      const file = this.files[0];

      if (!file) {
        imagePreview.src = '';
        imagePreview.style.display = 'none';
        return;
      }

      const reader = new FileReader();

      reader.onload = function (event) {
        imagePreview.src = event.target.result;
        imagePreview.style.display = 'block';
      };

      reader.readAsDataURL(file);
    });
  }

  // Simple Markdown toolbar
  const contentTextarea = document.getElementById('blog_content');
  const markdownButtons = document.querySelectorAll('.md-btn');

  if (contentTextarea && markdownButtons.length > 0) {
    markdownButtons.forEach((button) => {
      button.addEventListener('click', (event) => {
        event.preventDefault();

        insertMarkdown(
          contentTextarea,
          button.getAttribute('data-md')
        );
      });
    });
  }
});

function insertMarkdown(textarea, type) {
  const start = textarea.selectionStart;
  const end = textarea.selectionEnd;
  const selectedText = textarea.value.substring(start, end);

  let replacement = selectedText;

  switch (type) {
    case 'bold':
      replacement = `**${selectedText || 'Bold text'}**`;
      break;

    case 'italic':
      replacement = `*${selectedText || 'Italic text'}*`;
      break;

    case 'heading':
      replacement = `\n## ${selectedText || 'Heading'}\n`;
      break;
  }

  textarea.value =
    textarea.value.substring(0, start) +
    replacement +
    textarea.value.substring(end);

  textarea.focus();

  const cursorPosition = start + replacement.length;
  textarea.selectionStart = cursorPosition;
  textarea.selectionEnd = cursorPosition;
}
