import { Link } from 'react-router-dom';
import { useStore } from '../store.jsx';
import { Loading, ProductRow, Svg, imageOf } from '../components.jsx';
import { deliveryFee, lkr } from '../format.js';
import { allNotes } from '../notes.js';

const FAQS = [
  ['How do I pay?', 'Pay cash when your order arrives. Bank transfer is also available — message us on WhatsApp to arrange it.'],
  ['How much is delivery?', `Cash on delivery costs ${lkr(deliveryFee(true))} on your first order and ${lkr(deliveryFee(false))} after that. With bank transfer, delivery is free on your first order and ${lkr(200)} after.`],
  ['How do I know my product is genuine?', 'Every bottle has a serial number. Enter it on our Authenticity page to check it.'],
  ['Are your perfumes original?', 'Yes. We sell only genuine perfumes from the brands themselves.'],
];

export default function Home() {
  const { catalog, catalogError } = useStore();
  if (!catalog) return <Loading error={catalogError} />;

  const { products, combos } = catalog;
  // The most common notes first.
  const topNotes = allNotes(products).sort((a, b) => b.count - a.count).slice(0, 8);
  const all = [...products, ...combos];
  const bestSellers = all.filter((p) => p.bestSeller);
  const perfumes = products.filter((p) => p.productType === 'Perfume');
  const forGender = (g) => perfumes.filter((p) => p.gender === g || p.gender === 'Unisex');
  const heroImage = imageOf(bestSellers[0] || products[0] || {});
  // Prefer a perfume made for that gender over a unisex one for the banner picture.
  const bannerImage = (list) => imageOf([...list].sort((a, b) => (a.gender === 'Unisex') - (b.gender === 'Unisex')).find(imageOf) || {});

  return (
    <>
      <section className="hero">
        <div className="container hero__inner">
          <div className="hero__text">
            <p className="eyebrow">Yazhara Perfumes</p>
            <h1>Original perfumes, delivered</h1>
            <p>Afnan, Rasasi, Lattafa and more — delivered anywhere in Sri Lanka. Pay on delivery.</p>
            <Link to="/shop" className="btn btn--light">Shop now</Link>
          </div>
          {heroImage && <img className="hero__image" src={heroImage} alt="" />}
        </div>
      </section>

      <section className="section">
        <div className="container banners">
          {[
            ['For him', '/shop?gender=Men', forGender('Men')],
            ['For her', '/shop?gender=Women', forGender('Women')],
          ].filter(([, , list]) => list.length).map(([label, to, list]) => [label, to, bannerImage(list)]).map(([label, to, img]) => (
            <Link key={label} to={to} className="banner">
              {img && <img src={img} alt="" loading="lazy" />}
              <span>{label}</span>
            </Link>
          ))}
        </div>
      </section>

      <ProductRow title="Best Sellers" items={bestSellers} link="/shop?best=1" />
      <ProductRow title="Combos" items={combos} link="/shop?type=Combo" />
      <ProductRow title="New arrivals" items={perfumes} link="/shop" />
      <ProductRow title="For him" items={forGender('Men')} link="/shop?gender=Men" />
      <ProductRow title="For her" items={forGender('Women')} link="/shop?gender=Women" />

      {topNotes.length > 0 && (
        <section className="section">
          <div className="container">
            <div className="section__head">
              <h2>Shop by notes</h2>
              <Link to="/notes">View all</Link>
            </div>
            <div className="notes">
              {topNotes.map((n) => (
                <Link key={n.name} to={`/shop?note=${encodeURIComponent(n.name)}`} className="note">
                  <span className="note__letter">{n.name[0]}</span>
                  <span>{n.name}</span>
                </Link>
              ))}
            </div>
          </div>
        </section>
      )}

      <section className="section features">
        <div className="container features__grid">
          {[
            ['cash', 'Cash on delivery', 'Pay when your order arrives'],
            ['truck', 'Islandwide delivery', `${lkr(deliveryFee(true))} on your first order`],
            ['shield', 'Genuine products', 'Check every serial number'],
            ['chat', 'Here to help', 'Order questions on WhatsApp'],
          ].map(([icon, title, text]) => (
            <div key={title} className="feature">
              <Svg name={icon} size={28} />
              <strong>{title}</strong>
              <span>{text}</span>
            </div>
          ))}
        </div>
      </section>

      <section className="section" id="faq">
        <div className="container narrow">
          <h2>Frequently asked questions</h2>
          {FAQS.map(([q, a]) => (
            <details key={q} className="faq">
              <summary>{q}</summary>
              <p>{a}</p>
            </details>
          ))}
        </div>
      </section>
    </>
  );
}
