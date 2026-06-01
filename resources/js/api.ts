import axios from 'axios';

/**
 * Axios instance for the Sanctum SPA flow:
 * - withCredentials sends the session + XSRF cookies.
 * - withXSRFToken lets axios echo the XSRF-TOKEN cookie back as a header,
 *   which Sanctum's CSRF middleware requires on stateful requests.
 */
const api = axios.create({
    baseURL: '/',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

/** Prime the XSRF-TOKEN cookie before the first mutating request. */
export async function ensureCsrfCookie(): Promise<void> {
    await api.get('/sanctum/csrf-cookie');
}

export default api;
