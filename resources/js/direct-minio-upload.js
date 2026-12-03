const ALLOWED_EXTENSIONS = new Set(['mp4', 'mov', 'mkv', 'webm']);
const FORBIDDEN_HEADERS = new Set([
    'host',
    'content-length',
    'connection',
    'origin',
    'referer',
    'user-agent',
]);

const fieldStates = new WeakMap();

function getFieldState(fieldEl) {
    let state = fieldStates.get(fieldEl);
    if (!state) {
        state = {
            status: 'idle',
            xhr: null,
            promise: null,
            errorMessage: '',
        };
        fieldStates.set(fieldEl, state);
    }

    return state;
}

function getFileExtension(filename) {
    const idx = filename.lastIndexOf('.');
    if (idx === -1) {
        return '';
    }

    return filename.slice(idx + 1).toLowerCase();
}

function slugifyText(value) {
    return String(value || '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function formatMb(bytes) {
    return (Math.max(0, Number(bytes) || 0) / 1048576).toFixed(2);
}

function getCsrfToken(form) {
    const meta = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (meta) {
        return meta;
    }

    return form.querySelector('input[name="_token"]')?.value || '';
}

function buildContextSlug(form, input) {
    const parts = [];
    const formContext = form.getAttribute('data-context-slug');
    if (formContext) {
        parts.push(formContext);
    } else {
        const courseTitle = form.querySelector('#course-title')?.value;
        const titleSlug = slugifyText(courseTitle);
        if (titleSlug) {
            parts.push(titleSlug);
        }
    }

    const lessonMatch = input.name.match(/units\[([^\]]+)\]\[lessons\]\[([^\]]+)\]/);
    if (lessonMatch) {
        parts.push(`u${lessonMatch[1]}-l${lessonMatch[2]}`);
    }

    return parts.filter(Boolean).join('-');
}

function renderStatus(statusEl, variant, message, options = {}) {
    if (!statusEl) {
        return;
    }

    statusEl.replaceChildren();
    statusEl.className = 'mt-1.5 rounded-lg border px-2.5 py-2 text-[11px]';

    if (variant === 'hidden') {
        statusEl.classList.add('hidden');

        return;
    }

    if (variant === 'uploading') {
        statusEl.classList.add('border-brand-200', 'bg-brand-50/70', 'text-brand-900');

        const row = document.createElement('div');
        row.className = 'flex items-center justify-between gap-2 font-semibold';

        const textEl = document.createElement('span');
        textEl.className = 'truncate';
        textEl.textContent = message;

        const pctEl = document.createElement('span');
        pctEl.className = 'shrink-0 font-mono text-[10px] font-bold';
        pctEl.textContent = `${options.percent ?? 0}%`;

        row.append(textEl, pctEl);

        const track = document.createElement('div');
        track.className = 'mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-brand-100';

        const bar = document.createElement('div');
        bar.className = 'h-full rounded-full bg-brand-700 transition-all duration-150';
        bar.style.width = `${Math.max(0, Math.min(100, Number(options.percent ?? 0)))}%`;

        track.appendChild(bar);
        statusEl.append(row, track);

        return;
    }

    if (variant === 'uploaded') {
        statusEl.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');

        const row = document.createElement('div');
        row.className = 'flex items-center justify-between gap-2 font-semibold';

        const textEl = document.createElement('span');
        textEl.className = 'truncate';
        textEl.textContent = message;

        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.setAttribute('data-direct-minio-clear', '');
        clearBtn.className = 'shrink-0 text-[10px] font-bold text-rose-600 hover:underline';
        clearBtn.textContent = 'Clear';

        row.append(textEl, clearBtn);
        statusEl.appendChild(row);

        return;
    }

    statusEl.classList.add('border-rose-200', 'bg-rose-50', 'text-rose-800', 'font-semibold');
    statusEl.textContent = message;
}

function clearFieldUpload(fieldEl) {
    const state = getFieldState(fieldEl);
    if (state.xhr) {
        state.xhr.abort();
        state.xhr = null;
    }

    state.status = 'idle';
    state.promise = null;
    state.errorMessage = '';

    const pathInput = fieldEl.querySelector('[data-direct-minio-path]');
    const fileInput = fieldEl.querySelector('[data-direct-minio-input]');
    const statusEl = fieldEl.querySelector('[data-direct-minio-status]');

    if (pathInput) {
        pathInput.value = '';
    }

    if (fileInput) {
        fileInput.value = '';
        if (fileInput.dataset.wasRequired === '1') {
            fileInput.required = true;
        }
    }

    renderStatus(statusEl, 'hidden', '');
}

async function uploadFieldFile(form, fieldEl, fileInput, file) {
    const state = getFieldState(fieldEl);
    const pathInput = fieldEl.querySelector('[data-direct-minio-path]');
    const statusEl = fieldEl.querySelector('[data-direct-minio-status]');
    const presignUrl = form.getAttribute('data-presign-url');

    if (!presignUrl || !pathInput) {
        return;
    }

    if (state.xhr) {
        state.xhr.abort();
        state.xhr = null;
    }

    const extension = getFileExtension(file.name);
    if (!ALLOWED_EXTENSIONS.has(extension)) {
        state.status = 'error';
        state.errorMessage = 'Unsupported video format. Allowed: mp4, mov, mkv, webm.';
        pathInput.value = '';
        renderStatus(statusEl, 'error', state.errorMessage);

        return;
    }

    state.status = 'uploading';
    state.errorMessage = '';
    pathInput.value = '';

    const totalMb = formatMb(file.size);
    renderStatus(statusEl, 'uploading', `Preparing direct MinIO upload (${totalMb} MB)...`, { percent: 0 });

    const runUpload = async () => {
        const customSlug = form.querySelector('input[name="slug"]')?.value?.trim() || '';
        const contextSlug = buildContextSlug(form, fileInput);

        const presignResponse = await fetch(presignUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(form),
            },
            body: JSON.stringify({
                filename: file.name,
                size: file.size,
                context_slug: contextSlug || null,
                custom_slug: customSlug || null,
            }),
        });

        let presignData = null;
        try {
            presignData = await presignResponse.json();
        } catch {
            presignData = null;
        }

        if (!presignResponse.ok || !presignData) {
            const serverMessage = presignData?.errors
                ? Object.values(presignData.errors).flat()[0]
                : presignData?.message;
            throw new Error(serverMessage || `Could not authorize MinIO upload (HTTP ${presignResponse.status}).`);
        }

        if (!presignData.direct_upload) {
            state.status = 'idle';
            renderStatus(statusEl, 'hidden', '');

            return;
        }

        await new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            state.xhr = xhr;

            xhr.open('PUT', presignData.upload_url, true);

            for (const [headerName, headerValue] of Object.entries(presignData.headers || {})) {
                if (FORBIDDEN_HEADERS.has(headerName.toLowerCase())) {
                    continue;
                }
                const resolvedValue = Array.isArray(headerValue) ? headerValue[0] : headerValue;
                if (resolvedValue) {
                    xhr.setRequestHeader(headerName, String(resolvedValue));
                }
            }

            if (presignData.content_type) {
                xhr.setRequestHeader('Content-Type', presignData.content_type);
            }

            xhr.upload.addEventListener('progress', (event) => {
                if (!event.lengthComputable || event.total <= 0) {
                    return;
                }
                const percent = Math.min(100, Math.round((event.loaded / event.total) * 100));
                renderStatus(
                    statusEl,
                    'uploading',
                    `Uploading directly to MinIO (${formatMb(event.loaded)} / ${totalMb} MB)...`,
                    { percent },
                );
            });

            xhr.addEventListener('load', () => {
                state.xhr = null;
                if (xhr.status >= 200 && xhr.status < 300) {
                    resolve();
                } else {
                    reject(new Error(`MinIO rejected direct upload (HTTP ${xhr.status}).`));
                }
            });

            xhr.addEventListener('error', () => {
                state.xhr = null;
                reject(new Error('Could not reach MinIO bucket. Ensure MinIO is running at http://127.0.0.1:9000.'));
            });

            xhr.addEventListener('abort', () => {
                state.xhr = null;
                reject(new Error('Upload canceled.'));
            });

            xhr.send(file);
        });

        pathInput.value = presignData.object_path;

        if (fileInput.required) {
            fileInput.dataset.wasRequired = '1';
            fileInput.required = false;
        }
        fileInput.value = '';

        const siblingContainer = fieldEl.closest('.lesson-builder-row') || form;
        const existingSelect = siblingContainer.querySelector('select[name*="existing_video_slug"]');
        if (existingSelect) {
            existingSelect.value = '';
        }

        state.status = 'uploaded';
        renderStatus(
            statusEl,
            'uploaded',
            `Uploaded directly to MinIO: ${presignData.object_path} (${totalMb} MB)`,
        );
    };

    const uploadPromise = runUpload().catch((error) => {
        if (error?.message === 'Upload canceled.') {
            return;
        }

        state.status = 'error';
        state.errorMessage = error?.message || 'Direct MinIO upload failed.';
        pathInput.value = '';
        renderStatus(statusEl, 'error', state.errorMessage);
    }).finally(() => {
        if (state.promise === uploadPromise) {
            state.promise = null;
        }
    });

    state.promise = uploadPromise;

    return uploadPromise;
}

export function initDirectMinioUploads() {
    document.addEventListener('change', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        if (target.matches('input[type="file"][data-direct-minio-input]')) {
            const form = target.closest('form[data-direct-minio-form="1"]');
            const fieldEl = target.closest('[data-direct-minio-field]');
            if (!form || !fieldEl) {
                return;
            }

            const file = target.files?.[0];
            if (!file) {
                return;
            }

            uploadFieldFile(form, fieldEl, target, file);

            return;
        }

        if (target.matches('select[name*="existing_video_slug"]') && target instanceof HTMLSelectElement && target.value !== '') {
            const container = target.closest('.lesson-builder-row') || target.closest('form');
            const fieldEl = container?.querySelector('[data-direct-minio-field]');
            if (fieldEl) {
                clearFieldUpload(fieldEl);
            }
        }
    });

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        const clearBtn = target.closest('[data-direct-minio-clear]');
        if (!clearBtn) {
            return;
        }

        const fieldEl = clearBtn.closest('[data-direct-minio-field]');
        if (fieldEl) {
            clearFieldUpload(fieldEl);
        }
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.getAttribute('data-direct-minio-form') !== '1') {
            return;
        }

        const fields = Array.from(form.querySelectorAll('[data-direct-minio-field]'));
        if (fields.length === 0) {
            return;
        }

        const pendingPromises = [];
        let hasFailure = false;

        for (const fieldEl of fields) {
            const state = getFieldState(fieldEl);
            const fileInput = fieldEl.querySelector('[data-direct-minio-input]');
            const pathInput = fieldEl.querySelector('[data-direct-minio-path]');
            const hasRawFile = Boolean(fileInput?.files && fileInput.files.length > 0);

            if (state.status === 'uploading' && state.promise) {
                pendingPromises.push(state.promise);
            } else if (hasRawFile && state.status !== 'uploaded') {
                const retryPromise = uploadFieldFile(form, fieldEl, fileInput, fileInput.files[0]);
                if (retryPromise) {
                    pendingPromises.push(retryPromise);
                }
            } else if (state.status === 'error' && (!pathInput || pathInput.value === '') && hasRawFile) {
                hasFailure = true;
            }
        }

        if (pendingPromises.length === 0 && !hasFailure) {
            return;
        }

        event.preventDefault();

        const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        const originalLabel = submitBtn instanceof HTMLButtonElement ? submitBtn.textContent : null;
        if (submitBtn instanceof HTMLButtonElement) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Uploading video to MinIO...';
        }

        if (pendingPromises.length > 0) {
            await Promise.allSettled(pendingPromises);
        }

        if (submitBtn instanceof HTMLButtonElement && originalLabel !== null) {
            submitBtn.disabled = false;
            submitBtn.textContent = originalLabel;
        }

        const blockedField = fields.find((fieldEl) => {
            const state = getFieldState(fieldEl);
            const fileInput = fieldEl.querySelector('[data-direct-minio-input]');
            const pathInput = fieldEl.querySelector('[data-direct-minio-path]');

            return state.status === 'error'
                || (Boolean(fileInput?.files && fileInput.files.length > 0) && (!pathInput || pathInput.value === ''));
        });

        if (blockedField) {
            blockedField.scrollIntoView({ behavior: 'smooth', block: 'center' });

            return;
        }

        HTMLFormElement.prototype.submit.call(form);
    });
}
