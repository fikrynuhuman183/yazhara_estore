// A perfume's notes (top, heart, base) as one list without repeats.
export const notesOf = (product) =>
  [...new Set([...(product.notes?.opening || []), ...(product.notes?.heart || []), ...(product.notes?.base || [])])];

// Every note used across the products, with how many perfumes have it, A to Z.
export function allNotes(products) {
  const counts = new Map();
  for (const product of products) {
    for (const note of notesOf(product)) counts.set(note, (counts.get(note) || 0) + 1);
  }
  return [...counts].map(([name, count]) => ({ name, count })).sort((a, b) => a.name.localeCompare(b.name));
}
