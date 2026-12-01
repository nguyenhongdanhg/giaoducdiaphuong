import { Link, useLocation } from 'react-router-dom'
import { BookOpen, Map as MapIcon, HelpCircle, Library as LibraryIcon, LogIn, LogOut, Settings, Wrench } from 'lucide-react'
import { useAuth } from '../lib/auth'
import { useState } from 'react'

export default function Header() {
  const { profile, signOut } = useAuth()
  const location = useLocation()
  const [menuOpen, setMenuOpen] = useState(false)

  const navItems = [
    { to: '/', label: 'Trang chủ', icon: BookOpen },
    { to: '/thu-vien', label: 'Thư viện', icon: LibraryIcon },
    { to: '/ban-do', label: 'Bản đồ', icon: MapIcon },
    { to: '/hoc-tap', label: 'Học tập', icon: HelpCircle },
    { to: '/tien-ich', label: 'Tiện ích', icon: Wrench },
  ]

  const isActive = (path: string) => {
    if (path === '/') return location.pathname === '/'
    return location.pathname.startsWith(path)
  }

  return (
    <header className="sticky top-0 z-50 backdrop-blur-md bg-white/5 border-b border-white/10">
      <div className="max-w-7xl mx-auto px-4 sm:px-6">
        <div className="flex items-center justify-between h-16">
          <Link to="/" className="flex items-center gap-2 text-white font-bold text-lg shrink-0">
            <span className="text-2xl">📖</span>
            <span className="hidden sm:inline">Giáo dục địa phương</span>
          </Link>

          {/* Desktop nav */}
          <nav className="hidden md:flex items-center gap-1">
            {navItems.map(({ to, label, icon: Icon }) => (
              <Link
                key={to}
                to={to}
                className={`flex items-center gap-2 px-4 py-2 rounded-lg font-medium transition-all ${
                  isActive(to)
                    ? 'bg-white/15 text-white'
                    : 'text-white/70 hover:text-white hover:bg-white/10'
                }`}
              >
                <Icon className="w-4 h-4" />
                {label}
              </Link>
            ))}
          </nav>

          {/* Auth buttons */}
          <div className="flex items-center gap-2">
            {profile ? (
              <>
                <Link
                  to="/admin"
                  className="hidden md:flex items-center gap-2 px-4 py-2 rounded-lg text-white/70 hover:text-white hover:bg-white/10 font-medium transition"
                >
                  <Settings className="w-4 h-4" />
                  Quản trị
                </Link>
                <button
                  onClick={() => signOut()}
                  className="btn-secondary btn-sm"
                  title="Đăng xuất"
                >
                  <LogOut className="w-4 h-4" />
                  <span className="hidden sm:inline">Thoát</span>
                </button>
              </>
            ) : (
              <Link to="/admin/login" className="btn-primary btn-sm">
                <LogIn className="w-4 h-4" />
                Đăng nhập
              </Link>
            )}
            {/* Mobile menu toggle */}
            <button
              onClick={() => setMenuOpen(!menuOpen)}
              className="md:hidden text-white p-2"
              aria-label="Menu"
            >
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                {menuOpen ? (
                  <path d="M18 6L6 18M6 6l12 12" />
                ) : (
                  <path d="M3 12h18M3 6h18M3 18h18" />
                )}
              </svg>
            </button>
          </div>
        </div>

        {/* Mobile nav */}
        {menuOpen && (
          <nav className="md:hidden pb-4 flex flex-col gap-1">
            {navItems.map(({ to, label, icon: Icon }) => (
              <Link
                key={to}
                to={to}
                onClick={() => setMenuOpen(false)}
                className={`flex items-center gap-3 px-4 py-3 rounded-lg font-medium transition ${
                  isActive(to) ? 'bg-white/15 text-white' : 'text-white/70 hover:bg-white/10'
                }`}
              >
                <Icon className="w-5 h-5" />
                {label}
              </Link>
            ))}
            {profile && (
              <Link
                to="/admin"
                onClick={() => setMenuOpen(false)}
                className="flex items-center gap-3 px-4 py-3 rounded-lg text-white/70 hover:bg-white/10 font-medium"
              >
                <Settings className="w-5 h-5" />
                Quản trị
              </Link>
            )}
          </nav>
        )}
      </div>
    </header>
  )
}
