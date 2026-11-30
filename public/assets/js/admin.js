// Administrácia: priebeh úloh, hromadný výber, odhady nákladov a prehrávanie ukážok.

import { api, el, plural, sleep } from './api.js';

const usd = (amount) => `$${amount.toFixed(2)}`;
const eur = (amount) => `${amount.toFixed(2).replace('.', ',')} €`;
const dictations = (n) => plural(n, ['diktát', 'diktáty', 'diktátov']);

/* ---------- Potvrdenia ---------- */

document.addEventListener('click', (event) => {
  const button = event.target.closest('button[data-confirm]');
  if (button && !confirm(button.dataset.confirm)) event.preventDefault();
});

/* ---------- Hromadný výber ---------- */

for (const form of document.querySelectorAll('[data-bulk]')) {
  const boxes = () => [...form.querySelectorAll('input[name="ids[]"]')];
  const sync = () => {
    const selected = boxes().filter((box) => box.checked).length;
    for (const counter of form.querySelectorAll('[data-selected-count]')) counter.textContent = `Vybraté: ${selected}`;
    for (const button of form.querySelectorAll('[data-needs-selection]')) button.disabled = selected === 0;
    for (const all of form.querySelectorAll('[data-select-all]')) {
      all.checked = selected > 0 && selected === boxes().length;
      all.indeterminate = selected > 0 && selected < boxes().length;
    }
    form.dispatchEvent(new CustomEvent('selectionchange'));
  };
  form.addEventListener('change', (event) => {
    if (event.target.matches('[data-select-all]')) {
      for (const box of boxes()) box.checked = event.target.checked;
    }
    sync();
  });
  sync();
}

/* ---------- Odhad pre nové texty ---------- */

const textsForm = document.getElementById('texts-form');
if (textsForm) {
  const estimate = document.getElementById('texts-estimate');
  const submit = document.getElementById('texts-submit');
  const wordsInput = textsForm.querySelector('input[name="words"]');

  const update = () => {
    const custom = textsForm.querySelector('input[name="length"]:checked').value === 'custom';
    wordsInput.hidden = !custom;

    const grades = [...textsForm.querySelectorAll('input[name="grades[]"]:checked')];
    const focus = [...textsForm.querySelectorAll('input[name="focus[]"]:checked')];
    const hasTopic = textsForm.querySelector('input[name="topics[]"]:checked') || textsForm.querySelector('#custom-topics').value.trim();
    const perPair = Math.max(1, Math.min(10, Number(textsForm.querySelector('#count').value) || 1));

    // Javy, ktoré sa v žiadnom z vybraných ročníkov nepreberajú, sú stlmené.
    const chosenGrades = grades.map((g) => g.value);
    for (const input of textsForm.querySelectorAll('input[name="focus[]"]')) {
      const fits = input.dataset.grades.split(',').some((g) => chosenGrades.includes(g));
      input.closest('.chip').classList.toggle('is-unavailable', !fits);
    }

    let count = 0;
    let cost = 0;
    for (const grade of grades) {
      const pairs = focus.filter((f) => f.dataset.grades.split(',').includes(grade.value)).length;
      count += pairs * perPair;
      cost += pairs * perPair * Number(grade.dataset.cost);
    }
    const max = Number(estimate.dataset.max);
    const problem = !hasTopic ? 'Vyberte aspoň jednu tému.'
      : count === 0 ? 'Vyberte ročník a jav, ktorý sa v ňom preberá.'
      : count > max ? `Dávka by mala ${dictations(count)}, najviac je ${max}. Zúžte výber.` : '';
    estimate.classList.toggle('is-warning', problem !== '');
    estimate.textContent = problem || `Vznikne ${dictations(count)} · odhad za texty ${usd(cost)} (≈ ${eur(cost * Number(estimate.dataset.eur))})`;
    submit.disabled = problem !== '';
  };
  textsForm.addEventListener('input', update);
  update();
}

/* ---------- Odhad pre hlas ---------- */

const audioForm = document.getElementById('audio-form');
if (audioForm) {
  const estimate = document.getElementById('audio-estimate');
  const voice = document.getElementById('audio-voice');
  const update = () => {
    const option = voice.selectedOptions[0];
    const selected = [...audioForm.querySelectorAll('input[name="ids[]"]:checked')];
    const todo = selected.filter((box) => !box.dataset.ready.split(',').includes(option.value));
    const chars = todo.reduce((sum, box) => sum + Number(box.dataset.chars), 0);
    const cost = (chars / 1000) * Number(option.dataset.rate);
    estimate.textContent = selected.length === 0 ? ''
      : todo.length === 0 ? 'Vybrané diktáty už tento hlas majú.'
      : `Na nahranie: ${dictations(todo.length)} · ${chars.toLocaleString('sk')} znakov · odhad ${usd(cost)} (≈ ${eur(cost * Number(estimate.dataset.eur))})`;
  };
  audioForm.addEventListener('selectionchange', update);
  voice.addEventListener('change', update);
  update();
}

/* ---------- Priebeh úloh ---------- */

const STATUS_LABEL = { queued: 'čaká', running: 'pracuje sa', done: 'hotové', failed: 'chyba' };

function renderJobs(panel, state) {
  const jobs = state.jobs;
  const total = jobs.reduce((sum, job) => sum + job.total, 0) || 1;
  const done = jobs.reduce((sum, job) => sum + (job.status === 'done' ? job.total : job.done), 0);
  const failed = jobs.filter((job) => job.status === 'failed').length;
  const finished = jobs.filter((job) => job.status === 'done').length;
  const percent = Math.round((done / total) * 100);

  const bar = panel.querySelector('.progress');
  bar.setAttribute('aria-valuenow', String(percent));
  bar.querySelector('i').style.width = `${percent}%`;
  panel.querySelector('.jobs-summary').textContent =
    `Hotovo ${finished} z ${jobs.length}` + (failed ? ` · zlyhalo ${failed}` : '') + (state.open ? ` · ešte ${state.open}` : '');

  panel.querySelector('.jobs-list').replaceChildren(
    ...jobs.map((job) => {
      const detail = job.status === 'failed' ? job.error
        : job.type === 'audio' ? `${job.done} z ${job.total} nahrávok`
        : job.status === 'done' ? job.title : '';
      const name = job.dictationId
        ? el('a', { href: `/admin/diktat/${job.dictationId}` }, job.type === 'text' && job.title ? job.title : job.label)
        : el('span', {}, job.label);
      const tagClass = job.status === 'done' ? 'tag tag-marker' : job.status === 'failed' ? 'tag tag-red' : 'tag';
      return el('li', {}, el('span', {}, name, el('span', { class: 'meta' }, job.type === 'text' && job.title ? job.label : detail)),
        el('span', { class: tagClass }, STATUS_LABEL[job.status]));
    }),
  );
  return { failed, finished, count: jobs.length };
}

async function runJobs(panel) {
  const statusUrl = '/admin/ulohy/stav' + (panel.dataset.batch ? `?davka=${encodeURIComponent(panel.dataset.batch)}` : '');
  let open = 1;
  let stopped = false;

  // Dve súbežné slučky spracúvajú úlohy jednu po druhej, kým nejaká čaká.
  const worker = async () => {
    while (open > 0) {
      try {
        const result = await api('/admin/ulohy/spustit', { method: 'POST' });
        open = result.open;
        if (!result.ran && open > 0) await sleep(2000);
      } catch {
        await sleep(4000);
      }
    }
  };
  const watch = async () => {
    while (!stopped) {
      try {
        renderJobs(panel, await api(statusUrl));
      } catch {
        // stav sa načíta pri ďalšom pokuse
      }
      await sleep(1500);
    }
  };

  watch();
  await Promise.all([worker(), worker()]);
  stopped = true;
  const result = renderJobs(panel, await api(statusUrl));

  const doneBox = panel.querySelector('.jobs-done');
  doneBox.replaceChildren(
    result.failed ? `Dokončené, ${result.failed} sa nepodarilo.` : 'Všetko je hotové.',
    el('a', { class: 'btn btn-primary btn-small', href: panel.dataset.next }, panel.dataset.nextLabel),
  );
  doneBox.hidden = false;
}

for (const panel of document.querySelectorAll('[data-jobs]')) runJobs(panel);

/* ---------- Prehrávanie ukážok ---------- */

const preview = new Audio();
let previewUrl = null;

document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-audio]');
  if (!button) return;
  const errorBox = document.getElementById('audio-error');
  if (errorBox) errorBox.hidden = true;
  preview.pause();
  try {
    const response = await fetch(button.dataset.audio, { credentials: 'same-origin' });
    if (!response.ok) {
      const data = await response.json().catch(() => ({}));
      throw new Error(data.error || `Nahrávku sa nepodarilo načítať (chyba ${response.status}).`);
    }
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = URL.createObjectURL(await response.blob());
    preview.src = previewUrl;
    await preview.play();
  } catch (error) {
    if (errorBox) {
      errorBox.textContent = error.message;
      errorBox.hidden = false;
    }
  }
});

/* ---------- Drobnosti ---------- */

// Výber hlasu z účtu predvyplní názov pre používateľov.
for (const select of document.querySelectorAll('[data-fill-name]')) {
  select.addEventListener('change', () => {
    document.getElementById(select.dataset.fillName).value = select.selectedOptions[0].dataset.name;
  });
}
