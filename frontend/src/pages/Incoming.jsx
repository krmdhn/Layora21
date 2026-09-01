import React, { useState, useEffect, useCallback, useMemo } from 'react';
import DataTable from '../components/DataTable';
import Modal from '../components/Modal';
import ConfirmDialog from '../components/ConfirmDialog';
import Toast from '../components/Toast';
import { apiGet, apiPost, apiDelete } from '../services/api';
import { formatDate } from '../utils/formatDate';

/**
 * Incoming (Barang Masuk) page — protected route
 * Requirements: 4.1, 4.10, 4.11
 *
 * Displays incoming goods records with search, add, and delete functionality.
 */
export default function Incoming() {
  const [records, setRecords] = useState([]);
  const [barangList, setBarangList] = useState([]);
  const [supplierList, setSupplierList] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [modalOpen, setModalOpen] = useState(false);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [deleteId, setDeleteId] = useState(null);
  const [submitting, setSubmitting] = useState(false);

  // Toast state — single toast at a time
  const [toast, setToast] = useState({ visible: false, message: '', type: 'success' });

  const [form, setForm] = useState({
    tanggal: new Date().toISOString().split('T')[0],
    id_barang: '',
    id_supplier: '',
    jumlah: '',
    keterangan: '',
  });
  const [formError, setFormError] = useState('');

  // Debounce search 300ms
  useEffect(() => {
    const timer = setTimeout(() => setDebouncedSearch(search), 300);
    return () => clearTimeout(timer);
  }, [search]);

  const showToast = useCallback((message, type = 'success') => {
    setToast({ visible: true, message, type });
  }, []);

  const hideToast = useCallback(() => {
    setToast((prev) => ({ ...prev, visible: false }));
  }, []);

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const [incomingRes, barangRes, supplierRes] = await Promise.all([
        apiGet('/api/barang-masuk/list.php'),
        apiGet('/api/barang/list.php'),
        apiGet('/api/supplier/list.php'),
      ]);
      setRecords(incomingRes.data || []);
      setBarangList(barangRes.data || []);
      setSupplierList(supplierRes.data || []);
    } catch (err) {
      showToast(err.message || 'Gagal memuat data.', 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  // Client-side filtering by nama_barang or nama_supplier
  const filteredRecords = useMemo(() => {
    if (!debouncedSearch.trim()) return records;
    const q = debouncedSearch.toLowerCase();
    return records.filter(
      (r) =>
        (r.nama_barang || '').toLowerCase().includes(q) ||
        (r.nama_supplier || '').toLowerCase().includes(q)
    );
  }, [records, debouncedSearch]);

  // Column definitions — render receives the full row object
  const columns = [
    {
      key: 'tanggal',
      label: 'Tanggal',
      render: (row) => formatDate(row.tanggal),
    },
    { key: 'kode_barang', label: 'Kode Barang' },
    { key: 'nama_barang', label: 'Nama Barang' },
    { key: 'nama_supplier', label: 'Supplier' },
    { key: 'jumlah', label: 'Jumlah' },
    {
      key: 'keterangan',
      label: 'Keterangan',
      render: (row) => row.keterangan || '-',
    },
    {
      key: 'id_masuk',
      label: 'Aksi',
      render: (row) => (
        <button
          onClick={() => {
            setDeleteId(row.id_masuk);
            setConfirmOpen(true);
          }}
          className="px-3 py-1 text-xs font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/50 transition-colors"
        >
          Hapus
        </button>
      ),
    },
  ];

  const resetForm = () => {
    setForm({
      tanggal: new Date().toISOString().split('T')[0],
      id_barang: '',
      id_supplier: '',
      jumlah: '',
      keterangan: '',
    });
    setFormError('');
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setFormError('');

    if (!form.tanggal || !form.id_barang || !form.id_supplier || !form.jumlah) {
      setFormError('Semua field wajib diisi.');
      return;
    }

    const jumlah = parseInt(form.jumlah, 10);
    if (isNaN(jumlah) || jumlah < 1 || jumlah > 999999) {
      setFormError('Jumlah harus antara 1 dan 999.999.');
      return;
    }

    setSubmitting(true);
    try {
      await apiPost('/api/barang-masuk/create.php', {
        tanggal: form.tanggal,
        id_barang: parseInt(form.id_barang, 10),
        id_supplier: parseInt(form.id_supplier, 10),
        jumlah,
        keterangan: form.keterangan,
      });
      showToast('Barang masuk berhasil dicatat.', 'success');
      setModalOpen(false);
      resetForm();
      await loadData();
    } catch (err) {
      setFormError(err.message || 'Gagal menyimpan data.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleDelete = async () => {
    if (!deleteId) return;
    setConfirmOpen(false);
    try {
      await apiDelete(`/api/barang-masuk/delete.php?id=${deleteId}`);
      showToast('Barang masuk berhasil dihapus.', 'success');
      await loadData();
    } catch (err) {
      showToast(err.message || 'Gagal menghapus data.', 'error');
    } finally {
      setDeleteId(null);
    }
  };

  return (
    <div className="space-y-6">
      {/* Toast notification */}
      <Toast
        message={toast.message}
        type={toast.type}
        isVisible={toast.visible}
        onClose={hideToast}
      />

      {/* Page header */}
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Barang Masuk</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Catat penerimaan barang dari supplier
          </p>
        </div>
        <button
          onClick={() => {
            resetForm();
            setModalOpen(true);
          }}
          className="flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors"
        >
          <span aria-hidden="true">+</span>
          Tambah Barang Masuk
        </button>
      </div>

      {/* Search bar */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
        <input
          type="text"
          placeholder="Cari nama barang atau supplier..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="w-full max-w-sm px-4 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          aria-label="Cari barang masuk"
        />
      </div>

      {/* Data table */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
        <DataTable
          columns={columns}
          data={filteredRecords}
          loading={loading}
          emptyMessage="Belum ada data barang masuk."
        />
      </div>

      {/* Add modal */}
      <Modal
        isOpen={modalOpen}
        onClose={() => {
          setModalOpen(false);
          resetForm();
        }}
        title="Tambah Barang Masuk"
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          {formError && (
            <div className="p-3 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-lg text-red-700 dark:text-red-400 text-sm">
              {formError}
            </div>
          )}

          {/* Tanggal */}
          <div>
            <label
              htmlFor="incoming-tanggal"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Tanggal *
            </label>
            <input
              id="incoming-tanggal"
              type="date"
              value={form.tanggal}
              onChange={(e) => setForm((f) => ({ ...f, tanggal: e.target.value }))}
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required
            />
          </div>

          {/* Barang dropdown */}
          <div>
            <label
              htmlFor="incoming-barang"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Barang *
            </label>
            <select
              id="incoming-barang"
              value={form.id_barang}
              onChange={(e) => setForm((f) => ({ ...f, id_barang: e.target.value }))}
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required
            >
              <option value="">Pilih Barang</option>
              {barangList.map((b) => (
                <option key={b.id_barang} value={b.id_barang}>
                  {b.kode_barang} — {b.nama_barang} (Stok: {b.stok})
                </option>
              ))}
            </select>
          </div>

          {/* Supplier dropdown */}
          <div>
            <label
              htmlFor="incoming-supplier"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Supplier *
            </label>
            <select
              id="incoming-supplier"
              value={form.id_supplier}
              onChange={(e) => setForm((f) => ({ ...f, id_supplier: e.target.value }))}
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required
            >
              <option value="">Pilih Supplier</option>
              {supplierList.map((s) => (
                <option key={s.id_supplier} value={s.id_supplier}>
                  {s.nama_supplier}
                </option>
              ))}
            </select>
          </div>

          {/* Jumlah */}
          <div>
            <label
              htmlFor="incoming-jumlah"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Jumlah *
            </label>
            <input
              id="incoming-jumlah"
              type="number"
              min="1"
              max="999999"
              value={form.jumlah}
              onChange={(e) => setForm((f) => ({ ...f, jumlah: e.target.value }))}
              placeholder="Masukkan jumlah (1–999.999)"
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required
            />
          </div>

          {/* Keterangan */}
          <div>
            <label
              htmlFor="incoming-keterangan"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Keterangan
            </label>
            <textarea
              id="incoming-keterangan"
              value={form.keterangan}
              onChange={(e) => setForm((f) => ({ ...f, keterangan: e.target.value }))}
              rows={3}
              placeholder="Keterangan tambahan (opsional)"
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"
            />
          </div>

          {/* Form actions */}
          <div className="flex justify-end gap-3 pt-2">
            <button
              type="button"
              onClick={() => {
                setModalOpen(false);
                resetForm();
              }}
              className="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
            >
              Batal
            </button>
            <button
              type="submit"
              disabled={submitting}
              className="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 disabled:opacity-50 transition-colors"
            >
              {submitting ? 'Menyimpan...' : 'Simpan'}
            </button>
          </div>
        </form>
      </Modal>

      {/* Delete confirmation dialog */}
      <ConfirmDialog
        isOpen={confirmOpen}
        onConfirm={handleDelete}
        onCancel={() => {
          setConfirmOpen(false);
          setDeleteId(null);
        }}
        message="Hapus transaksi ini akan mengurangi stok barang. Tindakan ini tidak dapat dibatalkan."
        confirmLabel="Ya, Hapus"
        cancelLabel="Batal"
      />
    </div>
  );
}
