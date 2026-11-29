// Vymyslenie diktátu cez Claude API, volané priamo z prehliadača kľúčom rodiča.

import { GRADE_PROFILE } from './data.js';
import { chunkSentence, normalizeSpaces } from './text.js';

// Oficiálne SDK načítané ako ES modul, až keď ho treba (pripnutá verzia).
const SDK_URL = 'https://cdn.jsdelivr.net/npm/@anthropic-ai/sdk@1.14.0/+esm';
const MODEL = 'claude-opus-5-5';

const SYSTEM = `Si skúsená učiteľka slovenského jazyka na základnej škole a píšeš pravopisné diktáty na domáce precvičovanie.

Ako sa diktát použije: aplikácia ho žiakovi prečíta nahlas po častiach a žiak ho píše rukou do zošita. Text počas písania nevidí. Keď dopíše, aplikácia mu text ukáže a žiak si podľa neho sám opraví chyby. Tvoj text je teda vzor, podľa ktorého sa dieťa učí – musí byť bez jedinej pravopisnej, gramatickej či interpunkčnej chyby podľa platných Pravidiel slovenského pravopisu. Pred odoslaním si každé slovo a každú čiarku skontroluj.

Text diktátu:
- Súvislý krátky príbeh alebo opis na zadanú tému, nie zoznam nesúvisiacich viet. Prirodzená, živá spisovná slovenčina, obsah blízky dieťaťu daného veku.
- Dĺžka viet a slovná zásoba zodpovedajú ročníku zo zadania.
- Javy zo zamerania sa majú vyskytovať často, v rôznych slovách a tvaroch, no text musí stále znieť prirodzene. Pravopisné javy, ktoré sa preberajú až vo vyšších ročníkoch, obmedz na minimum.
- Počet slov sa má čo najviac blížiť zadanému rozsahu (odchýlka najviac desať percent). Počíta sa každé slovo vrátane predložiek a spojok.
- Text číta syntetický hlas, preto čísla píš slovom a nepoužívaj číslice, skratky, zátvorky, značky ani cudzojazyčné slová s neslovenskou výslovnosťou.
- Priamu reč použi iba vtedy, keď je v zameraní. Úvodzovky píš slovenské: „ “.
- Názov má dve až štyri slová.

Delenie na časti: každú vetu rozdeľ na časti (chunks) tak, ako by ju diktovala učiteľka.
- Hranice častí sú na prirodzených miestach: po čiarke, pred spojkou, medzi vetnými členmi.
- Predložka ani spojka nesmie zostať na konci časti oddelená od slova, ku ktorému patrí. Príklonky (sa, si, by, som, mi, ti, ho) zostávajú pri slove, na ktoré sa viažu.
- Vetu, ktorá nie je dlhšia ako jedna časť, nedeľ – má jedinú časť.
- Časti spojené jednou medzerou musia dať presne text vety, znak po znaku, vrátane interpunkcie a veľkých písmen.

focus_words: slová z textu, v ktorých je precvičovaný jav, presne v tvare, v akom sú v texte, bez interpunkcie. Aplikácia ich žiakovi pri kontrole podčiarkne. Uveď najviac tretinu slov textu – tie, v ktorých sa najľahšie urobí chyba.`;

const SCHEMA = {
  type: 'object',
  properties: {
    title: { type: 'string' },
    sentences: {
      type: 'array',
      items: {
        type: 'object',
        properties: {
          text: { type: 'string' },
          chunks: { type: 'array', items: { type: 'string' } },
        },
        required: ['text', 'chunks'],
        additionalProperties: false,
      },
    },
    focus_words: { type: 'array', items: { type: 'string' } },
  },
  required: ['title', 'sentences', 'focus_words'],
  additionalProperties: false,
};

export class GenerationError extends Error {
  constructor(message, { code = '', detail = '' } = {}) {
    super(message);
    this.name = 'GenerationError';
    this.code = code;
    this.detail = detail;
  }
}

let sdk;
function loadSdk() {
  sdk ??= import(SDK_URL)
    .then((module) => module.default)
    .catch((error) => {
      sdk = undefined;
      throw error;
    });
  return sdk;
}

function buildRequest({ grade, topic, words, focusBriefs, chunkWords, avoidTitles }) {
  const lines = [
    'Napíš diktát.',
    `Ročník: ${grade}. ročník základnej školy. ${GRADE_PROFILE[grade]}`,
    `Téma: ${topic}`,
    `Rozsah: približne ${words} slov`,
    `Zameranie: ${focusBriefs.join('; ')}`,
    `Diktovaná časť má zvyčajne ${chunkWords} ${chunkWords < 5 ? 'slová' : 'slov'}, najviac ${chunkWords + 2}.`,
  ];
  if (avoidTitles.length) {
    lines.push(`Žiak už písal diktáty s názvami: ${avoidTitles.join(', ')}. Vymysli iný príbeh.`);
  }
  return lines.join('\n');
}

function explain(Anthropic, error) {
  if (error instanceof GenerationError) return error;
  if (error?.name === 'AbortError' || error instanceof Anthropic.APIUserAbortError) {
    return new GenerationError('Zrušené.', { code: 'aborted' });
  }
  const detail = error?.message || String(error);
  if (error instanceof Anthropic.AuthenticationError) {
    return new GenerationError('Kľúč pre Claude nie je platný. Skontroluj ho v nastaveniach.', { code: 'auth', detail });
  }
  if (error instanceof Anthropic.PermissionDeniedError) {
    return new GenerationError('Kľúč pre Claude nemá povolený prístup k tomuto modelu.', { code: 'permission', detail });
  }
  if (error instanceof Anthropic.RateLimitError) {
    return new GenerationError('Claude má práve priveľa požiadaviek. Skús to o chvíľu.', { code: 'busy', detail });
  }
  if (error instanceof Anthropic.APIConnectionError) {
    return new GenerationError('Nepodarilo sa pripojiť na internet.', { code: 'network', detail });
  }
  if (error instanceof Anthropic.BadRequestError) {
    return new GenerationError('Claude požiadavku odmietol. Skontroluj kredit na účte Claude API.', { code: 'request', detail });
  }
  if (error instanceof Anthropic.APIError) {
    return new GenerationError('Claude má práve výpadok. Skús to o chvíľu.', { code: 'server', detail });
  }
  return new GenerationError('Diktát sa nepodarilo vymyslieť.', { detail });
}

// Odpoveď modelu -> vety s časťami, ktorým môže prehrávač veriť.
function toDictation(data, chunkWords) {
  const sentences = (data.sentences || [])
    .map((sentence) => {
      const text = normalizeSpaces(sentence.text);
      if (!text) return null;
      const chunks = (sentence.chunks || []).map(normalizeSpaces).filter(Boolean);
      const usable = chunks.length > 0 && chunks.join(' ') === text;
      return { text, chunks: usable ? chunks : chunkSentence(text, chunkWords) };
    })
    .filter(Boolean);
  if (!sentences.length) throw new GenerationError('Diktát prišiel prázdny. Skús to ešte raz.', { code: 'empty' });
  return {
    title: normalizeSpaces(data.title) || 'Diktát',
    sentences,
    focusWords: (data.focus_words || []).map(normalizeSpaces).filter(Boolean),
  };
}

export async function generateDictation({ apiKey, signal, ...request }) {
  // Kľúč ide do hlavičky; s medzerou či diakritikou by prehliadač požiadavku ani neodoslal.
  if (!/^[\x21-\x7e]+$/.test(apiKey)) {
    throw new GenerationError('Kľúč pre Claude nie je platný. Skontroluj ho v nastaveniach.', { code: 'auth' });
  }
  let Anthropic;
  try {
    Anthropic = await loadSdk();
  } catch (error) {
    throw new GenerationError('Nepodarilo sa pripojiť na internet.', { code: 'network', detail: String(error) });
  }

  const client = new Anthropic({ apiKey, dangerouslyAllowBrowser: true, maxRetries: 1, timeout: 120_000 });
  let response;
  try {
    response = await client.beta.messages.create(
      {
        model: MODEL,
        max_tokens: 16000,
        // Ak model požiadavku z bezpečnostných dôvodov odmietne, API ju samo skúsi na záložnom modeli.
        betas: ['server-side-fallback-2026-07-01'],
        fallbacks: 'default',
        thinking: { type: 'adaptive' },
        output_config: { effort: 'high', format: { type: 'json_schema', schema: SCHEMA } },
        system: SYSTEM,
        messages: [{ role: 'user', content: buildRequest(request) }],
      },
      { signal },
    );
  } catch (error) {
    throw explain(Anthropic, error);
  }

  if (response.stop_reason === 'refusal') {
    throw new GenerationError('Na túto tému sa diktát vymyslieť nepodarilo. Skús inú tému.', { code: 'refusal' });
  }
  if (response.stop_reason === 'max_tokens') {
    throw new GenerationError('Diktát vyšiel príliš dlhý. Skús menší počet slov.', { code: 'too_long' });
  }

  const text = response.content
    .filter((block) => block.type === 'text')
    .map((block) => block.text)
    .join('');
  let data;
  try {
    data = JSON.parse(text);
  } catch {
    throw new GenerationError('Diktát prišiel poškodený. Skús to ešte raz.', { code: 'parse' });
  }
  return toDictation(data, request.chunkWords);
}
