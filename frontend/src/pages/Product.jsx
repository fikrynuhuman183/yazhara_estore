import { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import { api } from '../api.js';
import { useStore } from '../store.jsx';
import { Loading, Label, Svg, isCombo, useFlash } from '../components.jsx';
import { lkr } from '../format.js';

const List = ({ label, items }) =>
  items?.length ? <div className="spec"><span>{label}</span><span>{items.join(', ')}</span></div> : null;

export default function Product() {
  const { slug } = useParams();
  const { addToCart, wishlist, toggleWishlist } = useStore();
  const [product, setProduct] = useState(null);
  const [error, setError] = useState(null);
  const [sizeIndex, setSizeIndex] = useState(0);
  const [imageIndex, setImageIndex] = useState(0);
  const [quantity, setQuantity] = useState(1);
  const [added, flashAdded] = useFlash(2000);

  useEffect(() => {
    setProduct(null);
    setError(null);
    setSizeIndex(0);
    setImageIndex(0);
    api(`/api/products/${encodeURIComponent(slug)}`)
      .then((r) => setProduct(r.product))
      .catch((e) => setError(e.status === 404 ? 'This product could not be found.' : e.message));
  }, [slug]);

  if (error) return <div className="container page"><h1>{error}</h1></div>;
  if (!product) return <Loading />;

  const images = product.images || (product.image ? [product.image] : []);
  const size = product.sizes[sizeIndex];
  const liked = wishlist.includes(product.id);
  const availability = size?.availability;
  const canBuy = availability === 'in-stock' || availability === 'pre-order';
  const notes = product.notes || {};

  const add = () => {
    addToCart(size.variantId, quantity);
    flashAdded();
  };

  return (
    <div className="container page product">
      <div className="product__gallery">
        {images[imageIndex] ? <img className="product__image" src={images[imageIndex]} alt={product.name} /> : <div className="card__placeholder product__image">{product.name}</div>}
        {images.length > 1 && (
          <div className="thumbs">
            {images.map((src, i) => (
              <button key={src} className={i === imageIndex ? 'is-active' : ''} onClick={() => setImageIndex(i)} aria-label={`Image ${i + 1}`}>
                <img src={src} alt="" />
              </button>
            ))}
          </div>
        )}
      </div>

      <div className="product__info">
        <p className="eyebrow">{isCombo(product) ? 'Combo' : [...new Set([product.brand, product.collection])].filter(Boolean).join(' · ')}</p>
        <h1>{product.name}</h1>
        <p className="muted">{[product.concentration, product.gender].filter(Boolean).join(' · ')}</p>

        {size && (
          <div className="price price--large">
            <strong>{lkr(size.price)}</strong>
            {size.originalPrice > size.price && <s>{lkr(size.originalPrice)}</s>}
          </div>
        )}

        {product.sizes.length > 1 && (
          <div className="sizes" role="radiogroup" aria-label="Size">
            {product.sizes.map((s, i) => (
              <button key={s.variantId} role="radio" aria-checked={i === sizeIndex} className={`chip ${i === sizeIndex ? 'is-active' : ''}`} onClick={() => setSizeIndex(i)}>
                {s.label}
              </button>
            ))}
          </div>
        )}

        {availability === 'in-stock' && <p className="stock">In stock</p>}
        {availability === 'pre-order' && <p className="stock stock--pre">Pre-order: we'll deliver as soon as new stock arrives.</p>}
        {availability === 'out-of-stock' && <p className="stock stock--out">Out of stock</p>}

        <div className="buy">
          <div className="qty">
            <button onClick={() => setQuantity(Math.max(1, quantity - 1))} aria-label="Less">−</button>
            <span>{quantity}</span>
            <button onClick={() => setQuantity(Math.min(99, quantity + 1))} aria-label="More">+</button>
          </div>
          <button className="btn btn--block" disabled={!canBuy} onClick={add}><Label text={added ? 'Added ✓' : availability === 'pre-order' ? 'Pre-order' : 'Add to cart'} /></button>
          <button className={`icon-btn icon-btn--outline ${liked ? 'is-active' : ''}`} onClick={() => toggleWishlist(product.id)} aria-label="Wishlist" aria-pressed={liked}>
            <Svg name="heart" size={18} />
          </button>
        </div>

        {product.description && <p className="description">{product.description}</p>}

        {product.included?.length > 0 && (
          <div className="block">
            <h3>Included in this combo</h3>
            {product.included.map((p) => (
              <div key={p.name} className="included">
                <strong>{p.name}</strong> {p.brand && <span className="muted">· {p.brand}</span>}
                {p.description && <p>{p.description}</p>}
                {p.accords?.length > 0 && <p className="muted">{p.accords.join(', ')}</p>}
              </div>
            ))}
          </div>
        )}

        {!isCombo(product) && (
          <div className="block">
            <List label="Top notes" items={notes.opening} />
            <List label="Heart notes" items={notes.heart} />
            <List label="Base notes" items={notes.base} />
            <List label="Accords" items={product.accords?.map((a) => a.name ?? a)} />
            {product.longevity && <div className="spec"><span>Longevity</span><span>{product.longevity}</span></div>}
            {product.projection && <div className="spec"><span>Projection</span><span>{product.projection}</span></div>}
            <List label="Seasons" items={product.seasons} />
            <List label="Occasions" items={product.occasions} />
            {product.concentration && <div className="spec"><span>Concentration</span><span>{product.concentration}</span></div>}
            {product.batchNumber && <div className="spec"><span>Batch</span><span>{product.batchNumber}</span></div>}
            {product.periodAfterOpeningMonths && <div className="spec"><span>Use within</span><span>{product.periodAfterOpeningMonths} months of opening</span></div>}
          </div>
        )}

        {product.caution?.length > 0 && (
          <details className="faq">
            <summary>Caution</summary>
            <ul>{product.caution.map((c) => <li key={c}>{c}</li>)}</ul>
          </details>
        )}
      </div>
    </div>
  );
}
