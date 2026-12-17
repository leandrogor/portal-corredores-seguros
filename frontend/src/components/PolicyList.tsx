import { useState, type ReactNode, type SubmitEvent } from 'react';
import { formatCurrency } from '../utils/formatters';
import type {
  ClaimStatus,
  CreateClaimPayload,
  InsurancePolicy,
  PolicyStatus,
  PolicyType,
  ValidationErrors,
} from '../types/insurance';

interface PolicyListProps {
  policies: InsurancePolicy[];
  loading: boolean;
  submitting: boolean;
  claimServerErrors: ValidationErrors;
  onAddClaim: (policyId: number, payload: CreateClaimPayload) => Promise<boolean>;
  onDeletePolicy: (policyId: number) => Promise<boolean>;
  onRefresh: () => Promise<void>;
  onClearClaimErrors: () => void;
}

const TYPE_LABELS: Record<PolicyType, string> = {
  auto: 'Automóvil',
  home: 'Hogar',
  life: 'Vida',
  health: 'Salud',
  business: 'Empresas',
};

const POLICY_STATUS_LABELS: Record<PolicyStatus, string> = {
  active: 'Activa',
  pending: 'Pendiente',
  cancelled: 'Cancelada',
  expired: 'Vencida',
};

const CLAIM_STATUS_LABELS: Record<ClaimStatus, string> = {
  open: 'Abierto',
  in_review: 'En revisión',
  approved: 'Aprobado',
  rejected: 'Rechazado',
};

export function PolicyList({
  policies,
  loading,
  submitting,
  claimServerErrors,
  onAddClaim,
  onDeletePolicy,
  onRefresh,
  onClearClaimErrors,
}: Readonly<PolicyListProps>) {
  const [activeClaimPolicyId, setActiveClaimPolicyId] = useState<number | null>(
    null,
  );
  const [claimDescription, setClaimDescription] = useState<string>('');
  const [claimAmount, setClaimAmount] = useState<string>('0');
  const [claimClientError, setClaimClientError] = useState<string | null>(null);

  const totalPremium = policies.reduce((acc, p) => acc + p.premium_amount, 0);
  const totalClaims = policies.reduce((acc, p) => acc + p.claims.length, 0);

  const handleOpenClaimForm = (policyId: number) => {
    setActiveClaimPolicyId((prev) => (prev === policyId ? null : policyId));
    setClaimDescription('');
    setClaimAmount('0');
    setClaimClientError(null);
    onClearClaimErrors();
  };

  const handleCreateClaim = async (
    event: SubmitEvent<HTMLFormElement>,
    policyId: number,
  ) => {
    event.preventDefault();

    if (claimDescription.trim().length < 5) {
      setClaimClientError('La descripción del siniestro debe tener al menos 5 caracteres.');
      return;
    }

    const parsedAmount = Number(claimAmount);
    if (!Number.isFinite(parsedAmount) || parsedAmount < 0) {
      setClaimClientError('El importe reclamado no puede ser negativo.');
      return;
    }

    setClaimClientError(null);

    const created = await onAddClaim(policyId, {
      description: claimDescription.trim(),
      claimed_amount: parsedAmount,
    });

    if (created) {
      setActiveClaimPolicyId(null);
      setClaimDescription('');
      setClaimAmount('0');
    }
  };

  let listContent: ReactNode;

  if (loading && policies.length === 0) {
    listContent = (
      <div className="empty-state">Cargando pólizas desde la API...</div>
    );
  } else if (policies.length === 0) {
    listContent = (
      <div className="empty-state">
        Aún no tienes pólizas emitidas en tu cartera. Crea la primera desde el
        formulario.
      </div>
    );
  } else {
    listContent = (
      <div className="policy-list">
        {policies.map((policy) => (
          <article key={policy.id} className="policy-item">
            <div className="policy-item-top">
              <div>
                <div className="policy-badges">
                  <span className="policy-number">{policy.policy_number}</span>
                  <span className="badge badge-type">
                    {TYPE_LABELS[policy.type]}
                  </span>
                  <span className={`badge badge-status-${policy.status}`}>
                    {POLICY_STATUS_LABELS[policy.status]}
                  </span>
                </div>
                <h3>{policy.holder_name}</h3>
                <p className="policy-meta">
                  Vigencia: {policy.effective_date} → {policy.expiration_date} ·
                  Prima: <strong>{formatCurrency(policy.premium_amount)}</strong>
                </p>
              </div>

              <div className="policy-actions">
                <button
                  type="button"
                  className="btn btn-small btn-secondary"
                  onClick={() => handleOpenClaimForm(policy.id)}
                >
                  {activeClaimPolicyId === policy.id
                    ? 'Cancelar'
                    : '+ Nuevo siniestro'}
                </button>
                <button
                  type="button"
                  className="btn btn-small btn-danger"
                  disabled={submitting}
                  onClick={() => void onDeletePolicy(policy.id)}
                >
                  Eliminar
                </button>
              </div>
            </div>

            {activeClaimPolicyId === policy.id && (
              <form
                className="claim-inline-form"
                onSubmit={(event) => void handleCreateClaim(event, policy.id)}
                noValidate
              >
                <div className="form-group">
                  <label htmlFor={`claim-desc-${policy.id}`}>
                    Descripción del siniestro *
                  </label>
                  <input
                    id={`claim-desc-${policy.id}`}
                    type="text"
                    placeholder="Ej. Daño por granizo en carrocería"
                    value={claimDescription}
                    onChange={(event) => {
                      setClaimDescription(event.target.value);
                      if (claimServerErrors.description) {
                        onClearClaimErrors();
                      }
                    }}
                  />
                  {claimServerErrors.description?.[0] && (
                    <span className="field-error">
                      {claimServerErrors.description[0]}
                    </span>
                  )}
                </div>
                <div className="form-group">
                  <label htmlFor={`claim-amt-${policy.id}`}>Monto (USD)</label>
                  <input
                    id={`claim-amt-${policy.id}`}
                    type="number"
                    step="0.01"
                    min="0"
                    value={claimAmount}
                    onChange={(event) => {
                      setClaimAmount(event.target.value);
                      if (claimServerErrors.claimed_amount) {
                        onClearClaimErrors();
                      }
                    }}
                  />
                  {claimServerErrors.claimed_amount?.[0] && (
                    <span className="field-error">
                      {claimServerErrors.claimed_amount[0]}
                    </span>
                  )}
                </div>
                {claimClientError && (
                  <span className="field-error">{claimClientError}</span>
                )}
                <button
                  type="submit"
                  className="btn btn-small btn-primary"
                  disabled={submitting}
                >
                  Registrar siniestro
                </button>
              </form>
            )}

            <div className="claims-box">
              <h4>Siniestros y notas ({policy.claims.length})</h4>
              {policy.claims.length === 0 ? (
                <p className="muted">Sin siniestros registrados.</p>
              ) : (
                <ul className="claims-list">
                  {policy.claims.map((claim) => (
                    <li key={claim.id} className="claim-item">
                      <div className="claim-item-header">
                        <span className="claim-number">{claim.claim_number}</span>
                        <span className={`badge badge-claim-${claim.status}`}>
                          {CLAIM_STATUS_LABELS[claim.status]}
                        </span>
                        <span className="claim-amount">
                          {formatCurrency(claim.claimed_amount)}
                        </span>
                      </div>
                      <p className="claim-desc">{claim.description}</p>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </article>
        ))}
      </div>
    );
  }

  return (
    <section className="card">
      <div className="card-header card-header-inline">
        <div>
          <h2>Cartera de pólizas</h2>
          <p className="muted">
            Cargadas con <code>InsurancePolicy::with('claims')</code> (sin N+1) y
            filtradas al corredor autenticado.
          </p>
        </div>
        <button
          type="button"
          className="btn btn-secondary"
          onClick={() => void onRefresh()}
          disabled={loading}
        >
          {loading ? 'Actualizando...' : 'Recargar'}
        </button>
      </div>

      <div className="kpi-grid">
        <div className="kpi-card">
          <span className="kpi-label">Pólizas activas / cartera</span>
          <strong className="kpi-value">{policies.length}</strong>
        </div>
        <div className="kpi-card">
          <span className="kpi-label">Primas anuales</span>
          <strong className="kpi-value">{formatCurrency(totalPremium)}</strong>
        </div>
        <div className="kpi-card">
          <span className="kpi-label">Siniestros / notas</span>
          <strong className="kpi-value">{totalClaims}</strong>
        </div>
      </div>

      {listContent}
    </section>
  );
}
