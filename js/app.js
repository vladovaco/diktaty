// Rozhranie: zadanie diktátu, diktovanie, kontrola a nastavenia.

import {
  CHUNK_WORDS,
  CUSTOM_TOPIC,
  DEFAULT_WORDS,
  GRADES,
  LETTERS,
  RANDOM_TOPIC,
  TOPICS,
  WORDS_MAX,
  WORDS_MIN,
  WORDS_STEP,
  focusBrief,
  focusForGrade,
  focusLabel,
} from './data.js';
import { bare, chunkSentence, countWords, isWord, normalizeSpaces, splitSentences, tokenize } from './text.js';
import * as store from './store.js';
import { generateDictation } from './generator.js';
import { AudioStore, FALLBACK_MODELS, Player, listModels, listVoices } from './tts.js';

const SLOW_RATE = 0.8;
const TEST_SENTENCE = 'Dobrý deň. Dnes si napíšeme diktát.';
const MODES = [
  { id: 'chunks', label: 'Po častiach viet' },
  { id: 'sentences', label: 'Po celých vetách' },
];

const $ = (id) => document.getElementById(id);
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function el(tag, props = {}, ...children) {
  const node = document.createElement(tag);
  for (const [key, value] of Object.entries(props)) {
    if (key === 'class') node.className = value;
    else if (key in node) node[key] = value;
    else node.setAttribute(key, value);
  }
  node.append(...children);
  return node;
}

function chip({ type, name, value, label, checked, ariaLabel }) {
  const input = el('input', { type, name, value, checked });
  if (ariaLabel) input.setAttribute('aria-label', ariaLabel);
  return el('label', { class: 'chip' }, input, el('span', { class: 'chip-face' }, label));
}

function plural(count, [one, few, many]) {
  if (count === 1) return `${count} ${one}`;
  return `${count} ${count >= 2 && count <= 4 ? few : many}`;
}

const wordsText = (n) => plural(n, ['slovo', 'slová', 'slov']);

function showError(id, message, detail = '') {
  const box = $(id);
  box.replaceChildren(message);
  if (detail) box.append(el('small', {}, detail));
  box.hidden = false;
}

function hideError(id) {
  $(id).hidden = true;
}

/* ---------- Stav ---------- */

let settings = store.getSettings();
const form = {
  grade: 3,
  topic: TOPICS[0],
  customTopic: '',
  focus: ['mix'],
  letters: [...LETTERS],
  words: DEFAULT_WORDS[3],
  wordsChosen: false,
  ...store.getForm(),
};

const player = new Player();
const audio = new AudioStore(() => ({ key: settings.elevenKey, voiceId: settings.voiceId, model: settings.ttsModel }));

const session = {
  dictation: null,
  mode: 'chunks',
  steps: [],
  index: -1, // -1 = ešte sa nezačalo písať
  resumed: false,
};

// Každá nová hlasová akcia zneplatní tú predchádzajúcu.
let speechToken = 0;
function beginSpeech() {
  player.stop();
  const token = ++speechToken;
  return () => token === speechToken;
}

let screen = '';
let making = null;
let reading = false; // práve sa číta celý diktát
let voices = null;
let models = null;

const voiceReady = () => Boolean(settings.elevenKey && settings.voiceId);

/* ---------- Obrazovky ---------- */

const ROUTES = { '#/': 'home', '#/diktat': 'player', '#/kontrola': 'check', '#/nastavenia': 'settings' };
const HEADINGS = { making: 'making-title', player: 'player-position', check: 'check-title', settings: 'settings-title' };

function show(name) {
  if (screen === name) return;
  beginSpeech();
  reading = false;
  screen = name;
  for (const section of document.querySelectorAll('.screen')) {
    section.hidden = section.id !== `screen-${name}`;
  }
  window.scrollTo(0, 0);
  keepAwake(name === 'player');
  if (HEADINGS[name]) $(HEADINGS[name]).focus({ preventScroll: true });
}

function restoreSession() {
  const saved = store.getCurrent();
  if (!saved?.dictation?.sentences?.length) return false;
  openSession(saved.dictation, saved.index ?? -1);
  session.resumed = session.index >= 0;
  return true;
}

function route() {
  importSettingsFromLink();
  const name = ROUTES[location.hash] || 'home';
  if ((name === 'player' || name === 'check') && !session.dictation && !restoreSession()) {
    location.replace('#/');
    return;
  }
  if (making) making.abort(); // odchod z čakania na diktát ho zruší
  show(name);
  if (name === 'home') renderHome();
  if (name === 'player') {
    renderPlayer();
    setIdleStatus();
  }
  if (name === 'check') renderCheck();
  if (name === 'settings') renderSettings();
}

let wakeLock = null;
async function keepAwake(on) {
  try {
    if (on && !wakeLock && 'wakeLock' in navigator) {
      wakeLock = await navigator.wakeLock.request('screen');
      wakeLock.addEventListener('release', () => (wakeLock = null));
    } else if (!on && wakeLock) {
      await wakeLock.release();
    }
  } catch {
    // Zámok obrazovky je len pohodlie; bez neho sa nič nepokazí.
  }
}

/* ---------- Domov ---------- */

const TABS = ['new', 'own', 'past'];

function selectTab(name, focus = false) {
  for (const tab of TABS) {
    const selected = tab === name;
    const button = $(`tab-${tab}`);
    button.setAttribute('aria-selected', String(selected));
    button.tabIndex = selected ? 0 : -1;
    $(`panel-${tab}`).hidden = !selected;
    if (selected && focus) button.focus();
  }
  if (name === 'past') renderPast();
}

function renderNotice() {
  let text = '';
  if (!voiceReady()) text = 'Aby aplikácia vedela diktovať, treba najprv nastaviť hlas. Je to úloha pre rodiča.';
  else if (!settings.anthropicKey) text = 'Na vymýšľanie nových diktátov chýba kľúč Claude. Vlastný text sa diktovať dá.';
  $('setup-notice-text').textContent = text;
  $('setup-notice').hidden = !text;
}

function renderGrades() {
  for (const [id, name] of [
    ['grades', 'grade'],
    ['own-grades', 'own-grade'],
  ]) {
    $(id).replaceChildren(
      ...GRADES.map((g) =>
        chip({ type: 'radio', name, value: String(g), label: `${g}.`, checked: g === form.grade, ariaLabel: `${g}. ročník` }),
      ),
    );
  }
}

function renderTopics() {
  $('topics').replaceChildren(
    ...[RANDOM_TOPIC, ...TOPICS, CUSTOM_TOPIC].map((t) =>
      chip({ type: 'radio', name: 'topic', value: t, label: t, checked: t === form.topic }),
    ),
  );
  const custom = $('custom-topic');
  custom.hidden = form.topic !== CUSTOM_TOPIC;
  custom.value = form.customTopic;
}

function syncGrades() {
  for (const input of document.querySelectorAll('input[name="grade"], input[name="own-grade"]')) {
    input.checked = Number(input.value) === form.grade;
  }
}

function renderFocus() {
  const available = focusForGrade(form.grade);
  form.focus = form.focus.filter((id) => available.some((f) => f.id === id));
  $('focus').replaceChildren(
    ...available.map((f) => chip({ type: 'checkbox', name: 'focus', value: f.id, label: f.label })),
  );
  $('letters').replaceChildren(
    ...LETTERS.map((l) => chip({ type: 'checkbox', name: 'letter', value: l, label: l.toUpperCase() })),
  );
  syncFocus();
}

function syncFocus() {
  if (!form.focus.length) form.focus = ['mix'];
  if (!form.letters.length) form.letters = [...LETTERS];
  for (const input of $('focus').querySelectorAll('input')) input.checked = form.focus.includes(input.value);
  for (const input of $('letters').querySelectorAll('input')) input.checked = form.letters.includes(input.value);
  $('letters-field').hidden = !form.focus.includes('vybrane');
}

function renderWords() {
  $('words-value').textContent = wordsText(form.words);
  $('words-less').disabled = form.words <= WORDS_MIN;
  $('words-more').disabled = form.words >= WORDS_MAX;
  $('words-hint').textContent = `Bežný diktát v ${form.grade}. ročníku má okolo ${DEFAULT_WORDS[form.grade]} slov.`;
}

function renderOwnCount() {
  const count = countWords($('own-text').value);
  $('own-count').textContent = count ? wordsText(count) : '';
}

function renderForm() {
  renderGrades();
  renderTopics();
  renderFocus();
  renderWords();
}

function renderHome() {
  renderNotice();
  hideError('new-error');
  hideError('own-error');
  if (!$('panel-past').hidden) renderPast();
}

function saveForm() {
  store.saveForm(form);
}

function setGrade(grade) {
  form.grade = grade;
  if (!form.wordsChosen) form.words = DEFAULT_WORDS[grade];
  saveForm();
  syncGrades();
  renderFocus();
  renderWords();
}

function onFormChange(event) {
  const input = event.target;
  if (input.name === 'grade' || input.name === 'own-grade') {
    setGrade(Number(input.value));
    return;
  }
  if (input.name === 'topic') {
    form.topic = input.value;
    $('custom-topic').hidden = form.topic !== CUSTOM_TOPIC;
    if (form.topic === CUSTOM_TOPIC) $('custom-topic').focus();
  } else if (input.id === 'custom-topic') {
    form.customTopic = input.value;
  } else if (input.name === 'focus') {
    // Zmiešaný pravopis sa nekombinuje s konkrétnymi javmi.
    if (input.value === 'mix' || !input.checked) form.focus = form.focus.filter((id) => id !== input.value);
    if (input.checked) form.focus = input.value === 'mix' ? ['mix'] : [...form.focus.filter((id) => id !== 'mix'), input.value];
    syncFocus();
  } else if (input.name === 'letter') {
    form.letters = [...$('letters').querySelectorAll('input:checked')].map((i) => i.value);
    syncFocus();
  }
  saveForm();
}

function stepWords(direction) {
  form.words = Math.min(WORDS_MAX, Math.max(WORDS_MIN, form.words + direction * WORDS_STEP));
  form.wordsChosen = true;
  saveForm();
  renderWords();
}

function newDictation(fields) {
  return {
    id: globalThis.crypto?.randomUUID?.() ?? `d${Date.now()}`,
    createdAt: Date.now(),
    grade: form.grade,
    errors: null,
    focusWords: [],
    ...fields,
    words: countWords(fields.sentences.map((s) => s.text).join(' ')),
  };
}

function pointToNotice() {
  renderNotice();
  $('setup-notice').scrollIntoView({ block: 'center' });
}

async function onCreate(event) {
  event.preventDefault();
  hideError('new-error');
  if (!voiceReady() || !settings.anthropicKey) {
    showError('new-error', 'Najprv treba v nastaveniach zadať kľúče a vybrať hlas. Popros o to rodiča.');
    pointToNotice();
    return;
  }
  let topic = form.topic;
  if (topic === CUSTOM_TOPIC) {
    topic = normalizeSpaces(form.customTopic);
    if (!topic) {
      showError('new-error', 'Napíš, o čom má diktát byť, alebo vyber inú tému.');
      $('custom-topic').focus();
      return;
    }
  } else if (topic === RANDOM_TOPIC) {
    topic = TOPICS[Math.floor(Math.random() * TOPICS.length)];
  }

  player.unlock();
  making = new AbortController();
  show('making');
  try {
    const result = await generateDictation({
      apiKey: settings.anthropicKey,
      signal: making.signal,
      grade: form.grade,
      topic,
      words: form.words,
      focusBriefs: focusBrief(form.focus, form.letters),
      chunkWords: CHUNK_WORDS[form.grade],
      avoidTitles: store
        .getHistory()
        .filter((d) => d.source === 'ai')
        .slice(0, 8)
        .map((d) => d.title),
    });
    making = null;
    startSession(newDictation({ source: 'ai', topic, focus: focusLabel(form.focus, form.letters), ...result }));
  } catch (error) {
    making = null;
    if (screen === 'making') show('home');
    renderHome();
    if (error.code !== 'aborted') showError('new-error', error.message, error.detail);
  }
}

function onOwnText(event) {
  event.preventDefault();
  hideError('own-error');
  const text = normalizeSpaces($('own-text').value);
  if (countWords(text) < 2) {
    showError('own-error', 'Najprv napíš alebo vlož text diktátu.');
    $('own-text').focus();
    return;
  }
  if (!voiceReady()) {
    showError('own-error', 'Najprv treba v nastaveniach nastaviť hlas. Popros o to rodiča.');
    pointToNotice();
    return;
  }
  player.unlock();
  const sentences = splitSentences(text).map((s) => ({ text: s, chunks: chunkSentence(s, CHUNK_WORDS[form.grade]) }));
  const opening = text.split(' ').slice(0, 4).join(' ');
  startSession(newDictation({ source: 'own', title: opening.replace(/[.,;:!?…]+$/, '') + '…', sentences }));
}

function describeDictation(d) {
  const parts = [d.source === 'own' ? 'vlastný text' : `${d.grade}. ročník`, wordsText(d.words)];
  if (d.focus) parts.push(d.focus.toLowerCase());
  return parts.join(' · ');
}

function renderPast() {
  const items = store.getHistory();
  const date = new Intl.DateTimeFormat('sk', { day: 'numeric', month: 'numeric' });
  $('past-empty').hidden = items.length > 0;
  $('past-clear').hidden = items.length === 0;
  $('past-list').replaceChildren(
    ...items.map((d) => {
      const meta = [date.format(d.createdAt), describeDictation(d)];
      if (d.errors !== null) meta.push(plural(d.errors, ['chyba', 'chyby', 'chýb']));
      const text = el('button', { type: 'button', class: 'btn btn-quiet' }, 'Text');
      text.addEventListener('click', () => {
        openSession(d, -1);
        location.hash = '#/kontrola';
      });
      const dictate = el('button', { type: 'button', class: 'btn btn-quiet' }, 'Diktovať');
      dictate.addEventListener('click', () => {
        if (!voiceReady()) return pointToNotice();
        player.unlock();
        startSession(d);
      });
      return el(
        'li',
        { class: 'pastitem' },
        el('p', { class: 'pastitem-title' }, d.title),
        el('p', { class: 'pastitem-meta' }, meta.join(' · ')),
        el('div', { class: 'pastitem-actions' }, text, dictate),
      );
    }),
  );
}

/* ---------- Diktovanie ---------- */

function buildSteps(dictation, mode) {
  const steps = [];
  dictation.sentences.forEach((sentence, si) => {
    const parts = mode === 'sentences' ? [sentence.text] : sentence.chunks;
    // `lead` = veta zaznie celá na počúvanie, až potom sa diktuje po častiach.
    steps.push({ kind: 'sentence', si, text: sentence.text, lead: parts.length > 1 });
    if (parts.length > 1) parts.forEach((text, ci) => steps.push({ kind: 'chunk', si, ci, text }));
  });
  return steps;
}

function openSession(dictation, index) {
  if (session.dictation?.id !== dictation.id) audio.clear();
  session.dictation = dictation;
  session.mode = settings.mode;
  session.steps = buildSteps(dictation, settings.mode);
  session.index = Math.min(index, session.steps.length - 1);
  session.resumed = false;
  store.setCurrent({ dictation, index: session.index });
  buildNotebook();
}

function startSession(dictation) {
  openSession(dictation, -1);
  store.addToHistory(dictation);
  if (location.hash === '#/diktat') route();
  else location.hash = '#/diktat';
}

function buildNotebook() {
  const { dictation, mode } = session;
  const longest = Math.max(...dictation.sentences.map((s) => s.text.length));
  $('notebook-lines').replaceChildren(
    ...dictation.sentences.map((sentence, si) => {
      const parts = mode === 'sentences' ? [sentence.text] : sentence.chunks;
      const strokes = el('span', { class: 'nb-strokes' });
      strokes.style.width = `${Math.max(20, Math.round((sentence.text.length / longest) * 100))}%`;
      for (const part of parts) {
        const stroke = el('i', { class: 'nb-stroke' });
        stroke.style.flex = `${part.length} 1 0`;
        strokes.append(stroke);
      }
      return el('li', { class: 'nb-line' }, el('span', { class: 'nb-no' }, String(si + 1)), strokes);
    }),
  );
}

// `heardUpTo` sa používa pri čítaní celého diktátu: riadky po túto vetu už zazneli.
function paintNotebook(heardUpTo = null) {
  const step = session.steps[session.index];
  const notebook = $('notebook');
  [...$('notebook-lines').children].forEach((line, si) => {
    const current = heardUpTo !== null ? si === heardUpTo : Boolean(step) && step.si === si;
    line.classList.toggle('is-current', current);
    [...line.querySelectorAll('.nb-stroke')].forEach((stroke, ci) => {
      let state = '';
      if (heardUpTo !== null) {
        if (si <= heardUpTo) state = 'is-heard';
      } else if (step) {
        if (si < step.si) state = 'is-done';
        else if (si === step.si && step.kind === 'sentence') state = step.lead ? 'is-heard' : 'is-now';
        else if (si === step.si) state = ci < step.ci ? 'is-done' : ci === step.ci ? 'is-now' : '';
      }
      stroke.className = `nb-stroke ${state}`.trim();
    });
    if (current) {
      notebook.scrollTo({ top: line.offsetTop - (notebook.clientHeight - line.offsetHeight) / 2, behavior: 'smooth' });
    }
  });
}

function setStatus(state, title, sub = '') {
  $('player-status').dataset.state = state;
  $('status-title').textContent = title;
  $('status-sub').textContent = sub;
}

function setIdleStatus() {
  const { steps, index, dictation } = session;
  if (index < 0) {
    const size = `${plural(dictation.sentences.length, ['veta', 'vety', 'viet'])}, ${wordsText(dictation.words)}`;
    setStatus('intro', 'Priprav si zošit a pero', size);
  } else if (session.resumed) {
    setStatus('idle', 'Pokračujeme', 'Ťukni na Ešte raz a prečítam ti túto časť znova.');
  } else if (steps[index].lead) {
    // Celá veta už zaznela, písať sa začne až po častiach.
    setStatus('idle', 'Ideme písať', 'Ťukni na Ďalej.');
  } else {
    const last = index === steps.length - 1;
    setStatus('idle', 'Píš', `Keď máš napísané, ťukni na ${last ? 'Hotovo' : 'Ďalej'}.`);
  }
}

function setSpeechError(error) {
  const hint = session.index < 0 ? 'Skús to ešte raz.' : 'Ťukni na Ešte raz.';
  const blocked = error?.name === 'NotAllowedError';
  const message = blocked ? 'Zvuk sa nespustil.' : error?.message || 'Hlas sa nepodarilo pripraviť.';
  setStatus('error', message, [error?.detail, hint].filter(Boolean).join(' '));
}

function renderPlayer() {
  const { dictation, steps, index } = session;
  const started = index >= 0;
  // Názov diktátu sa tu neukazuje – prezradil by, ako sa slová píšu.
  $('player-position').textContent = started
    ? `Veta ${steps[index].si + 1} z ${dictation.sentences.length}`
    : dictation.source === 'own'
      ? 'Vlastný text'
      : 'Diktát';
  $('controls-intro').hidden = started;
  $('controls-run').hidden = !started;
  $('player-slow').checked = settings.slow;
  player.setRate(settings.slow ? SLOW_RATE : 1);
  setIntroListening(false);

  if (started) {
    const last = index === steps.length - 1;
    $('ctl-back').disabled = previousWritable(index) === -1;
    $('ctl-next-label').textContent = last ? 'Hotovo' : 'Ďalej';
    $('ctl-next-icon').setAttribute('href', last ? '#i-check' : '#i-next');
    const single = session.mode === 'sentences';
    $('ctl-sentence').hidden = single;
    $('ctl-sentence').parentElement.classList.toggle('is-single', single);
  } else {
    // Prvé nahrávky sa pripravia vopred, aby diktát začal bez čakania.
    if (voiceReady()) audio.prefetch(steps.slice(0, 2).map((s) => s.text));
  }
  paintNotebook();
}

// Prehrá text. Vráti true, ak dohral celý a medzitým neprišla iná akcia.
async function say(text, playingTitle, playingSub = '') {
  const live = beginSpeech();
  const slowLoad = setTimeout(() => live() && setStatus('loading', 'Pripravujem hlas'), 180);
  let url;
  try {
    url = await audio.get(text, true);
  } catch (error) {
    if (live()) setSpeechError(error);
    return false;
  } finally {
    clearTimeout(slowLoad);
  }
  if (!live()) return false;
  setStatus('playing', playingTitle, playingSub);
  try {
    await player.play(url);
  } catch (error) {
    if (live()) setSpeechError(error);
    return false;
  }
  return live();
}

function previousWritable(index) {
  for (let i = index - 1; i >= 0; i--) {
    if (!session.steps[i].lead) return i;
  }
  return -1;
}

async function goTo(index) {
  const step = session.steps[index];
  session.index = index;
  session.resumed = false;
  store.setCurrent({ dictation: session.dictation, index });
  renderPlayer();
  audio.prefetch(session.steps.slice(index + 1, index + 3).map((s) => s.text));

  const finished = step.lead
    ? await say(step.text, 'Počúvaj celú vetu', 'Ešte nepíš.')
    : await say(step.text, 'Počúvaj a píš');
  if (!finished) return;
  if (!step.lead) return setIdleStatus();

  // Po celej vete nasleduje rovno jej prvá časť.
  const live = beginSpeech();
  await sleep(600);
  if (live()) goTo(index + 1);
}

async function repeatStep() {
  const step = session.steps[session.index];
  if (step.lead) return goTo(session.index);
  session.resumed = false;
  if (await say(step.text, 'Počúvaj a píš')) setIdleStatus();
}

async function repeatSentence() {
  const { text } = session.dictation.sentences[session.steps[session.index].si];
  session.resumed = false;
  if (await say(text, 'Počúvaj celú vetu')) setIdleStatus();
}

function setIntroListening(on) {
  reading = on;
  $('intro-listen-label').textContent = on ? 'Zastaviť čítanie' : 'Najprv si vypočuť celý diktát';
}

// Prečíta všetky vety za sebou. `onSentence` dostane číslo práve čítanej vety.
async function readAll(onSentence, onError) {
  const { sentences } = session.dictation;
  const live = beginSpeech();
  for (let si = 0; si < sentences.length; si++) {
    onSentence(si, 'loading');
    let url;
    try {
      url = await audio.get(sentences[si].text, true);
    } catch (error) {
      if (live()) onError(error);
      return false;
    }
    if (!live()) return false;
    if (sentences[si + 1]) audio.prefetch([sentences[si + 1].text]);
    onSentence(si, 'playing');
    try {
      await player.play(url);
    } catch (error) {
      if (live()) onError(error);
      return false;
    }
    if (!live()) return false;
    await sleep(450);
    if (!live()) return false;
  }
  return true;
}

async function toggleIntroListening() {
  if (reading) {
    beginSpeech();
    renderPlayer();
    setIdleStatus();
    return;
  }
  setIntroListening(true);
  const finished = await readAll(
    (si, state) => {
      paintNotebook(si);
      if (state === 'playing') setStatus('playing', 'Počúvaj celý diktát', 'Ešte nepíš.');
    },
    (error) => {
      setIntroListening(false);
      setSpeechError(error);
    },
  );
  if (finished) {
    renderPlayer();
    setIdleStatus();
  }
}

function finishDictation() {
  beginSpeech();
  location.hash = '#/kontrola';
}

/* ---------- Kontrola ---------- */

function renderCheck() {
  const d = session.dictation;
  const focusWords = new Set(d.focusWords.map(bare));
  $('check-title').textContent = d.title;
  $('check-meta').textContent = describeDictation(d);
  $('check-text').replaceChildren(
    ...d.sentences.flatMap((sentence, si) => {
      const span = el('span', { class: 'sent', role: 'button', tabIndex: 0 });
      span.dataset.si = String(si);
      for (const token of tokenize(sentence.text)) {
        span.append(isWord(token) && focusWords.has(bare(token)) ? el('span', { class: 'fw' }, token) : token);
      }
      return [span, ' '];
    }),
  );
  const marked = $('check-text').querySelector('.fw') !== null;
  $('check-hint').textContent =
    (marked ? 'Červenou sú podčiarknuté slová, v ktorých sa najľahšie urobí chyba. ' : '') +
    (voiceReady() ? 'Ťukni na vetu a prečítam ti ju.' : '');
  $('check-listen').hidden = !voiceReady();
  hideError('check-error');
  setCheckListening(false);
  renderErrors();
}

function renderErrors() {
  const { errors } = session.dictation;
  $('errors-value').textContent = errors === null ? '–' : String(errors);
  $('errors-less').disabled = !errors;
}

function stepErrors(direction) {
  const d = session.dictation;
  d.errors = Math.max(0, (d.errors ?? (direction > 0 ? -1 : 0)) + direction);
  store.updateHistory(d.id, { errors: d.errors });
  store.setCurrent({ dictation: d, index: session.index });
  renderErrors();
}

function markSentence(si) {
  for (const span of $('check-text').querySelectorAll('.sent')) {
    span.classList.toggle('is-playing', Number(span.dataset.si) === si);
  }
}

function setCheckListening(on) {
  reading = on;
  $('check-listen-label').textContent = on ? 'Zastaviť čítanie' : 'Prečítať celý diktát';
  $('check-listen-icon').setAttribute('href', on ? '#i-stop' : '#i-speaker');
  if (!on) markSentence(-1);
}

function onCheckSpeechError(error) {
  setCheckListening(false);
  showError('check-error', error?.message || 'Hlas sa nepodarilo pripraviť.', error?.detail);
}

async function toggleCheckListening() {
  player.unlock();
  hideError('check-error');
  if (reading) {
    beginSpeech();
    setCheckListening(false);
    return;
  }
  setCheckListening(true);
  if (await readAll((si) => markSentence(si), onCheckSpeechError)) setCheckListening(false);
}

async function readCheckSentence(si) {
  if (!voiceReady()) return;
  player.unlock();
  hideError('check-error');
  setCheckListening(false);
  const live = beginSpeech();
  markSentence(si);
  try {
    const url = await audio.get(session.dictation.sentences[si].text, true);
    if (!live()) return;
    await player.play(url);
  } catch (error) {
    if (live()) onCheckSpeechError(error);
    return;
  }
  if (live()) markSentence(-1);
}

/* ---------- Nastavenia ---------- */

function fillVoices() {
  const select = $('set-voice');
  const list = [...(voices || [])];
  if (settings.voiceId && !list.some((v) => v.id === settings.voiceId)) {
    list.unshift({ id: settings.voiceId, name: settings.voiceName || 'Uložený hlas', slovak: false });
  }
  if (!list.length) {
    select.replaceChildren(el('option', { value: '' }, 'Najprv načítaj hlasy z účtu'));
    select.disabled = true;
    return;
  }
  select.disabled = false;
  select.replaceChildren(
    ...list.map((v) => el('option', { value: v.id, selected: v.id === settings.voiceId }, v.slovak ? `${v.name} (slovenský)` : v.name)),
  );
}

function fillModels() {
  const list = [...(models || FALLBACK_MODELS)];
  if (!list.some((m) => m.id === settings.ttsModel)) list.unshift({ id: settings.ttsModel, name: settings.ttsModel });
  $('set-model').replaceChildren(
    ...list.map((m) => el('option', { value: m.id, selected: m.id === settings.ttsModel }, m.name)),
  );
}

function renderSettings() {
  $('set-eleven-key').value = settings.elevenKey;
  $('set-anthropic-key').value = settings.anthropicKey;
  $('set-voice-id').value = settings.voiceId;
  $('set-mode').replaceChildren(
    ...MODES.map((m) => chip({ type: 'radio', name: 'mode', value: m.id, label: m.label, checked: m.id === settings.mode })),
  );
  fillVoices();
  fillModels();
  if (settings.elevenKey && !voices) loadVoices();
}

function updateSettings(patch) {
  const voiceChanged = ['elevenKey', 'voiceId', 'ttsModel'].some((k) => k in patch && patch[k] !== settings[k]);
  settings = store.saveSettings(patch);
  if (voiceChanged) audio.clear();
}

async function loadVoices() {
  const status = $('set-voices-status');
  if (!settings.elevenKey) {
    status.textContent = 'Najprv zadaj API kľúč ElevenLabs.';
    return;
  }
  status.textContent = 'Načítavam hlasy…';
  const key = settings.elevenKey;
  const [voiceResult, modelResult] = await Promise.allSettled([listVoices(key), listModels(key)]);
  if (key !== settings.elevenKey) return;

  if (modelResult.status === 'fulfilled' && modelResult.value.length) models = modelResult.value;
  fillModels();

  if (voiceResult.status === 'rejected') {
    voices = null;
    const error = voiceResult.reason;
    status.textContent =
      error.code?.includes('missing_permissions') || error.status === 403
        ? 'Kľúč nemá povolené čítať zoznam hlasov. Pridaj mu to povolenie alebo zadaj ID hlasu ručne.'
        : error.message;
    fillVoices();
    return;
  }
  voices = voiceResult.value;
  if (!settings.voiceId && voices.length) {
    updateSettings({ voiceId: voices[0].id, voiceName: voices[0].name });
    $('set-voice-id').value = settings.voiceId;
  }
  const slovakCount = voices.filter((v) => v.slovak).length;
  status.textContent = voices.length
    ? `Načítané: ${plural(voices.length, ['hlas', 'hlasy', 'hlasov'])}, z toho slovenských ${slovakCount}.`
    : 'V účte nie sú žiadne hlasy. Pridaj si slovenský hlas v knižnici hlasov ElevenLabs.';
  fillVoices();
}

function onSettingsChange(event) {
  const input = event.target;
  if (input.id === 'set-eleven-key') {
    voices = null;
    models = null;
    updateSettings({ elevenKey: input.value.trim() });
    $('set-voices-status').textContent = '';
    fillVoices();
    if (settings.elevenKey) loadVoices();
  } else if (input.id === 'set-anthropic-key') {
    updateSettings({ anthropicKey: input.value.trim() });
  } else if (input.id === 'set-voice') {
    const voice = (voices || []).find((v) => v.id === input.value);
    updateSettings({ voiceId: input.value, voiceName: voice?.name || settings.voiceName });
    $('set-voice-id').value = settings.voiceId;
  } else if (input.id === 'set-voice-id') {
    updateSettings({ voiceId: input.value.trim(), voiceName: '' });
    fillVoices();
  } else if (input.id === 'set-model') {
    updateSettings({ ttsModel: input.value });
  } else if (input.name === 'mode') {
    updateSettings({ mode: input.value });
  }
}

async function testVoice() {
  const status = $('set-test-status');
  if (!voiceReady()) {
    status.textContent = 'Najprv zadaj kľúč ElevenLabs a vyber hlas.';
    return;
  }
  player.unlock();
  player.setRate(1);
  const live = beginSpeech();
  status.textContent = 'Pripravujem ukážku…';
  try {
    const url = await audio.get(TEST_SENTENCE, true);
    if (!live()) return;
    status.textContent = 'Takto bude znieť diktát.';
    await player.play(url);
  } catch (error) {
    if (live()) status.textContent = [error.message, error.detail].filter(Boolean).join(' ');
  }
}

async function shareSettings() {
  const status = $('set-share-status');
  const url = `${location.origin}${location.pathname}#nastavenie=${store.exportSettings()}`;
  status.textContent = '';
  if (navigator.share) {
    try {
      await navigator.share({ title: 'Diktáty – nastavenie', url });
      return;
    } catch (error) {
      if (error.name === 'AbortError') return;
    }
  }
  try {
    await navigator.clipboard.writeText(url);
    status.textContent = 'Odkaz je skopírovaný. Otvor ho v telefóne dieťaťa.';
  } catch {
    const field = $('set-share-link');
    field.hidden = false;
    field.value = url;
    field.select();
    status.textContent = 'Skopíruj odkaz a otvor ho v telefóne dieťaťa.';
  }
}

function importSettingsFromLink() {
  const match = location.hash.match(/^#nastavenie=(.+)$/);
  if (!match) return;
  history.replaceState(null, '', `${location.pathname}${location.search}#/`);
  const patch = store.parseExportedSettings(match[1]);
  if (!patch) return;
  if (confirm('Odkaz obsahuje nastavenia aplikácie Diktáty vrátane kľúčov. Uložiť ich do tohto zariadenia?')) {
    updateSettings(patch);
  }
}

/* ---------- Zapojenie ---------- */

function bind() {
  for (const tab of TABS) {
    $(`tab-${tab}`).addEventListener('click', () => selectTab(tab));
  }
  document.querySelector('.tabs').addEventListener('keydown', (event) => {
    if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
    const current = TABS.findIndex((t) => $(`tab-${t}`).getAttribute('aria-selected') === 'true');
    const next = (current + (event.key === 'ArrowRight' ? 1 : -1) + TABS.length) % TABS.length;
    selectTab(TABS[next], true);
  });

  $('panel-new').addEventListener('change', onFormChange);
  $('panel-new').addEventListener('submit', onCreate);
  $('custom-topic').addEventListener('input', (event) => {
    form.customTopic = event.target.value;
  });
  $('words-less').addEventListener('click', () => stepWords(-1));
  $('words-more').addEventListener('click', () => stepWords(1));

  $('panel-own').addEventListener('change', onFormChange);
  $('panel-own').addEventListener('submit', onOwnText);
  $('own-text').addEventListener('input', renderOwnCount);

  $('past-clear').addEventListener('click', () => {
    if (!confirm('Vymazať všetky uložené diktáty?')) return;
    store.clearHistory();
    renderPast();
  });

  $('making-cancel').addEventListener('click', () => making?.abort());

  $('player-close').addEventListener('click', (event) => {
    if (session.index >= 0 && !confirm('Naozaj chceš diktát ukončiť?')) event.preventDefault();
  });
  $('player-slow').addEventListener('change', (event) => {
    updateSettings({ slow: event.target.checked });
    player.setRate(settings.slow ? SLOW_RATE : 1);
  });
  $('intro-listen').addEventListener('click', () => {
    player.unlock();
    toggleIntroListening();
  });
  $('intro-start').addEventListener('click', () => {
    player.unlock();
    goTo(0);
  });
  $('ctl-next').addEventListener('click', () => {
    player.unlock();
    if (session.index >= session.steps.length - 1) finishDictation();
    else goTo(session.index + 1);
  });
  $('ctl-back').addEventListener('click', () => {
    player.unlock();
    const previous = previousWritable(session.index);
    if (previous !== -1) goTo(previous);
  });
  $('ctl-repeat').addEventListener('click', () => {
    player.unlock();
    repeatStep();
  });
  $('ctl-sentence').addEventListener('click', () => {
    player.unlock();
    repeatSentence();
  });

  $('check-listen').addEventListener('click', toggleCheckListening);
  $('check-text').addEventListener('click', (event) => {
    const span = event.target.closest('.sent');
    if (span) readCheckSentence(Number(span.dataset.si));
  });
  $('check-text').addEventListener('keydown', (event) => {
    const span = event.target.closest('.sent');
    if (!span || (event.key !== 'Enter' && event.key !== ' ')) return;
    event.preventDefault();
    readCheckSentence(Number(span.dataset.si));
  });
  $('errors-less').addEventListener('click', () => stepErrors(-1));
  $('errors-more').addEventListener('click', () => stepErrors(1));
  $('check-again').addEventListener('click', () => {
    if (!voiceReady()) {
      location.hash = '#/';
      return;
    }
    player.unlock();
    startSession(session.dictation);
  });

  $('screen-settings').addEventListener('change', onSettingsChange);
  $('set-load-voices').addEventListener('click', loadVoices);
  $('set-test-voice').addEventListener('click', testVoice);
  $('set-share').addEventListener('click', shareSettings);

  document.addEventListener('keydown', (event) => {
    if (screen !== 'player' || session.index < 0 || event.target.closest('input, select, textarea')) return;
    if (event.key === 'ArrowRight') $('ctl-next').click();
    if (event.key === 'ArrowLeft') $('ctl-back').click();
  });
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && screen === 'player') keepAwake(true);
  });
  window.addEventListener('hashchange', route);
}

bind();
renderForm();
renderOwnCount();
route();
