// MEROS admin panel: o'chirishdan oldin tasdiqlash va select o'zgarganda formani avtomatik yuborish.
document.addEventListener('submit', function (event) {
  var form = event.target;
  var question = form.getAttribute('data-confirm');
  if (question && !window.confirm(question)) {
    event.preventDefault();
  }
});

document.addEventListener('change', function (event) {
  var form = event.target.closest('form[data-autosubmit]');
  if (form && event.target.tagName === 'SELECT') {
    form.submit();
  }
});
