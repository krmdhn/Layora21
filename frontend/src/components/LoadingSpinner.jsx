import React from 'react';

/**
 * LoadingSpinner — animated circular spinner.
 *
 * Props:
 *   size  {'sm' | 'md' | 'lg'}  Controls the diameter. Defaults to 'md'.
 */
export default function LoadingSpinner({ size = 'md' }) {
  const sizeClass = {
    sm: 'h-5 w-5 border-2',
    md: 'h-8 w-8 border-2',
    lg: 'h-12 w-12 border-4',
  }[size] ?? 'h-8 w-8 border-2';

  return (
    <div
      className={`${sizeClass} rounded-full border-indigo-600 border-t-transparent animate-spin`}
      role="status"
      aria-label="Memuat..."
    />
  );
}
