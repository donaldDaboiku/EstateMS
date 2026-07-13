import { useEffect, useState } from 'react';
import api from '../api/client';
import StatusBadge, { formatMoney } from '../components/StatusBadge';

export default function InvoicesPage() {
    const [invoices, setInvoices] = useState([]);
    const [loading, setLoading] = useState(true);
    const [payingId, setPayingId] = useState(null);
    const [paymentForm, setPaymentForm] = useState({
        amount_paid: '',
        payment_date: new Date().toISOString().slice(0, 10),
        payment_method: 'cash',
    });
    const [error, setError] = useState('');

    const load = () => {
        setLoading(true);
        api.get('/invoices')
            .then(({ data }) => setInvoices(data.data ?? []))
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const recordPayment = async (invoiceId) => {
        setError('');
        try {
            await api.post(`/invoices/${invoiceId}/payments`, {
                ...paymentForm,
                amount_paid: Number(paymentForm.amount_paid),
            });
            setPayingId(null);
            setPaymentForm({ amount_paid: '', payment_date: new Date().toISOString().slice(0, 10), payment_method: 'cash' });
            load();
        } catch (err) {
            setError(err.response?.data?.message || 'Payment failed.');
        }
    };

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-slate-900">Invoices</h1>
                <p className="mt-1 text-slate-500">Track billing and record payments</p>
            </div>

            {error && <div className="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}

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
                                <th className="px-4 py-3">Type</th>
                                <th className="px-4 py-3">Amount</th>
                                <th className="px-4 py-3">Paid</th>
                                <th className="px-4 py-3">Due</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody>
                            {invoices.map((inv) => (
                                <tr key={inv.id} className="border-t border-slate-100">
                                    <td className="px-4 py-3">{inv.lease?.tenant?.full_name}</td>
                                    <td className="px-4 py-3 capitalize">{inv.invoice_type}</td>
                                    <td className="px-4 py-3">{formatMoney(inv.amount)}</td>
                                    <td className="px-4 py-3">{formatMoney(inv.total_paid)}</td>
                                    <td className="px-4 py-3">{inv.due_date}</td>
                                    <td className="px-4 py-3"><StatusBadge status={inv.status} /></td>
                                    <td className="px-4 py-3">
                                        {inv.status !== 'paid' && (
                                            <button
                                                onClick={() => {
                                                    setPayingId(inv.id);
                                                    setPaymentForm((f) => ({ ...f, amount_paid: inv.balance }));
                                                }}
                                                className="text-sm font-medium text-brand-600 hover:text-brand-700"
                                            >
                                                Record payment
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {invoices.length === 0 && <p className="p-6 text-center text-slate-500">No invoices yet. Create a lease to auto-generate the first invoice.</p>}
                </div>
            )}

            {payingId && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                    <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                        <h2 className="text-lg font-semibold">Record payment</h2>
                        <div className="mt-4 space-y-3">
                            <input
                                type="number"
                                placeholder="Amount"
                                value={paymentForm.amount_paid}
                                onChange={(e) => setPaymentForm({ ...paymentForm, amount_paid: e.target.value })}
                                className="w-full rounded-lg border border-slate-300 px-3 py-2"
                            />
                            <input
                                type="date"
                                value={paymentForm.payment_date}
                                onChange={(e) => setPaymentForm({ ...paymentForm, payment_date: e.target.value })}
                                className="w-full rounded-lg border border-slate-300 px-3 py-2"
                            />
                            <select
                                value={paymentForm.payment_method}
                                onChange={(e) => setPaymentForm({ ...paymentForm, payment_method: e.target.value })}
                                className="w-full rounded-lg border border-slate-300 px-3 py-2"
                            >
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                                <option value="online">Online</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div className="mt-6 flex gap-3">
                            <button onClick={() => recordPayment(payingId)} className="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white">
                                Save payment
                            </button>
                            <button onClick={() => setPayingId(null)} className="rounded-lg border border-slate-200 px-4 py-2 text-sm">
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
