import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import { useStore } from './store.jsx';
import { lkr } from './format.js';

const Icon = {
  search: 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14Zm9 16-4.3-4.3',
  user: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0',
  heart: 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z',
  bag: 'M6 8h12l-1 12H7L6 8Zm3 0a3 3 0 0 1 6 0',
  menu: 'M4 7h16M4 12h16M4 17h16',
  truck: 'M3 6h11v10H3zM14 10h4l3 3v3h-7M7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z',
  shield: 'M12 3 5 6v6c0 4 3 7 7 9 4-2 7-5 7-9V6l-7-3Zm-3 9 2 2 4-4',
  cash: 'M3 7h18v10H3zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
  chat: 'M4 5h16v11H8l-4 4V5Z',
  left: 'M15 6l-6 6 6 6',
  right: 'M9 6l6 6-6 6',
};

export function Svg({ name, size = 22 }) {
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d={Icon[name]} />
    </svg>
  );
}

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Swells the cart badge whenever the count changes, showing where the item went.
function useBump(value) {
  const ref = useRef(null);
  const previous = useRef(value);
  useEffect(() => {
    if (previous.current === value) return;
    previous.current = value;
    const frames = reducedMotion()
      ? [{ opacity: 0.4 }, { opacity: 1 }]
      : [{ transform: 'scale(1)' }, { transform: 'scale(1.2)' }, { transform: 'scale(1)' }];
    ref.current?.animate(frames, { duration: reducedMotion() ? 150 : 250, easing: 'cubic-bezier(0.23, 1, 0.32, 1)' });
  }, [value]);
  return ref;
}

// Shows a confirmation label for a moment after an action.
export function useFlash(ms = 1500) {
  const [on, setOn] = useState(false);
  const timer = useRef(null);
  useEffect(() => () => clearTimeout(timer.current), []);
  const flash = () => {
    setOn(true);
    clearTimeout(timer.current);
    timer.current = setTimeout(() => setOn(false), ms);
  };
  return [on, flash];
}

// key={text} remounts the span so each label change plays the blur crossfade.
export const Label = ({ text }) => <span key={text} className="btn__label">{text}</span>;

export function Header() {
  const { cartCount, wishlist, customer } = useStore();
  const badge = useBump(cartCount);
  const [menuOpen, setMenuOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const navigate = useNavigate();
  const close = () => setMenuOpen(false);

  const search = (e) => {
    e.preventDefault();
    const q = new FormData(e.currentTarget).get('q').trim();
    setSearchOpen(false);
    navigate(q ? `/shop?q=${encodeURIComponent(q)}` : '/shop');
  };

  return (
    <header className="site-header">
      <div className="topbar">
        <div className="container topbar__inner">
          <span>Cash on delivery islandwide</span>
          <Link to="/authenticity">Check your product is genuine</Link>
        </div>
      </div>
      <div className="navbar">
        <div className="container navbar__inner">
          <button className="icon-btn navbar__toggle" onClick={() => setMenuOpen(!menuOpen)} aria-label="Menu" aria-expanded={menuOpen}>
            <Svg name="menu" />
          </button>
          <Link to="/" className="brand" onClick={close}>YAZHARA</Link>
          <nav className={`mainmenu ${menuOpen ? 'is-open' : ''}`} onClick={close}>
            <NavLink to="/shop">All Perfumes</NavLink>
            <NavLink to="/shop?gender=Men">Men</NavLink>
            <NavLink to="/shop?gender=Women">Women</NavLink>
            <NavLink to="/brands">Brands</NavLink>
            <NavLink to="/shop?type=Combo">Combos</NavLink>
            <NavLink to="/shop?best=1">Best Sellers</NavLink>
            <NavLink to="/notes">Notes</NavLink>
            <NavLink to="/authenticity">Authenticity</NavLink>
          </nav>
          <div className="navbar__actions">
            <button className="icon-btn" onClick={() => setSearchOpen(!searchOpen)} aria-label="Search"><Svg name="search" /></button>
            <Link className="icon-btn" to="/account" aria-label={customer ? 'My account' : 'Sign in'}><Svg name="user" /></Link>
            <Link className="icon-btn hide-sm" to="/wishlist" aria-label="Wishlist">
              <Svg name="heart" />
              {wishlist.length > 0 && <span className="count">{wishlist.length}</span>}
            </Link>
            <Link className="icon-btn" to="/cart" aria-label="Cart">
              <Svg name="bag" />
              {cartCount > 0 && <span className="count" ref={badge}>{cartCount}</span>}
            </Link>
          </div>
        </div>
        {searchOpen && (
          <form className="container searchbar" onSubmit={search}>
            <input name="q" type="search" placeholder="Search perfumes, brands, notes…" autoFocus aria-label="Search" enterKeyHint="search" />
            <button className="btn">Search</button>
          </form>
        )}
      </div>
      <div className="promobar">
        <Svg name="truck" size={16} /> LKR 200 delivery on your first order <span aria-hidden="true">|</span> Free delivery on first order with bank transfer
      </div>
    </header>
  );
}

export function Footer() {
  return (
    <footer className="site-footer">
      <div className="container footer__grid">
        <div>
          <div className="brand brand--light">YAZHARA</div>
          <p>Original perfumes from the brands you love, delivered across Sri Lanka.</p>
        </div>
        <div>
          <h4>Shop</h4>
          <Link to="/shop?gender=Men">Men</Link>
          <Link to="/shop?gender=Women">Women</Link>
          <Link to="/brands">Brands</Link>
          <Link to="/shop?type=Combo">Combos</Link>
          <Link to="/notes">Shop by notes</Link>
        </div>
        <div>
          <h4>Help</h4>
          <Link to="/account">My account</Link>
          <Link to="/authenticity">Authenticity check</Link>
        </div>
        <div>
          <h4>We accept</h4>
          <p>Cash on delivery<br />Bank transfer (via WhatsApp)</p>
        </div>
      </div>
      <div className="container footer__bottom">© {new Date().getFullYear()} Yazhara. All rights reserved.</div>
    </footer>
  );
}

const imageOf = (item) => item.images?.[0] || item.image || null;
const isCombo = (item) => !item.productType;

export function ProductCard({ item }) {
  const { addToCart, wishlist, toggleWishlist } = useStore();
  const [added, flashAdded] = useFlash();
  const size = item.sizes[0];
  const fromPrice = Math.min(...item.sizes.map((s) => s.price));
  const discount = size?.originalPrice > size?.price ? Math.round((1 - size.price / size.originalPrice) * 100) : 0;
  const soldOut = size?.availability === 'out-of-stock';
  const preOrder = size?.availability === 'pre-order';
  const liked = wishlist.includes(item.id);
  const img = imageOf(item);

  return (
    <article className="card">
      <Link to={`/products/${item.id}`} className="card__image">
        {img ? <img src={img} alt={item.name} loading="lazy" /> : <div className="card__placeholder">{item.name}</div>}
        <div className="card__badges">
          {discount > 0 && <span className="badge badge--dark">{discount}% off</span>}
          {item.bestSeller && <span className="badge">Best seller</span>}
          {isCombo(item) && <span className="badge">Combo</span>}
          {preOrder && <span className="badge badge--pre">Pre-order</span>}
          {soldOut && <span className="badge">Out of stock</span>}
        </div>
      </Link>
      <div className="card__body">
        <p className="card__meta">{isCombo(item) ? `Combo · ${item.gender}` : [item.brand, item.gender].filter(Boolean).join(' · ')}</p>
        <h3 className="card__title"><Link to={`/products/${item.id}`}>{item.name}</Link></h3>
        <div className="price">
          <strong>{item.sizes.length > 1 ? `From ${lkr(fromPrice)}` : lkr(fromPrice)}</strong>
          {discount > 0 && <s>{lkr(size.originalPrice)}</s>}
        </div>
        <div className="card__actions">
          <button className="btn btn--block" disabled={soldOut} onClick={() => { addToCart(size.variantId); flashAdded(); }}>
            <Label text={soldOut ? 'Out of stock' : added ? 'Added ✓' : preOrder ? 'Pre-order' : item.sizes.length > 1 ? `Add ${size.label}` : 'Add to cart'} />
          </button>
          <button className={`icon-btn icon-btn--outline ${liked ? 'is-active' : ''}`} onClick={() => toggleWishlist(item.id)} aria-label={liked ? 'Remove from wishlist' : 'Add to wishlist'} aria-pressed={liked}>
            <Svg name="heart" size={18} />
          </button>
        </div>
      </div>
    </article>
  );
}

export function ProductRow({ title, items, link }) {
  const track = useRef(null);
  const [edges, setEdges] = useState({ start: true, end: false });
  // Hides an arrow when the row can't scroll further that way.
  const updateEdges = () => {
    const el = track.current;
    if (el) setEdges({ start: el.scrollLeft <= 1, end: el.scrollLeft + el.clientWidth >= el.scrollWidth - 1 });
  };
  useEffect(() => {
    updateEdges();
    window.addEventListener('resize', updateEdges);
    return () => window.removeEventListener('resize', updateEdges);
  }, [items.length]);
  if (!items.length) return null;
  const scroll = (dir) => track.current.scrollBy({ left: dir * track.current.clientWidth * 0.8, behavior: 'smooth' });
  return (
    <section className="section">
      <div className="container">
        <div className="section__head">
          <h2>{title}</h2>
          {link && <Link to={link}>View more</Link>}
        </div>
        <div className="row-wrap">
          <div className="row" ref={track} onScroll={updateEdges}>
            {items.map((item) => <ProductCard key={item.id} item={item} />)}
          </div>
          <button className="row-arrow row-arrow--prev hide-sm" onClick={() => scroll(-1)} aria-label="Previous" hidden={edges.start}>
            <Svg name="left" size={20} />
          </button>
          <button className="row-arrow row-arrow--next hide-sm" onClick={() => scroll(1)} aria-label="Next" hidden={edges.end}>
            <Svg name="right" size={20} />
          </button>
        </div>
      </div>
    </section>
  );
}

export function ProductGrid({ items }) {
  if (!items.length) return <p className="muted">Nothing here yet.</p>;
  return <div className="grid">{items.map((item) => <ProductCard key={item.id} item={item} />)}</div>;
}

// Shows a field's server error under the input (Laravel 422 format).
export function Field({ label, error, children }) {
  return (
    <label className="field">
      <span>{label}</span>
      {children}
      {error && <small className="field__error">{error[0]}</small>}
    </label>
  );
}

// Full-screen loading page; also shows the error with a retry when loading fails.
export function Loading({ error }) {
  return (
    <div className="loading" role={error ? 'alert' : 'status'} aria-live="polite">
      <div className="brand loading__brand">YAZHARA</div>
      {error ? (
        <>
          <p className="muted">We couldn't load the shop. Please check your connection.</p>
          <button className="btn" onClick={() => window.location.reload()}>Try again</button>
        </>
      ) : (
        <>
          <div className="loading__bar" aria-hidden="true" />
          <span className="sr-only">Loading…</span>
        </>
      )}
    </div>
  );
}

export { imageOf, isCombo };
