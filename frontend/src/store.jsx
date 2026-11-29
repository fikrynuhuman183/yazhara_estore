import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { api } from './api.js';
import { mergeCart } from './cart.js';

const Store = createContext(null);
export const useStore = () => useContext(Store);

const GUEST_KEY = 'yazhara-guest';

function readGuest() {
  try {
    const saved = JSON.parse(localStorage.getItem(GUEST_KEY));
    return { cart: saved?.cart || [], wishlist: saved?.wishlist || [] };
  } catch {
    return { cart: [], wishlist: [] };
  }
}

function writeGuest(saved) {
  try {
    localStorage.setItem(GUEST_KEY, JSON.stringify(saved));
  } catch {
    // Private mode: the guest cart just won't survive a reload.
  }
}

export function StoreProvider({ children }) {
  const [catalog, setCatalog] = useState(null);
  const [catalogError, setCatalogError] = useState(null);
  const [customer, setCustomerState] = useState(undefined); // undefined while loading
  const [saved, setSaved] = useState(readGuest);

  useEffect(() => {
    api('/api/catalog').then(setCatalog).catch((e) => setCatalogError(e.message));
    api('/api/auth/session')
      .then((r) => signedIn(r.customer))
      .catch(() => setCustomerState(null));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  // Called after session check, login, register and password reset.
  const signedIn = useCallback(async (next) => {
    setCustomerState(next);
    if (!next) return;
    const guest = readGuest();
    try {
      let account = await api('/api/account/saved');
      if (guest.cart.length || guest.wishlist.length) {
        const cart = mergeCart(account.cart, guest.cart);
        const wishlist = [...new Set([...account.wishlist, ...guest.wishlist])];
        if (guest.cart.length) account = await api('/api/account/cart', { method: 'PUT', body: { cart } });
        if (guest.wishlist.length) account = await api('/api/account/wishlist', { method: 'PUT', body: { wishlist } });
        // Cleared only after the account has the items, so nothing is lost on a failed request.
        writeGuest({ cart: [], wishlist: [] });
      }
      setSaved(account);
    } catch {
      setSaved(guest);
    }
  }, []);

  const signOut = useCallback(async () => {
    await api('/api/auth/logout', { method: 'POST' });
    setCustomerState(null);
    setSaved({ cart: [], wishlist: [] });
  }, []);

  const save = useCallback(
    (key, value) => {
      setSaved((s) => {
        const next = { ...s, [key]: value };
        if (!customer) writeGuest(next);
        return next;
      });
      if (customer) {
        api(`/api/account/${key}`, { method: 'PUT', body: { [key]: value } })
          .then(setSaved)
          .catch(() => api('/api/account/saved').then(setSaved).catch(() => {}));
      }
    },
    [customer],
  );

  const setQuantity = useCallback(
    (variantId, quantity) => {
      const others = saved.cart.filter((l) => l.variant_id !== variantId);
      save('cart', quantity > 0 ? [...others, { variant_id: variantId, quantity: Math.min(99, quantity) }] : others);
    },
    [saved.cart, save],
  );

  const addToCart = useCallback(
    (variantId, quantity = 1) => {
      const line = saved.cart.find((l) => l.variant_id === variantId);
      const cart = line
        ? saved.cart.map((l) => (l === line ? { ...l, quantity: Math.min(99, l.quantity + quantity) } : l))
        : [...saved.cart, { variant_id: variantId, quantity }];
      save('cart', cart);
    },
    [saved.cart, save],
  );

  const toggleWishlist = useCallback(
    (slug) => {
      const has = saved.wishlist.includes(slug);
      save('wishlist', has ? saved.wishlist.filter((s) => s !== slug) : [...saved.wishlist, slug]);
    },
    [saved.wishlist, save],
  );

  const clearCart = useCallback(() => setSaved((s) => ({ ...s, cart: [] })), []);

  // variantId -> { item, size } across perfumes and combos.
  const variants = useMemo(() => {
    const map = new Map();
    for (const item of [...(catalog?.products || []), ...(catalog?.combos || [])]) {
      for (const size of item.sizes) map.set(size.variantId, { item, size });
    }
    return map;
  }, [catalog]);

  const cartLines = saved.cart
    .map((l) => ({ ...l, ...variants.get(l.variant_id) }))
    .filter((l) => l.item);
  const subTotal = cartLines.reduce((sum, l) => sum + l.size.price * l.quantity, 0);
  const cartCount = saved.cart.reduce((sum, l) => sum + l.quantity, 0);

  const value = {
    catalog, catalogError, customer, setCustomer: signedIn, signOut,
    cart: saved.cart, cartLines, subTotal, cartCount, addToCart, setQuantity, clearCart,
    wishlist: saved.wishlist, toggleWishlist,
  };
  return <Store.Provider value={value}>{children}</Store.Provider>;
}
