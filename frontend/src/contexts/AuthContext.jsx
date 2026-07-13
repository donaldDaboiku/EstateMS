import { createContext, useContext, useEffect, useState } from 'react';
import api from '../api/client';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const token = localStorage.getItem('token');

        if (!token) {
            setLoading(false);
            return;
        }

        api.get('/auth/me')
            .then(({ data }) => {
                setUser(data.user);
                if (data.user.current_organization_id) {
                    localStorage.setItem('organization_id', data.user.current_organization_id);
                }
            })
            .catch(() => {
                localStorage.removeItem('token');
                localStorage.removeItem('organization_id');
            })
            .finally(() => setLoading(false));
    }, []);

    const login = async (credentials) => {
        const { data } = await api.post('/auth/login', credentials);
        localStorage.setItem('token', data.token);

        if (data.user.current_organization_id) {
            localStorage.setItem('organization_id', data.user.current_organization_id);
        }

        setUser(data.user);
        return data;
    };

    const register = async (payload) => {
        const { data } = await api.post('/auth/register', payload);
        localStorage.setItem('token', data.token);
        localStorage.setItem('organization_id', data.organization.id);
        setUser(data.user);
        return data;
    };

    const logout = async () => {
        try {
            await api.post('/auth/logout');
        } finally {
            localStorage.removeItem('token');
            localStorage.removeItem('organization_id');
            setUser(null);
        }
    };

    return (
        <AuthContext.Provider value={{ user, loading, login, register, logout, isAuthenticated: !!user }}>
            {children}
        </AuthContext.Provider>
    );
}

export function useAuth() {
    const context = useContext(AuthContext);

    if (!context) {
        throw new Error('useAuth must be used within AuthProvider');
    }

    return context;
}
