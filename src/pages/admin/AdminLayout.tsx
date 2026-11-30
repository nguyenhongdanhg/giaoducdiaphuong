import { Outlet, NavLink, useNavigate, Link } from 'react-router-dom'
import { useAuth } from '../../lib/auth'
import { ROLE_LABELS } from '../../lib/types'
import {
  LayoutDashboard, BookCopy, FileEdit, HelpCircle, MapPin,
  Home, Users, ScrollText, LogOut, ExternalLink, BookOpen,
} from 'lucide-react'
import { useState } from 'react'
import type { LucideIcon } from 'lucide-react'

interface NavItem {
  to: string
  label: string
  icon: LucideIcon
  end?: boolean
}

const navGroups = [
  {
    label: 'Tổng quan',
    items: [
      { to: '/admin', label: 'Tổng quan', icon: LayoutDashboard, end: true },
    ] as NavItem[],
  },
  {
    label: 'Quản lý nội dung',
    items: [
      { to: '/admin/books', label: 'Học liệu', icon: BookCopy },
      { to: '/admin/pages', label: 'Soạn bài & trang', icon: FileEdit },
    ],
  },
  {
    label: 'Khám phá và bản đồ',
    items: [
      { to: '/admin/places', label: 'Địa danh', icon: MapPin },
    ],
  },
  {
    label: 'Học tập',
    items: [
      { to: '/admin/questions', label: 'Ngân hàng câu hỏi', icon: HelpCircle },
    ],
  },
  {
    label: 'Giao diện website',
    items: [
      { to: '/admin/home', label: 'Nội dung trang chủ', icon: Home },
    ],
  },
  {
    label: 'Cài đặt hệ thống',
    items: [
      { to: '/admin/users', label: 'Tài khoản & quyền', icon: Users },
      { to: '/admin/audit', label: 'Lịch sử thao tác', icon: ScrollText },
    ],
  },
]

export default function AdminLayout() {
  const { profile, signOut } = useAuth()
  const navigate = useNavigate()
  const [sidebarOpen, setSidebarOpen] = useState(true)

  const isAdmin = profile?.role === 'admin'

  async function handleSignOut() {
    await signOut()
    navigate('/admin/login')
  }

  return (
    <div className="min-h-screen bg-gray-50 flex">
      <aside
        className={`${
          sidebarOpen ? 'w-64' : 'w-0 lg:w-16'
        } bg-gray-900 text-white shrink-0 overflow-hidden transition-all duration-200 flex flex-col`}
      >
        <div className="p-4 flex items-center gap-2 border-b border-gray-700">
          <BookOpen className="w-6 h-6 shrink-0" />
          {sidebarOpen && <span className="font-bold truncate">Quản trị GDĐP</span>}
        </div>

        <nav className="flex-1 overflow-y-auto py-2">
          {navGroups.map((group) => {
            const filteredItems = group.items.filter(() => {
              if (group.label === 'Cài đặt hệ thống' && !isAdmin) return false
              if (group.label === 'Giao diện website' && !isAdmin) return false
              return true
            })
            if (filteredItems.length === 0) return null

            return (
              <div key={group.label} className="mb-3">
                {sidebarOpen && (
                  <div className="px-4 py-1.5 text-xs font-semibold text-gray-400 uppercase tracking-wide">
                    {group.label}
                  </div>
                )}
                {filteredItems.map(({ to, label, icon: Icon, end }) => (
                  <NavLink
                    key={to}
                    to={to}
                    end={end}
                    className={({ isActive }) =>
                      `flex items-center gap-3 px-4 py-2.5 text-sm font-medium transition ${
                        isActive
                          ? 'bg-brand-600 text-white'
                          : 'text-gray-300 hover:bg-gray-800'
                      }`
                    }
                  >
                    <Icon className="w-5 h-5 shrink-0" />
                    {sidebarOpen && <span>{label}</span>}
                  </NavLink>
                ))}
              </div>
            )
          })}
        </nav>
      </aside>

      <div className="flex-1 flex flex-col min-w-0">
        <header className="bg-white border-b border-gray-200 px-4 h-14 flex items-center justify-between shrink-0">
          <button
            onClick={() => setSidebarOpen(!sidebarOpen)}
            className="p-2 rounded-lg hover:bg-gray-100 transition text-gray-600"
            aria-label="Toggle sidebar"
          >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <path d="M3 12h18M3 6h18M3 18h18" />
            </svg>
          </button>
          <div className="flex items-center gap-3">
            <span className="text-sm text-gray-500">
              {profile?.full_name} ({ROLE_LABELS[profile?.role ?? 'bien_tap']})
            </span>
            <Link
              to="/"
              className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 transition"
            >
              <ExternalLink className="w-4 h-4" /> Xem site
            </Link>
            <button
              onClick={handleSignOut}
              className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm text-red-600 hover:bg-red-50 transition"
            >
              <LogOut className="w-4 h-4" /> Thoát
            </button>
          </div>
        </header>

        <main className="flex-1 overflow-y-auto p-6 scrollbar-light">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
