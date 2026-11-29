import { useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { api } from '../api.js';
import { useStore } from '../store.jsx';
import { Loading, Field } from '../components.jsx';
import { DISTRICTS, normalisePhone } from '../format.js';

// Runs a request, keeping 422 field errors and a general message.
function useSubmit() {
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState(null);
  const [busy, setBusy] = useState(false);
  const run = async (fn) => {
    setBusy(true);
    setErrors({});
    setMessage(null);
    try {
      return await fn();
    } catch (err) {
      setErrors(err.errors || {});
      setMessage(Object.keys(err.errors || {}).length ? null : err.message);
    } finally {
      setBusy(false);
    }
  };
  return { errors, message, busy, run, setMessage };
}

const formData = (e) => Object.fromEntries(new FormData(e.currentTarget));

export default function Account() {
  const { customer } = useStore();
  const [mode, setMode] = useState('login');
  if (customer === undefined) return <Loading />;
  if (customer) return <Profile />;
  return (
    <div className="container page narrow">
      <div className="tabs">
        <button className={mode === 'login' ? 'is-active' : ''} onClick={() => setMode('login')}>Sign in</button>
        <button className={mode === 'register' ? 'is-active' : ''} onClick={() => setMode('register')}>Create account</button>
      </div>
      {mode === 'login' && <Login onForgot={() => setMode('forgot')} />}
      {mode === 'register' && <Register />}
      {mode === 'forgot' && <Forgot onBack={() => setMode('login')} />}
    </div>
  );
}

function useSignedIn() {
  const { setCustomer } = useStore();
  const navigate = useNavigate();
  const [params] = useSearchParams();
  return (customer) => {
    setCustomer(customer);
    const next = params.get('next');
    if (next?.startsWith('/')) navigate(next);
  };
}

function Login({ onForgot }) {
  const done = useSignedIn();
  const { errors, message, busy, run } = useSubmit();
  const submit = (e) => {
    e.preventDefault();
    const f = formData(e);
    run(async () => done((await api('/api/auth/login', { method: 'POST', body: { phone: normalisePhone(f.phone), password: f.password } })).customer));
  };
  return (
    <form onSubmit={submit} className="form">
      <Field label="Mobile number" error={errors.phone}><input name="phone" type="tel" placeholder="077 123 4567" required autoComplete="tel" /></Field>
      <Field label="Password" error={errors.password}><input name="password" type="password" required autoComplete="current-password" /></Field>
      {message && <p className="field__error">{message}</p>}
      <button className="btn btn--block" disabled={busy}>{busy ? 'Signing in…' : 'Sign in'}</button>
      <button type="button" className="link" onClick={onForgot}>Forgot your password?</button>
    </form>
  );
}

function Register() {
  const done = useSignedIn();
  const { errors, message, busy, run } = useSubmit();
  const [details, setDetails] = useState(null); // set once the SMS code is sent

  const sendCode = (e) => {
    e.preventDefault();
    const f = formData(e);
    const body = { ...f, phone: normalisePhone(f.phone), email: f.email || null, address_line_2: f.address_line_2 || null, terms: f.terms === 'on' };
    run(async () => {
      await api('/api/auth/register/code', { method: 'POST', body });
      setDetails(body);
    });
  };

  const verify = (e) => {
    e.preventDefault();
    const { code } = formData(e);
    run(async () => done((await api('/api/auth/register', { method: 'POST', body: { ...details, code } })).customer));
  };

  if (details) {
    return (
      <form onSubmit={verify} className="form">
        <p>We sent a 6-digit code to {details.phone}. It expires in 10 minutes.</p>
        <Field label="Code" error={errors.code}><input name="code" inputMode="numeric" pattern="\d{6}" maxLength={6} required autoComplete="one-time-code" autoFocus /></Field>
        {message && <p className="field__error">{message}</p>}
        {Object.entries(errors).filter(([k]) => k !== 'code').map(([k, v]) => <p key={k} className="field__error">{v[0]}</p>)}
        <button className="btn btn--block" disabled={busy}>{busy ? 'Creating account…' : 'Create account'}</button>
        <button type="button" className="link" onClick={() => setDetails(null)}>Change details</button>
      </form>
    );
  }

  return (
    <form onSubmit={sendCode} className="form">
      <Field label="Full name" error={errors.name}><input name="name" required maxLength={120} autoComplete="name" /></Field>
      <Field label="Mobile number" error={errors.phone}><input name="phone" type="tel" placeholder="077 123 4567" required autoComplete="tel" /></Field>
      <Field label="Email (optional)" error={errors.email}><input name="email" type="email" autoComplete="email" /></Field>
      <div className="form__row">
        <Field label="Password" error={errors.password}><input name="password" type="password" minLength={8} required autoComplete="new-password" /></Field>
        <Field label="Confirm password" error={errors.password_confirmation}><input name="password_confirmation" type="password" minLength={8} required autoComplete="new-password" /></Field>
      </div>
      <AddressFields errors={errors} />
      <label className="check">
        <input type="checkbox" name="terms" required /> I agree to the terms and conditions
      </label>
      {errors.terms && <small className="field__error">{errors.terms[0]}</small>}
      {message && <p className="field__error">{message}</p>}
      <button className="btn btn--block" disabled={busy}>{busy ? 'Sending code…' : 'Send verification code'}</button>
      <p className="small muted">We'll text you a code to confirm your number. SMS may be delayed between 8 PM and 8 AM.</p>
    </form>
  );
}

function Forgot({ onBack }) {
  const done = useSignedIn();
  const { errors, message, busy, run } = useSubmit();
  const [phone, setPhone] = useState(null);

  const sendCode = (e) => {
    e.preventDefault();
    const p = normalisePhone(formData(e).phone);
    run(async () => {
      await api('/api/auth/password/code', { method: 'POST', body: { phone: p } });
      setPhone(p);
    });
  };

  const reset = (e) => {
    e.preventDefault();
    const f = formData(e);
    run(async () => done((await api('/api/auth/password/reset', { method: 'POST', body: { phone, ...f } })).customer));
  };

  return phone ? (
    <form onSubmit={reset} className="form">
      <p>If {phone} has an account, we've sent it a 6-digit code.</p>
      <Field label="Code" error={errors.code}><input name="code" inputMode="numeric" pattern="\d{6}" maxLength={6} required autoComplete="one-time-code" /></Field>
      <Field label="New password" error={errors.password}><input name="password" type="password" minLength={8} required autoComplete="new-password" /></Field>
      <Field label="Confirm new password" error={errors.password_confirmation}><input name="password_confirmation" type="password" minLength={8} required autoComplete="new-password" /></Field>
      {errors.phone && <p className="field__error">{errors.phone[0]}</p>}
      {message && <p className="field__error">{message}</p>}
      <button className="btn btn--block" disabled={busy}>Reset password</button>
    </form>
  ) : (
    <form onSubmit={sendCode} className="form">
      <h2>Reset your password</h2>
      <Field label="Mobile number" error={errors.phone}><input name="phone" type="tel" placeholder="077 123 4567" required autoComplete="tel" /></Field>
      {message && <p className="field__error">{message}</p>}
      <button className="btn btn--block" disabled={busy}>Send code</button>
      <button type="button" className="link" onClick={onBack}>Back to sign in</button>
    </form>
  );
}

function AddressFields({ errors, address = {} }) {
  return (
    <>
      <Field label="Address line 1" error={errors.address_line_1}><input name="address_line_1" defaultValue={address.line_1} required autoComplete="address-line1" /></Field>
      <Field label="Address line 2 (optional)" error={errors.address_line_2}><input name="address_line_2" defaultValue={address.line_2 || ''} autoComplete="address-line2" /></Field>
      <div className="form__row">
        <Field label="City" error={errors.city}><input name="city" defaultValue={address.city} required autoComplete="address-level2" /></Field>
        <Field label="District" error={errors.district}>
          <select name="district" defaultValue={address.district || ''} required>
            <option value="" disabled>Choose district</option>
            {DISTRICTS.map((d) => <option key={d}>{d}</option>)}
          </select>
        </Field>
      </div>
    </>
  );
}

function Profile() {
  const { customer, setCustomer, signOut } = useStore();
  const { errors, message, busy, run, setMessage } = useSubmit();

  const save = (e) => {
    e.preventDefault();
    const f = formData(e);
    run(async () => {
      const r = await api('/api/account', { method: 'PUT', body: { ...f, email: f.email || null, address_line_2: f.address_line_2 || null } });
      setCustomer(r.customer);
      setMessage('Saved.');
    });
  };

  return (
    <div className="container page narrow">
      <h1>Hello, {customer.name.split(' ')[0]}</h1>
      <p className="muted">{customer.phone}</p>
      <p><Link to="/wishlist">Your wishlist</Link> · <Link to="/cart">Your cart</Link></p>
      <form onSubmit={save} className="form">
        <h2>Your details</h2>
        <Field label="Full name" error={errors.name}><input name="name" defaultValue={customer.name} required maxLength={120} /></Field>
        <Field label="Email (optional)" error={errors.email}><input name="email" type="email" defaultValue={customer.email || ''} /></Field>
        <AddressFields errors={errors} address={customer.address || {}} />
        {message && <p className={message === 'Saved.' ? 'ok' : 'field__error'}>{message}</p>}
        <button className="btn" disabled={busy}>{busy ? 'Saving…' : 'Save changes'}</button>
      </form>
      <button className="btn btn--outline" onClick={signOut}>Sign out</button>
    </div>
  );
}
