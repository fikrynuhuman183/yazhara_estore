import { useStore } from '../store.jsx';
import { Loading, ProductGrid } from '../components.jsx';

export default function Wishlist() {
  const { catalog, catalogError, wishlist } = useStore();
  if (!catalog) return <Loading error={catalogError} />;
  const items = [...catalog.products, ...catalog.combos].filter((p) => wishlist.includes(p.id));
  return (
    <div className="container page">
      <h1>Wishlist</h1>
      <ProductGrid items={items} />
    </div>
  );
}
