import React, { useState, useEffect, useMemo } from 'react';
import SummaryCard from '../components/SummaryCard';
import LoadingSpinner from '../components/LoadingSpinner';
import { apiGet } from '../services/api';
import { getStockStatus } from '../utils/stockStatus';

/**
 * StockMonitoring page
 * Requirements: 6.1, 6.3, 6.4, 6.5, 6.6, 6.7, 6.8, 6.9
 */
export default function StockMonitoring() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [search, setSearch] = useState('');
  const [selectedKategori, setSelectedKategori] = useState('');

  useEffect(() => {
    const load = async () => {
      setLoading(true);
      setError('');
      try {
        const res = await apiGet('/api/monitoring-stok/list.php');
        setItems(res.data || []);
      } catch {
        setError('Gagal memuat data stok.');
      } finally {
        setLoading(false);
      }
    };
    load();
  }, []);

  // Derive unique kategori list for filter dropdown
  const kategoriList = useMemo(() => {
    const set = new Set(items.map(i => i.kategori).filter(Boolean));
    return ['', ...Array.from(set).sort()];
  }, [items]);

  // Client-side filtering: category + search (≤500ms per Req 6.6, 6.7)
  const filteredItems = useMemo(() => {
    let result = items;
    if (selectedKategori) {
      result = result.filter(i => i.kategori === selectedKategori);
    }
    if (search.trim()) {
      const q = search.toLowerCase();
      result = result.filter(
        i =>
          (i.nama_barang || '').toLowerCase().includes(q) ||
          (i.kode_barang || '').toLowerCase().includes(q)
      );
    }
    return result;
  }, [items, selectedKategori, search]);

  // Summary counts based on filtered items (Requirement 6.8)
  const summary = useMemo(() => {
    const total = filteredItems.length;
    const hampirHabis = filteredItems.filter(i => i.stok >= 1 && i.stok <= 9).length;
    const habis = filteredItems.filter(i => i.stok === 0).length;
    return { total, hampirHabis, habis };
  }, [filteredItems]);

  // Row background classes based on stock status
  const getRowBg = (stok) => {
    if (stok === 0) return 'bg-red-50 dark:bg-red-900/10';
    if (stok <= 9) return 'bg-yellow-50 dark:bg-yellow-900/10';
    return '';
  };

  // Badge classes for status
  const getBadgeClasses = (color) => {
    const map = {
      green: 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
      yellow: 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
      red: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
    };
    return map[color] || map.green;
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center py-24">
        <LoadingSpinner size="lg" />
      </div>
    );
  }

  if (error) {
    return (
      <div className="space-y-6">
        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Monitoring Stok</h1>
        <div className="p-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-xl text-red-700 dark:text-red-400 text-sm">
          {error}
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      {/* Page header */}
      <div>
        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Monitoring Stok</h1>
        <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Pantau kondisi stok seluruh barang secara real-time
        </p>
      </div>

      {/* Summary cards — reflect filtered data (Requirement 6.8) */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <SummaryCard
          title="Total Jenis Barang"
          value={summary.total}
          icon="📦"
          color="indigo"
        />
        <SummaryCard
          title="Hampir Habis"
          value={summary.hampirHabis}
          icon="⚠️"
          color="yellow"
        />
        <SummaryCard
          title="Habis"
          value={summary.habis}
          icon="🚫"
          color="red"
        />
      </div>

      {/* Filters */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4 flex flex-wrap gap-3">
        {/* Search (Requirement 6.7) */}
        <input
          type="text"
          placeholder="Cari nama barang atau kode..."
          value={search}
          onChange={e => setSearch(e.target.value)}
          className="flex-1 min-w-[200px] px-4 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          aria-label="Cari barang"
        />
        {/* Category filter dropdown (Requirement 6.6) */}
        <select
          value={selectedKategori}
          onChange={e => setSelectedKategori(e.target.value)}
          className="px-4 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
          aria-label="Filter kategori"
        >
          <option value="">Semua Kategori</option>
          {kategoriList.filter(Boolean).map(k => (
            <option key={k} value={k}>{k}</option>
          ))}
        </select>
      </div>

      {/* Table */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        {filteredItems.length === 0 ? (
          <div className="flex flex-col items-center justify-center py-16 text-center">
            <div className="text-4xl mb-3">📭</div>
            <p className="text-sm text-gray-500 dark:text-gray-400">
              {search || selectedKategori
                ? 'Tidak ada barang yang sesuai dengan filter yang dipilih.'
                : 'Belum ada data barang.'}
            </p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
              <thead className="bg-gray-50 dark:bg-gray-800">
                <tr>
                  {['Kode Barang', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Status'].map(h => (
                    <th
                      key={h}
                      className="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap"
                    >
                      {h}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                {filteredItems.map(item => {
                  const { label, color } = getStockStatus(item.stok);
                  return (
                    <tr
                      key={item.id_barang}
                      className={`transition-colors ${getRowBg(item.stok)}`}
                    >
                      <td className="px-4 py-3 text-sm font-mono text-gray-700 dark:text-gray-300 whitespace-nowrap">
                        {item.kode_barang}
                      </td>
                      <td className="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">
                        {item.nama_barang}
                      </td>
                      <td className="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                        {item.kategori || '-'}
                      </td>
                      <td className="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                        {item.satuan}
                      </td>
                      <td className="px-4 py-3 text-sm font-bold text-gray-900 dark:text-white whitespace-nowrap">
                        {item.stok}
                      </td>
                      <td className="px-4 py-3 whitespace-nowrap">
                        <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getBadgeClasses(color)}`}>
                          {label}
                        </span>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
