import { Link } from 'react-router';

export default function Navbar() {
  return (
    <nav className="navbar">
      <Link to="/" className="merek">
        TiketWar
      </Link>
    </nav>
  );
}