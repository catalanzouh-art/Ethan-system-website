(function () {
  var form = document.getElementById('contact-form');
  var button = document.getElementById('submit');
  var status = document.getElementById('status');

  var TEXT = {
    sending: { en: 'Sending…', ar: 'جارٍ الإرسال...' },
    sent:    { en: 'Thank you! Your message has been sent.', ar: 'شكرًا! تم إرسال رسالتك.' },
    failed:  { en: 'Your message was not sent. Please try again or email us directly.',
               ar: 'لم يتم إرسال رسالتك. يرجى المحاولة مرة أخرى أو مراسلتنا مباشرةً.' }
  };

  /* Going through data-en/data-ar keeps the text right if the language is switched */
  function setText(el, t) {
    el.dataset.en = t.en;
    el.dataset.ar = t.ar;
    el.textContent = document.documentElement.lang === 'ar' ? t.ar : t.en;
  }

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    var label = { en: button.dataset.en, ar: button.dataset.ar };
    var data = Object.fromEntries(new FormData(form));
    data.lang = document.documentElement.lang;

    button.disabled = true;
    setText(button, TEXT.sending);
    setText(status, { en: '', ar: '' });
    status.classList.remove('error');

    try {
      var res = await fetch(form.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });
      var reply = await res.json();
      if (!res.ok || !reply.success) throw new Error(reply.error || res.status);
      setText(status, TEXT.sent);
      form.reset();
    } catch (err) {
      console.error('Contact form:', err);
      status.classList.add('error');
      setText(status, TEXT.failed);
    } finally {
      button.disabled = false;
      setText(button, label);
    }
  });
})();
