import React from 'react';
import Sidebar from './Sidebar';
import Header from './Header';

/**
 * AppLayout — main layout wrapper
 * Layout: sidebar (250px left) + header (64px top) + main content area
 * Requirements: 10.1
 */
export default function AppLayout({ children }) {
  return (
    <div className="flex h-screen bg-gray-50 dark:bg-gray-900 overflow-hidden">
      {/* Sidebar */}
      <Sidebar />

      {/* Main content area */}
      <div className="flex flex-col flex-1 min-w-0 overflow-hidden">
        {/* Header */}
        <Header />

        {/* Page content */}
        <main className="flex-1 overflow-y-auto p-6">
          {children}
        </main>
      </div>
    </div>
  );
}
