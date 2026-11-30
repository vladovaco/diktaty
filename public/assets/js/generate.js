// Formulár „Diktát na mieru“: voľby podľa ročníka, odoslanie a čakanie na výsledok.

import { $, api, plural, showError, sleep } from './api.js';

const config = JSON.parse($('generate-data').textContent);
const aiForm = $('panel-ai');
const ownForm = $('panel-own');
const POLL_MS = 2000;

let grade = Number(aiForm.querySelector('input[name="grade"]:checked').value);
let words = config.defaultWords[grade];
let wordsChosen = false;

const wordsText = (n) => plural(n, ['slovo', 'slová', 'slov']);

/* ---------- Záložky ---------- */

const TABS = ['ai', 'own'];
function selectTab(name, focus = false) {
  for (const tab of TABS) {
    const selected = tab === name;
    const button = $(`tab-${tab}`);
    button.setAttribute('aria-selected', String(selected));
    button.tabIndex = selected ? 0 : -1;
    $(`panel-${tab}`).hidden = !selected;
    if (selected && focus) button.focus();
  }
}
for (const tab of TABS) $(`tab-${tab}`).addEventListener('click', () => selectTab(tab));
document.querySelector('.tabs').addEventListener('keydown', (event) => {
  if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
  selectTab($('tab-ai').getAttribute('aria-selected') === 'true' ? 'own' : 'ai', true);
});

/* ---------- Voľby ---------- */

function syncGrade() {
  for (const input of document.querySelectorAll('input[name="grade"], input[name="own-grade"]')) {
    input.checked = Number(input.value) === grade;
  }
  // Ponúkajú sa len javy, ktoré sa v danom ročníku preberajú.
  for (const input of $('focus').querySelectorAll('input')) {
    const fits = input.dataset.grades.split(',').includes(String(grade));
    input.closest('.chip').hidden = !fits;
    if (!fits) input.checked = false;
  }
  syncFocus();
  if (!wordsChosen) words = config.defaultWords[grade];
  renderWords();
}

function syncFocus(changed = null) {
  const inputs = [...$('focus').querySelectorAll('input')];
  const mix = inputs.find((i) => i.value === 'mix');
  // Zmiešaný pravopis sa nekombinuje s konkrétnymi javmi.
  if (changed && changed.checked) {
    for (const input of inputs) {
      if (changed === mix ? input !== mix : input === mix) input.checked = false;
    }
  }
  if (!inputs.some((i) => i.checked)) mix.checked = true;
  $('letters-field').hidden = !inputs.find((i) => i.value === 'vybrane').checked;
  const letters = [...$('letters').querySelectorAll('input')];
  if (!letters.some((i) => i.checked)) letters.forEach((i) => (i.checked = true));
}

function renderWords() {
  $('words-value').textContent = wordsText(words);
  $('words-less').disabled = words <= config.wordsMin;
  $('words-more').disabled = words >= config.wordsMax;
  $('words-hint').textContent = `Bežný diktát v ${grade}. ročníku má okolo ${config.defaultWords[grade]} slov.`;
}

function stepWords(direction) {
  words = Math.min(config.wordsMax, Math.max(config.wordsMin, words + direction * config.wordsStep));
  wordsChosen = true;
  renderWords();
}

function onChange(event) {
  const input = event.target;
  if (input.name === 'grade' || input.name === 'own-grade') {
    grade = Number(input.value);
    syncGrade();
  } else if (input.name === 'topic') {
    const custom = input.value === '';
    $('custom-topic').hidden = !custom;
    if (custom) $('custom-topic').focus();
  } else if (input.name === 'focus') {
    syncFocus(input);
  } else if (input.name === 'letters') {
    syncFocus();
  }
}

/* ---------- Odoslanie ---------- */

function showMaking(on) {
  $('generate-page').hidden = on;
  $('making').hidden = !on;
  if (on) $('making-title').focus({ preventScroll: true });
  window.scrollTo(0, 0);
}

async function waitUntilReady(id) {
  for (;;) {
    await sleep(POLL_MS);
    const state = await api(`/api/na-mieru/${id}`);
    if (state.status === 'ready') return state;
    if (state.status === 'failed') throw new Error(state.error || 'Diktát sa nepodarilo vymyslieť.');
  }
}

async function submit(body, errorId) {
  $(errorId).hidden = true;
  showMaking(true);
  try {
    let result = await api('/api/na-mieru', { method: 'POST', body });
    if (result.status === 'generating') result = await waitUntilReady(result.id);
    location.href = result.url;
  } catch (error) {
    showMaking(false);
    showError(errorId, error.message);
  }
}

aiForm.addEventListener('submit', (event) => {
  event.preventDefault();
  let topic = aiForm.querySelector('input[name="topic"]:checked').value;
  if (topic === '?') topic = config.topics[Math.floor(Math.random() * config.topics.length)];
  if (topic === '') topic = $('custom-topic').value.trim();
  if (!topic) {
    showError('ai-error', 'Napíšte, o čom má diktát byť, alebo vyberte inú tému.');
    $('custom-topic').focus();
    return;
  }
  const checked = (name) => [...aiForm.querySelectorAll(`input[name="${name}"]:checked`)].map((i) => i.value);
  submit({ kind: 'ai', grade, topic, words, focus: checked('focus'), letters: checked('letters') }, 'ai-error');
});

ownForm.addEventListener('submit', (event) => {
  event.preventDefault();
  const text = $('own-text').value.trim();
  if (text.split(/\s+/).length < 2) {
    showError('own-error', 'Najprv napíšte alebo vložte text diktátu.');
    $('own-text').focus();
    return;
  }
  submit({ kind: 'own', grade, text }, 'own-error');
});

aiForm.addEventListener('change', onChange);
ownForm.addEventListener('change', onChange);
$('words-less').addEventListener('click', () => stepWords(-1));
$('words-more').addEventListener('click', () => stepWords(1));
$('own-text').addEventListener('input', () => {
  const count = $('own-text').value.trim().split(/\s+/).filter(Boolean).length;
  $('own-count').textContent = count ? wordsText(count) : '';
});

syncGrade();
