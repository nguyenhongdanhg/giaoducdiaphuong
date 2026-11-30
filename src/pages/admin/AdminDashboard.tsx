import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { BookCopy, CheckCircle, Clock, FileText, FileEdit, HelpCircle, Image, MapPin, Users } from 'lucide-react'
import { supabase } from '../../lib/supabase'
import type { Book, AuditLogEntry } from '../../lib/types'
import { STATUS_LABELS } from '../../lib/types'

interface Stats {
  books: number
  published: number
  pending: number
  pages: number
  questions: number
  media: number
  places: number
  users: number
}

export default function AdminDashboard() {
  const [stats, setStats] = useState<Stats | null>(null)
  const [recentBooks, setRecentBooks] = useState<Book[]>([])
  const [pendingBooks, setPendingBooks] = useState<Book[]>([])
  const [recentActions, setRecentActions] = useState<AuditLogEntry[]>([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    Promise.all([
      supabase.from('books').select('id', { count: 'exact', head: true }),
      supabase.from('books').select('id', { count: 'exact', head: true }).eq('status', 'da_xuat_ban'),
      supabase.from('books').select('id', { count: 'exact', head: true }).eq('status', 'cho_duyet'),
      supabase.from('pages').select('id', { count: 'exact', head: true }),
      supabase.from('questions').select('id', { count: 'exact', head: true }),
      supabase.from('media').select('id', { count: 'exact', head: true }),
      supabase.from('places').select('id', { count: 'exact', head: true }),
      supabase.from('profiles').select('id', { count: 'exact', head: true }),
      supabase
        .from('books')
        .select('id, title, grade_id, status, updated_at')
        .order('updated_at', { ascending: false })
        .limit(6),
      supabase
        .from('books')
        .select('id, title, grade_id, status')
        .eq('status', 'cho_duyet')
        .limit(10),
      supabase
        .from('audit_log')
        .select('id, action, entity, entity_id, detail, created_at, profiles(full_name)')
        .order('created_at', { ascending: false })
        .limit(10),
    ]).then((results) => {
      const counts = results.slice(0, 8).map((r) => r.count || 0)
      setStats({
        books: counts[0],
        published: counts[1],
        pending: counts[2],
        pages: counts[3],
        questions: counts[4],
        media: counts[5],
        places: counts[6],
        users: counts[7],
      })
      setRecentBooks(results[8].data as Book[])
      setPendingBooks(results[9].data as Book[])
      setRecentActions(results[10].data as AuditLogEntry[])
      setLoading(false)
    })
  }, [])

  const statCards = [
    { icon: BookCopy, label: 'Sách', value: stats?.books ?? 0, color: 'text-blue-600 bg-blue-50' },
    { icon: CheckCircle, label: 'Đã xuất bản', value: stats?.published ?? 0, color: 'text-green-600 bg-green-50' },
    { icon: Clock, label: 'Chờ duyệt', value: stats?.pending ?? 0, color: 'text-yellow-600 bg-yellow-50' },
    { icon: FileText, label: 'Trang sách', value: stats?.pages ?? 0, color: 'text-gray-600 bg-gray-50' },
    { icon: HelpCircle, label: 'Câu hỏi', value: stats?.questions ?? 0, color: 'text-purple-600 bg-purple-50' },
    { icon: Image, label: 'Media', value: stats?.media ?? 0, color: 'text-orange-600 bg-orange-50' },
    { icon: MapPin, label: 'Địa điểm', value: stats?.places ?? 0, color: 'text-red-600 bg-red-50' },
    { icon: Users, label: 'Người dùng', value: stats?.users ?? 0, color: 'text-indigo-600 bg-indigo-50' },
  ]

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-gray-900">Tổng quan quản trị</h1>
        <p className="text-gray-500 text-sm mt-1">
          Quản lý nội dung, học liệu, giao diện và hệ thống.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <Link to="/admin/books" className="bg-white rounded-xl border border-gray-200 p-5 hover:shadow-md transition">
          <BookCopy className="w-8 h-8 text-blue-600 mb-2" />
          <h2 className="font-bold text-gray-900">Mở sách để chỉnh sửa</h2>
          <p className="text-sm text-gray-500 mt-1">Tìm theo lớp và trạng thái, vào mục lục sách.</p>
        </Link>
        <Link to="/admin/pages" className="bg-white rounded-xl border border-gray-200 p-5 hover:shadow-md transition">
          <FileEdit className="w-8 h-8 text-green-600 mb-2" />
          <h2 className="font-bold text-gray-900">Soạn bài & bố cục</h2>
          <p className="text-sm text-gray-500 mt-1">Soạn nội dung trang, xem trước và lưu.</p>
        </Link>
        <Link to="/admin/questions" className="bg-white rounded-xl border border-gray-200 p-5 hover:shadow-md transition">
          <HelpCircle className="w-8 h-8 text-purple-600 mb-2" />
          <h2 className="font-bold text-gray-900">Ngân hàng câu hỏi</h2>
          <p className="text-sm text-gray-500 mt-1">Quản lý câu hỏi luyện tập.</p>
        </Link>
      </div>

      <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
        {statCards.map(({ icon: Icon, label, value, color }) => (
          <div key={label} className="bg-white rounded-xl border border-gray-200 p-4">
            <div className={`w-10 h-10 rounded-lg flex items-center justify-center mb-2 ${color}`}>
              <Icon className="w-5 h-5" />
            </div>
            <div className="text-2xl font-bold text-gray-900">
              {loading ? '—' : value}
            </div>
            <div className="text-xs text-gray-500">{label}</div>
          </div>
        ))}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div className="bg-white rounded-xl border border-gray-200 p-5">
          <h2 className="font-bold text-gray-900 mb-4">Sách cập nhật gần đây</h2>
          {recentBooks.length === 0 ? (
            <p className="text-gray-400 text-sm">Chưa có sách nào.</p>
          ) : (
            <div className="space-y-2">
              {recentBooks.map((book) => (
                <Link
                  key={book.id}
                  to="/admin/pages"
                  className="flex items-center justify-between p-3 rounded-lg hover:bg-gray-50 transition"
                >
                  <div>
                    <div className="font-medium text-gray-900 text-sm">{book.title}</div>
                    <div className="text-xs text-gray-400">
                      {book.grade_id ? `Lớp ${book.grade_id}` : '—'}
                    </div>
                  </div>
                  <span className={`badge badge-${book.status} !text-gray-700`}>
                    {STATUS_LABELS[book.status]}
                  </span>
                </Link>
              ))}
            </div>
          )}
        </div>

        <div className="bg-white rounded-xl border border-gray-200 p-5">
          <h2 className="font-bold text-gray-900 mb-4">Sách chờ duyệt</h2>
          {pendingBooks.length === 0 ? (
            <p className="text-green-600 text-sm flex items-center gap-1">
              <CheckCircle className="w-4 h-4" /> Không có gì chờ duyệt
            </p>
          ) : (
            <div className="space-y-2">
              {pendingBooks.map((book) => (
                <Link
                  key={book.id}
                  to="/admin/books"
                  className="flex items-center justify-between p-3 rounded-lg hover:bg-gray-50 transition"
                >
                  <div className="font-medium text-gray-900 text-sm">{book.title}</div>
                  <span className="text-xs text-gray-400">
                    {book.grade_id ? `Lớp ${book.grade_id}` : '—'}
                  </span>
                </Link>
              ))}
            </div>
          )}
        </div>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 p-5">
        <h2 className="font-bold text-gray-900 mb-4">Thao tác gần đây</h2>
        {recentActions.length === 0 ? (
          <p className="text-gray-400 text-sm">Chưa có thao tác nào.</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-left text-gray-400 border-b border-gray-100">
                  <th className="py-2 pr-4 font-medium">Thời gian</th>
                  <th className="py-2 pr-4 font-medium">Người</th>
                  <th className="py-2 pr-4 font-medium">Hành động</th>
                  <th className="py-2 pr-4 font-medium">Đối tượng</th>
                </tr>
              </thead>
              <tbody>
                {recentActions.map((log) => (
                  <tr key={log.id} className="border-b border-gray-50">
                    <td className="py-2 pr-4 text-gray-400 text-xs">
                      {new Date(log.created_at).toLocaleString('vi-VN')}
                    </td>
                    <td className="py-2 pr-4 text-gray-700">
                      {Array.isArray(log.profiles) ? log.profiles[0]?.full_name : log.profiles?.full_name || '—'}
                    </td>
                    <td className="py-2 pr-4 text-gray-700">{log.action}</td>
                    <td className="py-2 pr-4 text-gray-400">
                      {log.entity}
                      {log.entity_id ? `#${log.entity_id.slice(0, 8)}` : ''}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  )
}
