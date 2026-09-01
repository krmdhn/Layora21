import React from 'react';
import { useAuth } from '../hooks/useAuth';
import { useDarkMode } from '../hooks/useDarkMode';

/**
 * Header — top bar (64px) for the main app layout.
 *
 * Displays the logged-in user's name and role on the left,
 * and a dark-mode toggle button on the right.
 *
 * Requirements: 2.8, 10.1, 10.5
 */
export default function Header() {
  const { user } = useAuth();
  const { isDark, toggleDarkMode } = useDarkMode();

  const roleLabel = user?.role === 'superadmin' ? 'Superadmin' : 'Admin';

  return (
    <header className="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 h-16 px-6 flex items-center justify-between flex-shrink-0">
      {/* User info */}
      <div className="flex items-center gap-3">
        {/* Avatar circle */}
        <div className="h-8 w-8 rounded-full bg-indigo-100 dark:bg-indigo-900 flex items-center justify-center">
          <span className="text-xs font-semibold text-indigo-600 dark:text-indigo-300 uppercase">
            {user?.nama?.charAt(0) ?? '?'}
          </span>
        </div>
        <div className="leading-tight">
          <p className="text-sm font-semibold text-gray-900 dark:text-gray-100">
            {user?.nama ?? '—'}
          </p>
          <p className="text-xs text-gray-500 dark:text-gray-400">{roleLabel}</p>
        </div>
      </div>

      {/* Actions */}
      <div className="flex items-center gap-2">
        {/* Dark mode toggle */}
        <button
          onClick={toggleDarkMode}
          aria-label={isDark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'}
          title={isDark ? 'Mode terang' : 'Mode gelap'}
          className="p-2 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
        >
          {isDark ? (
            /* Sun icon */
            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"
              />
            </svg>
          ) : (
            /* Moon icon */
            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"
              />
            </svg>
          )}
        </button>
      </div>
    </header>
  );
}
