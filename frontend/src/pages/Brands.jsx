import { Link } from 'react-router-dom';
import { useStore } from '../store.jsx';
import { Loading, imageOf } from '../components.jsx';

export default function Brands() {
  const { catalog, catalogError } = useStore();
  if (!catalog) return <Loading error={catalogError} />;
  const brands = Object.entries(
    catalog.products.filter((p) => p.brand).reduce((acc, p) => ({ ...acc, [p.brand]: [...(acc[p.brand] || []), p] }), {}),
  ).sort(([a], [b]) => a.localeCompare(b));
  return (
    <div className="container page">
      <h1>Brands</h1>
      <div className="grid">
        {brands.map(([brand, items]) => (
          <Link key={brand} to={`/shop?brand=${encodeURIComponent(brand)}`} className="banner">
            {imageOf(items.find(imageOf) || {}) && <img src={imageOf(items.find(imageOf))} alt="" loading="lazy" />}
            <span>{brand} · {items.length}</span>
          </Link>
        ))}
      </div>
    </div>
  );
}
