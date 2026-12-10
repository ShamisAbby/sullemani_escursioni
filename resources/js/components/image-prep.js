/**
 * Shrinks a photo in the browser before upload (max 2000 px wide, WebP/JPEG ~85%).
 * Camera photos of 5–15 MB usually become 300 KB–1.5 MB, so uploads are fast and never
 * hit the server's upload size limit. The server still validates and resizes everything.
 */
const MAX_W = 2000;
const MAX_H = 2400;
const KEEP_IF_UNDER = 1.5 * 1024 * 1024;
// Stay safely below PHP's default upload_max_filesize (2 MB)
const TARGET = 1.8 * 1024 * 1024;

function canvasToBlob(canvas, type, quality) {
    return new Promise((resolve) => canvas.toBlob(resolve, type, quality));
}

export async function prepareImage(file) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || typeof createImageBitmap !== 'function') return file;

    let bitmap;
    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return file; // let the server decide
    }

    const scale = Math.min(1, MAX_W / bitmap.width, MAX_H / bitmap.height);
    if (scale === 1 && file.size <= KEEP_IF_UNDER) {
        bitmap.close?.();
        return file;
    }


    let w = Math.round(bitmap.width * scale);
    let h = Math.round(bitmap.height * scale);
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const draw = () => {
        canvas.width = w;
        canvas.height = h;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(bitmap, 0, 0, w, h);
    };
    draw();

    let type = 'image/webp';
    let ext = 'webp';
    const probe = await canvasToBlob(canvas, 'image/webp', 0.86);
    if (!probe || probe.type !== 'image/webp') {
        // Older browsers cannot encode WebP: JPEG for photos, PNG keeps transparency
        type = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
        ext = type === 'image/png' ? 'png' : 'jpg';
    }

    // Lower the quality (then the size) until the file is comfortably small
    let quality = 0.86;
    let blob = type === 'image/webp' ? probe : await canvasToBlob(canvas, type, quality);
    let guard = 0;
    while (blob && blob.size > TARGET && guard++ < 8) {
        if (quality > 0.62 && type !== 'image/png') {
            quality -= 0.08;
        } else {
            w = Math.round(w * 0.82);
            h = Math.round(h * 0.82);
            draw();
        }
        blob = await canvasToBlob(canvas, type, quality);
    }
    bitmap.close?.();
    if (!blob || blob.size >= file.size) return file;

    const base = file.name.replace(/\.[^.]+$/, '') || 'image';
    return new File([blob], `${base}.${ext}`, { type: blob.type, lastModified: Date.now() });
}

/** POST one file with upload progress. Resolves with { ok, status, json }. */
export function uploadWithProgress(url, formData, onProgress) {
    return new Promise((resolve) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.upload.onprogress = (e) => e.lengthComputable && onProgress?.(Math.round((e.loaded / e.total) * 100));
        xhr.onload = () => {
            let json = {};
            try { json = JSON.parse(xhr.responseText); } catch {}
            resolve({ ok: xhr.status >= 200 && xhr.status < 300, status: xhr.status, json });
        };
        xhr.onerror = () => resolve({ ok: false, status: 0, json: { message: 'Network error: check your connection and try again.' } });
        xhr.send(formData);
    });
}

export function errorMessage(res) {
    if (res.status === 413) return res.json.message || 'This file is too large for the server.';
    if (res.status === 419) return 'Your session expired: reload the page and try again.';
    if (res.json?.errors) return Object.values(res.json.errors).flat()[0];
    return res.json?.message || 'Upload failed.';
}
