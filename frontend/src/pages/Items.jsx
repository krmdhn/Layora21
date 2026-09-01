import React, { useState, useEffect, useCallback, useMemo } from 'react';
import DataTable from '../components/DataTable';
import Modal from '../components/Modal';
import ConfirmDialog from '../components/ConfirmDialog';
import Toast from '../components/Toast';
import { apiGet, apiPost, apiPut, apiDelete } from '../services/api';
import { formatDate } from '../utils/formatDate';

const emptyForm = {
  kode_barang: '',
  nama_barang: '',
  kategori: '',
  satuan: '',
  stok: '',
  harga: '',
  id_supplier: '',
};

/**
 * Items (Data Barang) page — full CRUD
 * Requirements: 3.1 – 3.13
 */
export default function Items() {
  const [items, setItems]           = useState([]);
  const [suppliers, setSuppliers]   = useState([]);
  const [loading, setLoading]       = useState(true);
  const [search, setSearch]         = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [modalMode, setModalMode]   = useState(null); // 'add' | 'edit' | null
  const [editingItem, setEditingItem] = useState(null);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [form, setForm]             = useState(emptyForm);
  const [formError, setFormError]   = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [toast, setToast]           = useState({ visible: false, message: '', type: 'success' });

  // Debounce search 300ms
  useEffect(() => {
    const t = setTimeout(() => setDebouncedSearch(search), 300);
    return () => clearTimeout(t);
  }, [search]);

  const showToast = useCallback((message, type = 'success') => {
    setToast({ visible: true, message, type });
  }, []);

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const [itemsRes, suppRes] = await Promise.all([
        apiGet('/api/barang/list.php'),
        apiGet('/api/supplier/list.php'),
      ]);
      setItems(itemsRes.data || []);
      setSuppliers(suppRes.data || []);
    } catch (err) {
      showToast(err.message || 'Gagal memuat data.', 'error');
    } finally {
      setLoading(false);
    }
  }, [showToast]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  // Client-side filter
  const filteredItems = useMemo(() => {
    if (!debouncedSearch.trim()) return items;
    const q = debouncedSearch.toLowerCase();
    return items.filter(
      (i) =>
        (i.nama_barang  || '').toLowerCase().includes(q) ||
        (i.kode_barang  || '').toLowerCase().includes(q) ||
        (i.kategori     || '').toLowerCase().includes(q)
    );
  }, [items, debouncedSearch]);

  const openAdd = () => {
    setForm(emptyForm);
    setFormError('');
    setModalMode('add');
  };

  const openEdit = (item) => {
    setEditingItem(item);
    setForm({
      kode_barang: item.kode_barang,
      nama_barang: item.nama_barang,
      kategori:    item.kategori    || '',
      satuan:      item.satuan,
      stok:        String(item.stok),
      harga:       item.harga != null ? String(item.harga) : '',
      id_supplier: item.id_supplier != null ? String(item.id_supplier) : '',
    });
    setFormError('');
    setModalMode('edit');
  };

  const closeModal = () => {
    setModalMode(null);
    setEditingItem(null);
    setForm(emptyForm);
    setFormError('');
  };

  const validateForm = () => {
    if (!form.kode_barang.trim())  return 'Kode barang wajib diisi.';
    if (form.kode_barang.length > 20) return 'Kode barang maks. 20 karakter.';
    if (!form.nama_barang.trim())  return 'Nama barang wajib diisi.';
    if (form.nama_barang.length > 100) return 'Nama barang maks. 100 karakter.';
    if (!form.satuan.trim())       return 'Satuan wajib diisi.';
    if (form.satuan.length > 20)   return 'Satuan maks. 20 karakter.';
    const stok = parseInt(form.stok, 10);
    if (isNaN(stok) || stok < 0)   return 'Stok harus berupa angka ≥ 0.';
    if (form.harga !== '' && isNaN(parseFloat(form.harga))) return 'Harga harus berupa angka.';
    if (!form.id_supplier) return 'Supplier wajib dipilih.';
    return null;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setFormError('');
    const err = validateForm();
    if (err) { setFormError(err); return; }

    const payload = {
      kode_barang: form.kode_barang.trim(),
      nama_barang: form.nama_barang.trim(),
      kategori:    form.kategori.trim(),
      satuan:      form.satuan.trim(),
      stok:        parseInt(form.stok, 10),
      harga:       form.harga !== '' ? parseFloat(form.harga) : 0,
      id_supplier: form.id_supplier !== '' ? parseInt(form.id_supplier, 10) : 0,
    };

    setSubmitting(true);
    try {
      if (modalMode === 'add') {
        await apiPost('/api/barang/create.php', payload);
        showToast('Barang berhasil ditambahkan.', 'success');
      } else {
        await apiPut(`/api/barang/update.php?id=${editingItem.id_barang}`, payload);
        showToast('Barang berhasil diperbarui.', 'success');
      }
      closeModal();
      await loadData();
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
      await apiDelete(`/api/barang/delete.php?id=${deleteTarget.id_barang}`);
      showToast('Barang berhasil dihapus.', 'success');
      await loadData();
    } catch (err) {
      showToast(err.message || 'Gagal menghapus barang.', 'error');
    } finally {
      setDeleteTarget(null);
    }
  };

  const formatRupiah = (val) => {
    if (val == null || val === '') return '-';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
  };

  const columns = [
    { key: 'kode_barang',    label: 'Kode'     },
    { key: 'nama_barang',    label: 'Nama Barang' },
    { key: 'kategori',       label: 'Kategori', render: (row) => row.kategori || '-' },
    { key: 'satuan',         label: 'Satuan'   },
    {
      key: 'stok',
      label: 'Stok',
      render: (row) => (
        <span className={`font-semibold ${row.stok < 10 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white'}`}>
          {row.stok}
          {row.stok < 10 && (
            <span className="ml-1 text-xs font-normal text-red-500">⚠</span>
          )}
        </span>
      ),
    },
    { key: 'harga',          label: 'Harga',    render: (row) => formatRupiah(row.harga) },
    { key: 'nama_supplier',  label: 'Supplier', render: (row) => row.nama_supplier || '-' },
    {
      key: 'id_barang',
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
            onClick={() => { setDeleteTarget(row); setConfirmOpen(true); }}
            className="px-3 py-1 text-xs font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/50 transition-colors"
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
        onClose={() => setToast((p) => ({ ...p, visible: false }))}
      />

      {/* Header */}
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Data Barang</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Kelola data barang di gudang
          </p>
        </div>
        <button
          onClick={openAdd}
          className="flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors"
        >
          <span aria-hidden="true">+</span>
          Tambah Barang
        </button>
      </div>

      {/* Search */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
        <input
          type="text"
          placeholder="Cari nama barang, kode, atau kategori..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="w-full max-w-sm px-4 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          aria-label="Cari barang"
        />
      </div>

      {/* Table */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
        <DataTable
          columns={columns}
          data={filteredItems}
          loading={loading}
          emptyMessage="Belum ada data barang."
        />
      </div>

      {/* Add / Edit Modal */}
      <Modal
        isOpen={modalMode !== null}
        onClose={closeModal}
        title={modalMode === 'add' ? 'Tambah Barang' : 'Edit Barang'}
      >
        <form onSubmit={handleSubmit} className="space-y-4">
          {formError && (
            <div className="p-3 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-lg text-red-700 dark:text-red-400 text-sm">
              {formError}
            </div>
          )}

          {/* Kode Barang */}
          <div>
            <label htmlFor="item-kode" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
              Kode Barang *
            </label>
            <input
              id="item-kode"
              type="text"
              maxLength={20}
              value={form.kode_barang}
              onChange={(e) => setForm((f) => ({ ...f, kode_barang: e.target.value }))}
              placeholder="Contoh: BRG-007"
              disabled={modalMode === 'edit'}
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed"
              required
            />
            {modalMode === 'edit' && (
              <p className="mt-1 text-xs text-gray-400 dark:text-gray-500">Kode barang tidak dapat diubah.</p>
            )}
          </div>

          {/* Nama Barang */}
          <div>
            <label htmlFor="item-nama" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
              Nama Barang *
            </label>
            <input
              id="item-nama"
              type="text"
              maxLength={100}
              value={form.nama_barang}
              onChange={(e) => setForm((f) => ({ ...f, nama_barang: e.target.value }))}
              placeholder="Nama barang (maks. 100 karakter)"
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required
            />
          </div>

          {/* Kategori */}
          <div>
            <label htmlFor="item-kategori" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
              Kategori
            </label>
            <input
              id="item-kategori"
              type="text"
              maxLength={50}
              value={form.kategori}
              onChange={(e) => setForm((f) => ({ ...f, kategori: e.target.value }))}
              placeholder="Contoh: Kemasan, Alat Bantu, Peralatan"
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          {/* Satuan & Stok row */}
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label htmlFor="item-satuan" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Satuan *
              </label>
              <input
                id="item-satuan"
                type="text"
                maxLength={20}
                value={form.satuan}
                onChange={(e) => setForm((f) => ({ ...f, satuan: e.target.value }))}
                placeholder="pcs, kg, roll, …"
                className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                required
              />
            </div>
            <div>
              <label htmlFor="item-stok" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Stok Awal *
              </label>
              <input
                id="item-stok"
                type="number"
                min="0"
                value={form.stok}
                onChange={(e) => setForm((f) => ({ ...f, stok: e.target.value }))}
                placeholder="0"
                className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                required
              />
            </div>
          </div>

          {/* Harga */}
          <div>
            <label htmlFor="item-harga" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
              Harga (Rp)
            </label>
            <input
              id="item-harga"
              type="number"
              min="0"
              step="0.01"
              value={form.harga}
              onChange={(e) => setForm((f) => ({ ...f, harga: e.target.value }))}
              placeholder="0"
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          {/* Supplier */}
          <div>
            <label htmlFor="item-supplier" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
              Supplier *
            </label>
            <select
              id="item-supplier"
              value={form.id_supplier}
              onChange={(e) => setForm((f) => ({ ...f, id_supplier: e.target.value }))}
              className="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
              required
            >
              <option value="">— Pilih Supplier —</option>
              {suppliers.map((s) => (
                <option key={s.id_supplier} value={s.id_supplier}>
                  {s.nama_supplier}
                </option>
              ))}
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

      {/* Delete confirmation */}
      <ConfirmDialog
        isOpen={confirmOpen}
        onConfirm={handleDelete}
        onCancel={() => { setConfirmOpen(false); setDeleteTarget(null); }}
        message={`Hapus barang "${deleteTarget?.nama_barang}"? Tindakan ini tidak dapat dibatalkan dan mungkin memengaruhi riwayat transaksi.`}
        confirmLabel="Ya, Hapus"
        cancelLabel="Batal"
      />
    </div>
  );
}
