// Diktovanie a kontrola jedného diktátu.

import { $, api, el, loadPrefs, plural, savePrefs, sleep } from './api.js';
import { AudioStore, Player } from './audio.js';
import { setupReport } from './report.js';
import { bare, isWord, tokenize } from './text.js';

const SLOW_RATE = 0.8;
const RESUME_KEY = 'diktaty.resume';

const data = JSON.parse($('dictation-data').textContent);
const prefs = loadPrefs();
const player = new Player();
const audio = new AudioStore(data.audioBase);

const session = {
  attemptId: data.attemptId,
  errors: data.errors,
  steps: [],
  index: -1, // -1 = ešte sa nezačalo písať
  resumed: false,
};

let screen = 'player';
let reading = false; // práve sa číta celý diktát

// Každá nová hlasová akcia zneplatní tú predchádzajúcu.
let speechToken = 0;
function beginSpeech() {
  player.stop();
  const token = ++speechToken;
  return () => token === speechToken;
}

const wordsText = (n) => plural(n, ['slovo', 'slová', 'slov']);

/* ---------- Kroky ---------- */

function buildSteps() {
  const steps = [];
  data.sentences.forEach((sentence, si) => {
    const parts = prefs.mode === 'sentences' ? [sentence.text] : sentence.chunks;
    // `lead` = veta zaznie celá na počúvanie, až potom sa diktuje po častiach.
    steps.push({ kind: 'sentence', si, clip: `s${si}`, text: sentence.text, lead: parts.length > 1 });
    if (parts.length > 1) parts.forEach((text, ci) => steps.push({ kind: 'chunk', si, ci, clip: `s${si}c${ci}`, text }));
  });
  session.steps = steps;
}

function rememberPosition() {
  try {
    localStorage.setItem(RESUME_KEY, JSON.stringify({ attemptId: session.attemptId, index: session.index, mode: prefs.mode }));
  } catch {
    // bez úložiska sa po obnovení stránky začne odznova
  }
}

function restorePosition() {
  try {
    const saved = JSON.parse(localStorage.getItem(RESUME_KEY) || 'null');
    if (saved && saved.attemptId === session.attemptId && saved.mode === prefs.mode && saved.index >= 0) {
      session.index = Math.min(saved.index, session.steps.length - 1);
      session.resumed = true;
    }
  } catch {
    // poškodený záznam sa ignoruje
  }
}

async function ensureAttempt() {
  if (session.attemptId) return;
  try {
    session.attemptId = (await api(`/api/diktat/${data.id}/zaciatok`, { method: 'POST', body: { childId: data.childId } })).attemptId;
  } catch {
    // história sa nezapíše, diktovať sa dá aj tak
  }
}

/* ---------- Zošit ---------- */

function buildNotebook() {
  const longest = Math.max(...data.sentences.map((s) => s.text.length));
  $('notebook-lines').replaceChildren(
    ...data.sentences.map((sentence, si) => {
      const parts = prefs.mode === 'sentences' ? [sentence.text] : sentence.chunks;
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

/* ---------- Stav a ovládanie ---------- */

function setStatus(state, title, sub = '') {
  $('player-status').dataset.state = state;
  $('status-title').textContent = title;
  $('status-sub').textContent = sub;
}

function setIdleStatus() {
  const { steps, index } = session;
  if (index < 0) {
    setStatus('intro', 'Priprav si zošit a pero', `${plural(data.sentences.length, ['veta', 'vety', 'viet'])}, ${wordsText(data.words)}`);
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
  const message = error?.name === 'NotAllowedError' ? 'Zvuk sa nespustil.' : error?.message || 'Hlas sa nepodarilo pripraviť.';
  setStatus('error', message, hint);
}

function previousWritable(index) {
  for (let i = index - 1; i >= 0; i--) {
    if (!session.steps[i].lead) return i;
  }
  return -1;
}

function renderPlayer() {
  const { steps, index } = session;
  const started = index >= 0;
  // Názov diktátu sa tu neukazuje – prezradil by, ako sa slová píšu.
  $('player-position').textContent = started ? `Veta ${steps[index].si + 1} z ${data.sentences.length}` : data.label;
  $('controls-intro').hidden = started;
  $('controls-run').hidden = !started;
  $('player-slow').checked = prefs.slow;
  player.setRate(prefs.slow ? SLOW_RATE : 1);
  setIntroListening(false);

  if (started) {
    const last = index === steps.length - 1;
    $('ctl-back').disabled = previousWritable(index) === -1;
    $('ctl-next-label').textContent = last ? 'Hotovo' : 'Ďalej';
    $('ctl-next-icon').setAttribute('href', last ? '#i-check' : '#i-next');
    $('ctl-sentence').disabled = prefs.mode === 'sentences';
  } else {
    for (const input of document.querySelectorAll('input[name="mode"]')) input.checked = input.value === prefs.mode;
    // Prvé nahrávky sa stiahnu vopred, aby diktát začal bez čakania.
    audio.prefetch(steps.slice(0, 2).map((s) => s.clip));
  }
  paintNotebook();
}

// Prehrá nahrávku. Vráti true, ak dohrala celá a medzitým neprišla iná akcia.
async function say(clip, playingTitle, playingSub = '') {
  const live = beginSpeech();
  const slowLoad = setTimeout(() => live() && setStatus('loading', 'Pripravujem hlas'), 180);
  let url;
  try {
    url = await audio.get(clip, true);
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

async function goTo(index) {
  const step = session.steps[index];
  session.index = index;
  session.resumed = false;
  rememberPosition();
  renderPlayer();
  audio.prefetch(session.steps.slice(index + 1, index + 3).map((s) => s.clip));

  const finished = step.lead
    ? await say(step.clip, 'Počúvaj celú vetu', 'Ešte nepíš.')
    : await say(step.clip, 'Počúvaj a píš');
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
  if (await say(step.clip, 'Počúvaj a píš')) setIdleStatus();
}

async function repeatSentence() {
  session.resumed = false;
  if (await say(`s${session.steps[session.index].si}`, 'Počúvaj celú vetu')) setIdleStatus();
}

function setIntroListening(on) {
  reading = on;
  $('intro-listen-label').textContent = on ? 'Zastaviť čítanie' : 'Najprv si vypočuť celý diktát';
}

// Prečíta všetky vety za sebou. `onSentence` dostane číslo práve čítanej vety.
async function readAll(onSentence, onError) {
  const live = beginSpeech();
  for (let si = 0; si < data.sentences.length; si++) {
    onSentence(si, 'loading');
    let url;
    try {
      url = await audio.get(`s${si}`, true);
    } catch (error) {
      if (live()) onError(error);
      return false;
    }
    if (!live()) return false;
    if (si + 1 < data.sentences.length) audio.prefetch([`s${si + 1}`]);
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

/* ---------- Kontrola ---------- */

function show(name) {
  beginSpeech();
  reading = false;
  screen = name;
  $('screen-player').hidden = name !== 'player';
  $('screen-check').hidden = name !== 'check';
  window.scrollTo(0, 0);
  keepAwake(name === 'player');
  $(name === 'player' ? 'player-position' : 'check-title').focus({ preventScroll: true });
}

function saveAttempt(body = {}) {
  if (!session.attemptId) return;
  api(`/api/pokus/${session.attemptId}`, { method: 'POST', body }).catch(() => {});
}

function finishDictation() {
  saveAttempt();
  try {
    localStorage.removeItem(RESUME_KEY);
  } catch {
    // nič
  }
  renderCheck();
  show('check');
}

function renderCheck() {
  const focusWords = new Set(data.focusWords.map(bare));
  $('check-title').textContent = data.title;
  $('check-meta').textContent = data.meta;
  $('check-text').replaceChildren(
    ...data.sentences.flatMap((sentence, si) => {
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
    (marked ? 'Červenou sú podčiarknuté slová, v ktorých sa najľahšie urobí chyba. ' : '') + 'Ťukni na vetu a prečítam ti ju.';
  $('check-error').hidden = true;
  setCheckListening(false);
  renderErrors();
}

function renderErrors() {
  $('errors-value').textContent = session.errors === null ? '–' : String(session.errors);
  $('errors-less').disabled = !session.errors;
}

function stepErrors(direction) {
  session.errors = Math.max(0, (session.errors ?? (direction > 0 ? -1 : 0)) + direction);
  renderErrors();
  saveAttempt({ errors: session.errors });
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
  const box = $('check-error');
  box.textContent = error?.message || 'Hlas sa nepodarilo pripraviť.';
  box.hidden = false;
}

async function toggleCheckListening() {
  player.unlock();
  $('check-error').hidden = true;
  if (reading) {
    beginSpeech();
    setCheckListening(false);
    return;
  }
  setCheckListening(true);
  if (await readAll((si) => markSentence(si), onCheckSpeechError)) setCheckListening(false);
}

async function readCheckSentence(si) {
  player.unlock();
  $('check-error').hidden = true;
  setCheckListening(false);
  const live = beginSpeech();
  markSentence(si);
  try {
    const url = await audio.get(`s${si}`, true);
    if (!live()) return;
    await player.play(url);
  } catch (error) {
    if (live()) onCheckSpeechError(error);
    return;
  }
  if (live()) markSentence(-1);
}

async function writeAgain() {
  player.unlock();
  session.attemptId = null;
  session.errors = null;
  session.index = -1;
  session.resumed = false;
  await ensureAttempt();
  show('player');
  renderPlayer();
  setIdleStatus();
}

/* ---------- Zapojenie ---------- */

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

function bind() {
  $('player-close').addEventListener('click', (event) => {
    if (session.index >= 0 && !confirm('Naozaj chceš diktát ukončiť?')) event.preventDefault();
  });
  $('controls-intro').addEventListener('change', (event) => {
    if (event.target.name !== 'mode') return;
    beginSpeech();
    prefs.mode = event.target.value;
    savePrefs(prefs);
    buildSteps();
    buildNotebook();
    renderPlayer();
    setIdleStatus();
  });
  $('player-slow').addEventListener('change', (event) => {
    prefs.slow = event.target.checked;
    savePrefs(prefs);
    player.setRate(prefs.slow ? SLOW_RATE : 1);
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
  $('check-again').addEventListener('click', writeAgain);

  document.addEventListener('keydown', (event) => {
    if (screen !== 'player' || session.index < 0 || event.target.closest('input, select, textarea, dialog')) return;
    if (event.key === 'ArrowRight') $('ctl-next').click();
    if (event.key === 'ArrowLeft') $('ctl-back').click();
  });
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && screen === 'player') keepAwake(true);
  });

  // K hláseniu chyby sa priloží, kde práve dieťa v diktáte je.
  setupReport(() => {
    const step = session.steps[session.index];
    return {
      dictationId: data.id,
      voiceId: data.voiceId,
      sentenceIndex: screen === 'player' && step ? step.si : null,
      step: screen === 'player' && step ? step.clip : screen,
      summary: screen === 'player' && step ? `K hláseniu priložíme, že ide o vetu ${step.si + 1}.` : '',
    };
  });
}

buildSteps();
buildNotebook();
restorePosition();
bind();
renderPlayer();
setIdleStatus();
keepAwake(true);
ensureAttempt();
