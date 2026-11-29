import { useState } from 'react';
import { Link } from 'react-router-dom';
import { api } from '../api.js';
import { useStore } from '../store.jsx';
import { Loading, Field } from '../components.jsx';
import { DISTRICTS, deliveryFee, lkr } from '../format.js';

export default function Checkout() {
  const { customer, cart, cartLines, subTotal, clearCart, setCustomer } = useStore();
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState(null);
  const [busy, setBusy] = useState(false);
  const [invoice, setInvoice] = useState(null);

  if (invoice) return <Invoice invoice={invoice} />;
  if (customer === undefined) return <Loading />;
  if (!customer) {
    return (
      <div className="container page narrow">
        <h1>Checkout</h1>
        <p>Please sign in or create an account to place your order. Your cart will be kept.</p>
        <Link to="/account?next=/checkout" className="btn">Sign in to continue</Link>
      </div>
    );
  }
  if (!cartLines.length) return <div className="container page narrow"><h1>Your cart is empty</h1><Link to="/shop" className="btn">Shop now</Link></div>;

  const delivery = deliveryFee(customer.first_order);
  const a = customer.address || {};

  const submit = async (e) => {
    e.preventDefault();
    const f = Object.fromEntries(new FormData(e.currentTarget));
    setBusy(true);
    setErrors({});
    setMessage(null);
    try {
      const result = await api('/api/orders', { method: 'POST', body: { cart, ...f, address_line_2: f.address_line_2 || null } });
      setInvoice(result);
      clearCart(); // the order used the saved cart; the session refresh below reloads it from the account
      api('/api/auth/session').then((r) => setCustomer(r.customer)).catch(() => {});
    } catch (err) {
      setErrors(err.errors);
      setMessage(err.status === 401 ? 'Your session has ended. Please sign in again.' : err.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="container page cart">
      <form onSubmit={submit} className="form">
        <h1>Delivery details</h1>
        <p className="muted">Ordering as {customer.phone}</p>
        <Field label="Full name" error={errors.name}><input name="name" defaultValue={customer.name} required maxLength={120} /></Field>
        <Field label="Address line 1" error={errors.address_line_1}><input name="address_line_1" defaultValue={a.line_1} required /></Field>
        <Field label="Address line 2 (optional)" error={errors.address_line_2}><input name="address_line_2" defaultValue={a.line_2 || ''} /></Field>
        <div className="form__row">
          <Field label="City" error={errors.city}><input name="city" defaultValue={a.city} required /></Field>
          <Field label="Postal code" error={errors.postcode}><input name="postcode" inputMode="numeric" pattern="\d{5}" maxLength={5} required title="5-digit postal code" /></Field>
        </div>
        <Field label="District" error={errors.district}>
          <select name="district" defaultValue={a.district || ''} required>
            <option value="" disabled>Choose district</option>
            {DISTRICTS.map((d) => <option key={d}>{d}</option>)}
          </select>
        </Field>
        <div className="notice">
          <strong>Payment: cash on delivery</strong>
          <p className="small">Prefer bank transfer? Message us on WhatsApp — delivery is free on your first order and {lkr(200)} after.</p>
        </div>
        {errors.cart && <p className="field__error">{errors.cart[0]}</p>}
        {message && !Object.keys(errors).length && <p className="field__error">{message}</p>}
        <button className="btn btn--block" disabled={busy}>{busy ? 'Placing order…' : `Place order · ${lkr(subTotal + delivery)}`}</button>
      </form>
      <aside className="summary">
        <h3>Your order</h3>
        {cartLines.map((l) => (
          <div key={l.variant_id} className="spec"><span>{l.item.name} ({l.size.label}) × {l.quantity}</span><span>{lkr(l.size.price * l.quantity)}</span></div>
        ))}
        <div className="spec"><span>Subtotal</span><span>{lkr(subTotal)}</span></div>
        <div className="spec"><span>Delivery</span><span>{lkr(delivery)}</span></div>
        <div className="spec spec--total"><span>Total</span><span>{lkr(subTotal + delivery)}</span></div>
      </aside>
    </div>
  );
}

function Invoice({ invoice }) {
  const a = invoice.address;
  return (
    <div className="container page narrow celebrate">
      <div className="success-mark" aria-hidden="true">✓</div>
      <p className="eyebrow">Thank you</p>
      <h1>Order {invoice.reference} placed</h1>
      <p>We've sent the invoice to {a.phone} by SMS. Pay {lkr(invoice.total)} in cash when it arrives.</p>
      <div className="summary">
        {invoice.lines.map((l, i) => (
          <div key={i} className="spec"><span>{l.name} ({l.option}) × {l.quantity}</span><span>{lkr(l.total)}</span></div>
        ))}
        <div className="spec"><span>Subtotal</span><span>{lkr(invoice.sub_total)}</span></div>
        <div className="spec"><span>Delivery</span><span>{lkr(invoice.delivery)}</span></div>
        <div className="spec spec--total"><span>Total</span><span>{lkr(invoice.total)}</span></div>
        <p className="small muted">
          Deliver to: {a.name}, {[a.line_1, a.line_2, a.city, a.district, a.postcode].filter(Boolean).join(', ')}
          <br />Placed {new Date(invoice.placed_at).toLocaleString('en-LK')} · {invoice.payment_method}
        </p>
      </div>
      <Link to="/shop" className="btn">Continue shopping</Link>
    </div>
  );
}
