import type { RouteParams } from 'ziggy-js';

/**
 * Format a number with Persian (fa-IR) digits.
 * Returns an empty string for nullish / non-numeric input.
 */
export function faNum(value: number | string | null | undefined): string {
    const n = typeof value === 'string' ? Number(value) : value;

    if (n === null || n === undefined || Number.isNaN(n)) {
        return '';
    }

    return n.toLocaleString('fa-IR', { useGrouping: false });
}

/**
 * Time-based Persian greeting (per spec §8.2: صبح/ظهر/عصر/شب بخیر).
 */
export function timeGreeting(date: Date = new Date()): string {
    const hour = date.getHours();

    if (hour >= 5 && hour < 12) return 'صبح بخیر!';
    if (hour >= 12 && hour < 15) return 'ظهر بخیر!';
    if (hour >= 15 && hour < 19) return 'عصر بخیر!';

    return 'شب بخیر!';
}

/**
 * Format a (Gregorian-stored) date as a Jalali string, e.g. «سه‌شنبه ۱۶ تیر».
 */
export function jalaliDate(
    date: Date = new Date(),
    options: Intl.DateTimeFormatOptions = { weekday: 'long', day: 'numeric', month: 'long' },
): string {
    return new Intl.DateTimeFormat('fa-IR-u-ca-persian', options).format(date);
}

/**
 * Ziggy route() that never throws — returns '#' when the route
 * is not (yet) registered, so the shell renders during parallel builds.
 */
export function safeRoute(name: string, params?: RouteParams<string> | string | number): string {
    try {
        return route(name, params as RouteParams<string>);
    } catch {
        return '#';
    }
}

/**
 * True when the current page matches the given Ziggy route name. Never throws.
 */
export function isCurrentRoute(name: string): boolean {
    try {
        return (route() as unknown as { current: (n?: string) => boolean }).current(name);
    } catch {
        return false;
    }
}
