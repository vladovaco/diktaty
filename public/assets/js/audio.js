// Zvuk: sťahovanie nahrávok zo servera, ich zásobník a prehrávač.

const MAX_PARALLEL = 2;

export class AudioError extends Error {
  constructor(message, status = 0) {
    super(message);
    this.status = status;
  }
}

async function download(url) {
  let response;
  try {
    response = await fetch(url, { credentials: 'same-origin' });
  } catch {
    throw new AudioError('Nepodarilo sa pripojiť na internet.');
  }
  if (response.status === 401) {
    location.href = '/prihlasenie';
  }
  if (!response.ok) {
    let message = `Hlas sa nepodarilo načítať (chyba ${response.status}).`;
    try {
      message = (await response.json()).error || message;
    } catch {
      // odpoveď bez JSON tela
    }
    throw new AudioError(message, response.status);
  }
  return response.blob();
}

// Stiahnuté nahrávky podľa kľúča. Opakované prehratie už nič nesťahuje.
export class AudioStore {
  constructor(baseUrl) {
    this.baseUrl = baseUrl;
    this.entries = new Map();
    this.queue = [];
    this.running = 0;
  }

  // `urgent` = dieťa na nahrávku práve čaká, predbehne nahrávky sťahované dopredu.
  get(key, urgent = false) {
    let entry = this.entries.get(key);
    if (!entry) {
      entry = { key, started: false };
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

  prefetch(keys) {
    for (const key of keys) this.get(key).catch(() => {});
  }

  pump() {
    while (this.running < MAX_PARALLEL && this.queue.length) {
      const entry = this.queue.shift();
      entry.started = true;
      this.running++;
      download(this.baseUrl + entry.key)
        .then((blob) => entry.resolve(URL.createObjectURL(blob)))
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
