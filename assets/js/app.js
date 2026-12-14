document.querySelectorAll('[data-qty-minus],[data-qty-plus]').forEach((button) => {
  button.addEventListener('click', () => {
    const input = button.parentElement.querySelector('input');
    const current = Number(input.value) || 1;
    input.value = button.hasAttribute('data-qty-minus') ? Math.max(1, current - 1) : Math.min(99, current + 1);
  });
});
