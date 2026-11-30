import React from 'react';
import ReactDOM from 'react-dom/client';
import App from './app/App';
import './styles/index.css';
import { initLanguage } from './i18n/language';

// لغة العرض (عربي / إنجليزي) قبل ما تنرسم الصفحة
initLanguage();

ReactDOM.createRoot(document.getElementById('root')!).render(
  <React.StrictMode>
    <App />
  </React.StrictMode>
);
