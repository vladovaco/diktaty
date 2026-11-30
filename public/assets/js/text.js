// Pomôcky na zvýraznenie slov pri kontrole diktátu.

const HAS_WORD = /[\p{L}\p{N}]/u;

// Slovo bez interpunkcie a malými písmenami ("Rybník," -> "rybník").
export function bare(word) {
  return word.toLowerCase().replace(/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/gu, '');
}

// Rozloží text na slová a to, čo je medzi nimi.
export function tokenize(text) {
  return text.split(/([\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*)/u).filter((t) => t !== '');
}

export function isWord(token) {
  return HAS_WORD.test(token);
}
