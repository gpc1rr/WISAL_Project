import React from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '@/hooks/useAuth';

/**
 * حماية صفحات لوحات التحكم:
 * - اللي مو مسجل دخول يروح لصفحة تسجيل الدخول
 * - المستفيد ما يفتح صفحات مقدم الخدمة، والعكس (يرجع للوحته)
 */
export const RequireRole: React.FC<{
  role: 'beneficiary' | 'provider';
  children: React.ReactNode;
}> = ({ role, children }) => {
  const { user, isLoading } = useAuth();
  const location = useLocation();

  if (isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-[#F8F6F0]">
        <div className="w-10 h-10 rounded-full border-4 border-emerald-100 border-t-emerald-700 animate-spin" />
      </div>
    );
  }

  if (!user) {
    return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  }

  if (user.role !== role) {
    return (
      <Navigate
        to={user.role === 'provider' ? '/provider/dashboard' : '/beneficiary/dashboard'}
        replace
      />
    );
  }

  return <>{children}</>;
};
