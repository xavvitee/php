const $ = (id) => document.getElementById(id);
const token = document.querySelector('meta[name="csrf-token"]').content;
let lastSeq = 0; // захист від застарілих відповідей

async function api(query, options) {
  const res = await fetch('api.php?resource=articles' + query, options);
  const body = await res.json();
  if (!body.success) throw new Error(body.error);
  return body.data;
}

// textContent не виконує HTML, тому XSS неможливий
function add(parent, tag, text) {
  const el = document.createElement(tag);
  el.textContent = text;
  parent.append(el);
  return el;
}

async function load() {
  const seq = ++lastSeq;
  try {
    const list = await api('&q=' + encodeURIComponent($('search').value));
    if (seq !== lastSeq) return;
    $('results').replaceChildren();
    for (const a of list) {
      const box = add($('results'), 'article', '');
      add(box, 'h3', a.title);
      add(box, 'small', a.author + ', ' + a.published_at);
      add(box, 'p', a.content);
    }
    if (!list.length) add($('results'), 'p', 'Нічого не знайдено.');
  } catch (e) {
    if (seq === lastSeq) $('msg').textContent = e.message;
  }
}

$('search').addEventListener('input', load);
$('add').addEventListener('submit', async (event) => {
  event.preventDefault();
  $('msg').textContent = '';
  try {
    await api('', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
      body: JSON.stringify(Object.fromEntries(new FormData($('add')))),
    });
    $('add').reset();
    load();
  } catch (e) {
    $('msg').textContent = e.message;
  }
});
load();
