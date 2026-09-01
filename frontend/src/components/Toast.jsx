import React, { useEffect } from 'react';

/**
 * Toast — slide-in notification banner from the top-right corner.
 * Auto-dismisses after 4 seconds.
 *
 * Pages manage their own toast state and pass props directly
 * (no context needed — simpler and more predictable).
 *
 * Props:
 *   message    {string}              Text to display.
 *   type       {'success' | 'error'} Visual style. Defaults to 'success'.
 *   isVisible  {boolean}             Whether the toast is shown.
 *   onClose    {function}            Called after auto-dismiss or manual close.
 *
 * Requirements: 10.9 (success toast), 10.10 (error toast)
 */
export default function Toast({ message, type = 'success', isVisible, onClose }) {
  // Auto-dismiss after 4 seconds
  useEffect(() => {
    if (!isVisible) return;
    const timer = setTimeout(() => {
      onClose();
    }, 4000);
    return () => clearTimeout(timer);
  }, [isVisible, onClose]);

  if (!isVisible) return null;

  const isSuccess = type === 'success';

  const colorClasses = isSuccess
    ? 'bg-green-50 dark:bg-green-900/40 border-green-400 dark:border-green-600 text-green-800 dark:text-green-200'
    : 'bg-red-50 dark:bg-red-900/40 border-red-400 dark:border-red-600 text-red-800 dark:text-red-200';

  const iconColorClass = isSuccess
    ? 'text-green-500 dark:text-green-400'
    : 'text-red-500 dark:text-red-400';

  return (
    <div
      className="fixed top-4 right-4 z-[60] max-w-sm w-full animate-slide-in-right"
      role="alert"
      aria-live="assertive"
      aria-atomic="true"
    >
      <div className={`flex items-start gap-3 px-4 py-3 rounded-lg border shadow-lg ${colorClasses}`}>
        {/* Icon */}
        <span className={`mt-0.5 flex-shrink-0 ${iconColorClass}`} aria-hidden="true">
          {isSuccess ? (
            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
            </svg>
          ) : (
            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"
              />
            </svg>
          )}
        </span>

        {/* Message */}
        <p className="text-sm flex-1 leading-snug">{message}</p>

        {/* Close button */}
        <button
          onClick={onClose}
          aria-label="Tutup notifikasi"
          className="flex-shrink-0 opacity-60 hover:opacity-100 transition-opacity ml-1"
        >
          <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
    </div>
  );
}
