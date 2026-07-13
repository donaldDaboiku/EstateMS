import { useEffect, useState } from 'react';
import api from '../api/client';

export default function TenantsPage() {
    const [tenants, setTenants] = useState([]);
    const [loading, setLoading] = useState(true);
    const [showForm, setShowForm] = useState(false);
    const [form, setForm] = useState({
        first_name: '',
        last_name: '',
        phone: '',
        email: '',
    });
    const [error, setError] = useState('');

    const load = () => {
        setLoading(true);
        api.get('/tenants')
            .then(({ data }) => setTenants(data.data ?? []))
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        try {
            await api.post('/tenants', form);
            setForm({ first_name: '', last_name: '', phone: '', email: '' });
            setShowForm(false);
            load();
        } catch (err) {
            const msgs = err.response?.data?.errors;
            setError(msgs ? Object.values(msgs).flat().join(' ') : err.response?.data?.message || 'Failed to add tenant.');
        }
    };

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Tenants</h1>
                    <p className="mt-1 text-slate-500">Manage renters across your portfolio</p>
                </div>
                <button
                    onClick={() => setShowForm(!showForm)}
                    className="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"
                >
                    {showForm ? 'Cancel' : 'Add tenant'}
                </button>
            </div>

            {showForm && (
                <form onSubmit={handleSubmit} className="rounded-2xl border border-slate-200 bg-white p-6">
                    {error && <p className="mb-3 text-sm text-red-600">{error}</p>}
                    <div className="grid gap-4 sm:grid-cols-2">
                        <input required placeholder="First name" value={form.first_name} onChange={(e) => setForm({ ...form, first_name: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2" />
                        <input required placeholder="Last name" value={form.last_name} onChange={(e) => setForm({ ...form, last_name: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2" />
                        <input required placeholder="Phone" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2" />
                        <input type="email" placeholder="Email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} className="rounded-lg border border-slate-300 px-3 py-2" />
                    </div>
                    <button type="submit" className="mt-4 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white">Save tenant</button>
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
                                <th className="px-4 py-3">Name</th>
                                <th className="px-4 py-3">Phone</th>
                                <th className="px-4 py-3">Email</th>
                                <th className="px-4 py-3">Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            {tenants.map((t) => (
                                <tr key={t.id} className="border-t border-slate-100">
                                    <td className="px-4 py-3 font-medium">{t.full_name}</td>
                                    <td className="px-4 py-3">{t.phone}</td>
                                    <td className="px-4 py-3">{t.email || '—'}</td>
                                    <td className="px-4 py-3">
                                        {t.lease?.property_unit?.unit_code || 'No active lease'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {tenants.length === 0 && <p className="p-6 text-center text-slate-500">No tenants yet.</p>}
                </div>
            )}
        </div>
    );
}
