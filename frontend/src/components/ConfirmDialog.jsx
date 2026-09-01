import React, { useEffect } from 'react';

/**
 * ConfirmDialog — centered confirmation dialog with a backdrop.
 * Used for delete confirmations across Data Barang, Barang Masuk, and Supplier pages.
 *
 * Props:
 *   isOpen       {boolean}   Whether the dialog is visible.
 *   onConfirm    {function}  Called when the confirm button is clicked.
 *   onCancel     {function}  Called when the cancel button or backdrop is clicked.
 *   message      {string}    The question/warning text to display.
 *   confirmLabel {string}    Label for the confirm button. Defaults to "Hapus".
 *   cancelLabel  {string}    Label for the cancel button. Defaults to "Batal".
 *
 * Requirements: 3.7 (hapus barang), 4.6 (hapus barang masuk), 5.8 (hapus barang keluar)
 */
export default function ConfirmDialog({
  isOpen,
  onConfirm,
  onCancel,
  message = 'Apakah Anda yakin ingin melanjutkan?',
  confirmLabel = 'Hapus',
  cancelLabel = 'Batal',
}) {
  // Close on Escape key
  useEffect(() => {
    if (!isOpen) return;
    const handleKey = (e) => {
      if (e.key === 'Escape') onCancel();
    };
    window.addEventListener('keydown', handleKey);
    return () => window.removeEventListener('keydown', handleKey);
  }, [isOpen, onCancel]);

  if (!isOpen) return null;

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center p-4"
      role="alertdialog"
      aria-modal="true"
      aria-labelledby="confirm-dialog-message"
    >
      {/* Backdrop */}
      <div
        className="absolute inset-0 bg-black/50"
        onClick={onCancel}
        aria-hidden="true"
      />

      {/* Panel */}
      <div className="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-sm z-10 p-6">
        {/* Warning icon */}
        <div className="flex items-center justify-center w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/40 mx-auto mb-4">
          <svg
            className="w-6 h-6 text-red-600 dark:text-red-400"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path
              strokeLinecap="round"
              strokeLinejoin="round"
              strokeWidth={2}
              d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"
            />
          </svg>
        </div>

        {/* Message */}
        <p
          id="confirm-dialog-message"
          className="text-sm text-center text-gray-700 dark:text-gray-200 mb-6"
        >
          {message}
        </p>

        {/* Buttons */}
        <div className="flex gap-3">
          <button
            onClick={onCancel}
            className="flex-1 px-4 py-2 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
          >
            {cancelLabel}
          </button>
          <button
            onClick={onConfirm}
            className="flex-1 px-4 py-2 rounded-lg text-sm font-medium text-white bg-red-600 hover:bg-red-700 transition-colors"
          >
            {confirmLabel}
          </button>
        </div>
      </div>
    </div>
  );
}
