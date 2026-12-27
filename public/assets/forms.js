// Shared by the home page and standalone catalog pages. No dependency on the animation bundle.
(() => {
  'use strict';
  const $ = selector => document.querySelector(selector);
  const lang = document.documentElement.lang;
  const text = (fa, en) => lang === 'fa' ? fa : en;
  const locale = text('fa-IR', 'en-US');
  const {items, csrf} = JSON.parse($('#data9').textContent);
  const modal = $('dialog'), extra = $('#extra'), heading = modal.querySelector('h3');
  const trackLabel = text('پیگیری درخواست یا سفارش', 'Track a request or order');
  const money = value => value.toLocaleString(locale) + text(' تومان', ' toman');
  const storageKey = 'wc9.cart';
  const limit = 30;
  const cart = new Set();
  let sending = false;
  heading.id = 'dialogTitle';
  heading.tabIndex = -1;
  modal.setAttribute('aria-labelledby', heading.id);

  function view(title, message = '') {
    heading.textContent = title;
    modal.querySelector('p').textContent = message;
    extra.replaceChildren();
    if (!modal.open) modal.showModal();
    heading.focus({preventScroll:true});
    modal.scrollTop = 0;
  }
  function el(tag, value, parent = extra) {
    const node = document.createElement(tag);
    node.textContent = value;
    parent.append(node);
    return node;
  }
  function action(label, fn, parent = extra) {
    const btn = el('button', label, parent);
    btn.className = 'btn';
    btn.type = 'button';
    btn.onclick = () => { if (!sending) fn(); };
    return btn;
  }
  function syncCart(save = true) {
    $('#basket span').textContent = cart.size.toLocaleString(locale);
    if (save) try { localStorage.setItem(storageKey, JSON.stringify([...cart])); } catch {}
  }
  function loadCart() {
    try {
      const stored = JSON.parse(localStorage.getItem(storageKey) || '[]');
      if (!Array.isArray(stored)) return;
      cart.clear();
      for (const id of stored) {
        if (Number.isInteger(id) && id > 0 && id <= 2147483647) cart.add(id);
        if (cart.size === limit) break;
      }
    } catch {}
    syncCart(false);
  }
  function add(id) {
    if (!(items[id]?.price > 0)) return;
    if (cart.size >= limit && !cart.has(id)) {
      view(text('سبد خرید پر است', 'Cart is full'), text('در هر درخواست تا ۳۰ مورد مجاز است.', 'Up to 30 items per request.'));
      action(text('نمایش سبد خرید', 'View cart'), basket);
      return;
    }
    cart.add(id);
    syncCart();
    basket();
  }
  function basket() {
    view(text('سبد خرید', 'Cart'), cart.size
      ? text('فقط درخواست خرید ثبت می‌شود. پرداخت و تحویل آنلاین فعال نیست.', 'Order request only. Online payment and delivery are not enabled.')
      : text('سبد خریدت خالی است.', 'Your cart is empty.'));
    let total = 0, available = true;
    for (const id of cart) {
      const item = items[id];
      const row = el('div', '');
      row.className = 'line';
      if (item?.price > 0) {
        total += item.price;
        el('span', item.title + ' · ' + money(item.price), row);
      } else {
        available = false;
        el('span', '#' + id + text(' · در این زبان در دسترس نیست.', ' · Unavailable in this language.'), row);
      }
      action(text('حذف', 'Remove'), () => { cart.delete(id); syncCart(); basket(); }, row);
    }
    if (!available) {
      el('small', text('زبان را تغییر دهید یا موارد ناموجود را حذف کنید.', 'Switch language or remove unavailable items.'));
    } else if (cart.size) {
      el('b', text('جمع: ', 'Total: ') + money(total));
      requestForm('order');
    } else {
      action(text('رفتن به فروشگاه', 'Go to shop'), () => {
        modal.close();
        if ($('#store')) $('#store').scrollIntoView();
        else location.assign('?lang=' + lang + '#store');
      });
    }
    action(trackLabel, () => tracking());
  }
  function lesson() {
    view(text('درس اول · صفحه معرفی', 'Lesson one · About page'), text('یک فایل به نام index.html بساز. کد زیر را در آن ذخیره کن و با مرورگر باز کن.', 'Create index.html, save the following code and open it in your browser.'));
    el('code', `<!doctype html>\n<html lang="${lang}" dir="${document.documentElement.dir}">\n<meta charset="utf-8">\n<title>${text('معرفی من', 'About me')}</title>\n<h1>${text('سلام، من میثم هستم', 'Hello, I’m Meisam')}</h1>\n<p>${text('به طراحی وب علاقه دارم.', 'I love web design.')}</p>\n</html>`);
    el('span', text('تمرین: نام خودت را جایگزین کن و یک پاراگراف دیگر برای مهارت‌هایت بنویس.', 'Exercise: use your name and add a paragraph about your skills.'));
  }
  function tracking(ref = '', email = '') {
    view(trackLabel, text('ایمیل ثبت‌شده و کد پیگیری را وارد کنید.', 'Enter the original email address and reference.'));
    requestForm('track', ref, email);
  }
  function showStatus(data) {
    const kinds = {order:text('درخواست خرید', 'Order request'), support:text('پشتیبانی', 'Support'), project:text('پروژه', 'Project')};
    const date = new Intl.DateTimeFormat(locale, {dateStyle:'medium', timeStyle:'short', timeZone:'Asia/Tehran'});
    view(kinds[data.kind], (data.closed ? text('بسته', 'Closed') : text('باز', 'Open')) + ' · ' + date.format(data.created * 1000) + text(' به وقت تهران', ' Tehran'));
    const details = el('div', data.details);
    details.className = 'prose';
    details.dir = 'auto';
    if (data.kind === 'order') {
      el('b', money(data.total));
      el('small', text('وضعیت درخواست نشان‌دهندهٔ پرداخت نیست.', 'Request status does not indicate payment.'));
    }
    el('b', text('پاسخ مدیر', 'Admin reply'));
    const reply = el('div', data.reply || text('هنوز پاسخی ثبت نشده است.', 'No reply yet.'));
    reply.dir = 'auto';
    reply.className = 'prose';
    action(trackLabel, () => tracking());
  }
  function showReceipt(data, email) {
    view(text('درخواست ثبت شد', 'Request received'), text('کد پیگیری را ذخیره کنید. برای مشاهدهٔ پاسخ، از همین کد و ایمیل ثبت‌شده استفاده کنید. ایمیل یا پیامک ارسال نمی‌شود.', 'Save this reference. Use it with your email to check the reply. No email or SMS will be sent.'));
    const code = el('code', data.ref);
    code.className = 'receipt';
    const copy = action(text('کپی کد پیگیری', 'Copy reference'), async () => {
      try {
        await navigator.clipboard.writeText(data.ref);
        copy.textContent = text('کپی شد', 'Copied');
      } catch {
        window.getSelection()?.selectAllChildren(code);
        copy.textContent = text('کد انتخاب شد. آن را کپی کنید.', 'Selected. Copy the text.');
      }
    });
    if (data.total) el('b', money(data.total));
    action(trackLabel, () => tracking(data.ref, email));
  }
  function requestForm(mode, reference = '', originalEmail = '') {
    const order = mode === 'order', track = mode === 'track';
    const ids = [...cart];
    const form = el('form', '');
    form.method = 'post';
    if (order) form.dataset.cart = '';
    function field(tag, name, label) {
      const node = el(tag, '', el('label', label, form));
      node.name = name;
      node.required = true;
      return node;
    }
    if (track) {
      const ref = field('input', 'ref', text('کد پیگیری', 'Reference'));
      Object.assign(ref, {dir:'ltr', autocomplete:'off', maxLength:32, pattern:'[0-9a-fA-F]{32}', value:reference});
      ref.spellcheck = false;
    } else if (!order) {
      const kind = field('select', 'kind', text('نوع درخواست', 'Request type'));
      kind.add(new Option(text('پشتیبانی', 'Support'), 'support'));
      kind.add(new Option(text('پروژه', 'Project'), 'project'));
      const message = field('textarea', 'message', text('متن درخواست', 'Message'));
      Object.assign(message, {dir:'auto', minLength:5, maxLength:2000, rows:4});
    }
    const email = field('input', 'email', text('ایمیل تماس', 'Contact email'));
    Object.assign(email, {type:'email', dir:'ltr', autocomplete:'email', maxLength:254, value:originalEmail});
    if (!track) el('small', text('اطلاعات روی سرور ذخیره می‌شود. رمز یا اطلاعات بانکی ننویسید.', 'Stored on the server. Do not include passwords or banking information.'), form);
    const status = el('output', '', form);
    status.setAttribute('aria-live', 'polite');
    const send = el('button', track ? text('مشاهدهٔ وضعیت', 'Check status') : order ? text('ثبت درخواست خرید', 'Submit order request') : text('ارسال درخواست', 'Send request'), form);
    send.className = 'btn primary';
    // Reuse the same nonce if a response is lost. Only the server generates the tracking reference.
    const nonce = Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
    form.onsubmit = async event => {
      event.preventDefault();
      if (sending) return;
      const body = new URLSearchParams(new FormData(form));
      body.set('csrf', csrf);
      if (track || order) body.set('kind', mode);
      if (!track) body.set('nonce', nonce);
      if (order) {
        body.set('items', ids.join(','));
        body.set('versions', ids.map(id => items[id].rev).join(','));
      }
      sending = true;
      send.disabled = true;
      status.textContent = text('در حال بررسی…', 'Please wait…');
      const controller = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 20000);
      try {
        const res = await fetch('index.php?lang=' + lang, {method:'POST', body, signal:controller.signal, redirect:'error'});
        if (!res.ok) throw res.status;
        const data = await res.json();
        if (track) return showStatus(data);
        if (order) { ids.forEach(id => cart.delete(id)); syncCart(); }
        showReceipt(data, body.get('email'));
      } catch (err) {
        const errors = {
          403:text('نشست پایان یافته است. صفحه را تازه کنید.', 'Session expired. Reload the page.'),
          404:text('کد پیگیری یا ایمیل درست نیست.', 'Reference or email does not match.'),
          409:text('اطلاعات تغییر کرده است. صفحه را تازه و قیمت‌ها را بررسی کنید.', 'Details changed. Refresh the page and check the prices.'),
          422:text('اطلاعات فرم را بررسی کنید.', 'Check the form fields.'),
          429:text('کمی بعد دوباره تلاش کنید.', 'Please try again later.')
        };
        status.textContent = errors[err] || text('پاسخی دریافت نشد. همین فرم را دوباره ارسال کنید.', 'No confirmation. Retry this same form.');
      } finally {
        clearTimeout(timeout);
        sending = false;
        send.disabled = false;
      }
    };
  }
  document.addEventListener('click', event => {
    const target = event.target.closest('[data-item],[data-add],[data-lesson]');
    if (!target || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (target.hasAttribute('data-item')) {
      const id = target.dataset.item;
      const template = document.getElementById('detail-' + id);
      if (!template || !items[id]) return;
      event.preventDefault();
      view(items[id].title);
      extra.append(template.content.cloneNode(true));
    } else if (target.hasAttribute('data-add')) add(Number(target.dataset.add));
    else lesson();
  });
  modal.addEventListener('cancel', e => { if (sending) e.preventDefault(); });
  modal.querySelector('form[method="dialog"]').onsubmit = e => { if (sending) e.preventDefault(); };
  modal.addEventListener('close', () => { if (!modal.open) extra.replaceChildren(); });
  $('#basket').onclick = basket;
  $('#profile')?.addEventListener('click', () => {
    view($('#profile').textContent);
    action(trackLabel, () => tracking());
    requestForm('support');
  });
  $('#admin')?.addEventListener('click', () => location.assign('admin.php'));
  window.addEventListener('storage', e => {
    if (e.key !== storageKey && e.key !== null) return;
    loadCart();
    if (!sending && extra.querySelector('form[data-cart]')) basket();
  });
  window.addEventListener('pageshow', e => { if (e.persisted) { modal.close(); loadCart(); } });
  loadCart();
})();
