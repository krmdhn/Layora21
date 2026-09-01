import React, { useState, useEffect, useCallback } from 'react';
import DataTable from '../components/DataTable';
import Modal from '../components/Modal';
import ConfirmDialog from '../components/ConfirmDialog';
import Toast from '../components/Toast';
import { apiGet, apiPost, apiPut, apiDelete } from '../services/api';
import { formatDate } from '../utils/formatDate';
import { useAuth } from '../hooks/useAuth';

const emptyForm = {
  username: '',
  password: '',
  nama: '',
  role: 'admin',
};

/**
 * Admins (Kelola Admin) page — superadmin only
 * Requirements: 8.1, 8.2, 8.4, 8.14
 */
export default function Admins() {
  const { user } = useAuth();
  const [admins, setAdmins] = useState([]);
  const [loading, setLoading] = useState(true);
  const [toast, setToast] = useState({ visible: false, message: '', type: 'success' });
  const [modalMode, setModalMode] = useState(null); // 'add' | 'edit' | null
  const [editingAdmin, setEditingAdmin] = useState(null);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [form, setForm] = useState(emptyForm);
  const [formError, setFormError] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const showToast = useCallback((message, type = 'success') => {
    setToast({ visible: true, message, type });
  }, []);

  const loadAdmins = useCallback(async () => {
    setLoading(true);
    try {
      const res = await apiGet('/api/admin/list.php');
      setAdmins((res.data || []).map(a => ({ ...a, id: a.id_admin })));
    } catch (err) {
      showToast(err.message || 'Gagal memuat data admin.', 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    loadAdmins();
  }, [loadAdmins]);

  const openAdd = () => {
    setForm(emptyForm);
    setFormError('');
    setModalMode('add');
  };

  const openEdit = (admin) => {
    setEditingAdmin(admin);
    setForm({
      username: admin.username,
      password: '', // intentionally blank — leave blank to keep current password
      nama: admin.nama,
      role: admin.role,
    });
    setFormError('');
    setModalMode('edit');
  };

  const closeModal = () => {
    setModalMode(null);
    setEditingAdmin(null);
    setForm(emptyForm);
    setFormError('');
  };

  const validateForm = (isEdit = false) => {
    if (!form.username.trim()) return 'Username wajib diisi.';
    if (form.username.length > 50) return 'Username tidak boleh melebihi 50 karakter.';
    if (!form.nama.trim()) return 'Nama wajib diisi.';
    if (form.nama.length > 100) return 'Nama tidak boleh melebihi 100 karakter.';
    if (!isEdit && form.password.length < 8) return 'Password minimal 8 karakter.';
    if (isEdit && form.password && form.password.length < 8) return 'Password minimal 8 karakter.';
    return null;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setFormError('');

    const err = validateForm(modalMode === 'edit');
    if (err) {
      setFormError(err);
      return;
    }

    setSubmitting(true);
    try {
      if (modalMode === 'add') {
        await apiPost('/api/admin/create.php', {
          username: form.username.trim(),
          password: form.password,
          nama: form.nama.trim(),
          role: form.role,
        });
        showToast('Admin berhasil ditambahkan.', 'success');
      } else {
        const payload = {
          nama: form.nama.trim(),
          role: form.role,
        };
        if (form.password) payload.password = form.password;
        await apiPut(`/api/admin/update.php?id=${editingAdmin.id_admin}`, payload);
        showToast('Admin berhasil diperbarui.', 'success');
      }
      closeModal();
      await loadAdmins();
    } catch (err) {
      setFormError(err.message || 'Gagal menyimpan data.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleDelete = async () => {
    if (!deleteTarget) return;
    setConfirmOpen(false);
    try {
      await apiDelete(`/api/admin/delete.php?id=${deleteTarget.id_admin}`);
      showToast('Admin berhasil dihapus.', 'success');
      await loadAdmins();
    } catch (err) {
      showToast(err.message || 'Gagal menghapus admin.', 'error');
    } finally {
      setDeleteTarget(null);
    }
  };

  const columns = [
    { key: 'username', label: 'Username' },
    { key: 'nama', label: 'Nama' },
    {
      key: 'role',
      label: 'Peran',
      render: (row) => (
        <span
          className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
            row.role === 'superadmin'
              ? 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400'
              : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'
          }`}
        >
          {row.role === 'superadmin' ? 'Super Admin' : 'Admin'}
        </span>
      ),
    },
    {
      key: 'created_at',
      label: 'Dibuat',
      render: (row) => formatDate(row.created_at?.split(' ')[0] || row.created_at),
    },
    {
      key: 'id_admin',
      label: 'Aksi',
      render: (row) => (
        <div className="flex gap-2">
          <button
            onClick={() => openEdit(row)}
            className="px-3 py-1 text-xs font-medium text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30 rounded-lg hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors"
          >
            Edit
          </button>
          <button
            onClick={() => {
              setDeleteTarget(row);
              setConfirmOpen(true);
            }}
            disabled={user?.id === row.id_admin}
            className="px-3 py-1 text-xs font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
            title={user?.id === row.id_admin ? 'Tidak dapat menghapus akun sendiri' : ''}
          >
            Hapus
          </button>
        </div>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <Toast
        message={toast.message}
        type={toast.type}
        isVisible={toast.visible}
        onClose={() => setToast((prev) => ({ ...prev, visible: false }))}
      />

      {/* Header */}
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Kelola Admin</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Kelola akun pengguna sistem (superadmin only)
          </p>
        </div>
        <button
          onClick={openAdd}
          className="flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors"
        >
          <span aria-hidden="true">+</span>
          Tambah Admin
        </button>
      </div>

      {/* Table */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
        <DataTable
          columns={columns}
          data={admins}
          loading={loading}
          emptyMessage="Belum ada data admin."
        />
      </div>

      {/* Add / Edit Modal */}
      <Modal
        isOpen={modalMode !== null}
        onClose={closeModal}
        title={modalMode === 'add' ? 'Tambah Admin Baru' : 'Edit Admin'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          {formError && (
            <div className="p-3 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-lg text-red-700 dark:text-red-400 text-sm">
              {formError}
            </div>
          )}

          {/* Username */}
          <div>
            <label
              htmlFor="admin-username"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Username *
            </label>
            <input
              id="admin-username"
              type="text"
              maxLength={50}
              value={form.username}
              onChange={(e) => setForm((f) => ({ ...f, username: e.target.value }))}
              disabled={modalMode === 'edit'}
              placeholder="Masukkan username (maks. 50 karakter)"
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed"
              required
            />
            {modalMode === 'edit' && (
              <p className="mt-1 text-xs text-gray-400 dark:text-gray-500">
                Username tidak dapat diubah.
              </p>
            )}
          </div>

          {/* Password */}
          <div>
            <label
              htmlFor="admin-password"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Password{' '}
              {modalMode === 'add' ? '*' : '(kosongkan jika tidak ingin diubah)'}
            </label>
            <input
              id="admin-password"
              type="password"
              value={form.password}
              onChange={(e) => setForm((f) => ({ ...f, password: e.target.value }))}
              placeholder={
                modalMode === 'add' ? 'Minimal 8 karakter' : 'Kosongkan jika tidak diubah'
              }
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required={modalMode === 'add'}
            />
          </div>

          {/* Nama */}
          <div>
            <label
              htmlFor="admin-nama"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Nama *
            </label>
            <input
              id="admin-nama"
              type="text"
              maxLength={100}
              value={form.nama}
              onChange={(e) => setForm((f) => ({ ...f, nama: e.target.value }))}
              placeholder="Nama lengkap (maks. 100 karakter)"
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required
            />
          </div>

          {/* Peran */}
          <div>
            <label
              htmlFor="admin-role"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Peran *
            </label>
            <select
              id="admin-role"
              value={form.role}
              onChange={(e) => setForm((f) => ({ ...f, role: e.target.value }))}
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="admin">Admin</option>
              <option value="superadmin">Super Admin</option>
            </select>
          </div>

          {/* Actions */}
          <div className="flex justify-end gap-3 pt-2">
            <button
              type="button"
              onClick={closeModal}
              className="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
            >
              Batal
            </button>
            <button
              type="submit"
              disabled={submitting}
              className="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 disabled:opacity-50 transition-colors"
            >
              {submitting ? 'Menyimpan...' : modalMode === 'add' ? 'Tambah' : 'Simpan'}
            </button>
          </div>
        </form>
      </Modal>

      {/* Delete Confirmation */}
      <ConfirmDialog
        isOpen={confirmOpen}
        onConfirm={handleDelete}
        onCancel={() => {
          setConfirmOpen(false);
          setDeleteTarget(null);
        }}
        message={`Hapus akun "${deleteTarget?.username}"? Tindakan ini tidak dapat dibatalkan.`}
        confirmLabel="Ya, Hapus"
        cancelLabel="Batal"
      />
    </div>
  );
}
