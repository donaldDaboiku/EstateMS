import axios from 'axios';

const api = axios.create({
    baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v1',
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem('token');
    const orgId = localStorage.getItem('organization_id');

    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }

    if (orgId) {
        config.headers['X-Organization-Id'] = orgId;
    }

    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem('token');
            localStorage.removeItem('organization_id');
            window.location.href = '/login';
        }

        return Promise.reject(error);
    }
);

export default api;
