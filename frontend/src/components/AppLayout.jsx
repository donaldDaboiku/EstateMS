import { Link, useLocation } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';

const navigation = [
    { name: 'Dashboard', href: '/dashboard' },
    { name: 'Estates', href: '/estates' },
    { name: 'Tenants', href: '/tenants' },
    { name: 'Leases', href: '/leases' },
    { name: 'Invoices', href: '/invoices' },
    { name: 'Billing', href: '/billing' },
];

export default function AppLayout({ children }) {
    const { user, logout } = useAuth();
    const location = useLocation();

    return (
        <div className="min-h-screen bg-slate-50">
            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-8">
                        <Link to="/dashboard" className="text-xl font-bold text-brand-700">
                            EstateMS
                        </Link>
                        <nav className="hidden gap-1 sm:flex">
                            {navigation.map((item) => {
                                const active = location.pathname.startsWith(item.href);

                                return (
                                    <Link
                                        key={item.href}
                                        to={item.href}
                                        className={`rounded-lg px-3 py-2 text-sm font-medium transition ${
                                            active
                                                ? 'bg-brand-50 text-brand-700'
                                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                                        }`}
                                    >
                                        {item.name}
                                    </Link>
                                );
                            })}
                        </nav>
                    </div>
                    <div className="flex items-center gap-4">
                        <div className="hidden text-right sm:block">
                            <p className="text-sm font-medium text-slate-900">{user?.name}</p>
                            <p className="text-xs text-slate-500">{user?.current_organization?.name}</p>
                        </div>
                        <button
                            onClick={logout}
                            className="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            Sign out
                        </button>
                    </div>
                </div>
            </header>
            <main className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">{children}</main>
        </div>
    );
}
