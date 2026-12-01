/* Contact page: pre-select the enquiry topic from ?service=<slug> or ?product=<slug>
   (links from service and product pages pass these). */
(function () {
  const sel = document.getElementById('cInterest');
  if (!sel) return;
  const qs = new URLSearchParams(location.search);
  const slug = qs.get('service') || qs.get('product');
  if (!slug) return;
  const words = slug.replace(/-/g, ' ').toLowerCase();
  const opt = [...sel.options].find((o) => o.value.toLowerCase().replace(/^product:\s*/, '').replace(/-/g, ' ') === words);
  if (opt) sel.value = opt.value;
})();

/* Contact page: if the server sent the visitor back (?error=…), say what went wrong above the form. */
(function () {
  const code = new URLSearchParams(location.search).get('error');
  const form = document.getElementById('enquiry');
  if (!code || !form) return;
  const MSG = {
    missing: 'Please fill in your name, a valid email address, what you are interested in and your project details.',
    consent: 'Please tick the consent box so we can respond to your enquiry.',
    size: 'The attachment is larger than 3 MB. Please attach a smaller file, or send it by WhatsApp or to info@vsharksolutions.com.',
    type: 'That file can’t be attached. Please use a PDF, Word, JPG, PNG, WEBP, HEIC, STL, STEP, IGES, OBJ, PLY or ZIP file (the content must match its type).',
    upload: 'The file didn’t upload completely. Please try again.',
    rate: 'We have received several enquiries from your connection in a short time. Please try again in an hour, or message us on WhatsApp.',
    captcha: 'Please complete the security check above the Send button and try again.',
    links: 'Please remove web links from your message (we don’t accept links, to keep out spam). You can attach the file, or send it to info@vsharksolutions.com.',
  };
  const note = document.createElement('p');
  note.className = 'cform__error';
  note.setAttribute('role', 'alert');
  note.textContent = MSG[code] || 'Sorry, your enquiry could not be sent. Please email info@vsharksolutions.com or message us on WhatsApp.';
  form.prepend(note);
})();

/* Contact page: check the attachment before upload. The server limit is 3 MB; a larger request would be
   rejected by the host with a bare error page, so stop it here and show the friendly message instead. */
(function () {
  const form = document.getElementById('enquiry');
  const input = form && form.querySelector('input[type="file"][name="attachment"]');
  if (!input) return;
  const MAX = 3 * 1024 * 1024;
  const OK = /\.(pdf|docx?|jpe?g|png|webp|heic|stl|step|stp|igs|iges|obj|ply|zip)$/i;
  function check() {
    const f = input.files && input.files[0];
    let msg = '';
    if (f && f.size > MAX) msg = 'This file is larger than 3 MB. Please attach a smaller file, or send it by WhatsApp or to info@vsharksolutions.com.';
    else if (f && !OK.test(f.name)) msg = 'That file type can’t be attached. Please use PDF, Word, JPG, PNG, WEBP, HEIC, STL, STEP, IGES, OBJ, PLY or ZIP.';
    input.setCustomValidity(msg);
    return !msg;
  }
  input.addEventListener('change', () => { if (!check()) input.reportValidity(); });
  form.addEventListener('submit', (e) => { if (!check()) { e.preventDefault(); input.reportValidity(); } });
})();

/* Contact page: spam checks. form_ms tells the server how long the form was open (bots send instantly or never
   run this script); links in the message are stopped here with a clear note, the server refuses them too. */
(function () {
  const form = document.getElementById('enquiry');
  if (!form) return;
  const opened = Date.now();
  const ms = form.querySelector('input[name="form_ms"]');
  const msg = form.querySelector('[name="message"]');
  const LINK = /(https?:|ftp:)\/\/|www\.|\[url|<a\s|\b[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}\/\S/i;
  function check() {
    const bad = msg && LINK.test(msg.value);
    if (msg) msg.setCustomValidity(bad ? 'Please remove web links. You can attach the file, or send it to info@vsharksolutions.com.' : '');
    return !bad;
  }
  if (msg) msg.addEventListener('input', () => { if (msg.validationMessage) check(); });
  form.addEventListener('submit', (e) => {
    if (ms) ms.value = String(Date.now() - opened);
    if (!check()) { e.preventDefault(); msg.reportValidity(); }
  });
})();
