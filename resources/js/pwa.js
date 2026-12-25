import Alpine from 'alpinejs';

const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content ?? null;

const csrfToken = () => meta('csrf-token') ?? '';

function normalizeVapidKey(value) {
    if (typeof value !== 'string') {
        return '';
    }

    return value
        .trim()
        .replace(/^['"]+|['"]+$/g, '')
        .trim()
        .replace(/^VAPID_PUBLIC_KEY\s*=\s*/i, '')
        .trim()
        .replace(/^['"]+|['"]+$/g, '')
        .replace(/\s+/g, '')
        .replace(/-/g, '+')
        .replace(/_/g, '/')
        .replace(/=+$/g, '');
}

function urlBase64ToUint8Array(base64String) {
    const base64 = normalizeVapidKey(base64String);

    if (!base64 || !/^[A-Za-z0-9+/]+$/.test(base64) || base64.length % 4 === 1) {
        throw new Error('Kunci notifikasi publik tidak valid. Hubungi admin sekolah.');
    }

    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const rawData = window.atob(base64 + padding);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; i += 1) {
        outputArray[i] = rawData.charCodeAt(i);
    }

    if (outputArray.length !== 65 || outputArray[0] !== 0x04) {
        throw new Error('Kunci notifikasi publik tidak valid. Hubungi admin sekolah.');
    }

    return outputArray;
}

async function jsonRequest(url, options = {}) {
    return fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            ...(options.headers ?? {}),
        },
    });
}

Alpine.data('notificationBell', (initialCount = 0) => ({
    count: Number(initialCount) || 0,
    timer: null,

    init() {
        this.refresh();

        this.timer = window.setInterval(() => {
            if (!document.hidden) {
                this.refresh();
            }
        }, 60000);

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.refresh();
            }
        });
    },

    async refresh() {
        const url = meta('unread-count-url');

        if (!url) {
            return;
        }

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });

            if (response.ok) {
                const data = await response.json();
                this.count = Number(data.count) || 0;
            }
        } catch (error) {
            console.debug('Gagal memperbarui jumlah notifikasi.', error);
        }
    },
}));

Alpine.data('pushBanner', () => ({
    visible: false,
    loading: false,
    message: 'Dapatkan pengingat tugas dan pengumuman langsung di HP.',

    async init() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            return;
        }

        const vapidKey = meta('vapid-public-key');

        if (!vapidKey) {
            this.message = 'Notifikasi belum siap. Hubungi admin sekolah.';
            this.visible = true;

            return;
        }

        const dismissedUntil = Number(window.localStorage.getItem('ingataja-push-dismissed-until') ?? 0);

        if (dismissedUntil > Date.now()) {
            return;
        }

        try {
            const registration = await navigator.serviceWorker.getRegistration();
            const subscription = registration ? await registration.pushManager.getSubscription() : null;

            if (!subscription) {
                this.visible = true;
            }
        } catch (error) {
            console.debug('Status notifikasi tidak dapat diperiksa.', error);
        }
    },

    dismiss() {
        this.visible = false;
        window.localStorage.setItem(
            'ingataja-push-dismissed-until',
            String(Date.now() + 7 * 24 * 60 * 60 * 1000),
        );
    },

    async enable() {
        this.loading = true;

        try {
            const subscribeUrl = meta('push-subscribe-url');
            const testUrl = meta('push-test-url');
            const vapidKey = meta('vapid-public-key');

            if (!subscribeUrl || !vapidKey) {
                this.message = 'Notifikasi belum siap. Hubungi admin sekolah.';
                return;
            }

            if (Notification.permission === 'denied') {
                this.message = 'Notifikasi diblokir browser. Ubah izin notifikasi di pengaturan situs.';
                return;
            }

            if (Notification.permission !== 'granted') {
                const permission = await Notification.requestPermission();

                if (permission !== 'granted') {
                    this.message = 'Izin notifikasi belum diberikan.';
                    return;
                }
            }

            await navigator.serviceWorker.register('/sw.js');
            const registration = await navigator.serviceWorker.ready;
            let subscription = await registration.pushManager.getSubscription();

            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(vapidKey),
                });
            }

            const payload = subscription.toJSON();
            const contentEncoding = (window.PushManager.supportedContentEncodings ?? []).includes('aes128gcm')
                ? 'aes128gcm'
                : 'aesgcm';

            const response = await jsonRequest(subscribeUrl, {
                method: 'POST',
                body: JSON.stringify({
                    endpoint: payload.endpoint,
                    keys: payload.keys,
                    contentEncoding,
                }),
            });

            if (!response.ok) {
                const data = await response.json().catch(() => ({}));
                const validationMessage = data.errors?.endpoint?.[0]
                    ?? data.errors?.['keys.p256dh']?.[0]
                    ?? data.errors?.['keys.auth']?.[0];

                throw new Error(validationMessage ?? data.message ?? 'Langganan notifikasi gagal disimpan.');
            }

            window.localStorage.removeItem('ingataja-push-dismissed');
            window.localStorage.removeItem('ingataja-push-dismissed-until');
            this.visible = false;

            if (testUrl) {
                const testResponse = await jsonRequest(testUrl, { method: 'POST' });

                if (!testResponse.ok) {
                    throw new Error('Langganan tersimpan, tetapi notifikasi uji coba gagal dikirim.');
                }
            }
        } catch (error) {
            console.error('Gagal mengaktifkan notifikasi.', error);
            this.message = error instanceof Error && error.message
                ? error.message
                : 'Gagal mengaktifkan notifikasi. Coba lagi, ya.';
        } finally {
            this.loading = false;
        }
    },
}));

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            console.debug('Service worker gagal didaftarkan.', error);
        });
    });
}
