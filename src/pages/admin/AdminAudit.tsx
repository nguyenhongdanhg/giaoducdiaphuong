import { useEffect, useState } from 'react'
import { supabase } from '../../lib/supabase'
import type { AuditLogEntry } from '../../lib/types'

export default function AdminAudit() {
  const [logs, setLogs] = useState<AuditLogEntry[]>([])
  const [loading, setLoading] = useState(true)
  const [page, setPage] = useState(0)
  const pageSize = 50

  useEffect(() => {
    fetchLogs()
  }, [page])

  async function fetchLogs() {
    const { data } = await supabase
      .from('audit_log')
      .select('id, action, entity, entity_id, detail, created_at, profiles(full_name)')
      .order('created_at', { ascending: false })
      .range(page * pageSize, (page + 1) * pageSize - 1)
    setLogs(data as AuditLogEntry[])
    setLoading(false)
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-gray-900">Lịch sử thao tác</h1>
        <p className="text-gray-500 text-sm mt-1">Nhật ký các thao tác trong hệ thống.</p>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-hidden">
        {loading ? (
          <div className="p-8 text-center text-gray-400">Đang tải…</div>
        ) : logs.length === 0 ? (
          <div className="p-8 text-center text-gray-400">Chưa có thao tác nào.</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-gray-50 text-left text-gray-500">
                <tr>
                  <th className="px-4 py-3 font-medium">Thời gian</th>
                  <th className="px-4 py-3 font-medium">Người</th>
                  <th className="px-4 py-3 font-medium">Hành động</th>
                  <th className="px-4 py-3 font-medium">Đối tượng</th>
                  <th className="px-4 py-3 font-medium">Chi tiết</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {logs.map((log) => (
                  <tr key={log.id} className="hover:bg-gray-50">
                    <td className="px-4 py-3 text-gray-400 text-xs whitespace-nowrap">
                      {new Date(log.created_at).toLocaleString('vi-VN')}
                    </td>
                    <td className="px-4 py-3 text-gray-700">
                      {Array.isArray(log.profiles) ? log.profiles[0]?.full_name : log.profiles?.full_name || '—'}
                    </td>
                    <td className="px-4 py-3 text-gray-700 font-medium">
                      {log.action}
                    </td>
                    <td className="px-4 py-3 text-gray-500 text-xs">
                      {log.entity}
                      {log.entity_id ? ` #${log.entity_id.slice(0, 8)}` : ''}
                    </td>
                    <td className="px-4 py-3 text-gray-500 text-xs">
                      {log.detail || '—'}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <div className="flex items-center justify-between">
        <button
          onClick={() => setPage(Math.max(0, page - 1))}
          disabled={page === 0}
          className="px-4 py-2 rounded-lg border border-gray-200 text-sm text-gray-600 hover:bg-gray-50 transition disabled:opacity-30"
        >
          ← Trang trước
        </button>
        <span className="text-sm text-gray-400">Trang {page + 1}</span>
        <button
          onClick={() => setPage(page + 1)}
          disabled={logs.length < pageSize}
          className="px-4 py-2 rounded-lg border border-gray-200 text-sm text-gray-600 hover:bg-gray-50 transition disabled:opacity-30"
        >
          Trang sau →
        </button>
      </div>
    </div>
  )
}
