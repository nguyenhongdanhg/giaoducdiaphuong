import { useState } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { BookOpen, LogIn } from 'lucide-react'
import { useAuth } from '../../lib/auth'

export default function AdminLogin() {
  const { signIn, session } = useAuth()
  const navigate = useNavigate()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)

  if (session) {
    navigate('/admin')
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault()
    setError(null)
    setLoading(true)
    const { error } = await signIn(email, password)
    setLoading(false)
    if (error) {
      setError(error)
    } else {
      navigate('/admin')
    }
  }

  return (
    <div className="aurora-bg min-h-screen flex items-center justify-center px-4">
      <div className="blob w-[300px] h-[300px] bg-brand-400 top-[10%] left-[10%]" />
      <div
        className="blob w-[250px] h-[250px] bg-accent-400 bottom-[10%] right-[10%]"
        style={{ animationDelay: '-8s' }}
      />

      <div className="card w-full max-w-md animate-slide-up">
        <div className="text-center mb-6">
          <div className="inline-flex items-center gap-2 text-white font-bold text-xl mb-2">
            <BookOpen className="w-6 h-6" />
            Giáo dục địa phương
          </div>
          <h1 className="text-2xl font-bold text-white">Đăng nhập quản trị</h1>
        </div>

        {error && (
          <div className="mb-4 rounded-xl bg-red-500/20 border border-red-400/30 px-4 py-3 text-red-200 text-sm">
            {error}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-sm text-white/70 mb-1.5">Email</label>
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="input"
              placeholder="email@example.com"
              autoFocus
            />
          </div>
          <div>
            <label className="block text-sm text-white/70 mb-1.5">Mật khẩu</label>
            <input
              type="password"
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="input"
              placeholder="••••••••"
            />
          </div>
          <button
            type="submit"
            disabled={loading}
            className="btn-primary w-full disabled:opacity-50"
          >
            <LogIn className="w-4 h-4" />
            {loading ? 'Đang xử lý…' : 'Đăng nhập'}
          </button>
        </form>

        <div className="mt-6 pt-6 border-t border-white/10 text-center">
          <Link to="/" className="text-sm text-white/50 hover:text-white transition">
            ← Quay lại trang chủ
          </Link>
        </div>
      </div>
    </div>
  )
}
