import { StrictMode, useEffect } from 'react';
import { createRoot } from 'react-dom/client';
import { HashRouter, Route, Routes, useLocation } from 'react-router-dom';
import { StoreProvider } from './store.jsx';
import { Footer, Header } from './components.jsx';
import Home from './pages/Home.jsx';
import Shop from './pages/Shop.jsx';
import Product from './pages/Product.jsx';
import Notes from './pages/Notes.jsx';
import Brands from './pages/Brands.jsx';
import Cart from './pages/Cart.jsx';
import Checkout from './pages/Checkout.jsx';
import Account from './pages/Account.jsx';
import Wishlist from './pages/Wishlist.jsx';
import Authenticity from './pages/Authenticity.jsx';
import './styles.css';

function PageTransition({ children }) {
  const { pathname } = useLocation();
  return <div key={pathname} className="page-enter">{children}</div>;
}

function ScrollToTop() {
  const { pathname } = useLocation();
  useEffect(() => window.scrollTo(0, 0), [pathname]);
  return null;
}

// Hash routes (#/products/<slug>) match the current site's links.
createRoot(document.getElementById('root')).render(
  <StrictMode>
    <HashRouter>
      <StoreProvider>
        <ScrollToTop />
        <Header />
        <main>
          <PageTransition>
          <Routes>
            <Route path="/" element={<Home />} />
            <Route path="/shop" element={<Shop />} />
            <Route path="/products/:slug" element={<Product />} />
            <Route path="/notes" element={<Notes />} />
            <Route path="/brands" element={<Brands />} />
            <Route path="/cart" element={<Cart />} />
            <Route path="/checkout" element={<Checkout />} />
            <Route path="/account" element={<Account />} />
            <Route path="/wishlist" element={<Wishlist />} />
            <Route path="/authenticity" element={<Authenticity />} />
            <Route path="*" element={<div className="container page"><h1>Page not found</h1></div>} />
          </Routes>
          </PageTransition>
        </main>
        <Footer />
      </StoreProvider>
    </HashRouter>
  </StrictMode>,
);
