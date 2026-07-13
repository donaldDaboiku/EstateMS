import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import api from '../api/client';

export default function BillingCallbackPage() {
    const [searchParams] = useSearchParams();
    const [status, setStatus] = useState('verifying');
    const [message, setMessage] = useState('');

    useEffect(() => {
        const reference = searchParams.get('reference') || searchParams.get('trxref');

        if (!reference) {
            setStatus('error');
            setMessage('No payment reference found.');
            return;
        }

        api.post('/billing/verify', { reference })
            .then(({ data }) => {
                setStatus('success');
                setMessage(data.message || 'Payment successful! Your plan has been upgraded.');
            })
            .catch((err) => {
                setStatus('error');
                setMessage(err.response?.data?.message || 'Payment verification failed.');
            });
    }, [searchParams]);

    return (
        <div className="flex min-h-screen items-center justify-center bg-slate-50 px-4">
            <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                {status === 'verifying' && (
                    <>
                        <div className="mx-auto h-8 w-8 animate-spin rounded-full border-4 border-brand-500 border-t-transparent" />
                        <p className="mt-4 text-slate-600">Verifying your payment...</p>
                    </>
                )}
                {status === 'success' && (
                    <>
                        <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 text-xl">✓</div>
                        <h1 className="mt-4 text-xl font-bold text-slate-900">Payment successful</h1>
                        <p className="mt-2 text-slate-600">{message}</p>
                    </>
                )}
                {status === 'error' && (
                    <>
                        <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-600 text-xl">✕</div>
                        <h1 className="mt-4 text-xl font-bold text-slate-900">Payment failed</h1>
                        <p className="mt-2 text-slate-600">{message}</p>
                    </>
                )}
                {status !== 'verifying' && (
                    <Link
                        to="/billing"
                        className="mt-6 inline-block rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700"
                    >
                        Back to billing
                    </Link>
                )}
            </div>
        </div>
    );
}
