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
