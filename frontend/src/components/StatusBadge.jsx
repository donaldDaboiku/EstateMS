const styles = {
    available: 'bg-emerald-50 text-emerald-700',
    occupied: 'bg-blue-50 text-blue-700',
    maintenance: 'bg-amber-50 text-amber-700',
    active: 'bg-blue-50 text-blue-700',
    expired: 'bg-slate-100 text-slate-600',
    terminated: 'bg-red-50 text-red-700',
    unpaid: 'bg-amber-50 text-amber-700',
    paid: 'bg-emerald-50 text-emerald-700',
    overdue: 'bg-red-50 text-red-700',
};

export default function StatusBadge({ status }) {
    return (
        <span className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize ${styles[status] || 'bg-slate-100 text-slate-600'}`}>
            {status}
        </span>
    );
}

export function formatMoney(amount) {
    return new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 0 }).format(amount ?? 0);
}
