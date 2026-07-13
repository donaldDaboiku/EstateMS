import { useEffect, useState } from 'react';
import api from '../api/client';
import { formatMoney } from '../components/StatusBadge';

export default function BillingPage() {
    const [plans, setPlans] = useState([]);
    const [subscription, setSubscription] = useState(null);
    const [currency, setCurrency] = useState('NGN');
    const [mockMode, setMockMode] = useState(false);
    const [billingCycle, setBillingCycle] = useState('monthly');
    const [loading, setLoading] = useState(true);
    const [processing, setProcessing] = useState(null);
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');

    const load = () => {
        setLoading(true);
        Promise.all([api.get('/billing/plans'), api.get('/billing/subscription')])
            .then(([plansRes, subRes]) => {
                setPlans(plansRes.data.data ?? []);
                setSubscription(subRes.data.subscription);
                setCurrency(plansRes.data.currency ?? 'NGN');
                setMockMode(plansRes.data.mock_mode ?? false);
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        load();
    }, []);

    const upgrade = async (planId) => {
        setError('');
        setMessage('');
        setProcessing(planId);

        try {
            const { data } = await api.post('/billing/checkout', {
                plan_id: planId,
                billing_cycle: billingCycle,
            });

            if (data.mock) {
                const verifyRes = await api.post('/billing/verify', { reference: data.reference });
                setMessage(verifyRes.data.message || 'Plan upgraded successfully.');
                load();
                return;
            }

            if (data.authorization_url) {
                window.location.href = data.authorization_url;
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Checkout failed.');
        } finally {
            setProcessing(null);
        }
    };

    if (loading) {
        return (
            <div className="flex justify-center py-20">
                <div className="h-8 w-8 animate-spin rounded-full border-4 border-brand-500 border-t-transparent" />
            </div>
        );
    }

    const currentPlanSlug = subscription?.plan?.slug;

    return (
        <div className="space-y-8">
            <div>
                <h1 className="text-2xl font-bold text-slate-900">Billing & plans</h1>
                <p className="mt-1 text-slate-500">Manage your subscription and upgrade your plan</p>
            </div>

            {mockMode && (
                <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Paystack mock mode is on — upgrades simulate payment instantly. Add real keys in production.
                </div>
            )}

            {message && (
                <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {message}
                </div>
            )}

            {error && (
                <div className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {error}
                </div>
            )}

            {subscription && (
                <div className="rounded-2xl border border-brand-200 bg-brand-50 p-6">
                    <h2 className="text-lg font-semibold text-brand-900">
                        Current: {subscription.plan?.name ?? 'No plan'}
                    </h2>
                    <p className="mt-1 text-sm text-brand-700">
                        Status: <span className="capitalize">{subscription.status}</span>
                        {subscription.is_on_trial && subscription.trial_ends_at && (
                            <> · Trial ends {new Date(subscription.trial_ends_at).toLocaleDateString()}</>
                        )}
                        {subscription.is_active && !subscription.is_on_trial && subscription.ends_at && (
                            <> · Renews {new Date(subscription.ends_at).toLocaleDateString()}</>
                        )}
                    </p>
                </div>
            )}

            <div className="flex gap-2">
                {['monthly', 'yearly'].map((cycle) => (
                    <button
                        key={cycle}
                        onClick={() => setBillingCycle(cycle)}
                        className={`rounded-lg px-4 py-2 text-sm font-medium capitalize ${
                            billingCycle === cycle
                                ? 'bg-brand-600 text-white'
                                : 'border border-slate-200 text-slate-600 hover:bg-slate-50'
                        }`}
                    >
                        {cycle}
                    </button>
                ))}
            </div>

            <div className="grid gap-6 lg:grid-cols-3">
                {plans.map((plan) => {
                    const price = billingCycle === 'yearly' ? plan.price_yearly : plan.price_monthly;
                    const isCurrent = currentPlanSlug === plan.slug;
                    const isFree = price <= 0;

                    return (
                        <div
                            key={plan.id}
                            className={`rounded-2xl border p-6 ${
                                isCurrent ? 'border-brand-500 bg-brand-50/50 shadow-md' : 'border-slate-200 bg-white'
                            }`}
                        >
                            <h3 className="text-xl font-bold text-slate-900">{plan.name}</h3>
                            <p className="mt-2 text-sm text-slate-500">{plan.description}</p>
                            <p className="mt-4 text-3xl font-bold text-slate-900">
                                {isFree ? 'Free' : formatMoney(price)}
                                {!isFree && (
                                    <span className="text-sm font-normal text-slate-500">/{billingCycle === 'yearly' ? 'yr' : 'mo'}</span>
                                )}
                            </p>
                            <ul className="mt-4 space-y-2 text-sm text-slate-600">
                                <li>Up to {plan.max_estates} estates</li>
                                <li>Up to {plan.max_units} units</li>
                                <li>Up to {plan.max_team_members} team members</li>
                            </ul>
                            <button
                                disabled={isCurrent || isFree || processing === plan.id}
                                onClick={() => upgrade(plan.id)}
                                className="mt-6 w-full rounded-lg bg-brand-600 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {isCurrent ? 'Current plan' : processing === plan.id ? 'Processing...' : 'Upgrade'}
                            </button>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
