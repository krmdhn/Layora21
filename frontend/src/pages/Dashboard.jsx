import React, { useState, useEffect } from 'react';
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  Legend,
  ResponsiveContainer,
} from 'recharts';
import SummaryCard from '../components/SummaryCard';
import LoadingSpinner from '../components/LoadingSpinner';
import { apiGet } from '../services/api';

/**
 * Dashboard page
 * Requirements: 2.1, 2.3, 2.4, 2.6, 2.7, 2.8
 */
export default function Dashboard() {
  const [summary, setSummary] = useState(null);
  const [chartData, setChartData] = useState([]);
  const [lowStockItems, setLowStockItems] = useState([]);
  const [summaryLoading, setSummaryLoading] = useState(true);
  const [chartLoading, setChartLoading] = useState(true);
  const [summaryError, setSummaryError] = useState('');
  const [chartError, setChartError] = useState('');

  useEffect(() => {
    // Parallel fetch for summary and chart data (Requirement 2.2, 2.5)
    const loadSummary = async () => {
      setSummaryLoading(true);
      try {
        const res = await apiGet('/api/dashboard/summary.php');
        setSummary(res.data);
      } catch {
        setSummaryError('Gagal memuat data ringkasan.');
      } finally {
        setSummaryLoading(false);
      }
    };

    const loadChart = async () => {
      setChartLoading(true);
      try {
        const res = await apiGet('/api/dashboard/chart.php');
        setChartData(res.data || []);
      } catch {
        setChartError('Gagal memuat data grafik.');
      } finally {
        setChartLoading(false);
      }
    };

    const loadLowStock = async () => {
      try {
        const res = await apiGet('/api/monitoring-stok/list.php');
        const items = (res.data || [])
          .filter(item => item.stok < 10)
          .sort((a, b) => a.stok - b.stok);
        setLowStockItems(items);
      } catch {
        // Low stock table failure is non-critical
      }
    };

    Promise.all([loadSummary(), loadChart(), loadLowStock()]);
  }, []);

  // Format chart date: 'YYYY-MM-DD' → 'DD/MM'
  const formatChartDate = (dateStr) => {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[2]}/${parts[1]}`;
  };

  const summaryCards = [
    {
      title: 'Total Jenis Barang',
      value: summary ? summary.total_sku : '-',
      icon: '📦',
      color: 'indigo',
    },
    {
      title: 'Masuk Hari Ini',
      value: summary ? summary.masuk_hari_ini : '-',
      icon: '📥',
      color: 'green',
    },
    {
      title: 'Keluar Hari Ini',
      value: summary ? summary.keluar_hari_ini : '-',
      icon: '📤',
      color: 'blue',
    },
    {
      title: 'Stok Menipis (< 10)',
      value: summary ? summary.stok_menipis : '-',
      icon: '⚠️',
      color: 'red',
    },
  ];

  return (
    <div className="space-y-6">
      {/* Page header */}
      <div>
        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Dashboard</h1>
        <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Ringkasan kondisi gudang hari ini
        </p>
      </div>

      {/* Summary Cards */}
      {summaryError ? (
        <div className="p-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-xl text-red-700 dark:text-red-400 text-sm">
          {summaryError}
        </div>
      ) : summaryLoading ? (
        <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
          {[0, 1, 2, 3].map(i => (
            <div key={i} className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 flex items-center justify-center h-28">
              <LoadingSpinner size="sm" />
            </div>
          ))}
        </div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
          {summaryCards.map(card => (
            <SummaryCard
              key={card.title}
              title={card.title}
              value={card.value}
              icon={card.icon}
              color={card.color}
            />
          ))}
        </div>
      )}

      {/* Chart */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h2 className="text-base font-semibold text-gray-900 dark:text-white mb-4">
          Transaksi 7 Hari Terakhir
        </h2>
        {chartError ? (
          <div className="flex items-center justify-center h-48 text-sm text-gray-500 dark:text-gray-400">
            {chartError}
          </div>
        ) : chartLoading ? (
          <div className="flex items-center justify-center h-48">
            <LoadingSpinner size="lg" />
          </div>
        ) : chartData.length === 0 ? (
          <div className="flex items-center justify-center h-48 text-sm text-gray-500 dark:text-gray-400">
            Belum ada data transaksi.
          </div>
        ) : (
          <ResponsiveContainer width="100%" height={280}>
            <BarChart data={chartData} margin={{ top: 5, right: 20, left: 0, bottom: 5 }}>
              <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" />
              <XAxis
                dataKey="tanggal"
                tickFormatter={formatChartDate}
                tick={{ fontSize: 12, fill: '#6b7280' }}
              />
              <YAxis tick={{ fontSize: 12, fill: '#6b7280' }} />
              <Tooltip
                formatter={(value, name) => [value, name === 'masuk' ? 'Barang Masuk' : 'Barang Keluar']}
                labelFormatter={(label) => `Tanggal: ${label}`}
              />
              <Legend
                formatter={(value) => value === 'masuk' ? 'Barang Masuk' : 'Barang Keluar'}
              />
              <Bar dataKey="masuk" fill="#4F46E5" name="masuk" radius={[4, 4, 0, 0]} />
              <Bar dataKey="keluar" fill="#10B981" name="keluar" radius={[4, 4, 0, 0]} />
            </BarChart>
          </ResponsiveContainer>
        )}
      </div>

      {/* Low stock warning table */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h2 className="text-base font-semibold text-gray-900 dark:text-white mb-4">
          Peringatan Stok Menipis
          {lowStockItems.length > 0 && (
            <span className="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">
              {lowStockItems.length} barang
            </span>
          )}
        </h2>
        {lowStockItems.length === 0 ? (
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Semua stok barang dalam kondisi aman. ✅
          </p>
        ) : (
          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
              <thead className="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                  <th className="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    Nama Barang
                  </th>
                  <th className="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    Kode
                  </th>
                  <th className="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    Stok
                  </th>
                  <th className="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                    Status
                  </th>
                </tr>
              </thead>
              <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-100 dark:divide-gray-700">
                {lowStockItems.map(item => (
                  <tr key={item.id_barang} className={item.stok === 0 ? 'bg-red-50 dark:bg-red-900/10' : 'bg-yellow-50 dark:bg-yellow-900/10'}>
                    <td className="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">
                      {item.nama_barang}
                    </td>
                    <td className="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                      {item.kode_barang}
                    </td>
                    <td className="px-4 py-3 text-sm font-bold text-gray-900 dark:text-white">
                      {item.stok}
                    </td>
                    <td className="px-4 py-3">
                      <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                        item.stok === 0
                          ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400'
                          : 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400'
                      }`}>
                        {item.stok === 0 ? 'Habis' : 'Hampir Habis'}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
