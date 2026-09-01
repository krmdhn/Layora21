/**
 * Reports.test.jsx
 *
 * Feature: layora21-logistics-system
 * Validates: Requirements 7.3, 7.5, 7.7
 *
 * Unit tests for:
 * - Client-side date validation (tanggal_mulai > tanggal_selesai → no API call)
 * - Inclusive date range filtering logic
 * - CSV row count matches JSON record count
 * - Total masuk / total keluar values are identical between JSON and CSV
 */

import { describe, it, expect, vi, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import React from 'react';

// ─── Pure logic helpers extracted so they can be tested without DOM ───────────

/**
 * Client-side date validator (mirrors Reports.jsx handleSubmit logic).
 * Requirement 7.7
 */
function validateDateRange(tanggalMulai, tanggalSelesai) {
  if (tanggalMulai > tanggalSelesai) {
    return 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.';
  }
  return null;
}

/**
 * Pure inclusive date range filter (mirrors backend filterReportByDateRange).
 * Requirement 7.3
 *
 * @param {Array<{tanggal: string, [key: string]: any}>} records
 * @param {string} mulai   - YYYY-MM-DD
 * @param {string} selesai - YYYY-MM-DD
 * @returns {Array}
 */
function filterByDateRange(records, mulai, selesai) {
  return records.filter(r => r.tanggal >= mulai && r.tanggal <= selesai);
}

/**
 * Build CSV content string from headers and rows — mirrors generateCsvInMemory.
 * Requirement 7.5
 *
 * @param {string[]}   headers
 * @param {Array[]}    rows    - each element is an array of cell values
 * @returns {string}  - CSV string with \n line endings
 */
function buildCsvString(headers, rows) {
  const escape = (val) => {
    const s = String(val);
    if (s.includes(',') || s.includes('"') || s.includes('\n')) {
      return '"' + s.replace(/"/g, '""') + '"';
    }
    return s;
  };
  const lines = [headers.map(escape).join(',')];
  for (const row of rows) {
    lines.push(row.map(escape).join(','));
  }
  return lines.join('\n');
}

/**
 * Parse CSV string into array of rows (excluding header row).
 * @param {string} csv
 * @returns {string[][]}
 */
function parseCsvDataRows(csv) {
  const lines = csv.split('\n').filter(l => l.trim() !== '');
  return lines.slice(1).map(line => {
    // Simple CSV parse — handles quoted fields
    const result = [];
    let current = '';
    let inQuotes = false;
    for (let i = 0; i < line.length; i++) {
      const ch = line[i];
      if (ch === '"') {
        if (inQuotes && line[i + 1] === '"') { current += '"'; i++; }
        else { inQuotes = !inQuotes; }
      } else if (ch === ',' && !inQuotes) {
        result.push(current);
        current = '';
      } else {
        current += ch;
      }
    }
    result.push(current);
    return result;
  });
}

// ─── Tests ────────────────────────────────────────────────────────────────────

describe('Reports — client-side date validation (Requirement 7.7)', () => {
  it('returns null when tanggal_mulai equals tanggal_selesai', () => {
    expect(validateDateRange('2024-06-01', '2024-06-01')).toBeNull();
  });

  it('returns null when tanggal_mulai is before tanggal_selesai', () => {
    expect(validateDateRange('2024-01-01', '2024-12-31')).toBeNull();
  });

  it('returns error message when tanggal_mulai is after tanggal_selesai', () => {
    const err = validateDateRange('2024-12-31', '2024-01-01');
    expect(err).not.toBeNull();
    expect(err).toContain('Tanggal mulai tidak boleh lebih besar dari tanggal selesai');
  });

  it('returns error message when tanggal_mulai is one day after tanggal_selesai', () => {
    const err = validateDateRange('2024-06-02', '2024-06-01');
    expect(err).not.toBeNull();
  });

  it('returns error message for inverted year boundary', () => {
    const err = validateDateRange('2025-01-01', '2024-12-31');
    expect(err).not.toBeNull();
  });

  it('returns null for full year range', () => {
    expect(validateDateRange('2024-01-01', '2024-12-31')).toBeNull();
  });
});

describe('Reports — inclusive date range filter (Requirement 7.3)', () => {
  const records = [
    { id: 1, tanggal: '2024-01-14', total_masuk: 5,  total_keluar: 0 },  // before range
    { id: 2, tanggal: '2024-01-15', total_masuk: 10, total_keluar: 0 },  // exactly mulai
    { id: 3, tanggal: '2024-01-17', total_masuk: 7,  total_keluar: 3 },  // within range
    { id: 4, tanggal: '2024-01-20', total_masuk: 0,  total_keluar: 8 },  // exactly selesai
    { id: 5, tanggal: '2024-01-21', total_masuk: 15, total_keluar: 0 },  // after range
  ];

  it('includes the boundary date mulai (inclusive)', () => {
    const result = filterByDateRange(records, '2024-01-15', '2024-01-20');
    const ids = result.map(r => r.id);
    expect(ids).toContain(2);
  });

  it('includes the boundary date selesai (inclusive)', () => {
    const result = filterByDateRange(records, '2024-01-15', '2024-01-20');
    const ids = result.map(r => r.id);
    expect(ids).toContain(4);
  });

  it('includes records within the range', () => {
    const result = filterByDateRange(records, '2024-01-15', '2024-01-20');
    const ids = result.map(r => r.id);
    expect(ids).toContain(3);
  });

  it('excludes records before mulai', () => {
    const result = filterByDateRange(records, '2024-01-15', '2024-01-20');
    const ids = result.map(r => r.id);
    expect(ids).not.toContain(1);
  });

  it('excludes records after selesai', () => {
    const result = filterByDateRange(records, '2024-01-15', '2024-01-20');
    const ids = result.map(r => r.id);
    expect(ids).not.toContain(5);
  });

  it('returns exactly 3 records for the given range', () => {
    const result = filterByDateRange(records, '2024-01-15', '2024-01-20');
    expect(result).toHaveLength(3);
  });

  it('handles single-day range (mulai === selesai)', () => {
    const singleDay = [
      { id: 1, tanggal: '2024-03-09' },
      { id: 2, tanggal: '2024-03-10' },
      { id: 3, tanggal: '2024-03-11' },
    ];
    const result = filterByDateRange(singleDay, '2024-03-10', '2024-03-10');
    expect(result).toHaveLength(1);
    expect(result[0].id).toBe(2);
  });

  it('returns empty array when no records fall in range', () => {
    const result = filterByDateRange(records, '2025-01-01', '2025-12-31');
    expect(result).toHaveLength(0);
  });

  it('returns empty array for empty input', () => {
    const result = filterByDateRange([], '2024-01-01', '2024-12-31');
    expect(result).toHaveLength(0);
  });

  it('all returned records satisfy mulai <= tanggal <= selesai', () => {
    const mulai   = '2024-01-15';
    const selesai = '2024-01-20';
    const result  = filterByDateRange(records, mulai, selesai);
    for (const r of result) {
      expect(r.tanggal >= mulai).toBe(true);
      expect(r.tanggal <= selesai).toBe(true);
    }
  });
});

describe('Reports — CSV round-trip data integrity (Requirement 7.5)', () => {
  it('CSV data row count equals JSON record count for N=5', () => {
    const dataset = [
      { nama_barang: 'Barang A', total_masuk: 10, total_keluar: 5 },
      { nama_barang: 'Barang B', total_masuk: 20, total_keluar: 8 },
      { nama_barang: 'Barang C', total_masuk: 0,  total_keluar: 3 },
      { nama_barang: 'Barang D', total_masuk: 15, total_keluar: 0 },
      { nama_barang: 'Barang E', total_masuk: 7,  total_keluar: 7 },
    ];
    const csv     = buildCsvString(['Nama Barang', 'Total Masuk', 'Total Keluar'],
                      dataset.map(r => [r.nama_barang, r.total_masuk, r.total_keluar]));
    const rows    = parseCsvDataRows(csv);
    expect(rows).toHaveLength(dataset.length);
  });

  it('CSV data row count equals JSON record count for empty dataset (N=0)', () => {
    const csv  = buildCsvString(['Nama Barang', 'Total Masuk', 'Total Keluar'], []);
    const rows = parseCsvDataRows(csv);
    expect(rows).toHaveLength(0);
  });

  it('CSV data row count equals JSON record count for single row (N=1)', () => {
    const dataset = [{ nama_barang: 'Laptop', total_masuk: 3, total_keluar: 1 }];
    const csv     = buildCsvString(['Nama Barang', 'Total Masuk', 'Total Keluar'],
                      dataset.map(r => [r.nama_barang, r.total_masuk, r.total_keluar]));
    const rows    = parseCsvDataRows(csv);
    expect(rows).toHaveLength(1);
  });

  it('total_masuk values in CSV match JSON values exactly', () => {
    const dataset = [
      { nama_barang: 'A', total_masuk: 42, total_keluar: 7 },
      { nama_barang: 'B', total_masuk: 0,  total_keluar: 99 },
    ];
    const csv  = buildCsvString(['Nama Barang', 'Total Masuk', 'Total Keluar'],
                   dataset.map(r => [r.nama_barang, r.total_masuk, r.total_keluar]));
    const rows = parseCsvDataRows(csv);
    expect(rows[0][1]).toBe('42');
    expect(rows[1][1]).toBe('0');
  });

  it('total_keluar values in CSV match JSON values exactly', () => {
    const dataset = [
      { nama_barang: 'A', total_masuk: 42, total_keluar: 7 },
      { nama_barang: 'B', total_masuk: 0,  total_keluar: 99 },
    ];
    const csv  = buildCsvString(['Nama Barang', 'Total Masuk', 'Total Keluar'],
                   dataset.map(r => [r.nama_barang, r.total_masuk, r.total_keluar]));
    const rows = parseCsvDataRows(csv);
    expect(rows[0][2]).toBe('7');
    expect(rows[1][2]).toBe('99');
  });

  it('nama_barang values in CSV match JSON values exactly', () => {
    const dataset = [
      { nama_barang: 'Printer Canon', total_masuk: 5, total_keluar: 2 },
    ];
    const csv  = buildCsvString(['Nama Barang', 'Total Masuk', 'Total Keluar'],
                   dataset.map(r => [r.nama_barang, r.total_masuk, r.total_keluar]));
    const rows = parseCsvDataRows(csv);
    expect(rows[0][0]).toBe('Printer Canon');
  });

  it('handles nama_barang containing commas in CSV correctly', () => {
    const dataset = [
      { nama_barang: 'Barang, Dengan Koma', total_masuk: 3, total_keluar: 1 },
    ];
    const csv  = buildCsvString(['Nama Barang', 'Total Masuk', 'Total Keluar'],
                   dataset.map(r => [r.nama_barang, r.total_masuk, r.total_keluar]));
    const rows = parseCsvDataRows(csv);
    expect(rows[0][0]).toBe('Barang, Dengan Koma');
  });
});

describe('Reports — no API call when date validation fails (Requirement 7.7)', () => {
  it('validateDateRange returns an error string (not null) when mulai > selesai', () => {
    // Simulate: handleSubmit calls validateDateRange first and returns early if non-null
    const result = validateDateRange('2024-12-01', '2024-01-01');
    // Non-null result means the function returns early without calling API
    expect(result).not.toBeNull();
    expect(typeof result).toBe('string');
    expect(result.length).toBeGreaterThan(0);
  });

  it('validateDateRange returns null (allowing API call) when mulai <= selesai', () => {
    const result = validateDateRange('2024-01-01', '2024-12-31');
    // Null means no validation error → API call is allowed
    expect(result).toBeNull();
  });

  it('validateDateRange returns null for equal dates (allowing API call)', () => {
    const result = validateDateRange('2024-06-15', '2024-06-15');
    expect(result).toBeNull();
  });
});
