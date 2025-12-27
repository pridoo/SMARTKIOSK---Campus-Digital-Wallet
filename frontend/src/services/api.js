import axios from 'axios';

const api = axios.create({
    // Ang URL kung saan tumatakbo ang iyong Laravel (php artisan serve)
    baseURL: 'http://127.0.0.1:8000/api', 
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
    }
});

// Optional: Ito ay para sa Authentication kung gagamit tayo ng Sanctum sa susunod
api.interceptors.request.use(config => {
    const token = localStorage.getItem('token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

export default api;