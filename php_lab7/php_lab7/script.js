const $ = (id) => document.getElementById(id);
const API = 'api.php?resource=articles';
let listSeq = 0; // захист від застарілих відповідей: приймаємо лише відповідь на останній запит
let currentAuthor = '';

function esc(s) {
  const d = document.createElement('div');
  d.textContent = String(s);
  return d.innerHTML;
}

async function call(url, options) {
  const r = await fetch(url, options);
  const body = await r.json().catch(() => ({ success: false, error: 'Некоректна відповідь сервера' }));
  if (!r.ok || !body.success) {
    const fields = body.fields ? ' (' + Object.values(body.fields).join('; ') + ')' : '';
    throw new Error((body.error || 'Помилка сервера: ' + r.status) + fields);
  }
  return { data: body.data, h: r.headers };
}

function showPerf(h, label) {
  const t = h.get('X-Exec-Time-Ms'), m = h.get('X-Peak-Memory-MB'), q = h.get('X-SQL-Queries');
  if (t === null) return;
  $('perf').innerHTML = `<span>${esc(label)}</span><span>Час: <b>${esc(t)} мс</b></span>` +
    `<span>Пам'ять: <b>${esc(m)} МБ</b></span><span>SQL-запитів: <b>${esc(q)}</b></span>`;
}

function articleHtml(a) {
  const count = a.author_article_count !== undefined
    ? `<span class="badge">статей автора: ${esc(a.author_article_count)}</span>` : '';
  return `<article><h3>${esc(a.title)}</h3>
    <small><button class="link" data-author="${esc(a.author)}">${esc(a.author)}</button> · ${esc(a.published_at)}</small>${count}
    <p>${esc(a.content)}</p></article>`;
}

function implParam() { return '&impl=' + encodeURIComponent($('impl').value); }

async function loadRecent() {
  try {
    const { data, h } = await call(API + '&recent=5' + implParam());
    $('recent').innerHTML = data.length
      ? data.map(a => `<li>${esc(a.published_at)} — ${esc(a.title)}</li>`).join('')
      : '<li>Статей поки немає</li>';
    showPerf(h, 'Останні статті');
  } catch (e) {
    $('recent').innerHTML = `<li class="error">${esc(e.message)}</li>`;
  }
}

async function loadList() {
  const seq = ++listSeq;
  const url = currentAuthor
    ? API + '&author=' + encodeURIComponent(currentAuthor)
    : API + implParam();
  try {
    const { data, h } = await call(url);
    if (seq !== listSeq) return; // прийшла застаріла відповідь - ігноруємо
    $('listTitle').textContent = currentAuthor ? `Статті автора «${currentAuthor}»` : 'Усі статті';
    $('list').innerHTML = data.length ? data.map(articleHtml).join('') : 'Нічого не знайдено.';
    showPerf(h, currentAuthor ? 'Пошук за автором' : 'Список статей');
  } catch (e) {
    if (seq === listSeq) $('list').innerHTML = `<p class="error">${esc(e.message)}</p>`;
  }
}

function reloadAll() { loadRecent(); loadList(); }

$('find').addEventListener('click', () => { currentAuthor = $('author').value.trim(); loadList(); });
$('author').addEventListener('keydown', (e) => { if (e.key === 'Enter') $('find').click(); });
$('reset').addEventListener('click', () => { $('author').value = ''; currentAuthor = ''; loadList(); });
$('impl').addEventListener('change', reloadAll);
$('list').addEventListener('click', (e) => {
  const b = e.target.closest('button[data-author]');
  if (b) { currentAuthor = b.dataset.author; $('author').value = currentAuthor; loadList(); }
});

$('addForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = Object.fromEntries(new FormData($('addForm')));
  $('msg').textContent = '';
  try {
    await call(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
    $('addForm').reset();
    $('msg').className = 'ok';
    $('msg').textContent = 'Статтю додано';
    currentAuthor = ''; $('author').value = '';
    reloadAll(); // кеш на сервері вже скинуто
  } catch (err) {
    $('msg').className = 'error';
    $('msg').textContent = err.message;
  }
});

reloadAll();
