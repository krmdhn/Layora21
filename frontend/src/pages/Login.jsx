import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../hooks/useAuth';

/**
 * Halaman Login — Pertiwi Jaya
 * Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.7, 1.8, 1.9
 *
 * - Form terpusat dengan field username dan password
 * - Submit memanggil useAuth().login()
 * - Berhasil login: redirect ke /dashboard
 * - Jika sudah login: redirect ke /dashboard langsung
 * - Pesan error dalam bahasa Indonesia
 * - Animasi fade-in saat load
 * - Validasi panjang input: username maks 100 karakter, password maks 255 karakter
 */
export default function Login() {
  const { user, loading, login } = useAuth();
  const navigate = useNavigate();

  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [fieldErrors, setFieldErrors] = useState({ username: '', password: '' });
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [visible, setVisible] = useState(false);

  // Fade-in animation on mount
  useEffect(() => {
    const timer = setTimeout(() => setVisible(true), 50);
    return () => clearTimeout(timer);
  }, []);

  // Requirement 1.7: Jika sudah login, redirect ke dashboard
  useEffect(() => {
    if (!loading && user) {
      navigate('/dashboard', { replace: true });
    }
  }, [user, loading, navigate]);

  // Validasi panjang input di sisi klien (Requirement 1.9)
  function validateFields() {
    const errors = { username: '', password: '' };
    let valid = true;

    if (!username.trim()) {
      errors.username = 'Username wajib diisi.';
      valid = false;
    } else if (username.length > 100) {
      errors.username = 'Username maksimal 100 karakter.';
      valid = false;
    }

    if (!password) {
      errors.password = 'Password wajib diisi.';
      valid = false;
    } else if (password.length > 255) {
      errors.password = 'Password maksimal 255 karakter.';
      valid = false;
    }

    setFieldErrors(errors);
    return valid;
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setError('');
    setFieldErrors({ username: '', password: '' });

    if (!validateFields()) return;

    setIsSubmitting(true);
    try {
      // useAuth.login() memanggil POST /api/auth/login.php dan menyimpan session
      await login({ username: username.trim(), password });
      // Requirement 1.5: Redirect ke dashboard setelah login berhasil
      navigate('/dashboard', { replace: true });
    } catch (err) {
      const message = err.message || 'Terjadi kesalahan. Silakan coba lagi.';

      // Requirement 1.8: Rate limit
      if (message.includes('Terlalu banyak') || message.includes('429')) {
        setError('Terlalu banyak percobaan login. Coba lagi nanti.');
      // Requirement 1.3: Field kosong → pesan field-level (backend mengembalikan 400)
      } else if (message.includes('wajib') || message.includes('kosong') || message.includes('400')) {
        setFieldErrors({
          username: message.includes('username') || message.includes('Username')
            ? message
            : '',
          password: message.includes('password') || message.includes('Password')
            ? message
            : '',
        });
        if (
          !message.includes('username') &&
          !message.includes('Username') &&
          !message.includes('password') &&
          !message.includes('Password')
        ) {
          setError(message);
        }
      // Requirement 1.4: Kredensial salah → pesan error umum (backend 401)
      } else if (
        message.includes('Username atau password salah') ||
        message.includes('401')
      ) {
        setError('Username atau password salah.');
      } else {
        setError(message);
      }
    } finally {
      setIsSubmitting(false);
    }
  }

  // Jangan render form sampai session check selesai (hindari flash)
  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-gray-50 dark:bg-gray-900">
        <div className="w-8 h-8 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin" />
      </div>
    );
  }

  return (
    <div className="min-h-screen flex items-center justify-center bg-gray-50 dark:bg-gray-900 px-4">
      {/* Fade-in card */}
      <div
        className={`w-full max-w-md transition-all duration-500 ease-out ${
          visible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'
        }`}
      >
        <div className="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8">
          {/* Branding — Requirement 10.2 */}
          <div className="text-center mb-8">
            <h1 className="text-3xl font-bold text-indigo-600 dark:text-indigo-400 tracking-tight">
<<<<<<< HEAD
              Layora21
=======
              Pertiwi Jaya
>>>>>>> b1de245ef3cc21f2e9a784849e545437f6e889e7
            </h1>
            <p className="text-sm text-gray-500 dark:text-gray-400 mt-1 tracking-wide">
              Tim Logistik & Gudang
            </p>
          </div>

          {/* Form */}
          <form onSubmit={handleSubmit} noValidate>
            {/* Global error message */}
            {error && (
              <div
                role="alert"
                className="mb-4 px-4 py-3 rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-700 text-red-700 dark:text-red-300 text-sm"
              >
                {error}
              </div>
            )}

            {/* Username field */}
            <div className="mb-4">
              <label
                htmlFor="username"
                className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
              >
                Username
              </label>
              <input
                id="username"
                type="text"
                autoComplete="username"
                maxLength={100}
                value={username}
                onChange={(e) => {
                  setUsername(e.target.value);
                  if (fieldErrors.username) {
                    setFieldErrors((prev) => ({ ...prev, username: '' }));
                  }
                }}
                disabled={isSubmitting}
                className={`w-full px-4 py-2.5 rounded-lg border text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors disabled:opacity-60 ${
                  fieldErrors.username
                    ? 'border-red-400 dark:border-red-500'
                    : 'border-gray-300 dark:border-gray-600'
                }`}
                placeholder="Masukkan username"
              />
              {fieldErrors.username && (
                <p className="mt-1 text-xs text-red-600 dark:text-red-400">
                  {fieldErrors.username}
                </p>
              )}
            </div>

            {/* Password field */}
            <div className="mb-6">
              <label
                htmlFor="password"
                className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
              >
                Password
              </label>
              <input
                id="password"
                type="password"
                autoComplete="current-password"
                maxLength={255}
                value={password}
                onChange={(e) => {
                  setPassword(e.target.value);
                  if (fieldErrors.password) {
                    setFieldErrors((prev) => ({ ...prev, password: '' }));
                  }
                }}
                disabled={isSubmitting}
                className={`w-full px-4 py-2.5 rounded-lg border text-gray-900 dark:text-gray-100 bg-white dark:bg-gray-700 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors disabled:opacity-60 ${
                  fieldErrors.password
                    ? 'border-red-400 dark:border-red-500'
                    : 'border-gray-300 dark:border-gray-600'
                }`}
                placeholder="Masukkan password"
              />
              {fieldErrors.password && (
                <p className="mt-1 text-xs text-red-600 dark:text-red-400">
                  {fieldErrors.password}
                </p>
              )}
            </div>

            {/* Submit button */}
            <button
              type="submit"
              disabled={isSubmitting}
              className="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 disabled:bg-indigo-400 dark:disabled:bg-indigo-700 text-white font-semibold rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 flex items-center justify-center gap-2"
            >
              {isSubmitting ? (
                <>
                  {/* Loading spinner */}
                  <svg
                    className="w-4 h-4 animate-spin"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                  >
                    <circle
                      className="opacity-25"
                      cx="12"
                      cy="12"
                      r="10"
                      stroke="currentColor"
                      strokeWidth="4"
                    />
                    <path
                      className="opacity-75"
                      fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                    />
                  </svg>
                  <span>Masuk...</span>
                </>
              ) : (
                'Masuk'
              )}
            </button>
          </form>
        </div>
      </div>
    </div>
  );
}
