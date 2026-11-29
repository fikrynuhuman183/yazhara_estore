import { useSearchParams } from 'react-router-dom';
import { useStore } from '../store.jsx';
import { Loading, ProductGrid } from '../components.jsx';
import { allNotes, notesOf } from '../notes.js';

const TYPES = ['Perfume', 'Combo'];
const minPrice = (p) => Math.min(...p.sizes.map((s) => s.price));

export default function Shop() {
  const { catalog, catalogError } = useStore();
  const [params, setParams] = useSearchParams();
  if (!catalog) return <Loading error={catalogError} />;

  const type = params.get('type') || '';
  const gender = params.get('gender') || '';
  const note = params.get('note') || '';
  const brand = params.get('brand') || '';
  const q = (params.get('q') || '').toLowerCase();
  const sort = params.get('sort') || '';
  const best = params.get('best') === '1';

  const set = (key, value) => {
    const next = new URLSearchParams(params);
    value ? next.set(key, value) : next.delete(key);
    setParams(next);
  };

  const { combos } = catalog;
  let items = type === 'Combo' ? combos : type ? catalog.products.filter((p) => p.productType === type) : [...catalog.products, ...combos];
  // Unisex perfumes show under Men and Women too.
  if (gender) items = items.filter((p) => p.gender === gender || (gender !== 'Unisex' && p.gender === 'Unisex'));
  if (brand) items = items.filter((p) => p.brand === brand);
  if (best) items = items.filter((p) => p.bestSeller);
  if (note) items = items.filter((p) => notesOf(p).includes(note));
  if (q) {
    items = items.filter((p) =>
      [p.name, p.brand, p.collection, p.description, ...(p.accords || []).map((a) => a.name ?? a), ...notesOf(p)]
        .some((text) => text?.toLowerCase().includes(q)),
    );
  }
  if (sort === 'price-asc') items = [...items].sort((a, b) => minPrice(a) - minPrice(b));
  if (sort === 'price-desc') items = [...items].sort((a, b) => minPrice(b) - minPrice(a));
  if (sort === 'name') items = [...items].sort((a, b) => a.name.localeCompare(b.name));

  const brands = [...new Set(catalog.products.map((p) => p.brand).filter(Boolean))].sort();
  const genders = [...new Set([...catalog.products, ...catalog.combos].map((p) => p.gender).filter(Boolean))];
  const title = q ? `Results for “${params.get('q')}”` : note ? `With ${note}` : brand ? brand : best ? 'Best Sellers' : gender ? `${gender}'s perfumes` : type ? `${type}s` : 'All perfumes';

  return (
    <div className="container page">
      <h1>{title}</h1>
      <div className="filters">
        <select value={type} onChange={(e) => set('type', e.target.value)} aria-label="Type">
          <option value="">All types</option>
          {TYPES.map((t) => <option key={t}>{t}</option>)}
        </select>
        <select value={gender} onChange={(e) => set('gender', e.target.value)} aria-label="Gender">
          <option value="">All genders</option>
          {genders.map((g) => <option key={g}>{g}</option>)}
        </select>
        <select value={brand} onChange={(e) => set('brand', e.target.value)} aria-label="Brand">
          <option value="">All brands</option>
          {brands.map((b) => <option key={b}>{b}</option>)}
        </select>
        <select value={note} onChange={(e) => set('note', e.target.value)} aria-label="Note">
          <option value="">All notes</option>
          {allNotes(catalog.products).map((n) => <option key={n.name}>{n.name}</option>)}
        </select>
        <select value={sort} onChange={(e) => set('sort', e.target.value)} aria-label="Sort">
          <option value="">Featured</option>
          <option value="price-asc">Price: low to high</option>
          <option value="price-desc">Price: high to low</option>
          <option value="name">Name</option>
        </select>
        <span className="muted">{items.length} items</span>
      </div>
      <ProductGrid items={items} />
    </div>
  );
}
