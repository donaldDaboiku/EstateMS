import { Link } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';

export default function LandingPage() {
    const { isAuthenticated } = useAuth();

    return (
        <div className="min-h-screen bg-gradient-to-br from-slate-900 via-brand-900 to-slate-900 text-white">
            <header className="mx-auto flex max-w-7xl items-center justify-between px-6 py-6">
                <span className="text-2xl font-bold tracking-tight">EstateMS</span>
                <div className="flex gap-3">
                    {isAuthenticated ? (
                        <Link
                            to="/dashboard"
                            className="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-brand-800 hover:bg-brand-50"
                        >
                            Go to Dashboard
                        </Link>
                    ) : (
                        <>
                            <Link
                                to="/login"
                                className="rounded-lg px-4 py-2 text-sm font-medium text-white hover:bg-white/10"
                            >
                                Sign in
                            </Link>
                            <Link
                                to="/register"
                                className="rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-400"
                            >
                                Start free trial
                            </Link>
                        </>
                    )}
                </div>
            </header>

            <section className="mx-auto max-w-7xl px-6 pb-24 pt-16 text-center">
                <p className="mb-4 inline-block rounded-full bg-brand-500/20 px-4 py-1 text-sm font-medium text-brand-200">
                    Property management SaaS
                </p>
                <h1 className="mx-auto max-w-4xl text-5xl font-bold leading-tight tracking-tight sm:text-6xl">
                    Manage estates, tenants, and rent — all in one place
                </h1>
                <p className="mx-auto mt-6 max-w-2xl text-lg text-slate-300">
                    EstateMS helps property managers track units, leases, invoicing, and rent reviews.
                    Built for teams scaling from a handful of units to full portfolios.
                </p>
                <div className="mt-10 flex flex-wrap items-center justify-center gap-4">
                    <Link
                        to="/register"
                        className="rounded-xl bg-brand-500 px-6 py-3 text-base font-semibold text-white shadow-lg shadow-brand-500/30 hover:bg-brand-400"
                    >
                        Start 14-day free trial
                    </Link>
                    <Link
                        to="/login"
                        className="rounded-xl border border-white/20 px-6 py-3 text-base font-semibold text-white hover:bg-white/10"
                    >
                        Sign in to your account
                    </Link>
                </div>
            </section>

            <section className="mx-auto grid max-w-7xl gap-6 px-6 pb-24 sm:grid-cols-3">
                {[
                    {
                        title: 'Multi-estate portfolio',
                        body: 'Organize blocks, units, and occupancy across all your properties.',
                    },
                    {
                        title: 'Lease & rent automation',
                        body: 'Track lease terms, automate rent reviews, and stay ahead of renewals.',
                    },
                    {
                        title: 'Team-ready SaaS',
                        body: 'Invite your team, isolate data per organization, and scale with plans.',
                    },
                ].map((feature) => (
                    <div
                        key={feature.title}
                        className="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur"
                    >
                        <h3 className="text-lg font-semibold">{feature.title}</h3>
                        <p className="mt-2 text-sm text-slate-300">{feature.body}</p>
                    </div>
                ))}
            </section>
        </div>
    );
}
