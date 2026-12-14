/**
 * Kompresi gambar otomatis di sisi klien agar unggahan tetap di bawah batas payload Vercel (4,5 MB).
 */
const MAX_DIMENSION = 1600;
const SKIP_BELOW_BYTES = 300 * 1024;
const TARGET_MAX_BYTES = 850 * 1024;

function formatBytes(bytes) {
  if (bytes < 1024 * 1024) {
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
  }
  return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
}

function loadImage(file) {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
    const img = new Image();
    img.onload = () => {
      URL.revokeObjectURL(url);
      resolve(img);
    };
    img.onerror = (err) => {
      URL.revokeObjectURL(url);
      reject(err);
    };
    img.src = url;
  });
}

function canvasToBlob(canvas, type, quality) {
  return new Promise((resolve) => {
    canvas.toBlob((blob) => resolve(blob), type, quality);
  });
}

async function compressImageFile(file) {
  const compressibleTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
  if (!compressibleTypes.includes(file.type.toLowerCase()) || file.size <= SKIP_BELOW_BYTES) {
    return file;
  }

  const img = await loadImage(file);
  const scale = Math.min(1, MAX_DIMENSION / Math.max(img.width, img.height));
  const width = Math.max(1, Math.round(img.width * scale));
  const height = Math.max(1, Math.round(img.height * scale));

  const canvas = document.createElement('canvas');
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext('2d');
  if (!ctx) return file;

  ctx.drawImage(img, 0, 0, width, height);

  const useWebp = file.type === 'image/png' || file.type === 'image/webp';
  const outType = useWebp ? 'image/webp' : 'image/jpeg';
  const ext = outType === 'image/webp' ? 'webp' : 'jpg';

  let blob = null;
  for (const quality of [0.82, 0.72, 0.6]) {
    blob = await canvasToBlob(canvas, outType, quality);
    if (blob && blob.size <= TARGET_MAX_BYTES) break;
  }

  if ((!blob || blob.type !== outType) && outType !== 'image/jpeg') {
    blob = await canvasToBlob(canvas, 'image/jpeg', 0.8);
  }

  if (!blob || blob.size >= file.size) {
    return file;
  }

  const baseName = file.name.replace(/\.[^.]+$/, '') || 'upload';
  const finalExt = blob.type === 'image/webp' ? 'webp' : ext;
  return new File([blob], `${baseName}.${finalExt}`, {
    type: blob.type,
    lastModified: Date.now(),
  });
}

function updateFieldNote(input, text) {
  const field = input.closest('.field');
  if (!field) return;
  let note = field.querySelector('[data-compress-note]');
  if (!note) {
    note = document.createElement('span');
    note.className = 'muted';
    note.setAttribute('data-compress-note', '1');
    field.appendChild(note);
  }
  note.textContent = text;
}

export function initImageCompression() {
  document.addEventListener('change', async (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.files?.length) {
      return;
    }

    const original = input.files[0];
    if (!original || !original.type.startsWith('image/') || original.size <= SKIP_BELOW_BYTES) {
      return;
    }

    const form = input.form;
    const submitBtns = form ? Array.from(form.querySelectorAll('button[type="submit"]')) : [];
    submitBtns.forEach((btn) => { btn.disabled = true; });
    updateFieldNote(input, 'Mengoptimalkan ukuran gambar...');

    try {
      const compressed = await compressImageFile(original);
      if (compressed !== original && typeof DataTransfer !== 'undefined') {
        const dt = new DataTransfer();
        dt.items.add(compressed);
        input.files = dt.files;
        updateFieldNote(input, `Gambar dioptimalkan: ${formatBytes(original.size)} -> ${formatBytes(compressed.size)}`);
      } else {
        updateFieldNote(input, `Ukuran gambar: ${formatBytes(original.size)}`);
      }
    } catch {
      updateFieldNote(input, `Ukuran gambar: ${formatBytes(original.size)}`);
    } finally {
      submitBtns.forEach((btn) => { btn.disabled = false; });
    }
  });
}
