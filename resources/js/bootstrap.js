import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;

// Automatically attach the XSRF token from the cookie (Laravel sets XSRF-TOKEN)
const xsrfMatch = document.cookie.match(/XSRF\-TOKEN=([^;]+)/);
if (xsrfMatch && xsrfMatch.length > 1) {
    try {
        // Laravel stores the token URL-encoded; decode first
        window.axios.defaults.headers.common['X-XSRF-TOKEN'] = decodeURIComponent(xsrfMatch[1]);
    } catch (_) {
        window.axios.defaults.headers.common['X-XSRF-TOKEN'] = xsrfMatch[1];
    }
}

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
