import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Reverb websocket client (spec §7). No-ops when the env isn't configured so
// the app works without a running websocket server (e.g. CI).
let echo: Echo<'reverb'> | null = null;

const key = import.meta.env.VITE_REVERB_APP_KEY as string | undefined;

if (key) {
    (window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher;

    echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: (import.meta.env.VITE_REVERB_HOST as string) ?? window.location.hostname,
        wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
        wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
        forceTLS: ((import.meta.env.VITE_REVERB_SCHEME as string) ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}

export function getEcho(): Echo<'reverb'> | null {
    return echo;
}
