import React from 'react';
import { BrowserRouter, Routes, Route, Navigate, Outlet } from 'react-router-dom';

import { useAuth } from './hooks/useAuth';
import AppLayout from './layouts/AppLayout';

import Login from './pages/Login';
import Dashboard from './pages/Dashboard';
import Items from './pages/Items';
import Incoming from './pages/Incoming';
import Outgoing from './pages/Outgoing';
import StockMonitoring from './pages/StockMonitoring';
import Reports from './pages/Reports';
import Admins from './pages/Admins';

/**
 * ProtectedRoute — redirects to /login when there is no authenticated session.
 * Shows nothing while the session check is still in-flight (loading === true)
 * to avoid a flash-redirect before the cookie is validated.
 * Requirements: 1.1, 9.4, 12.1, 12.2
 */
function ProtectedRoute() {
  const { user, loading } = useAuth();

  if (loading) {
    // Session check in-flight — render nothing to prevent premature redirect
    return null;
  }

  if (!user) {
    return <Navigate to="/login" replace />;
  }

  // Render nested routes (AppLayout > page)
  return <Outlet />;
}

/**
 * SuperadminRoute — redirects to /dashboard when the logged-in user
 * is not a superadmin. Must be used inside ProtectedRoute so that
 * `user` is guaranteed to be non-null when this renders.
 * Requirements: 8.2, 8.3
 */
function SuperadminRoute() {
  const { user } = useAuth();

  if (user && user.role !== 'superadmin') {
    return <Navigate to="/dashboard" replace />;
  }

  return <Outlet />;
}

/**
 * App — root component with React Router v6 route tree.
 *
 * Route structure:
 *   /login                  → Login (public)
 *   /                       → (ProtectedRoute)
 *     /                     → (AppLayout — renders <Outlet> in <main>)
 *       /dashboard          → Dashboard
 *       /items              → Items
 *       /incoming           → Incoming
 *       /outgoing           → Outgoing
 *       /stock-monitoring   → StockMonitoring
 *       /reports            → Reports
 *       /                   → (SuperadminRoute)
 *         /admins           → Admins
 *   *                       → redirect to /dashboard
 */
export default function App() {
  return (
    <BrowserRouter>
      <Routes>
        {/* Public route */}
        <Route path="/login" element={<Login />} />

        {/* Protected routes — session guard */}
        <Route element={<ProtectedRoute />}>
          {/* All protected pages are rendered inside AppLayout */}
          <Route element={<AppLayout />}>
            <Route path="/dashboard" element={<Dashboard />} />
            <Route path="/items" element={<Items />} />
            <Route path="/incoming" element={<Incoming />} />
            <Route path="/outgoing" element={<Outgoing />} />
            <Route path="/stock-monitoring" element={<StockMonitoring />} />
            <Route path="/reports" element={<Reports />} />

            {/* Superadmin-only sub-tree */}
            <Route element={<SuperadminRoute />}>
              <Route path="/admins" element={<Admins />} />
            </Route>
          </Route>
        </Route>

        {/* Catch-all — redirect to dashboard (ProtectedRoute will bounce to /login if not authed) */}
        <Route path="*" element={<Navigate to="/dashboard" replace />} />
      </Routes>
    </BrowserRouter>
  );
}
