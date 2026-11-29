import { useState } from 'react';
import { api } from '../api.js';

export default function Authenticity() {
  const [result, setResult] = useState(null);
  const [error, setError] = useState(null);
  const [busy, setBusy] = useState(false);

  const submit = async (e) => {
    e.preventDefault();
    const code = new FormData(e.currentTarget).get('code').trim();
    setBusy(true);
    setError(null);
    setResult(null);
    try {
      setResult(await api('/api/authenticity', { method: 'POST', body: { code } }));
    } catch (err) {
      setError(err.errors?.code?.[0] || err.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="container page narrow">
      <h1>Authenticity check</h1>
      <p>Enter the serial number printed on your Yazhara product to check that it is genuine.</p>
      <form onSubmit={submit} className="inline-form">
        <input name="code" required maxLength={64} placeholder="Serial number" aria-label="Serial number" autoCapitalize="none" autoCorrect="off" spellCheck={false} enterKeyHint="go" />
        <button className="btn" disabled={busy}>{busy ? 'Checking…' : 'Check'}</button>
      </form>
      {error && <p className="field__error">{error}</p>}
      {result?.status === 'authentic' && (
        <div className="notice notice--ok">
          <strong>Genuine Yazhara product</strong>
          <p>This code has been checked {result.scans} time{result.scans === 1 ? '' : 's'}{result.first_scanned_at ? `, first on ${new Date(result.first_scanned_at).toLocaleDateString('en-LK')}` : ''}.</p>
        </div>
      )}
      {result?.status === 'warning' && (
        <div className="notice notice--warn">
          <strong>This code has been checked many times</strong>
          <p>It has been checked {result.scans} times{result.first_scanned_at ? `, first on ${new Date(result.first_scanned_at).toLocaleDateString('en-LK')}` : ''}. If you just bought this product, please contact us — it may be a copy.</p>
        </div>
      )}
      {result?.status === 'not-found' && (
        <div className="notice notice--warn">
          <strong>Code not found</strong>
          <p>Check the number and try again. If it still isn't found, please contact us.</p>
        </div>
      )}
    </div>
  );
}
