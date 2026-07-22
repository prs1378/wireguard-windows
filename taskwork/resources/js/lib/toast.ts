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
