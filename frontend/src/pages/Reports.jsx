import React, { useState } from 'react';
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
import LoadingSpinner from '../components/LoadingSpinner';
import { apiGet } from '../services/api';

/**
 * Reports (Laporan Logistik) page
 * Requirements: 7.1, 7.2, 7.4, 7.6, 7.7, 7.8, 7.9
 */
export default function Reports() {
  // Default date range: first day of current month to today
  const today = new Date().toISOString().split('T')[0];
  const firstOfMonth = today.slice(0, 7) + '-01';

  const [tanggalMulai, setTanggalMulai] = useState(firstOfMonth);
  const [tanggalSelesai, setTanggalSelesai] = useState(today);
  const [jenis, setJenis] = useState('semua');
  const [reportData, setReportData] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [validationError, setValidationError] = useState('');

  const buildQueryString = () =>
    `tanggal_mulai=${tanggalMulai}&tanggal_selesai=${tanggalSelesai}&jenis=${jenis}`;

  const handleSubmit = async (e) => {
    e.preventDefault();
    setValidationError('');
    setError('');

    // Client-side date validation (Requirement 7.7)
    if (tanggalMulai > tanggalSelesai) {
      setValidationError('Tanggal mulai tidak boleh lebih besar dari tanggal selesai.');
      return;
    }

    setLoading(true);
    setReportData(null);
    try {
      const res = await apiGet(`/api/laporan/summary.php?${buildQueryString()}`);
      setReportData(res.data);
    } catch {
      setError('Gagal memuat data laporan. Silakan coba lagi.');
    } finally {
      setLoading(false);
    }
  };

  const handleExportCsv = () => {
    if (tanggalMulai > tanggalSelesai) {
      setValidationError('Tanggal mulai tidak boleh lebih besar dari tanggal selesai.');
      return;
    }
    // Trigger CSV file download (Requirement 7.4)
    window.location.href = `/api/laporan/export-csv.php?${buildQueryString()}`;
  };

  const summaryRows = reportData?.summary || [];
  const hasSummary = summaryRows.length > 0;

  return (
    <div className="space-y-6">
      {/* Page header */}
      <div>
        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Laporan Logistik</h1>
        <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Lihat ringkasan transaksi barang masuk dan keluar dalam rentang tanggal tertentu
        </p>
      </div>

      {/* Filter form (Requirements 7.1, 7.7) */}
      <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h2 className="text-base font-semibold text-gray-900 dark:text-white mb-4">Filter Laporan</h2>
        <form onSubmit={handleSubmit} className="flex flex-wrap gap-4 items-end">
          <div className="flex flex-col gap-1 min-w-[160px]">
            <label className="text-sm font-medium text-gray-700 dark:text-gray-300">
              Tanggal Mulai
            </label>
            <input
              type="date"
              value={tanggalMulai}
              onChange={e => setTanggalMulai(e.target.value)}
              className="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <div className="flex flex-col gap-1 min-w-[160px]">
            <label className="text-sm font-medium text-gray-700 dark:text-gray-300">
              Tanggal Selesai
            </label>
            <input
              type="date"
              value={tanggalSelesai}
              onChange={e => setTanggalSelesai(e.target.value)}
              className="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <div className="flex flex-col gap-1">
            <label className="text-sm font-medium text-gray-700 dark:text-gray-300">
              Jenis Laporan
            </label>
            <select
              value={jenis}
              onChange={e => setJenis(e.target.value)}
              className="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="semua">Semua</option>
              <option value="masuk">Barang Masuk</option>
              <option value="keluar">Barang Keluar</option>
            </select>
          </div>

          <div className="flex gap-2">
            <button
              type="submit"
              disabled={loading}
              className="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 disabled:opacity-50 transition-colors"
            >
              {loading ? 'Memuat...' : 'Tampilkan Laporan'}
            </button>
            {reportData && hasSummary && (
              <button
                type="button"
                onClick={handleExportCsv}
                className="px-4 py-2 text-sm font-medium text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30 rounded-lg hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors"
              >
                📥 Ekspor CSV
              </button>
            )}
          </div>
        </form>

        {/* Validation error (Requirement 7.7) */}
        {validationError && (
          <div className="mt-3 p-3 bg-yellow-50 dark:bg-yellow-900/30 border border-yellow-200 dark:border-yellow-800 rounded-lg text-yellow-700 dark:text-yellow-400 text-sm">
            {validationError}
          </div>
        )}
      </div>

      {/* Loading state */}
      {loading && (
        <div className="flex items-center justify-center py-16">
          <LoadingSpinner size="lg" />
        </div>
      )}

      {/* API error (Requirement 7.9) */}
      {!loading && error && (
        <div className="p-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-xl text-red-700 dark:text-red-400 text-sm">
          {error}
        </div>
      )}

      {/* Results (Requirements 7.2, 7.6, 7.8) */}
      {!loading && reportData && (
        <>
          {/* Periode info */}
          <div className="text-sm text-gray-500 dark:text-gray-400">
            Menampilkan laporan periode{' '}
            <span className="font-medium text-gray-800 dark:text-gray-200">
              {reportData.periode?.mulai}
            </span>{' '}
            s/d{' '}
            <span className="font-medium text-gray-800 dark:text-gray-200">
              {reportData.periode?.selesai}
            </span>
          </div>

          {/* Empty state (Requirement 7.8) */}
          {!hasSummary ? (
            <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-12 text-center">
              <div className="text-4xl mb-3">📋</div>
              <p className="text-sm text-gray-500 dark:text-gray-400">
                Tidak ada data transaksi untuk periode yang dipilih.
              </p>
            </div>
          ) : (
            <>
              {/* Bar chart (Requirement 7.6) */}
              <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <h2 className="text-base font-semibold text-gray-900 dark:text-white mb-4">
                  Grafik Transaksi per Barang
                </h2>
                <ResponsiveContainer width="100%" height={300}>
                  <BarChart
                    data={summaryRows}
                    margin={{ top: 5, right: 20, left: 0, bottom: 60 }}
                  >
                    <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" />
                    <XAxis
                      dataKey="nama_barang"
                      tick={{ fontSize: 11, fill: '#6b7280' }}
                      angle={-35}
                      textAnchor="end"
                      interval={0}
                    />
                    <YAxis tick={{ fontSize: 12, fill: '#6b7280' }} />
                    <Tooltip />
                    <Legend verticalAlign="top" />
                    <Bar dataKey="total_masuk" fill="#4F46E5" name="Total Masuk" radius={[4, 4, 0, 0]} />
                    <Bar dataKey="total_keluar" fill="#10B981" name="Total Keluar" radius={[4, 4, 0, 0]} />
                  </BarChart>
                </ResponsiveContainer>
              </div>

              {/* Summary table (Requirement 7.2) */}
              <div className="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                <div className="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                  <h2 className="text-base font-semibold text-gray-900 dark:text-white">
                    Ringkasan Transaksi
                  </h2>
                  <button
                    onClick={handleExportCsv}
                    className="flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/30 rounded-lg hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors"
                  >
                    📥 Ekspor CSV
                  </button>
                </div>
                <div className="overflow-x-auto">
                  <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead className="bg-gray-50 dark:bg-gray-800">
                      <tr>
                        <th className="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                          Nama Barang
                        </th>
                        <th className="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                          Total Masuk
                        </th>
                        <th className="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                          Total Keluar
                        </th>
                        <th className="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                          Selisih
                        </th>
                      </tr>
                    </thead>
                    <tbody className="bg-white dark:bg-gray-900 divide-y divide-gray-100 dark:divide-gray-700">
                      {summaryRows.map((row, idx) => {
                        const selisih = row.total_masuk - row.total_keluar;
                        return (
                          <tr key={idx} className="hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                            <td className="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">
                              {row.nama_barang}
                            </td>
                            <td className="px-4 py-3 text-sm text-right text-green-600 dark:text-green-400 font-medium">
                              +{row.total_masuk}
                            </td>
                            <td className="px-4 py-3 text-sm text-right text-red-600 dark:text-red-400 font-medium">
                              -{row.total_keluar}
                            </td>
                            <td className={`px-4 py-3 text-sm text-right font-bold ${selisih >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
                              {selisih >= 0 ? '+' : ''}{selisih}
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                    <tfoot className="bg-gray-50 dark:bg-gray-800">
                      <tr>
                        <td className="px-4 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300">
                          Total
                        </td>
                        <td className="px-4 py-3 text-sm text-right font-semibold text-green-600 dark:text-green-400">
                          +{summaryRows.reduce((s, r) => s + r.total_masuk, 0)}
                        </td>
                        <td className="px-4 py-3 text-sm text-right font-semibold text-red-600 dark:text-red-400">
                          -{summaryRows.reduce((s, r) => s + r.total_keluar, 0)}
                        </td>
                        <td className="px-4 py-3 text-sm text-right font-bold text-gray-700 dark:text-gray-300">
                          {(() => {
                            const diff = summaryRows.reduce((s, r) => s + r.total_masuk - r.total_keluar, 0);
                            return (diff >= 0 ? '+' : '') + diff;
                          })()}
                        </td>
                      </tr>
                    </tfoot>
                  </table>
                </div>
              </div>
            </>
          )}
        </>
      )}
    </div>
  );
}
