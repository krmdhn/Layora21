import React from 'react';
import { NavLink, useLocation } from 'react-router-dom';
import { useAuth } from '../hooks/useAuth';

const navItems = [
  { to: '/dashboard',        label: 'Dashboard',         icon: '🏠' },
  { to: '/items',            label: 'Data Barang',        icon: '📦' },
  { to: '/incoming',         label: 'Barang Masuk',       icon: '📥' },
  { to: '/outgoing',         label: 'Barang Keluar',      icon: '📤' },
  { to: '/stock-monitoring', label: 'Monitoring Stok',    icon: '📊' },
  { to: '/reports',          label: 'Laporan Logistik',   icon: '📋' },
  { to: '/suppliers',        label: 'Kelola Supplier',    icon: '🏢' },
];

const adminOnlyItems = [
  { to: '/admins',           label: 'Kelola Admin',       icon: '👥' },
];

/**
 * Sidebar — navigation sidebar
 * - Shows branding "layora21 / ruang kerja logistik"
 * - Hides "Kelola Admin" for non-superadmin users (Req: 8.1, 8.2)
 * - Highlights active item via NavLink (Req: 10.4)
 * Requirements: 10.2, 10.3, 10.4, 8.1, 8.2
 */
export default function Sidebar() {
  const { user, logout } = useAuth();
  const location = useLocation();

  const allItems = [
    ...navItems,
    ...(user?.role === 'superadmin' ? adminOnlyItems : []),
  ];

  return (
    <aside className="w-64 flex-shrink-0 bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 flex flex-col">
      {/* Branding */}
      <div className="px-6 py-5 border-b border-gray-200 dark:border-gray-700">
        <div className="text-lg font-bold text-indigo-600 dark:text-indigo-400">layora21</div>
        <div className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">ruang kerja logistik</div>
      </div>

      {/* Navigation */}
      <nav className="flex-1 overflow-y-auto py-4 px-3">
        <ul className="space-y-1">
          {allItems.map((item) => (
            <li key={item.to}>
              <NavLink
                to={item.to}
                className={({ isActive }) =>
                  `flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors ${
                    isActive
                      ? 'bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300'
                      : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'
                  }`
                }
              >
                <span className="text-base">{item.icon}</span>
                {item.label}
              </NavLink>
            </li>
          ))}
        </ul>
      </nav>

      {/* Logout */}
      <div className="px-3 py-4 border-t border-gray-200 dark:border-gray-700">
        <button
          onClick={logout}
          className="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors"
        >
          <span className="text-base">🚪</span>
          Logout
        </button>
      </div>
    </aside>
  );
}
