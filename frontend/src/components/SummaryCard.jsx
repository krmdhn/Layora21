import React from 'react';

/**
 * SummaryCard — metric card for dashboard
 * Props: title, value, icon, color
 * Requirements: 10.7
 */
export default function SummaryCard({ title, value, icon, color = 'indigo' }) {
  const colorMap = {
    indigo: 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400',
    green:  'bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400',
    yellow: 'bg-yellow-50 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400',
    red:    'bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400',
    blue:   'bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400',
  };

  return (
    <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 transition-all duration-200 hover:shadow-md hover:-translate-y-0.5 hover:border-indigo-200 dark:hover:border-indigo-700 cursor-default">
      <div className="flex items-center justify-between">
        <div>
          <p className="text-sm text-gray-500 dark:text-gray-400 font-medium">{title}</p>
          <p className="text-3xl font-bold text-gray-900 dark:text-white mt-1">
            {value !== undefined && value !== null ? value : '-'}
          </p>
        </div>
        {icon && (
          <div className={`w-12 h-12 rounded-xl flex items-center justify-center text-2xl ${colorMap[color] || colorMap.indigo}`}>
            {icon}
          </div>
        )}
      </div>
    </div>
  );
}
