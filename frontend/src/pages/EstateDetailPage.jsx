import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import api from '../api/client';
import StatusBadge, { formatMoney } from '../components/StatusBadge';

export default function EstateDetailPage() {
    const { id } = useParams();
    const [estate, setEstate] = useState(null);
    const [blocks, setBlocks] = useState([]);
    const [units, setUnits] = useState([]);
    const [tab, setTab] = useState('units');
    const [loading, setLoading] = useState(true);
    const [blockForm, setBlockForm] = useState({ name: '', description: '' });
    const [unitForm, setUnitForm] = useState({
        block_id: '',
        unit_code: '',
        unit_type: 'flat',
        bedrooms: 2,
        bathrooms: 1,
        base_rent: '',
        rent_cycle: 'yearly',
    });
    const [error, setError] = useState('');

    const load = () => {
        setLoading(true);
        Promise.all([
            api.get(`/estates/${id}`),
            api.get(`/estates/${id}/blocks`, { params: { per_page: 100 } }),
            api.get(`/estates/${id}/units`, { params: { per_page: 100 } }),
        ])
            .then(([estateRes, blocksRes, unitsRes]) => {
                setEstate(estateRes.data.data);
                setBlocks(blocksRes.data.data ?? []);
                setUnits(unitsRes.data.data ?? []);
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, [id]);

    const addBlock = async (e) => {
        e.preventDefault();
        setError('');
        try {
            await api.post(`/estates/${id}/blocks`, blockForm);
            setBlockForm({ name: '', description: '' });
            load();
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to add block.');
        }
    };

    const addUnit = async (e) => {
        e.preventDefault();
        setError('');
        try {
            await api.post(`/estates/${id}/units`, {
                ...unitForm,
                base_rent: Number(unitForm.base_rent),
                bedrooms: Number(unitForm.bedrooms),
                bathrooms: Number(unitForm.bathrooms),
            });
            setUnitForm({
                block_id: blocks[0]?.id || '',
                unit_code: '',
                unit_type: 'flat',
                bedrooms: 2,
                bathrooms: 1,
                base_rent: '',
                rent_cycle: 'yearly',
            });
            load();
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to add unit.');
        }
    };

    if (loading) {
        return (
            <div className="flex justify-center py-20">
                <div className="h-8 w-8 animate-spin rounded-full border-4 border-brand-500 border-t-transparent" />
            </div>
        );
    }

    return (
        <div className="space-y-6">
            <div>
                <Link to="/estates" className="text-sm text-brand-600 hover:text-brand-700">← Back to estates</Link>
                <h1 className="mt-2 text-2xl font-bold text-slate-900">{estate?.name}</h1>
                {estate?.location && <p className="text-slate-500">{estate.location}</p>}
            </div>

            <div className="flex gap-2 border-b border-slate-200">
                {['units', 'blocks'].map((t) => (
                    <button
                        key={t}
                        onClick={() => setTab(t)}
                        className={`border-b-2 px-4 py-2 text-sm font-medium capitalize ${
                            tab === t ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500'
                        }`}
                    >
                        {t}
                    </button>
                ))}
            </div>

            {error && <div className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}

            {tab === 'blocks' && (
                <div className="space-y-4">
                    <form onSubmit={addBlock} className="rounded-2xl border border-slate-200 bg-white p-6">
                        <h2 className="font-semibold text-slate-900">Add block</h2>
                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                            <input
                                required
                                placeholder="Block name"
                                value={blockForm.name}
                                onChange={(e) => setBlockForm({ ...blockForm, name: e.target.value })}
                                className="rounded-lg border border-slate-300 px-3 py-2"
                            />
                            <input
                                placeholder="Description"
                                value={blockForm.description}
                                onChange={(e) => setBlockForm({ ...blockForm, description: e.target.value })}
                                className="rounded-lg border border-slate-300 px-3 py-2"
                            />
                        </div>
                        <button type="submit" className="mt-4 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white">
                            Add block
                        </button>
                    </form>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {blocks.map((block) => (
                            <div key={block.id} className="rounded-xl border border-slate-200 bg-white p-4">
                                <h3 className="font-semibold">{block.name}</h3>
                                <p className="mt-1 text-sm text-slate-500">{block.units_count ?? 0} units</p>
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {tab === 'units' && (
                <div className="space-y-4">
                    <form onSubmit={addUnit} className="rounded-2xl border border-slate-200 bg-white p-6">
                        <h2 className="font-semibold text-slate-900">Add unit</h2>
                        <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <select
                                required
                                value={unitForm.block_id}
                                onChange={(e) => setUnitForm({ ...unitForm, block_id: e.target.value })}
                                className="rounded-lg border border-slate-300 px-3 py-2"
                            >
                                <option value="">Select block</option>
                                {blocks.map((b) => (
                                    <option key={b.id} value={b.id}>{b.name}</option>
                                ))}
                            </select>
                            <input
                                required
                                placeholder="Unit code (e.g. A1)"
                                value={unitForm.unit_code}
                                onChange={(e) => setUnitForm({ ...unitForm, unit_code: e.target.value })}
                                className="rounded-lg border border-slate-300 px-3 py-2"
                            />
                            <input
                                required
                                placeholder="Base rent"
                                type="number"
                                value={unitForm.base_rent}
                                onChange={(e) => setUnitForm({ ...unitForm, base_rent: e.target.value })}
                                className="rounded-lg border border-slate-300 px-3 py-2"
                            />
                            <input
                                type="number"
                                placeholder="Bedrooms"
                                value={unitForm.bedrooms}
                                onChange={(e) => setUnitForm({ ...unitForm, bedrooms: e.target.value })}
                                className="rounded-lg border border-slate-300 px-3 py-2"
                            />
                            <input
                                type="number"
                                placeholder="Bathrooms"
                                value={unitForm.bathrooms}
                                onChange={(e) => setUnitForm({ ...unitForm, bathrooms: e.target.value })}
                                className="rounded-lg border border-slate-300 px-3 py-2"
                            />
                            <select
                                value={unitForm.rent_cycle}
                                onChange={(e) => setUnitForm({ ...unitForm, rent_cycle: e.target.value })}
                                className="rounded-lg border border-slate-300 px-3 py-2"
                            >
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                            </select>
                        </div>
                        <button type="submit" className="mt-4 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white">
                            Add unit
                        </button>
                    </form>

                    {blocks.length === 0 && (
                        <p className="text-sm text-amber-700">Add a block first before creating units.</p>
                    )}

                    <div className="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <table className="min-w-full text-sm">
                            <thead className="bg-slate-50 text-left text-slate-500">
                                <tr>
                                    <th className="px-4 py-3">Unit</th>
                                    <th className="px-4 py-3">Block</th>
                                    <th className="px-4 py-3">Rent</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Tenant</th>
                                </tr>
                            </thead>
                            <tbody>
                                {units.map((unit) => (
                                    <tr key={unit.id} className="border-t border-slate-100">
                                        <td className="px-4 py-3 font-medium">{unit.unit_code}</td>
                                        <td className="px-4 py-3">{unit.block?.name}</td>
                                        <td className="px-4 py-3">{formatMoney(unit.base_rent)}</td>
                                        <td className="px-4 py-3"><StatusBadge status={unit.status} /></td>
                                        <td className="px-4 py-3">
                                            {unit.active_lease?.tenant?.full_name || '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {units.length === 0 && (
                            <p className="p-6 text-center text-slate-500">No units yet.</p>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
