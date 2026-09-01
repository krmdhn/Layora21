/**
 * getStockStatus — classifies an item's stock level into one of three statuses.
 *
 * The three statuses are exhaustive and mutually exclusive for all
 * non-negative integer stock values.
 *
 *   s === 0        → { label: 'Habis',        color: 'red'    }
 *   1 <= s <= 9    → { label: 'Hampir Habis', color: 'yellow' }
 *   s >= 10        → { label: 'Aman',         color: 'green'  }
 *
 * Requirement 6.4
 * Property 9: Stock Status Classification
 *
 * @param {number} stok - Current stock value (non-negative integer).
 * @returns {{ label: string, color: 'red' | 'yellow' | 'green' }}
 */
export function getStockStatus(stok) {
  if (stok === 0) return { label: 'Habis', color: 'red' };
  if (stok <= 9)  return { label: 'Hampir Habis', color: 'yellow' };
  return { label: 'Aman', color: 'green' };
}
