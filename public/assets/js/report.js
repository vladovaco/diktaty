// Dialóg „Našiel som chybu“. Otvára ho každý prvok s atribútom data-report.

import { $, api, showError } from './api.js';

// `getContext()` vráti údaje, ktoré sa k hláseniu priložia (diktát, veta, krok) a krátky popis pre používateľa.
export function setupReport(getContext = () => ({})) {
  const dialog = $('report-dialog');
  if (!dialog) return;
  let context = {};

  const open = () => {
    context = getContext();
    $('report-form').hidden = false;
    $('report-thanks').hidden = true;
    $('report-error').hidden = true;
    $('report-context').textContent = context.summary || '';
    dialog.showModal();
    $('report-message').focus();
  };

  for (const trigger of document.querySelectorAll('[data-report]')) {
    trigger.addEventListener('click', open);
  }
  $('report-cancel').addEventListener('click', () => dialog.close());
  $('report-close').addEventListener('click', () => dialog.close());

  $('report-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const message = $('report-message').value.trim();
    if (message.length < 3) {
      showError('report-error', 'Napíšte, prosím, čo je zle.');
      return;
    }
    $('report-send').disabled = true;
    try {
      await api('/api/hlasenie', {
        method: 'POST',
        body: {
          category: new FormData($('report-form')).get('category'),
          message,
          dictation_id: context.dictationId ?? null,
          voice_id: context.voiceId ?? null,
          sentence_index: context.sentenceIndex ?? null,
          context: { page: location.pathname, step: context.step ?? null, screen: `${innerWidth}×${innerHeight}` },
        },
      });
      $('report-message').value = '';
      $('report-form').hidden = true;
      $('report-thanks').hidden = false;
    } catch (error) {
      showError('report-error', error.message);
    } finally {
      $('report-send').disabled = false;
    }
  });
}
