import { Routes, Route } from 'react-router-dom'
import { useAuth } from './lib/auth'
import AuroraBackground from './components/AuroraBackground'
import Header from './components/Header'
import Footer from './components/Footer'
import Home from './pages/Home'
import Library from './pages/Library'
import BookReader from './pages/BookReader'
import PlacesMap from './pages/PlacesMap'
import Practice from './pages/Practice'
import Utilities from './pages/Utilities'
import AdminLogin from './pages/admin/AdminLogin'
import AdminLayout from './pages/admin/AdminLayout'
import AdminDashboard from './pages/admin/AdminDashboard'
import AdminBooks from './pages/admin/AdminBooks'
import AdminPages from './pages/admin/AdminPages'
import AdminQuestions from './pages/admin/AdminQuestions'
import AdminPlaces from './pages/admin/AdminPlaces'
import AdminHome from './pages/admin/AdminHome'
import AdminUsers from './pages/admin/AdminUsers'
import AdminAudit from './pages/admin/AdminAudit'
import ProtectedRoute from './components/ProtectedRoute'

export default function App() {
  const { loading } = useAuth()

  if (loading) {
    return (
      <div className="aurora-bg min-h-screen flex items-center justify-center">
        <div className="text-white/70 text-lg animate-pulse">Đang tải…</div>
      </div>
    )
  }

  return (
    <>
      <AuroraBackground />
      <Routes>
        {/* Admin routes */}
        <Route path="/admin/login" element={<AdminLogin />} />
        <Route
          path="/admin"
          element={
            <ProtectedRoute>
              <AdminLayout />
            </ProtectedRoute>
          }
        >
          <Route index element={<AdminDashboard />} />
          <Route path="books" element={<AdminBooks />} />
          <Route path="pages" element={<AdminPages />} />
          <Route path="questions" element={<AdminQuestions />} />
          <Route path="places" element={<AdminPlaces />} />
          <Route path="home" element={<AdminHome />} />
          <Route path="users" element={<AdminUsers />} />
          <Route path="audit" element={<AdminAudit />} />
        </Route>

        {/* Public routes */}
        <Route
          path="*"
          element={
            <div className="relative min-h-screen flex flex-col">
              <Header />
              <main className="flex-1">
                <Routes>
                  <Route path="/" element={<Home />} />
                  <Route path="/thu-vien" element={<Library />} />
                  <Route path="/doc/:bookId" element={<BookReader />} />
                  <Route path="/ban-do" element={<PlacesMap />} />
                  <Route path="/hoc-tap" element={<Practice />} />
                  <Route path="/tien-ich" element={<Utilities />} />
                </Routes>
              </main>
              <Footer />
            </div>
          }
        />
      </Routes>
    </>
  )
}
