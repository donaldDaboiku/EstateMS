import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../api/client';
import { formatMoney } from '../components/StatusBadge';

function StatCard({ label, value, hint }) {
    return (
        <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p className="text-sm font-medium text-slate-500">{label}</p>
            <p className="mt-2 text-3xl font-bold text-slate-900">{value}</p>
            {hint && <p className="mt-1 text-xs text-slate-400">{hint}</p>}
        </div>
    );
}

export default function DashboardPage() {
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        api.get('/dashboard')
            .then(({ data: response }) => setData(response))
            .catch(() => setError('Could not load dashboard. Make sure the backend is running on port 8000.'))
            .finally(() => setLoading(false));
    }, []);

    if (loading) {
        return (
            <div className="flex justify-center py-20">
                <div className="h-8 w-8 animate-spin rounded-full border-4 border-brand-500 border-t-transparent" />
            </div>
        );
    }

    const stats = data?.stats ?? {};

    if (error) {
        return (
            <div className="rounded-2xl border border-red-200 bg-red-50 p-6 text-red-700">
                <p className="font-medium">{error}</p>
            </div>
        );
    }

    return (
        <div className="space-y-8">
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Dashboard</h1>
                    <p className="mt-1 text-slate-500">
                        Overview for {data?.organization?.name ?? 'your organization'}
                    </p>
                </div>
                {data?.organization?.is_on_trial && (
                    <span className="rounded-full bg-amber-50 px-3 py-1 text-sm font-medium text-amber-700">
                        Free trial active
                    </span>
                )}
            </div>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label="Estates" value={stats.estates ?? 0} />
                <StatCard label="Total units" value={stats.units ?? 0} />
                <StatCard label="Occupancy" value={`${stats.occupancy_rate ?? 0}%`} hint={`${stats.occupied_units ?? 0} occupied`} />
                <StatCard label="Active leases" value={stats.active_leases ?? 0} />
                <StatCard label="Tenants" value={stats.tenants ?? 0} />
                <StatCard label="Unpaid invoices" value={stats.unpaid_invoices ?? 0} />
                <StatCard label="Overdue" value={stats.overdue_invoices ?? 0} />
                <StatCard label="Collected" value={formatMoney(stats.total_collected)} />
            </div>

            <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 className="text-lg font-semibold text-slate-900">Quick actions</h2>
                <div className="mt-4 flex flex-wrap gap-3">
                    <Link to="/estates" className="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Manage estates</Link>
                    <Link to="/tenants" className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Add tenant</Link>
                    <Link to="/leases" className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">New lease</Link>
                    <Link to="/invoices" className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">View invoices</Link>
                    <Link to="/billing" className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Upgrade plan</Link>
                </div>
            </div>

            {data?.subscription?.plan && (
                <div className="rounded-2xl border border-brand-200 bg-brand-50 p-6">
                    <h2 className="text-lg font-semibold text-brand-900">
                        Current plan: {data.subscription.plan.name}
                    </h2>
                    <p className="mt-1 text-sm text-brand-700">
                        Up to {data.subscription.plan.max_estates} estates and {data.subscription.plan.max_units} units
                    </p>
                </div>
            )}
        </div>
    );
}
