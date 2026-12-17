import { useCallback, useEffect, useState } from 'react';
import { ApiError, apiRequest } from '../services/api';
import type {
  Broker,
  BrokerMeResponse,
  LoginPayload,
  LoginResponse,
} from '../types/insurance';

const TOKEN_STORAGE_KEY = 'insurance_broker_token';

interface UseAuthResult {
  token: string | null;
  broker: Broker | null;
  authLoading: boolean;
  authError: string | null;
  login: (credentials: LoginPayload) => Promise<void>;
  logout: () => Promise<void>;
  handleUnauthorized: (message?: string) => void;
  clearAuthError: () => void;
}

export function useAuth(): UseAuthResult {
  const [token, setToken] = useState<string | null>(() =>
    window.localStorage.getItem(TOKEN_STORAGE_KEY),
  );
  const [broker, setBroker] = useState<Broker | null>(null);
  const [authLoading, setAuthLoading] = useState<boolean>(false);
  const [authError, setAuthError] = useState<string | null>(null);

  const handleUnauthorized = useCallback((message?: string) => {
    window.localStorage.removeItem(TOKEN_STORAGE_KEY);
    setToken(null);
    setBroker(null);
    if (message) {
      setAuthError(message);
    }
  }, []);

  const clearAuthError = useCallback(() => {
    setAuthError(null);
  }, []);

  useEffect(() => {
    if (!token) {
      return;
    }

    const controller = new AbortController();
    let active = true;

    const loadBroker = async () => {
      try {
        const response = await apiRequest<BrokerMeResponse>('/me', {
          token,
          signal: controller.signal,
        });
        if (active) {
          setBroker(response.broker);
        }
      } catch (err: unknown) {
        if (!active || (err instanceof DOMException && err.name === 'AbortError')) {
          return;
        }
        handleUnauthorized('Tu sesión ha expirado. Inicia sesión nuevamente.');
      }
    };

    void loadBroker();

    return () => {
      active = false;
      controller.abort();
    };
  }, [token, handleUnauthorized]);

  const login = useCallback(async (credentials: LoginPayload): Promise<void> => {
    setAuthLoading(true);
    setAuthError(null);

    try {
      const response = await apiRequest<LoginResponse>('/login', {
        method: 'POST',
        body: credentials,
      });
      window.localStorage.setItem(TOKEN_STORAGE_KEY, response.token);
      setToken(response.token);
      setBroker(response.broker);
    } catch (err: unknown) {
      if (err instanceof ApiError) {
        setAuthError(err.message);
      } else {
        setAuthError(
          'No se pudo iniciar sesión. Verifica que el backend Laravel esté activo en http://127.0.0.1:8000.',
        );
      }
    } finally {
      setAuthLoading(false);
    }
  }, []);

  const logout = useCallback(async (): Promise<void> => {
    if (token) {
      try {
        await apiRequest<void>('/logout', { method: 'POST', token });
      } catch {
        // Ignoramos errores de red al cerrar sesión local
      }
    }
    window.localStorage.removeItem(TOKEN_STORAGE_KEY);
    setToken(null);
    setBroker(null);
    setAuthError(null);
  }, [token]);

  return {
    token,
    broker: token ? broker : null,
    authLoading,
    authError,
    login,
    logout,
    handleUnauthorized,
    clearAuthError,
  };
}
