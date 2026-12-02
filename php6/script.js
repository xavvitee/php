const API_URL = 'api.php?resource=articles';

const results = document.getElementById('results');
const searchInput = document.getElementById('search');
const form = document.getElementById('add-form');
const formError = document.getElementById('form-error');

let articles = [];      // останній отриманий список
let requestCounter = 0; // номер останнього запиту (захист від застарілих відповідей)

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

// Єдина функція звернення до API: перевіряє код статусу і поле success
async function apiRequest(url, options) {
  const response = await fetch(url, options);

  let body;
  try {
    body = await response.json();
  } catch (e) {
    throw new Error('Сервер повернув не JSON (код ' + response.status + ')');
  }

  if (!response.ok || !body.success) {
    const error = new Error(body.error || 'Помилка сервера: ' + response.status);
    error.fields = body.fields || {};
    throw error;
  }
  return body.data;
}

function articleHtml(a) {
  return `<article>
    <h3>${escapeHtml(a.title)}</h3>
    <small>${escapeHtml(a.author)} · ${escapeHtml(a.published_at)}</small>
    <p>${escapeHtml(a.content)}</p>
    <button type="button" class="publish" data-id="${a.id}">Опублікувати зараз</button>
  </article>`;
}

function render() {
  const term = searchInput.value.trim().toLowerCase();
  const list = articles.filter((a) => a.title.toLowerCase().includes(term));
  results.innerHTML = list.length
    ? list.map(articleHtml).join('')
    : '<p>Нічого не знайдено.</p>';
}

function showError(message) {
  results.innerHTML = `<p class="error">${escapeHtml(message)}</p>`;
}

async function loadList() {
  const myRequest = ++requestCounter;
  try {
    const data = await apiRequest(API_URL);
    if (myRequest !== requestCounter) return; // прийшла застаріла відповідь
    articles = data;
    render();
  } catch (err) {
    if (myRequest !== requestCounter) return;
    showError(err.message || 'Помилка мережі');
  }
}

loadList();

// Пошук за заголовком виконується на клієнті по вже завантаженому списку
searchInput.addEventListener('input', render);

// Створення статті (POST, 201)
form.addEventListener('submit', async (event) => {
  event.preventDefault();
  formError.textContent = '';
  const payload = Object.fromEntries(new FormData(form));

  try {
    await apiRequest(API_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    form.reset();
    searchInput.value = '';
    loadList();
  } catch (err) {
    const details = Object.values(err.fields || {}).join('; ');
    formError.textContent = err.message + (details ? ': ' + details : '');
  }
});

// Доменна дія publish (делегування подій на кнопки в списку)
results.addEventListener('click', async (event) => {
  const button = event.target.closest('button.publish');
  if (!button) return;

  button.disabled = true;
  try {
    await apiRequest(API_URL + '&action=publish&id=' + encodeURIComponent(button.dataset.id), {
      method: 'POST',
    });
    loadList();
  } catch (err) {
    button.disabled = false;
    alert(err.message || 'Помилка мережі');
  }
});
