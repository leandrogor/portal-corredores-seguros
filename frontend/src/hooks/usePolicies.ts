import { useCallback, useEffect, useState } from 'react';
import { ApiError, apiRequest } from '../services/api';
import type {
  ApiCollectionResponse,
  ApiItemResponse,
  Claim,
  CreateClaimPayload,
  CreatePolicyPayload,
  InsurancePolicy,
  ValidationErrors,
} from '../types/insurance';

interface UsePoliciesResult {
  policies: InsurancePolicy[];
  loading: boolean;
  submitting: boolean;
  error: string | null;
  policyValidationErrors: ValidationErrors;
  claimValidationErrors: ValidationErrors;
  fetchPolicies: () => Promise<void>;
  createPolicy: (payload: CreatePolicyPayload) => Promise<boolean>;
  addClaim: (policyId: number, payload: CreateClaimPayload) => Promise<boolean>;
  deletePolicy: (policyId: number) => Promise<boolean>;
  clearErrors: () => void;
  clearClaimErrors: () => void;
}

export function usePolicies(
  token: string | null,
  onUnauthorized?: (message?: string) => void,
): UsePoliciesResult {
  const [policies, setPolicies] = useState<InsurancePolicy[]>([]);
  const [manualLoading, setManualLoading] = useState<boolean>(false);
  const [loadedToken, setLoadedToken] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);
  const [policyValidationErrors, setPolicyValidationErrors] =
    useState<ValidationErrors>({});
  const [claimValidationErrors, setClaimValidationErrors] =
    useState<ValidationErrors>({});

  const loading = manualLoading || (token !== null && loadedToken !== token);

  const clearErrors = useCallback(() => {
    setError(null);
    setPolicyValidationErrors({});
    setClaimValidationErrors({});
  }, []);

  const clearClaimErrors = useCallback(() => {
    setClaimValidationErrors({});
  }, []);

  const handleRequestError = useCallback(
    (err: unknown, fallbackMessage: string) => {
      if (err instanceof ApiError) {
        if (err.status === 401) {
          onUnauthorized?.('Tu sesión ha expirado. Inicia sesión nuevamente.');
          return;
        }
        setError(err.message);
        return;
      }
      setError(fallbackMessage);
    },
    [onUnauthorized],
  );

  const fetchPolicies = useCallback(async (): Promise<void> => {
    if (!token) {
      return;
    }

    setManualLoading(true);
    setError(null);

    try {
      const response = await apiRequest<ApiCollectionResponse<InsurancePolicy>>(
        '/policies',
        { token },
      );
      setPolicies(response.data);
      setLoadedToken(token);
    } catch (err: unknown) {
      handleRequestError(err, 'No se pudo conectar con el servidor de pólizas.');
    } finally {
      setManualLoading(false);
    }
  }, [token, handleRequestError]);

  useEffect(() => {
    if (!token) {
      return;
    }

    const controller = new AbortController();
    let active = true;

    const loadInitialPolicies = async () => {
      try {
        const response = await apiRequest<ApiCollectionResponse<InsurancePolicy>>(
          '/policies',
          { token, signal: controller.signal },
        );
        if (active) {
          setPolicies(response.data);
          setError(null);
        }
      } catch (err: unknown) {
        if (!active || (err instanceof DOMException && err.name === 'AbortError')) {
          return;
        }
        handleRequestError(err, 'No se pudo conectar con el servidor de pólizas.');
      } finally {
        if (active) {
          setLoadedToken(token);
        }
      }
    };

    void loadInitialPolicies();

    return () => {
      active = false;
      controller.abort();
    };
  }, [token, handleRequestError]);

  const createPolicy = useCallback(
    async (payload: CreatePolicyPayload): Promise<boolean> => {
      if (!token) {
        setError('Debes iniciar sesión como corredor para emitir una póliza.');
        return false;
      }

      setSubmitting(true);
      setError(null);
      setPolicyValidationErrors({});

      try {
        const response = await apiRequest<ApiItemResponse<InsurancePolicy>>(
          '/policies',
          {
            method: 'POST',
            token,
            body: payload,
          },
        );

        setPolicies((prev) => [response.data, ...prev]);
        return true;
      } catch (err: unknown) {
        if (err instanceof ApiError && err.status === 422) {
          setPolicyValidationErrors(err.validationErrors);
          setError('Revisa los errores de validación devueltos por el servidor (422).');
        } else {
          handleRequestError(err, 'Error inesperado al emitir la póliza.');
        }
        return false;
      } finally {
        setSubmitting(false);
      }
    },
    [token, handleRequestError],
  );

  const addClaim = useCallback(
    async (policyId: number, payload: CreateClaimPayload): Promise<boolean> => {
      if (!token) {
        setError('Debes iniciar sesión para registrar siniestros.');
        return false;
      }

      setSubmitting(true);
      setError(null);
      setClaimValidationErrors({});

      try {
        const response = await apiRequest<ApiItemResponse<Claim>>(
          `/policies/${policyId}/claims`,
          {
            method: 'POST',
            token,
            body: payload,
          },
        );

        setPolicies((prev) =>
          prev.map((policy) =>
            policy.id === policyId
              ? { ...policy, claims: [response.data, ...policy.claims] }
              : policy,
          ),
        );
        return true;
      } catch (err: unknown) {
        if (err instanceof ApiError && err.status === 422) {
          setClaimValidationErrors(err.validationErrors);
          setError('Los datos del siniestro contienen errores de validación (422).');
        } else {
          handleRequestError(err, 'Error inesperado al registrar el siniestro.');
        }
        return false;
      } finally {
        setSubmitting(false);
      }
    },
    [token, handleRequestError],
  );

  const deletePolicy = useCallback(
    async (policyId: number): Promise<boolean> => {
      if (!token) {
        return false;
      }

      setSubmitting(true);
      setError(null);

      try {
        await apiRequest<void>(`/policies/${policyId}`, {
          method: 'DELETE',
          token,
        });

        setPolicies((prev) => prev.filter((policy) => policy.id !== policyId));
        return true;
      } catch (err: unknown) {
        handleRequestError(err, 'No se pudo eliminar la póliza.');
        return false;
      } finally {
        setSubmitting(false);
      }
    },
    [token, handleRequestError],
  );

  const visiblePolicies = token && loadedToken === token ? policies : [];

  return {
    policies: visiblePolicies,
    loading,
    submitting,
    error: token ? error : null,
    policyValidationErrors: token ? policyValidationErrors : {},
    claimValidationErrors: token ? claimValidationErrors : {},
    fetchPolicies,
    createPolicy,
    addClaim,
    deletePolicy,
    clearErrors,
    clearClaimErrors,
  };
}
