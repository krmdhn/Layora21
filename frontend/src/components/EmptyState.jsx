import React from 'react';

/**
 * EmptyState — displayed when a list or table has no data.
 *
 * Props:
 *   message  {string}   Text message to display.
 *   icon     {string}   Optional emoji/icon shown above the message.
 */
export default function EmptyState({ message = 'Tidak ada data.', icon = '📭' }) {
  return (
    <div className="flex flex-col items-center justify-center py-16 text-center">
      <span className="text-5xl mb-4" aria-hidden="true">{icon}</span>
      <p className="text-gray-500 dark:text-gray-400 text-sm">{message}</p>
    </div>
  );
}
