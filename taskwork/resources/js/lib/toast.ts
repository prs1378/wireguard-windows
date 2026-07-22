import { reactive } from 'vue';

export type ToastType = 'success' | 'error' | 'info';

export interface ToastItem {
    id: number;
    type: ToastType;
    message: string;
}

let seq = 0;

export const toastState = reactive<{ items: ToastItem[] }>({ items: [] });

export function toast(message: string, type: ToastType = 'info', timeout = 4500): void {
    if (!message) return;
    const id = ++seq;
    toastState.items.push({ id, type, message });
    setTimeout(() => dismissToast(id), timeout);
}

export function dismissToast(id: number): void {
    toastState.items = toastState.items.filter((t) => t.id !== id);
}

/** Short WebAudio chime — no asset files needed. */
export function playChime(kind: 'message' | 'notification' = 'notification'): void {
    try {
        const Ctx = window.AudioContext ?? (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext;
        const ctx = new Ctx();
        const notes = kind === 'message' ? [880] : [660, 880];

        notes.forEach((freq, i) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = freq;
            const t = ctx.currentTime + i * 0.12;
            gain.gain.setValueAtTime(0.0001, t);
            gain.gain.exponentialRampToValueAtTime(0.12, t + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.25);
            osc.connect(gain).connect(ctx.destination);
            osc.start(t);
            osc.stop(t + 0.3);
        });

        setTimeout(() => ctx.close(), 800);
    } catch {
        /* audio blocked before first user gesture — fine */
    }
}

/** Browser notification (only when the tab is hidden — toasts cover the rest). */
export function browserNotify(title: string, body?: string): void {
    if (!('Notification' in window)) return;
    if (Notification.permission !== 'granted' || !document.hidden) return;
    try {
        new Notification(title, { body, dir: 'rtl', lang: 'fa' });
    } catch {
        /* unsupported */
    }
}

export function requestNotificationPermission(): void {
    if (!('Notification' in window)) return;
    if (Notification.permission === 'default') {
        setTimeout(() => Notification.requestPermission().catch(() => undefined), 1500);
    }
}
