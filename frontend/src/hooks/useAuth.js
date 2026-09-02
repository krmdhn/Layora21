import { useState, useEffect, useCallback } from 'react';

/**
 * useAuth hook — manages authentication state
 * Returns: { user, loading, login, logout }
 * user: { id, username, nama, role } or null
 */
export function useAuth() {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  // Check active session on mount
  useEffect(() => {
    const checkSession = async () => {
      try {
        const response = await fetch('/api/auth/check.php', {
          method: 'GET',
          credentials: 'include',
        });
<<<<<<< HEAD

        if (!response.ok) {
          setUser(null);
          return;
        }

        const text = await response.text();
        if (!text) {
          setUser(null);
          return;
        }

        let result;
        try {
          result = JSON.parse(text);
        } catch {
          throw new Error('Respons API tidak valid. Pastikan server backend aktif.');
        }

        if (result.success && result.data) {
          setUser(result.data);
=======
        if (response.ok) {
          const contentType = response.headers.get('Content-Type') || '';
          if (!contentType.includes('application/json')) {
            setUser(null);
            return;
          }
          let result;
          try {
            result = await response.json();
          } catch {
            setUser(null);
            return;
          }
          if (result.success && result.data) {
            setUser(result.data);
          } else {
            setUser(null);
          }
>>>>>>> b1de245ef3cc21f2e9a784849e545437f6e889e7
        } else {
          setUser(null);
        }
      } catch {
        setUser(null);
      } finally {
        setLoading(false);
      }
    };
    checkSession();
  }, []);

  const login = useCallback(async (credentials) => {
<<<<<<< HEAD
    const response = await fetch('/api/auth/login.php', {
      method: 'POST',
      credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(credentials),
    });

    const text = await response.text();
    let result;

    if (!text) {
      throw new Error('Server backend tidak mengembalikan respons JSON. Pastikan PHP dan database sudah aktif.');
    }

    try {
      result = JSON.parse(text);
    } catch {
      throw new Error('Respons dari server bukan JSON. Cek apakah backend PHP sedang berjalan.');
=======
    let response;
    try {
      response = await fetch('/api/auth/login.php', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(credentials),
      });
    } catch {
      throw new Error('Tidak dapat terhubung ke server. Periksa koneksi Anda.');
    }

    // Guard: only parse JSON when server actually returns JSON
    const contentType = response.headers.get('Content-Type') || '';
    let result;
    if (contentType.includes('application/json')) {
      try {
        result = await response.json();
      } catch {
        throw new Error('Respons server tidak valid. Coba lagi.');
      }
    } else {
      // Non-JSON body (PHP error page, HTML 404, etc.)
      const body = await response.text().catch(() => '');
      console.error('Login: non-JSON response', response.status, body.slice(0, 300));
      throw new Error(`Server error (${response.status}). Coba lagi.`);
>>>>>>> b1de245ef3cc21f2e9a784849e545437f6e889e7
    }

    if (!response.ok || !result.success) {
      throw new Error(result.message || 'Login gagal.');
    }

    const userData = {
      id:       result.data.id_admin,
      username: result.data.username,
      nama:     result.data.nama,
      role:     result.data.role,
    };
    setUser(userData);
    return userData;
  }, []);

  const logout = useCallback(async () => {
    try {
      await fetch('/api/auth/logout.php', {
        method: 'POST',
        credentials: 'include',
      });
    } catch {
      // Even if request fails, clear client-side state
    } finally {
      setUser(null);
    }
  }, []);

  return { user, loading, login, logout };
}

export default useAuth;
