// Adds guest lines into the account's lines (quantities summed, capped at 99).
export function mergeCart(account, guest) {
  const lines = account.map((l) => ({ ...l }));
  for (const g of guest) {
    const line = lines.find((l) => l.variant_id === g.variant_id);
    if (line) line.quantity = Math.min(99, line.quantity + g.quantity);
    else lines.push({ ...g });
  }
  return lines.slice(0, 100);
}

