import React from 'react';
import { createRoot } from 'react-dom/client';
import App from './App.jsx';
import AdminApp from './AdminApp.jsx';
import './styles.css';

const isAdminRoute = window.location.pathname === '/login'
    || window.location.pathname.replace(/\/+$/, '') === '/login'
    || window.location.pathname.replace(/\/+$/, '') === '/admin'
    || window.location.pathname.replace(/\/+$/, '').startsWith('/admin/');

createRoot(document.getElementById('root')).render(
    <React.StrictMode>
        {isAdminRoute ? <AdminApp /> : <App />}
    </React.StrictMode>,
);
