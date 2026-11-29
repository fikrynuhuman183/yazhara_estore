import { Link } from 'react-router-dom';
import { useStore } from '../store.jsx';
import { Loading, imageOf } from '../components.jsx';
import { deliveryFee, lkr } from '../format.js';

export default function Cart() {
  const { catalog, cartLines, subTotal, setQuantity, customer } = useStore();
  if (!catalog) return <Loading />;
  if (!cartLines.length) {
    return (
      <div className="container page narrow">
        <h1>Your cart is empty</h1>
        <Link to="/shop" className="btn">Continue shopping</Link>
      </div>
    );
  }
  const delivery = deliveryFee(customer ? customer.first_order : true);

  return (
    <div className="container page cart">
      <div>
        <h1>Your cart</h1>
        {cartLines.map(({ variant_id, quantity, item, size }) => (
          <div key={variant_id} className="line">
            {imageOf(item) ? <img src={imageOf(item)} alt="" /> : <div className="card__placeholder line__ph" />}
            <div className="line__info">
              <Link to={`/products/${item.id}`}><strong>{item.name}</strong></Link>
              <span className="muted">{size.label} · {lkr(size.price)}</span>
              {size.availability === 'pre-order' && <small className="stock--pre">Pre-order: delivered when new stock arrives</small>}
              {size.availability === 'out-of-stock' && <small className="field__error">Out of stock. Please remove it.</small>}
            </div>
            <div className="qty">
              <button onClick={() => setQuantity(variant_id, quantity - 1)} aria-label="Less">−</button>
              <span>{quantity}</span>
              <button onClick={() => setQuantity(variant_id, quantity + 1)} aria-label="More">+</button>
            </div>
            <strong className="line__total">{lkr(size.price * quantity)}</strong>
            <button className="link" onClick={() => setQuantity(variant_id, 0)}>Remove</button>
          </div>
        ))}
      </div>
      <aside className="summary">
        <h3>Order summary</h3>
        <div className="spec"><span>Subtotal</span><span>{lkr(subTotal)}</span></div>
        <div className="spec"><span>Delivery (cash on delivery)</span><span>{lkr(delivery)}</span></div>
        <div className="spec spec--total"><span>Total</span><span>{lkr(subTotal + delivery)}</span></div>
        {!customer && <p className="muted small">First order? Delivery is {lkr(deliveryFee(true))}. Returning customers pay {lkr(deliveryFee(false))}.</p>}
        {cartLines.some((l) => l.size.availability === 'out-of-stock')
          ? <button className="btn btn--block" disabled>Remove out-of-stock items to check out</button>
          : <Link to="/checkout" className="btn btn--block">Checkout</Link>}
      </aside>
    </div>
  );
}
