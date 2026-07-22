import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Reverb websocket client (spec §7). No-ops when the env isn't configured so
// the app works without a running websocket server (e.g. CI).
let echo: Echo<'reverb'> | null = null;

// Docker builds bake these as build args; unset ones arrive as EMPTY STRINGS,
// so use || (not ??) — an empty wsHost silently kills every realtime feature.
const key = (import.meta.env.VITE_REVERB_APP_KEY as string | undefined) || undefined;
const host = (import.meta.env.VITE_REVERB_HOST as string | undefined) || window.location.hostname;
const port = Number((import.meta.env.VITE_REVERB_PORT as string | undefined) || 8081);
const scheme = (import.meta.env.VITE_REVERB_SCHEME as string | undefined) || 'http';

if (key) {
    (window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher;

    echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: host,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}

export function getEcho(): Echo<'reverb'> | null {
    return echo;
}
