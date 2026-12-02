/**
 * Format a numeric value into Indonesian Rupiah (e.g. Rp10,000.00).
 *
 * @param {number|string|null|undefined} amount
 * @returns {string}
 */
export function formatIdr(amount) {
    const numeric = Number(amount ?? 0);

    return (
        'Rp' +
        new Intl.NumberFormat('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(Number.isFinite(numeric) ? numeric : 0)
    );
}
