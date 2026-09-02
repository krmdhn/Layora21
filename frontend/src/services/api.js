// frontend/src/services/api.js
// Layora21 Logistics System — API Service Wrapper
// Requirements: 9.4, 9.5, 12.1

/**
 * Base fetch wrapper that:
 * - Always includes credentials (cookies) for session-based auth
 * - Adds Content-Type: application/json for POST/PUT
 * - Throws Error on non-2xx responses with backend message
 * - Redirects to /login on HTTP 401
 */
async function request(url, options = {}) {
  const defaultHeaders = {};
  
  if (options.method === 'POST' || options.method === 'PUT') {
    defaultHeaders['Content-Type'] = 'application/json';
  }

  const config = {
    credentials: 'include',
    headers: {
      ...defaultHeaders,
      ...options.headers,
    },
    ...options,
  };

  const response = await fetch(url, config);

  // Handle 401 — redirect to login
  if (response.status === 401) {
    window.location.href = '/login';
    throw new Error('Sesi tidak valid atau telah berakhir.');
  }

  // Parse JSON response safely
  let result;
  const contentType = response.headers.get('Content-Type') || '';

  if (contentType.includes('application/json')) {
    const rawText = await response.text();
    if (!rawText) {
      throw new Error('Respons API kosong. Pastikan backend PHP aktif dan mengembalikan JSON.');
    }

    try {
      result = JSON.parse(rawText);
    } catch {
      throw new Error('Respons server bukan JSON. Cek apakah endpoint PHP berjalan dengan benar.');
    }
  } else {
    // For non-JSON responses (e.g. CSV download), return response directly
    return response;
  }

  // Throw error for non-2xx status codes
  if (!response.ok) {
    throw new Error(result?.message || `HTTP error ${response.status}`);
  }

  return result;
}

/**
 * GET request
 * @param {string} url - API endpoint URL
 */
export function apiGet(url) {
  return request(url, { method: 'GET' });
}

/**
 * POST request
 * @param {string} url  - API endpoint URL
 * @param {object} data - Request body (will be JSON stringified)
 */
export function apiPost(url, data) {
  return request(url, {
    method: 'POST',
    body: JSON.stringify(data),
  });
}

/**
 * PUT request
 * @param {string} url  - API endpoint URL
 * @param {object} data - Request body (will be JSON stringified)
 */
export function apiPut(url, data) {
  return request(url, {
    method: 'PUT',
    body: JSON.stringify(data),
  });
}

/**
 * DELETE request
 * @param {string} url - API endpoint URL
 */
export function apiDelete(url) {
  return request(url, { method: 'DELETE' });
}

export default { apiGet, apiPost, apiPut, apiDelete };
