import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { AuthProvider } from './contexts/AuthContext';
import ProtectedRoute from './components/ProtectedRoute';
import LandingPage from './pages/LandingPage';
import LoginPage from './pages/LoginPage';
import RegisterPage from './pages/RegisterPage';
import DashboardPage from './pages/DashboardPage';
import EstatesPage from './pages/EstatesPage';
import EstateDetailPage from './pages/EstateDetailPage';
import TenantsPage from './pages/TenantsPage';
import LeasesPage from './pages/LeasesPage';
import InvoicesPage from './pages/InvoicesPage';
import BillingPage from './pages/BillingPage';
import BillingCallbackPage from './pages/BillingCallbackPage';

export default function EstateApp() {
    return (
        <AuthProvider>
            <BrowserRouter>
                <Routes>
                    <Route path="/" element={<LandingPage />} />
                    <Route path="/login" element={<LoginPage />} />
                    <Route path="/register" element={<RegisterPage />} />
                    <Route element={<ProtectedRoute />}>
                        <Route path="/dashboard" element={<DashboardPage />} />
                        <Route path="/estates" element={<EstatesPage />} />
                        <Route path="/estates/:id" element={<EstateDetailPage />} />
                        <Route path="/tenants" element={<TenantsPage />} />
                        <Route path="/leases" element={<LeasesPage />} />
                        <Route path="/invoices" element={<InvoicesPage />} />
                        <Route path="/billing" element={<BillingPage />} />
                    </Route>
                    <Route path="/billing/callback" element={<BillingCallbackPage />} />
                    <Route path="*" element={<Navigate to="/" replace />} />
                </Routes>
            </BrowserRouter>
        </AuthProvider>
    );
}
