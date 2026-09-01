import React, { useState, useEffect, useCallback, useMemo } from 'react';
import DataTable from '../components/DataTable';
import Modal from '../components/Modal';
import ConfirmDialog from '../components/ConfirmDialog';
import Toast from '../components/Toast';
import { apiGet, apiPost, apiDelete } from '../services/api';
import { formatDate } from '../utils/formatDate';

/**
 * Outgoing (Barang Keluar) page — protected route
 * Requirements: 5.1, 5.10, 5.11
 */
export default function Outgoing() {
  const [records, setRecords] = useState([]);
  const [barangList, setBarangList] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [modalOpen, setModalOpen] = useState(false);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [deleteId, setDeleteId] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [toast, setToast] = useState({ visible: false, message: '', type: 'success' });
  const [form, setForm] = useState({
    tanggal: new Date().toISOString().split('T')[0],
    id_barang: '',
    jumlah: '',
    tujuan: '',
    keterangan: '',
  });
  const [formError, setFormError] = useState('');

  // Debounce search 300ms (Requirement 5.11)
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
      const [outgoingRes, barangRes] = await Promise.all([
        apiGet('/api/barang-keluar/list.php'),
        apiGet('/api/barang/list.php'),
      ]);
      setRecords(outgoingRes.data || []);
      setBarangList(barangRes.data || []);
    } catch (err) {
      showToast(err.message || 'Gagal memuat data.', 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  // Client-side filter by nama_barang or tujuan (Requirement 5.11)
  const filteredRecords = useMemo(() => {
    if (!debouncedSearch.trim()) return records;
    const q = debouncedSearch.toLowerCase();
    return records.filter(
      (r) =>
        (r.nama_barang || '').toLowerCase().includes(q) ||
        (r.tujuan || '').toLowerCase().includes(q)
    );
  }, [records, debouncedSearch]);

  // Selected barang for showing current stok (Requirement 5.10)
  const selectedBarang = useMemo(
    () => barangList.find((b) => String(b.id_barang) === String(form.id_barang)),
    [barangList, form.id_barang]
  );

  const columns = [
    {
      key: 'tanggal',
      label: 'Tanggal',
      render: (row) => formatDate(row.tanggal),
    },
    { key: 'kode_barang', label: 'Kode Barang' },
    { key: 'nama_barang', label: 'Nama Barang' },
    { key: 'jumlah', label: 'Jumlah' },
    {
      key: 'tujuan',
      label: 'Tujuan',
      render: (row) => row.tujuan || '-',
    },
    {
      key: 'keterangan',
      label: 'Keterangan',
      render: (row) => row.keterangan || '-',
    },
    {
      key: 'id_keluar',
      label: 'Aksi',
      render: (row) => (
        <button
          onClick={() => {
            setDeleteId(row.id_keluar);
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
      jumlah: '',
      tujuan: '',
      keterangan: '',
    });
    setFormError('');
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setFormError('');

    if (!form.tanggal || !form.id_barang || !form.jumlah || !form.tujuan) {
      setFormError('Semua field wajib diisi.');
      return;
    }

    const jumlah = parseInt(form.jumlah, 10);
    if (isNaN(jumlah) || jumlah < 1 || jumlah > 999999) {
      setFormError('Jumlah harus antara 1 dan 999.999.');
      return;
    }

    if (form.tujuan.length > 255) {
      setFormError('Tujuan tidak boleh melebihi 255 karakter.');
      return;
    }

    if (form.keterangan.length > 500) {
      setFormError('Keterangan tidak boleh melebihi 500 karakter.');
      return;
    }

    setSubmitting(true);
    try {
      await apiPost('/api/barang-keluar/create.php', {
        tanggal: form.tanggal,
        id_barang: parseInt(form.id_barang, 10),
        jumlah,
        tujuan: form.tujuan,
        keterangan: form.keterangan,
      });
      showToast('Barang keluar berhasil dicatat.', 'success');
      setModalOpen(false);
      resetForm();
      await loadData();
    } catch (err) {
      // Show backend error inline — e.g. "Stok tidak mencukupi" (Requirement 5.4)
      setFormError(err.message || 'Gagal menyimpan data.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleDelete = async () => {
    if (!deleteId) return;
    setConfirmOpen(false);
    try {
      await apiDelete(`/api/barang-keluar/delete.php?id=${deleteId}`);
      showToast('Barang keluar berhasil dihapus.', 'success');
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
          <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Barang Keluar</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Catat pengeluaran barang dari gudang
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
          Tambah Barang Keluar
        </button>
      </div>

      {/* Search bar */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
        <input
          type="text"
          placeholder="Cari nama barang atau tujuan..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="w-full max-w-sm px-4 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          aria-label="Cari barang keluar"
        />
      </div>

      {/* Data table */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
        <DataTable
          columns={columns}
          data={filteredRecords}
          loading={loading}
          emptyMessage="Belum ada data barang keluar."
        />
      </div>

      {/* Add modal */}
      <Modal
        isOpen={modalOpen}
        onClose={() => {
          setModalOpen(false);
          resetForm();
        }}
        title="Tambah Barang Keluar"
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
              htmlFor="outgoing-tanggal"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Tanggal *
            </label>
            <input
              id="outgoing-tanggal"
              type="date"
              value={form.tanggal}
              onChange={(e) => setForm((f) => ({ ...f, tanggal: e.target.value }))}
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required
            />
          </div>

          {/* Barang dropdown with stok hint */}
          <div>
            <label
              htmlFor="outgoing-barang"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Barang *
            </label>
            <select
              id="outgoing-barang"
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
            {selectedBarang && (
              <p className="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                Stok saat ini:{' '}
                <span
                  className={`font-semibold ${
                    selectedBarang.stok === 0
                      ? 'text-red-600 dark:text-red-400'
                      : selectedBarang.stok < 10
                      ? 'text-yellow-600 dark:text-yellow-400'
                      : 'text-green-600 dark:text-green-400'
                  }`}
                >
                  {selectedBarang.stok} {selectedBarang.satuan}
                </span>
              </p>
            )}
          </div>

          {/* Jumlah */}
          <div>
            <label
              htmlFor="outgoing-jumlah"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Jumlah *
            </label>
            <input
              id="outgoing-jumlah"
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

          {/* Tujuan */}
          <div>
            <label
              htmlFor="outgoing-tujuan"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Tujuan *
            </label>
            <input
              id="outgoing-tujuan"
              type="text"
              maxLength={255}
              value={form.tujuan}
              onChange={(e) => setForm((f) => ({ ...f, tujuan: e.target.value }))}
              placeholder="Tujuan pengiriman"
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required
            />
          </div>

          {/* Keterangan */}
          <div>
            <label
              htmlFor="outgoing-keterangan"
              className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
            >
              Keterangan
            </label>
            <textarea
              id="outgoing-keterangan"
              value={form.keterangan}
              onChange={(e) => setForm((f) => ({ ...f, keterangan: e.target.value }))}
              rows={3}
              maxLength={500}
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
        title="Hapus Barang Keluar"
        message="Menghapus transaksi ini akan mengembalikan stok barang. Tindakan ini tidak dapat dibatalkan."
        confirmLabel="Ya, Hapus"
        cancelLabel="Batal"
      />
    </div>
  );
}
