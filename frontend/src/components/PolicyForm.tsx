import { useState, type ChangeEvent, type SubmitEvent } from 'react';
import type {
  CreatePolicyPayload,
  PolicyStatus,
  PolicyType,
  ValidationErrors,
} from '../types/insurance';

interface PolicyFormProps {
  submitting: boolean;
  serverErrors: ValidationErrors;
  onSubmit: (payload: CreatePolicyPayload) => Promise<boolean>;
  onClearServerErrors: () => void;
}

interface PolicyFormState {
  policy_number: string;
  holder_name: string;
  type: PolicyType;
  premium_amount: string;
  status: PolicyStatus;
  effective_date: string;
  expiration_date: string;
  initial_claim_description: string;
  initial_claim_amount: string;
}

const POLICY_TYPES: ReadonlyArray<{ value: PolicyType; label: string }> = [
  { value: 'auto', label: 'Automóvil' },
  { value: 'home', label: 'Hogar' },
  { value: 'life', label: 'Vida' },
  { value: 'health', label: 'Salud' },
  { value: 'business', label: 'Empresas' },
];

const POLICY_STATUSES: ReadonlyArray<{ value: PolicyStatus; label: string }> = [
  { value: 'active', label: 'Activa' },
  { value: 'pending', label: 'Pendiente' },
];

function createDefaultFormState(): PolicyFormState {
  const today = new Date();
  const nextYear = new Date(today);
  nextYear.setFullYear(today.getFullYear() + 1);

  return {
    policy_number: '',
    holder_name: '',
    type: 'auto',
    premium_amount: '550.00',
    status: 'active',
    effective_date: today.toISOString().slice(0, 10),
    expiration_date: nextYear.toISOString().slice(0, 10),
    initial_claim_description:
      'Nota de apertura: inspección inicial completada sin observaciones.',
    initial_claim_amount: '0',
  };
}

export function PolicyForm({
  submitting,
  serverErrors,
  onSubmit,
  onClearServerErrors,
}: Readonly<PolicyFormProps>) {
  const [form, setForm] = useState<PolicyFormState>(createDefaultFormState);
  const [clientErrors, setClientErrors] = useState<ValidationErrors>({});
  const [successMessage, setSuccessMessage] = useState<string | null>(null);

  const handleChange = (
    event: ChangeEvent<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>,
  ) => {
    const { name, value } = event.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    setSuccessMessage(null);

    if (clientErrors[name]) {
      setClientErrors((prev) => {
        const next = { ...prev };
        delete next[name];
        return next;
      });
    }

    if (serverErrors[name]) {
      onClearServerErrors();
    }
  };

  const validateClient = (state: PolicyFormState): ValidationErrors => {
    const errors: ValidationErrors = {};

    if (!state.policy_number.trim()) {
      errors.policy_number = ['El número de póliza es obligatorio.'];
    } else if (!/^[A-Z0-9-]+$/i.test(state.policy_number.trim())) {
      errors.policy_number = [
        'Solo se permiten letras, números y guiones (ej. POL-2026-0050).',
      ];
    }

    if (state.holder_name.trim().length < 2) {
      errors.holder_name = ['Indica el nombre completo del asegurado (mínimo 2 caracteres).'];
    }

    const premium = Number(state.premium_amount);
    if (!Number.isFinite(premium) || premium < 1) {
      errors.premium_amount = ['La prima anual debe ser un importe mayor o igual a 1.'];
    }

    if (!state.effective_date) {
      errors.effective_date = ['La fecha de inicio es obligatoria.'];
    }

    if (!state.expiration_date) {
      errors.expiration_date = ['La fecha de vencimiento es obligatoria.'];
    } else if (
      state.effective_date &&
      state.expiration_date <= state.effective_date
    ) {
      errors.expiration_date = [
        'La fecha de vencimiento debe ser posterior a la fecha de inicio.',
      ];
    }

    if (state.initial_claim_description.trim().length < 5) {
      errors.initial_claim_description = [
        'Describe la nota de apertura o primer siniestro (mínimo 5 caracteres).',
      ];
    }

    const initialAmount = Number(state.initial_claim_amount);
    if (!Number.isFinite(initialAmount) || initialAmount < 0) {
      errors.initial_claim_amount = ['El monto reclamado no puede ser negativo.'];
    }

    return errors;
  };

  const handleSubmit = async (event: SubmitEvent<HTMLFormElement>) => {
    event.preventDefault();
    setSuccessMessage(null);

    const nextClientErrors = validateClient(form);
    if (Object.keys(nextClientErrors).length > 0) {
      setClientErrors(nextClientErrors);
      return;
    }

    setClientErrors({});

    const payload: CreatePolicyPayload = {
      policy_number: form.policy_number.trim().toUpperCase(),
      holder_name: form.holder_name.trim(),
      type: form.type,
      premium_amount: Number(form.premium_amount),
      status: form.status,
      effective_date: form.effective_date,
      expiration_date: form.expiration_date,
      initial_claim_description: form.initial_claim_description.trim(),
      initial_claim_amount: Number(form.initial_claim_amount || 0),
    };

    const created = await onSubmit(payload);
    if (created) {
      setForm(createDefaultFormState());
      setSuccessMessage('Póliza y nota/siniestro inicial creados en una transacción ACID.');
    }
  };

  const getFieldError = (field: keyof PolicyFormState): string | null => {
    const clientMsg = clientErrors[field]?.[0];
    if (clientMsg) {
      return clientMsg;
    }
    return serverErrors[field]?.[0] ?? null;
  };

  return (
    <section className="card">
      <div className="card-header">
        <h2>Emitir nueva póliza</h2>
        <p className="muted">
          Crea la póliza y su nota/siniestro de apertura en una única{' '}
          <code>DB::transaction()</code>.
        </p>
      </div>

      {successMessage && (
        <output className="alert alert-success">
          {successMessage}
        </output>
      )}

      <form onSubmit={handleSubmit} noValidate className="policy-form">
        <div className="form-row">
          <div className="form-group">
            <label htmlFor="policy_number">Número de póliza *</label>
            <input
              id="policy_number"
              name="policy_number"
              type="text"
              placeholder="POL-2026-0050"
              value={form.policy_number}
              onChange={handleChange}
              aria-invalid={Boolean(getFieldError('policy_number'))}
            />
            {getFieldError('policy_number') && (
              <span className="field-error">{getFieldError('policy_number')}</span>
            )}
          </div>

          <div className="form-group">
            <label htmlFor="type">Ramo *</label>
            <select id="type" name="type" value={form.type} onChange={handleChange}>
              {POLICY_TYPES.map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </select>
            {getFieldError('type') && (
              <span className="field-error">{getFieldError('type')}</span>
            )}
          </div>
        </div>

        <div className="form-group">
          <label htmlFor="holder_name">Nombre del asegurado *</label>
          <input
            id="holder_name"
            name="holder_name"
            type="text"
            placeholder="Elena Navarro"
            value={form.holder_name}
            onChange={handleChange}
            aria-invalid={Boolean(getFieldError('holder_name'))}
          />
          {getFieldError('holder_name') && (
            <span className="field-error">{getFieldError('holder_name')}</span>
          )}
        </div>

        <div className="form-row">
          <div className="form-group">
            <label htmlFor="premium_amount">Prima anual (USD) *</label>
            <input
              id="premium_amount"
              name="premium_amount"
              type="number"
              step="0.01"
              min="1"
              value={form.premium_amount}
              onChange={handleChange}
              aria-invalid={Boolean(getFieldError('premium_amount'))}
            />
            {getFieldError('premium_amount') && (
              <span className="field-error">{getFieldError('premium_amount')}</span>
            )}
          </div>

          <div className="form-group">
            <label htmlFor="status">Estado inicial</label>
            <select
              id="status"
              name="status"
              value={form.status}
              onChange={handleChange}
            >
              {POLICY_STATUSES.map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </select>
          </div>
        </div>

        <div className="form-row">
          <div className="form-group">
            <label htmlFor="effective_date">Inicio de vigencia *</label>
            <input
              id="effective_date"
              name="effective_date"
              type="date"
              value={form.effective_date}
              onChange={handleChange}
              aria-invalid={Boolean(getFieldError('effective_date'))}
            />
            {getFieldError('effective_date') && (
              <span className="field-error">{getFieldError('effective_date')}</span>
            )}
          </div>

          <div className="form-group">
            <label htmlFor="expiration_date">Vencimiento *</label>
            <input
              id="expiration_date"
              name="expiration_date"
              type="date"
              value={form.expiration_date}
              onChange={handleChange}
              aria-invalid={Boolean(getFieldError('expiration_date'))}
            />
            {getFieldError('expiration_date') && (
              <span className="field-error">{getFieldError('expiration_date')}</span>
            )}
          </div>
        </div>

        <hr className="divider" />

        <div className="form-group">
          <label htmlFor="initial_claim_description">
            Nota de apertura / primer siniestro *
          </label>
          <textarea
            id="initial_claim_description"
            name="initial_claim_description"
            rows={3}
            value={form.initial_claim_description}
            onChange={handleChange}
            aria-invalid={Boolean(getFieldError('initial_claim_description'))}
          />
          {getFieldError('initial_claim_description') && (
            <span className="field-error">
              {getFieldError('initial_claim_description')}
            </span>
          )}
        </div>

        <div className="form-group">
          <label htmlFor="initial_claim_amount">Monto inicial reclamado (USD)</label>
          <input
            id="initial_claim_amount"
            name="initial_claim_amount"
            type="number"
            step="0.01"
            min="0"
            value={form.initial_claim_amount}
            onChange={handleChange}
            aria-invalid={Boolean(getFieldError('initial_claim_amount'))}
          />
          {getFieldError('initial_claim_amount') && (
            <span className="field-error">
              {getFieldError('initial_claim_amount')}
            </span>
          )}
        </div>

        <button type="submit" className="btn btn-primary" disabled={submitting}>
          {submitting ? 'Guardando en transacción...' : 'Emitir póliza'}
        </button>

        <p className="hint">
          Tip educativo: intenta usar un número duplicado como{' '}
          <code>POL-2026-0001</code> para ver el manejo real de errores{' '}
          <strong>422</strong> de Laravel.
        </p>
      </form>
    </section>
  );
}
