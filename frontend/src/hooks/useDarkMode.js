import { useState, useEffect, useCallback } from 'react';

/**
 * useDarkMode hook — manages dark/light theme preference
 * Returns: { isDark, toggleDarkMode }
 *
 * - Reads preference from localStorage['theme'] on mount
 * - Adds/removes class 'dark' on document.documentElement (for Tailwind dark mode)
 * - Defaults to light mode if no preference stored
 */
export function useDarkMode() {
  const [isDark, setIsDark] = useState(() => {
    // Initialize from localStorage, default to light mode
    const stored = localStorage.getItem('theme');
    return stored === 'dark';
  });

  // Apply dark class to documentElement whenever isDark changes
  useEffect(() => {
    const root = document.documentElement;
    if (isDark) {
      root.classList.add('dark');
    } else {
      root.classList.remove('dark');
    }
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
  }, [isDark]);

  const toggleDarkMode = useCallback(() => {
    setIsDark(prev => !prev);
  }, []);

  return { isDark, toggleDarkMode };
}

export default useDarkMode;
