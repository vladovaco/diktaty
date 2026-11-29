// Všetko, čo si aplikácia pamätá, je v localStorage tohto zariadenia.

const KEYS = {
  settings: 'diktaty.settings.v1',
  form: 'diktaty.form.v1',
  history: 'diktaty.history.v1',
  current: 'diktaty.current.v1',
};

const HISTORY_LIMIT = 30;

export const DEFAULT_SETTINGS = {
  elevenKey: '',
  voiceId: '',
  voiceName: '',
  ttsModel: 'eleven_multilingual_v2',
  anthropicKey: '',
  mode: 'chunks', // 'chunks' = po častiach viet, 'sentences' = po celých vetách
  slow: false,
};

// Čo sa prenáša odkazom na druhé zariadenie.
const TRANSFERABLE = ['elevenKey', 'voiceId', 'voiceName', 'ttsModel', 'anthropicKey', 'mode'];

function read(key, fallback) {
  try {
    const raw = localStorage.getItem(key);
    return raw ? JSON.parse(raw) : fallback;
  } catch {
    return fallback;
  }
}

function write(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch {
    // Plné alebo zakázané úložisko: aplikácia funguje ďalej, len si nič nezapamätá.
  }
}

export function getSettings() {
  return { ...DEFAULT_SETTINGS, ...read(KEYS.settings, {}) };
}

export function saveSettings(patch) {
  const next = { ...getSettings(), ...patch };
  write(KEYS.settings, next);
  return next;
}

export function getForm() {
  return read(KEYS.form, null);
}

export function saveForm(form) {
  write(KEYS.form, form);
}

export function getHistory() {
  return read(KEYS.history, []);
}

export function addToHistory(dictation) {
  const rest = getHistory().filter((d) => d.id !== dictation.id);
  write(KEYS.history, [dictation, ...rest].slice(0, HISTORY_LIMIT));
}

export function updateHistory(id, patch) {
  write(
    KEYS.history,
    getHistory().map((d) => (d.id === id ? { ...d, ...patch } : d)),
  );
}

export function clearHistory() {
  write(KEYS.history, []);
}

// Rozpísaný diktát – aby sa dalo pokračovať, keď prehliadač stránku znova načíta.
export function getCurrent() {
  return read(KEYS.current, null);
}

export function setCurrent(current) {
  write(KEYS.current, current);
}

export function clearCurrent() {
  try {
    localStorage.removeItem(KEYS.current);
  } catch {
    // nič
  }
}

function toBase64Url(text) {
  const bytes = new TextEncoder().encode(text);
  let binary = '';
  bytes.forEach((b) => (binary += String.fromCharCode(b)));
  return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function fromBase64Url(encoded) {
  const binary = atob(encoded.replace(/-/g, '+').replace(/_/g, '/'));
  return new TextDecoder().decode(Uint8Array.from(binary, (c) => c.charCodeAt(0)));
}

export function exportSettings() {
  const settings = getSettings();
  const subset = Object.fromEntries(TRANSFERABLE.map((k) => [k, settings[k]]));
  return toBase64Url(JSON.stringify(subset));
}

// Vráti nastavenia z odkazu, alebo null, ak sa nedajú prečítať.
export function parseExportedSettings(encoded) {
  try {
    const data = JSON.parse(fromBase64Url(encoded));
    const patch = {};
    for (const key of TRANSFERABLE) {
      if (typeof data[key] === 'string') patch[key] = data[key];
    }
    return Object.keys(patch).length ? patch : null;
  } catch {
    return null;
  }
}
