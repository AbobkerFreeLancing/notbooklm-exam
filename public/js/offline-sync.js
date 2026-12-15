(function () {
    const DB_NAME = 'datalingo_offline_v1';
    const DB_VERSION = 1;
    const STORE_BUNDLE = 'bundle';
    const STORE_QUEUE = 'sync_queue';

    function openDb() {
        return new Promise((resolve, reject) => {
            if (!('indexedDB' in window)) {
                reject(new Error('IndexedDB is unavailable'));
                return;
            }
            const req = window.indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = function (event) {
                const db = event.target.result;
                if (!db.objectStoreNames.contains(STORE_BUNDLE)) {
                    db.createObjectStore(STORE_BUNDLE, { keyPath: 'key' });
                }
                if (!db.objectStoreNames.contains(STORE_QUEUE)) {
                    db.createObjectStore(STORE_QUEUE, { keyPath: 'id', autoIncrement: true });
                }
            };
            req.onsuccess = function (event) {
                resolve(event.target.result);
            };
            req.onerror = function (event) {
                reject(event.target.error);
            };
        });
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    async function saveBundle(bundleData) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_BUNDLE, 'readwrite');
            tx.objectStore(STORE_BUNDLE).put({
                key: 'latest',
                data: bundleData,
                savedAt: new Date().toISOString(),
            });
            tx.oncomplete = () => resolve(true);
            tx.onerror = (e) => reject(e.target.error);
        });
    }

    async function getBundle() {
        try {
            const db = await openDb();
            return await new Promise((resolve) => {
                const tx = db.transaction(STORE_BUNDLE, 'readonly');
                const req = tx.objectStore(STORE_BUNDLE).get('latest');
                req.onsuccess = () => resolve(req.result ? req.result.data : null);
                req.onerror = () => resolve(null);
            });
        } catch (e) {
            return null;
        }
    }

    async function enqueueItem(kind, payload) {
        try {
            const db = await openDb();
            await new Promise((resolve, reject) => {
                const tx = db.transaction(STORE_QUEUE, 'readwrite');
                tx.objectStore(STORE_QUEUE).add({
                    kind,
                    payload,
                    createdAt: new Date().toISOString(),
                });
                tx.oncomplete = () => resolve(true);
                tx.onerror = (e) => reject(e.target.error);
            });
        } catch (e) {
            // Fallback silently if storage is disabled
        }
        await emitStatus();
    }

    async function getQueueItems() {
        try {
            const db = await openDb();
            return await new Promise((resolve) => {
                const tx = db.transaction(STORE_QUEUE, 'readonly');
                const req = tx.objectStore(STORE_QUEUE).getAll();
                req.onsuccess = () => resolve(Array.isArray(req.result) ? req.result : []);
                req.onerror = () => resolve([]);
            });
        } catch (e) {
            return [];
        }
    }

    async function clearQueueItems(ids) {
        if (!ids || ids.length === 0) return;
        const db = await openDb();
        await new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_QUEUE, 'readwrite');
            const store = tx.objectStore(STORE_QUEUE);
            ids.forEach((id) => store.delete(id));
            tx.oncomplete = () => resolve(true);
            tx.onerror = (e) => reject(e.target.error);
        });
    }

    async function emitStatus(extra = {}) {
        const queue = await getQueueItems();
        const detail = {
            online: navigator.onLine,
            pendingCount: queue.length,
            ...extra,
        };
        window.dispatchEvent(new CustomEvent('offline-sync-status', { detail }));
        return detail;
    }

    async function warmBundle() {
        if (!navigator.onLine) {
            return null;
        }
        try {
            const res = await fetch('/api/offline/bundle', {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return null;
            const data = await res.json();
            await saveBundle(data);
            await emitStatus({ bundleVersion: data.version });
            return data;
        } catch (e) {
            return null;
        }
    }

    async function syncNow(options = {}) {
        const { refreshQuestions = true, targetLessonId = null } = options;

        if (!navigator.onLine) {
            await emitStatus();
            return { synced: false, message: 'الجهاز غير متصل بالإنترنت حالياً.' };
        }

        const items = await getQueueItems();
        if (items.length === 0 && !refreshQuestions) {
            await emitStatus();
            return { synced: true, added_questions_count: 0, message: 'جميع البيانات محدثة.' };
        }

        const answers = [];
        const lessonCompletions = [];
        const ids = [];

        for (const item of items) {
            ids.push(item.id);
            if (item.kind === 'answer') {
                answers.push(item.payload);
            } else if (item.kind === 'lesson_completion') {
                lessonCompletions.push(item.payload);
            }
        }

        try {
            const res = await fetch('/api/offline/sync', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({
                    answers,
                    lesson_completions: lessonCompletions,
                    refresh_questions: Boolean(refreshQuestions),
                    target_lesson_id: targetLessonId,
                }),
            });

            if (!res.ok) {
                await emitStatus();
                return { synced: false, message: 'تعذر إتمام المزامنة مع الخادم.' };
            }

            const result = await res.json();
            await clearQueueItems(ids);
            await warmBundle();
            await emitStatus({ lastSyncMessage: result.message });

            window.dispatchEvent(new CustomEvent('offline-sync-complete', { detail: result }));

            if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                window.Livewire.dispatch('stats-updated');
            }

            return { synced: true, ...result };
        } catch (e) {
            await emitStatus();
            return { synced: false, message: 'تعذرت المزامنة مؤقتاً.' };
        }
    }

    window.DataLingoOffline = {
        warmBundle,
        getBundle,
        enqueueAnswer: (payload) => enqueueItem('answer', payload),
        enqueueLessonCompletion: (payload) => enqueueItem('lesson_completion', payload),
        getPendingCount: async () => (await getQueueItems()).length,
        syncNow,
        emitStatus,
    };

    window.addEventListener('online', () => {
        syncNow({ refreshQuestions: true });
    });

    window.addEventListener('offline', () => {
        emitStatus();
    });

    window.addEventListener('DOMContentLoaded', () => {
        emitStatus();
        if (navigator.onLine) {
            warmBundle().then(async () => {
                const pending = await window.DataLingoOffline.getPendingCount();
                if (pending > 0) {
                    syncNow({ refreshQuestions: true });
                }
            });
        }
    });
})();
