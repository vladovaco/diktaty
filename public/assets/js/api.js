// Volania vlastného servera a drobné pomôcky pre stránky.

const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export class ApiError extends Error {
  constructor(message, status = 0, data = {}) {
    super(message);
    this.status = status;
    this.data = data;
  }
}

// Pošle JSON a vráti JSON. Chyby majú správu určenú používateľovi.
export async function api(path, { method = 'GET', body } = {}) {
  let response;
  try {
    response = await fetch(path, {
      method,
      headers: { Accept: 'application/json', 'X-CSRF-Token': csrf, ...(body ? { 'Content-Type': 'application/json' } : {}) },
      body: body ? JSON.stringify(body) : undefined,
      credentials: 'same-origin',
    });
  } catch {
    throw new ApiError('Nepodarilo sa pripojiť na internet.');
  }
  let data = {};
  try {
    data = await response.json();
  } catch {
    // odpoveď bez JSON tela
  }
  if (response.status === 401 && data.code === 'login') {
    location.href = '/prihlasenie';
  }
  if (!response.ok) {
    throw new ApiError(data.error || `Niečo sa pokazilo (chyba ${response.status}).`, response.status, data);
  }
  return data;
}

export const $ = (id) => document.getElementById(id);
export const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

export function el(tag, props = {}, ...children) {
  const node = document.createElement(tag);
  for (const [key, value] of Object.entries(props)) {
    if (key === 'class') node.className = value;
    else if (key in node) node[key] = value;
    else node.setAttribute(key, value);
  }
  node.append(...children);
  return node;
}

export function plural(count, [one, few, many]) {
  if (count === 1) return `${count} ${one}`;
  return `${count} ${count >= 2 && count <= 4 ? few : many}`;
}

export function showError(id, message) {
  const box = $(id);
  box.textContent = message;
  box.hidden = false;
}

// Malé nastavenia zapamätané v tomto zariadení (tempo, spôsob diktovania).
const PREFS_KEY = 'diktaty.prefs';

export function loadPrefs() {
  try {
    return { slow: false, mode: 'chunks', ...JSON.parse(localStorage.getItem(PREFS_KEY) || '{}') };
  } catch {
    return { slow: false, mode: 'chunks' };
  }
}

export function savePrefs(prefs) {
  try {
    localStorage.setItem(PREFS_KEY, JSON.stringify(prefs));
  } catch {
    // bez úložiska sa nastavenie len nezapamätá
  }
}
