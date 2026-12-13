/**
 * Image helpers shared by every React island.
 *
 * Uploads go to ONE endpoint, POST /api/upload-image (multipart: image + folder), which saves the
 * file in public/uploads/{folder}/ and returns { path, url }. Forms then save the `path` as plain
 * JSON, so no PUT request ever carries a file.
 */
export const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
export const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
export const PLACEHOLDER_IMAGE = '/images/placeholder.svg';
export const PLACEHOLDER_AVATAR = '/images/avatar-placeholder.svg';

/** Returns an error message, or null when the file is acceptable. */
export function checkImage(file, maxBytes = MAX_IMAGE_BYTES) {
    if (!file) return 'Choose an image.';
    if (!IMAGE_TYPES.includes(file.type)) return `"${file.name}" is not a JPG, PNG, WEBP or GIF image.`;
    if (file.size > maxBytes) return `"${file.name}" is larger than ${Math.round(maxBytes / 1024 / 1024)} MB.`;
    return null;
}

function baseUrl() {
    return (import.meta.env.VITE_API_BASE_URL || window.location.origin).replace(/\/+$/, '');
}

/**
 * Turn whatever is stored for an image into something an <img> can load:
 *  - full URLs (https://..., Google photos), blob: and data: previews -> as-is
 *  - "uploads/..." or "/uploads/..." and "storage/..." -> {base}/...
 *  - older bare storage paths ("stories/x.jpg") -> {base}/storage/...
 */
export function getImageUrl(path) {
    if (!path || typeof path !== 'string') return null;
    const p = path.trim();
    if (/^(https?:)?\/\//i.test(p) || p.startsWith('blob:') || p.startsWith('data:')) return p;
    const clean = p.replace(/^\/+/, '');
    if (clean.startsWith('uploads/') || clean.startsWith('storage/') || clean.startsWith('images/')) return `${baseUrl()}/${clean}`;
    return `${baseUrl()}/storage/${clean}`;
}

/** onError handler: swap a broken picture for a placeholder (once). */
export function onImageError(e, placeholder = PLACEHOLDER_IMAGE) {
    const img = e.currentTarget;
    if (img.dataset.fallback === '1') return;
    img.dataset.fallback = '1';
    img.src = placeholder;
}

/**
 * Upload one image. `folder` is avatars | covers | chapters | site.
 * Content-Type is left to the browser so it adds the multipart boundary.
 */
export async function uploadImage(api, file, folder, onProgress) {
    const body = new FormData();
    body.append('image', file);
    body.append('folder', folder);
    const { data } = await api.post('/upload-image', body, {
        headers: { 'Content-Type': undefined },
        onUploadProgress: onProgress ? (e) => onProgress(e.total ? Math.round((e.loaded / e.total) * 100) : 0) : undefined,
    });
    return data; // { success, path, url, width, height }
}
