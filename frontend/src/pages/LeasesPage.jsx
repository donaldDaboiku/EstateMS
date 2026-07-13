import { useEffect, useState } from 'react';
import api from '../api/client';
import StatusBadge, { formatMoney } from '../components/StatusBadge';

export default function LeasesPage() {
    const [leases, setLeases] = useState([]);
    const [tenants, setTenants] = useState([]);
    const [units, setUnits] = useState([]);
    const [estates, setEstates] = useState([]);
    const [loading, setLoading] = useState(true);
    const [showForm, setShowForm] = useState(false);
    const [form, setForm] = useState({
        tenant_id: '',
        property_unit_id: '',
        lease_start_date: '',
        lease_end_date: '',
        agreed_rent: '',
        rent_cycle: 'yearly',
        security_deposit: 0,
        service_charge: 0,
    });
    const [error, setError] = useState('');

    const load = () => {
        setLoading(true);
        Promise.all([
            api.get('/leases'),
            api.get('/tenants', { params: { per_page: 100 } }),
            api.get('/estates', { params: { per_page: 100 } }),
        ])
            .then(async ([leasesRes, tenantsRes, estatesRes]) => {
                setLeases(leasesRes.data.data ?? []);
                setTenants(tenantsRes.data.data ?? []);
                const estateList = estatesRes.data.data ?? [];
                setEstates(estateList);

                const unitLists = await Promise.all(
                    estateList.map((e) => api.get(`/estates/${e.id}/units`, { params: { status: 'available', per_page: 100 } }))
                );
                setUnits(unitLists.flatMap((r) => r.data.data ?? []));
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        try {
            await api.post('/leases', {
                ...form,
                tenant_id: Number(form.tenant_id),
                property_unit_id: Number(form.property_unit_id),
                agreed_rent: Number(form.agreed_rent),
                security_deposit: Number(form.security_deposit),
                service_charge: Number(form.service_charge),
            });
            setShowForm(false);
            load();
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to create lease.');
        }
    };

    const terminate = async (id) => {
        if (!confirm('Terminate this lease?')) return;
        await api.post(`/leases/${id}/terminate`);
        load();
    };

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Leases</h1>
                    <p className="mt-1 text-slate-500">Link tenants to units and track agreements</p>
                </div>
                <button
                    onClick={() => setShowForm(!showForm)}
                    className="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"
                >
                    {showForm ? 'Cancel' : 'New lease'}
                </button>
            </div>

            {showForm && (
                <form onSubmit={handleSubmit} className="rounded-2xl border border-slate-200 bg-white p-6">
                    {error && <p className="mb-3 text-sm text-red-600">{error}</p>}
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <select required value={form.tenant_id} onChange={(e) => setForm({ ...form, tenant_id: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">Select tenant</option>
                            {tenants.map((t) => <option key={t.id} value={t.id}>{t.full_name}</option>)}
                        </select>
                        <select required value={form.property_unit_id} onChange={(e) => setForm({ ...form, property_unit_id: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">Select available unit</option>
                            {units.map((u) => <option key={u.id} value={u.id}>{u.unit_code} — {formatMoney(u.base_rent)}</option>)}
                        </select>
                        <input required type="number" placeholder="Agreed rent" value={form.agreed_rent} onChange={(e) => setForm({ ...form, agreed_rent: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2" />
                        <input required type="date" value={form.lease_start_date} onChange={(e) => setForm({ ...form, lease_start_date: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2" />
                        <input required type="date" value={form.lease_end_date} onChange={(e) => setForm({ ...form, lease_end_date: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2" />
                        <select value={form.rent_cycle} onChange={(e) => setForm({ ...form, rent_cycle: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2">
                            <option value="monthly">Monthly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                    </div>
                    <button type="submit" className="mt-4 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white">Create lease</button>
                </form>
            )}

            {loading ? (
                <div className="flex justify-center py-12">
                    <div className="h-8 w-8 animate-spin rounded-full border-4 border-brand-500 border-t-transparent" />
                </div>
            ) : (
                <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50 text-left text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Tenant</th>
                                <th className="px-4 py-3">Unit</th>
                                <th className="px-4 py-3">Rent</th>
                                <th className="px-4 py-3">Period</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            {leases.map((lease) => (
                                <tr key={lease.id} className="border-t border-slate-100">
                                    <td className="px-4 py-3">{lease.tenant?.full_name}</td>
                                    <td className="px-4 py-3">{lease.property_unit?.unit_code}</td>
                                    <td className="px-4 py-3">{formatMoney(lease.agreed_rent)}</td>
                                    <td className="px-4 py-3">{lease.lease_start_date} → {lease.lease_end_date}</td>
                                    <td className="px-4 py-3"><StatusBadge status={lease.status} /></td>
                                    <td className="px-4 py-3">
                                        {lease.status === 'active' && (
                                            <button onClick={() => terminate(lease.id)} className="text-sm text-red-600 hover:text-red-700">
                                                Terminate
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {leases.length === 0 && <p className="p-6 text-center text-slate-500">No leases yet.</p>}
                </div>
            )}
        </div>
    );
}
