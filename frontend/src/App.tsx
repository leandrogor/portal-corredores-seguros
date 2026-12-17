import { LoginForm } from './components/LoginForm';
import { PolicyForm } from './components/PolicyForm';
import { PolicyList } from './components/PolicyList';
import { useAuth } from './hooks/useAuth';
import { usePolicies } from './hooks/usePolicies';

export function App() {
  const {
    token,
    broker,
    authLoading,
    authError,
    login,
    logout,
    handleUnauthorized,
    clearAuthError,
  } = useAuth();

  const {
    policies,
    loading,
    submitting,
    error,
    policyValidationErrors,
    claimValidationErrors,
    fetchPolicies,
    createPolicy,
    addClaim,
    deletePolicy,
    clearErrors,
    clearClaimErrors,
  } = usePolicies(token, handleUnauthorized);

  const handleLogout = async () => {
    await logout();
    clearErrors();
  };

  return (
    <div className="app-shell">
      <header className="topbar">
        <div className="topbar-inner">
          <div>
            <span className="brand-kicker">Laravel 11 + React TypeScript</span>
            <h1>Portal de Corredores de Seguros</h1>
          </div>

          {broker && (
            <div className="broker-bar">
              <div className="broker-info">
                <strong>{broker.name}</strong>
                <span>{broker.email}</span>
              </div>
              <button
                type="button"
                className="btn btn-secondary"
                onClick={() => void handleLogout()}
              >
                Cerrar sesión
              </button>
            </div>
          )}
        </div>
      </header>

      <main className="main-container">
        {!token ? (
          <LoginForm
            loading={authLoading}
            error={authError}
            onLogin={login}
            onClearError={clearAuthError}
          />
        ) : (
          <>
            {error && (
              <div className="alert alert-error" role="alert">
                <span>{error}</span>
                <button
                  type="button"
                  className="btn-link"
                  onClick={clearErrors}
                >
                  Descartar
                </button>
              </div>
            )}

            <div className="dashboard-grid">
              <PolicyForm
                submitting={submitting}
                serverErrors={policyValidationErrors}
                onSubmit={createPolicy}
                onClearServerErrors={clearErrors}
              />
              <PolicyList
                policies={policies}
                loading={loading}
                submitting={submitting}
                claimServerErrors={claimValidationErrors}
                onAddClaim={addClaim}
                onDeletePolicy={deletePolicy}
                onRefresh={fetchPolicies}
                onClearClaimErrors={clearClaimErrors}
              />
            </div>
          </>
        )}
      </main>
    </div>
  );
}

export default App;
