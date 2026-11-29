import { Link } from 'react-router-dom';
import { useStore } from '../store.jsx';
import { Loading } from '../components.jsx';
import { allNotes } from '../notes.js';

export default function Notes() {
  const { catalog, catalogError } = useStore();
  if (!catalog) return <Loading error={catalogError} />;
  return (
    <div className="container page">
      <h1>Shop by notes</h1>
      <div className="notes notes--large">
        {allNotes(catalog.products).map((n) => (
          <Link key={n.name} to={`/shop?note=${encodeURIComponent(n.name)}`} className="note">
            <span className="note__letter">{n.name[0]}</span>
            <span>{n.name}</span>
            <small className="muted">{n.count} {n.count === 1 ? 'perfume' : 'perfumes'}</small>
          </Link>
        ))}
      </div>
    </div>
  );
}
