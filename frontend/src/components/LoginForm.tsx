import { useState, type SubmitEvent } from 'react';
import type { LoginPayload } from '../types/insurance';

interface LoginFormProps {
  loading: boolean;
  error: string | null;
  onLogin: (credentials: LoginPayload) => Promise<void>;
  onClearError: () => void;
}

const DEMO_BROKERS: ReadonlyArray<{ label: string; email: string }> = [
  { label: 'Ana García (2 pólizas demo)', email: 'ana.corredora@seguros.test' },
  { label: 'Carlos Méndez (1 póliza demo)', email: 'carlos.corredor@seguros.test' },
];

export function LoginForm({
  loading,
  error,
  onLogin,
  onClearError,
}: Readonly<LoginFormProps>) {
  const [email, setEmail] = useState<string>('ana.corredora@seguros.test');
  const [password, setPassword] = useState<string>('password123');

  const handleSubmit = async (event: SubmitEvent<HTMLFormElement>) => {
    event.preventDefault();
    await onLogin({ email: email.trim(), password });
  };

  return (
    <section className="login-card card">
      <div className="card-header">
        <h2>Acceso de Corredor (Sanctum API)</h2>
        <p className="muted">
          Inicia sesión con cualquiera de los corredores demo para comprobar el
          aislamiento de cartera y la protección anti-IDOR.
        </p>
      </div>

      <div className="demo-switcher">
        {DEMO_BROKERS.map((demo) => (
          <button
            key={demo.email}
            type="button"
            className="btn btn-small btn-secondary"
            onClick={() => {
              setEmail(demo.email);
              setPassword('password123');
              onClearError();
            }}
          >
            {demo.label}
          </button>
        ))}
      </div>

      {error && (
        <div className="alert alert-error" role="alert">
          {error}
        </div>
      )}

      <form onSubmit={(event) => void handleSubmit(event)} className="policy-form">
        <div className="form-group">
          <label htmlFor="email">Correo electrónico</label>
          <input
            id="email"
            type="email"
            value={email}
            onChange={(event) => setEmail(event.target.value)}
            required
          />
        </div>
        <div className="form-group">
          <label htmlFor="password">Contraseña</label>
          <input
            id="password"
            type="password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            required
          />
        </div>
        <button type="submit" className="btn btn-primary" disabled={loading}>
          {loading ? 'Autenticando...' : 'Entrar al portal'}
        </button>
      </form>
    </section>
  );
}
