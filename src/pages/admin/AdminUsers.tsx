import { useEffect, useState } from 'react'
import { useAuth } from '../../lib/auth'
import { supabase } from '../../lib/supabase'
import type { Profile, UserRole } from '../../lib/types'
import { ROLE_LABELS } from '../../lib/types'

export default function AdminUsers() {
  const { profile: currentUser } = useAuth()
  const [users, setUsers] = useState<Profile[]>([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    fetchUsers()
  }, [])

  async function fetchUsers() {
    const { data } = await supabase
      .from('profiles')
      .select('id, full_name, role, created_at')
      .order('created_at')
    setUsers(data as Profile[])
    setLoading(false)
  }

  async function changeRole(user: Profile, role: UserRole) {
    await supabase.from('profiles').update({ role }).eq('id', user.id)
    await supabase.from('audit_log').insert({
      action: 'doi_vai_tro',
      entity: 'user',
      entity_id: user.id,
      detail: `${user.full_name} → ${ROLE_LABELS[role]}`,
    })
    fetchUsers()
  }

  if (currentUser?.role !== 'admin') {
    return (
      <div className="text-center text-gray-400 py-12">
        Chỉ quản trị viên mới được phép truy cập trang này.
      </div>
    )
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-gray-900">Tài khoản & quyền</h1>
        <p className="text-gray-500 text-sm mt-1">Quản lý vai trò người dùng trong hệ thống.</p>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-hidden">
        {loading ? (
          <div className="p-8 text-center text-gray-400">Đang tải…</div>
        ) : users.length === 0 ? (
          <div className="p-8 text-center text-gray-400">Chưa có người dùng nào.</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-gray-50 text-left text-gray-500">
                <tr>
                  <th className="px-4 py-3 font-medium">Tên</th>
                  <th className="px-4 py-3 font-medium">ID</th>
                  <th className="px-4 py-3 font-medium">Ngày tạo</th>
                  <th className="px-4 py-3 font-medium">Vai trò</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {users.map((user) => (
                  <tr key={user.id} className="hover:bg-gray-50">
                    <td className="px-4 py-3 font-medium text-gray-900">
                      {user.full_name || '(chưa có tên)'}
                      {user.id === currentUser?.id && (
                        <span className="ml-2 text-xs text-brand-600 font-medium">(bạn)</span>
                      )}
                    </td>
                    <td className="px-4 py-3 text-gray-400 text-xs font-mono">
                      {user.id.slice(0, 8)}…
                    </td>
                    <td className="px-4 py-3 text-gray-500 text-xs">
                      {new Date(user.created_at).toLocaleDateString('vi-VN')}
                    </td>
                    <td className="px-4 py-3">
                      <select
                        value={user.role}
                        onChange={(e) => changeRole(user, e.target.value as UserRole)}
                        disabled={user.id === currentUser?.id}
                        className="text-xs px-2 py-1 rounded-lg border border-gray-200 cursor-pointer disabled:opacity-50"
                      >
                        {Object.entries(ROLE_LABELS).map(([val, label]) => (
                          <option key={val} value={val}>{label}</option>
                        ))}
                      </select>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <div className="bg-blue-50 rounded-xl border border-blue-200 p-4 text-sm text-blue-700">
        <p className="font-medium mb-1">Tạo tài khoản mới</p>
        <p className="text-blue-600">
          Người dùng mới đăng ký qua trang đăng nhập. Sau khi đăng ký, họ sẽ có vai trò
          "Biên tập" mặc định. Bạn có thể đổi vai trò tại bảng trên.
        </p>
      </div>
    </div>
  )
}
