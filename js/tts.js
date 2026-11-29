// Hlas: volania ElevenLabs, zásobník hotových nahrávok a prehrávač.

const API = 'https://api.elevenlabs.io';
const OUTPUT_FORMAT = 'mp3_44100_128';
const MAX_PARALLEL = 2; // toľko súbežných požiadaviek povoľuje aj bezplatný plán
const BUSY_RETRIES = 3;

export const FALLBACK_MODELS = [
  { id: 'eleven_multilingual_v2', name: 'Eleven Multilingual v2' },
  { id: 'eleven_flash_v2_5', name: 'Eleven Flash v2.5' },
];

export class TtsError extends Error {
  constructor(message, { status = 0, code = '', detail = '' } = {}) {
    super(message);
    this.name = 'TtsError';
    this.status = status;
    this.code = code;
    this.detail = detail;
  }
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function errorFromResponse(status, payload) {
  const detail = payload?.detail;
  const code = String(detail?.status || detail?.code || detail?.type || '');
  const text = Array.isArray(detail)
    ? detail.map((d) => d.msg).join('; ')
    : String(detail?.message || (typeof detail === 'string' ? detail : ''));

  let message = `Hlas sa nepodarilo pripraviť (chyba ${status}).`;
  if (code.includes('quota')) message = 'V ElevenLabs sa minuli kredity na tento mesiac.';
  else if (code.includes('missing_permissions')) message = 'Kľúč pre ElevenLabs nemá povolené čítanie textu (Text to Speech).';
  else if (status === 401) message = 'Kľúč pre ElevenLabs nie je platný.';
  else if (status === 402 || code.includes('payment')) message = 'Tento hlas alebo model nie je v tvojom pláne ElevenLabs dostupný.';
  else if (status === 404 || code.includes('voice_not_found')) message = 'Vybraný hlas sa nenašiel. Vyber iný v nastaveniach.';
  else if (status === 429) message = 'ElevenLabs je práve vyťažený. Skús to o chvíľu.';
  else if (status >= 500) message = 'ElevenLabs má práve výpadok. Skús to o chvíľu.';

  return new TtsError(message, { status, code, detail: text });
}

async function request(path, { key, body } = {}) {
  // Kľúč ide do hlavičky; s medzerou či diakritikou by prehliadač požiadavku ani neodoslal.
  if (!/^[\x21-\x7e]+$/.test(key)) throw errorFromResponse(401, null);
  let response;
  try {
    response = await fetch(API + path, {
      method: body ? 'POST' : 'GET',
      headers: { 'xi-api-key': key, ...(body ? { 'content-type': 'application/json' } : {}) },
      body: body ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new TtsError('Nepodarilo sa pripojiť na internet.', { code: 'network' });
  }
  if (!response.ok) {
    let payload = null;
    try {
      payload = await response.json();
    } catch {
      // odpoveď bez JSON tela
    }
    throw errorFromResponse(response.status, payload);
  }
  return response;
}

// Modely Multilingual vyberajú jazyk z textu; ostatným ho treba povedať, inak krátku časť prečítajú cudzím prízvukom.
function takesLanguageCode(model) {
  return !model.startsWith('eleven_multilingual');
}

export async function synthesize(text, { key, voiceId, model }) {
  const body = { text, model_id: model };
  if (takesLanguageCode(model)) body.language_code = 'sk';
  const path = `/v1/text-to-speech/${encodeURIComponent(voiceId)}?output_format=${OUTPUT_FORMAT}`;

  for (let attempt = 0; ; attempt++) {
    try {
      const response = await request(path, { key, body });
      return await response.blob();
    } catch (error) {
      if (error.status === 429 && attempt < BUSY_RETRIES) {
        await sleep(700 * 2 ** attempt);
      } else if ((error.status === 400 || error.status === 422) && body.language_code) {
        delete body.language_code; // model, ktorý jazykový kód neprijíma
      } else {
        throw error;
      }
    }
  }
}

export async function listVoices(key) {
  const voices = [];
  let token = '';
  for (let page = 0; page < 5; page++) {
    const query = `page_size=100&include_total_count=false${token ? `&next_page_token=${encodeURIComponent(token)}` : ''}`;
    const data = await (await request(`/v2/voices?${query}`, { key })).json();
    for (const v of data.voices || []) {
      const slovak =
        v.labels?.language === 'sk' || (v.verified_languages || []).some((l) => l.language === 'sk');
      voices.push({ id: v.voice_id, name: v.name, slovak });
    }
    if (!data.has_more || !data.next_page_token) break;
    token = data.next_page_token;
  }
  return voices.sort((a, b) => Number(b.slovak) - Number(a.slovak) || a.name.localeCompare(b.name, 'sk'));
}

// Modely, ktoré vedia po slovensky.
export async function listModels(key) {
  const data = await (await request('/v1/models', { key })).json();
  return (Array.isArray(data) ? data : [])
    .filter((m) => m.can_do_text_to_speech && (m.languages || []).some((l) => l.language_id === 'sk'))
    .map((m) => ({ id: m.model_id, name: m.name }));
}

// Hotové nahrávky podľa textu. Opakované prehratie tej istej časti už nič nestojí.
export class AudioStore {
  constructor(getConfig) {
    this.getConfig = getConfig;
    this.entries = new Map();
    this.queue = [];
    this.running = 0;
  }

  key(text) {
    const { voiceId, model } = this.getConfig();
    return `${voiceId}|${model}|${text}`;
  }

  // `urgent` = dieťa na nahrávku práve čaká, predbehne nahrávky pripravované dopredu.
  get(text, urgent = false) {
    const key = this.key(text);
    let entry = this.entries.get(key);
    if (!entry) {
      entry = { key, text, started: false };
      entry.promise = new Promise((resolve, reject) => {
        entry.resolve = resolve;
        entry.reject = reject;
      });
      this.entries.set(key, entry);
      this.queue.push(entry);
    }
    if (urgent && !entry.started) {
      this.queue = [entry, ...this.queue.filter((e) => e !== entry)];
    }
    this.pump();
    return entry.promise;
  }

  prefetch(texts) {
    for (const text of texts) this.get(text).catch(() => {});
  }

  pump() {
    while (this.running < MAX_PARALLEL && this.queue.length) {
      const entry = this.queue.shift();
      entry.started = true;
      this.running++;
      synthesize(entry.text, this.getConfig())
        .then((blob) => {
          entry.url = URL.createObjectURL(blob);
          entry.resolve(entry.url);
        })
        .catch((error) => {
          // Neúspešný pokus sa nepamätá, aby sa dal zopakovať.
          if (this.entries.get(entry.key) === entry) this.entries.delete(entry.key);
          entry.reject(error);
        })
        .finally(() => {
          this.running--;
          this.pump();
        });
    }
  }

  clear() {
    for (const entry of this.entries.values()) {
      if (entry.url) URL.revokeObjectURL(entry.url);
      else entry.promise.catch(() => {});
    }
    this.entries.clear();
    this.queue = [];
  }
}

function silentWavUrl() {
  const samples = 800; // 0,1 s ticha pri 8 kHz
  const bytes = new Uint8Array(44 + samples).fill(128);
  const view = new DataView(bytes.buffer);
  const ascii = (offset, text) => [...text].forEach((ch, i) => view.setUint8(offset + i, ch.charCodeAt(0)));
  ascii(0, 'RIFF');
  view.setUint32(4, 36 + samples, true);
  ascii(8, 'WAVEfmt ');
  view.setUint32(16, 16, true);
  view.setUint16(20, 1, true); // PCM
  view.setUint16(22, 1, true); // mono
  view.setUint32(24, 8000, true);
  view.setUint32(28, 8000, true);
  view.setUint16(32, 1, true);
  view.setUint16(34, 8, true);
  ascii(36, 'data');
  view.setUint32(40, samples, true);
  return URL.createObjectURL(new Blob([bytes], { type: 'audio/wav' }));
}

// Jeden <audio> prvok na všetko: mobilné prehliadače dovolia prehrávať zvuk neskôr
// (keď dorazí nahrávka) len prvku, ktorý už raz spustilo ťuknutie.
export class Player {
  constructor() {
    this.audio = new Audio();
    this.audio.preload = 'auto';
    this.rate = 1;
    this.unlocked = false;
    this.settle = null;
  }

  // Volať priamo v obsluhe ťuknutia.
  unlock() {
    if (this.unlocked) return;
    this.unlocked = true;
    this.audio.src = silentWavUrl();
    this.audio.play()?.catch(() => {});
  }

  setRate(rate) {
    this.rate = rate;
    this.audio.playbackRate = rate;
  }

  stop() {
    this.audio.pause();
    this.settle?.('stopped');
  }

  // Skončí hodnotou 'ended' po dohraní alebo 'stopped', keď ho preruší iné prehrávanie.
  play(url) {
    this.stop();
    const audio = this.audio;
    return new Promise((resolve, reject) => {
      const finish = (result, error) => {
        if (this.settle !== finish) return;
        this.settle = null;
        audio.removeEventListener('ended', onEnded);
        audio.removeEventListener('error', onError);
        if (error) reject(error);
        else resolve(result);
      };
      const onEnded = () => finish('ended');
      const onError = () => finish(null, new Error('Nahrávku sa nepodarilo prehrať.'));
      this.settle = finish;
      audio.addEventListener('ended', onEnded);
      audio.addEventListener('error', onError);
      audio.src = url;
      audio.defaultPlaybackRate = this.rate;
      audio.playbackRate = this.rate;
      audio.play()?.catch((error) => finish(null, error));
    });
  }
}
