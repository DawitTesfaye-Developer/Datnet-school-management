import React, { createContext, useContext, useEffect, useState, type ReactNode } from 'react';
import { getStoredUser, login as apiLogin, logout as apiLogout, type AuthUser } from './api';

type AuthCtx = {
  user: AuthUser | null; loading: boolean;
  signIn: (email: string, password: string) => Promise<void>;
  signOut: () => Promise<void>;
};

const Ctx = createContext<AuthCtx | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    (async () => {
      const u = await getStoredUser();
      setUser(u); setLoading(false);
    })();
  }, []);

  const signIn = async (email: string, password: string) => {
    const { user } = await apiLogin(email, password);
    setUser(user);
  };
  const signOut = async () => {
    await apiLogout(); setUser(null);
  };

  return <Ctx.Provider value={{ user, loading, signIn, signOut }}>{children}</Ctx.Provider>;
}

export function useAuth() {
  const ctx = useContext(Ctx);
  if (!ctx) throw new Error('useAuth must be inside AuthProvider');
  return ctx;
}
