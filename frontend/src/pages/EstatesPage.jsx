import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../api/client';

export default function EstatesPage() {
    const [estates, setEstates] = useState([]);
    const [loading, setLoading] = useState(true);
    const [showForm, setShowForm] = useState(false);
    const [form, setForm] = useState({ name: '', location: '', description: '' });
    const [error, setError] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const loadEstates = () => {
        setLoading(true);
        api.get('/estates')
            .then(({ data }) => setEstates(data.data ?? []))
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        loadEstates();
    }, []);

    const handleSubmit = async (event) => {
        event.preventDefault();
        setError('');
        setSubmitting(true);

        try {
            await api.post('/estates', form);
            setForm({ name: '', location: '', description: '' });
            setShowForm(false);
            loadEstates();
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to create estate.');
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Estates</h1>
                    <p className="mt-1 text-slate-500">Manage your property portfolio</p>
                </div>
                <button
                    onClick={() => setShowForm(!showForm)}
                    className="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"
                >
                    {showForm ? 'Cancel' : 'Add estate'}
                </button>
            </div>

            {showForm && (
                <form onSubmit={handleSubmit} className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 className="text-lg font-semibold text-slate-900">New estate</h2>
                    {error && <p className="mt-3 text-sm text-red-600">{error}</p>}
                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label className="mb-1 block text-sm font-medium text-slate-700">Name</label>
                            <input
                                required
                                value={form.name}
                                onChange={(e) => setForm({ ...form, name: e.target.value })}
                                className="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-brand-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label className="mb-1 block text-sm font-medium text-slate-700">Location</label>
                            <input
                                value={form.location}
                                onChange={(e) => setForm({ ...form, location: e.target.value })}
                                className="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-brand-500 focus:outline-none"
                            />
                        </div>
                        <div className="sm:col-span-2">
                            <label className="mb-1 block text-sm font-medium text-slate-700">Description</label>
                            <textarea
                                rows={3}
                                value={form.description}
                                onChange={(e) => setForm({ ...form, description: e.target.value })}
                                className="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-brand-500 focus:outline-none"
                            />
                        </div>
                    </div>
                    <button
                        type="submit"
                        disabled={submitting}
                        className="mt-4 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60"
                    >
                        {submitting ? 'Saving...' : 'Save estate'}
                    </button>
                </form>
            )}

            {loading ? (
                <div className="flex justify-center py-12">
                    <div className="h-8 w-8 animate-spin rounded-full border-4 border-brand-500 border-t-transparent" />
                </div>
            ) : estates.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                    <p className="text-slate-500">No estates yet. Add your first property to get started.</p>
                </div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {estates.map((estate) => (
                        <Link
                            key={estate.id}
                            to={`/estates/${estate.id}`}
                            className="block rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-brand-200 hover:shadow-md"
                        >
                            <h3 className="text-lg font-semibold text-slate-900">{estate.name}</h3>
                            {estate.location && (
                                <p className="mt-1 text-sm text-slate-500">{estate.location}</p>
                            )}
                            {estate.description && (
                                <p className="mt-3 text-sm text-slate-600 line-clamp-2">{estate.description}</p>
                            )}
                            <div className="mt-4 flex gap-4 text-xs font-medium text-slate-500">
                                <span>{estate.blocks_count ?? 0} blocks</span>
                                <span>{estate.units_count ?? 0} units</span>
                            </div>
                        </Link>
                    ))}
                </div>
            )}
        </div>
    );
}
