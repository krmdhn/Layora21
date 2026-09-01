/**
 * formatDate — formats an ISO date string (YYYY-MM-DD or ISO 8601) into
 * a human-readable Indonesian locale date string (DD/MM/YYYY).
 *
 * @param {string} dateString - ISO date string from the backend.
 * @returns {string} Formatted date string, or '-' if invalid.
 */
export function formatDate(dateString) {
  if (!dateString) return '-';
  const date = new Date(dateString);
  if (isNaN(date.getTime())) return '-';
  return date.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  });
}
