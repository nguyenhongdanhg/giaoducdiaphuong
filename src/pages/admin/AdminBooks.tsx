import { useEffect, useState } from 'react'
import { Plus, Pencil, Trash2, X } from 'lucide-react'
import { supabase } from '../../lib/supabase'
import type { Book, Grade, Topic, BookStatus, SourceType } from '../../lib/types'
import { STATUS_LABELS } from '../../lib/types'

export default function AdminBooks() {
  const [books, setBooks] = useState<Book[]>([])
  const [grades, setGrades] = useState<Grade[]>([])
  const [topics, setTopics] = useState<Topic[]>([])
  const [loading, setLoading] = useState(true)
  const [filterStatus, setFilterStatus] = useState<string>('')
  const [filterGrade, setFilterGrade] = useState<string>('')
  const [editing, setEditing] = useState<Book | null>(null)
  const [showForm, setShowForm] = useState(false)

  useEffect(() => {
    fetchBooks()
    Promise.all([
      supabase.from('grades').select('*').order('id'),
      supabase.from('topics').select('*').order('title'),
    ]).then(([gRes, tRes]) => {
      setGrades(gRes.data as Grade[])
      setTopics(tRes.data as Topic[])
    })
  }, [])

  async function fetchBooks() {
    let query = supabase
      .from('books')
      .select('*, grades(*)')
      .order('updated_at', { ascending: false })
    if (filterStatus) query = query.eq('status', filterStatus)
    if (filterGrade) query = query.eq('grade_id', parseInt(filterGrade))
    const { data } = await query
    setBooks(data as Book[])
    setLoading(false)
  }

  useEffect(() => {
    fetchBooks()
  }, [filterStatus, filterGrade])

  async function changeStatus(book: Book, status: BookStatus) {
    await supabase.from('books').update({ status }).eq('id', book.id)
    await supabase.from('audit_log').insert({
      action: 'doi_trang_thai',
      entity: 'book',
      entity_id: book.id,
      detail: `${book.title} → ${STATUS_LABELS[status]}`,
    })
    fetchBooks()
  }

  async function deleteBook(book: Book) {
    if (!confirm(`Xoá sách "${book.title}"? Hành động này không thể hoàn tác.`)) return
    await supabase.from('books').delete().eq('id', book.id)
    await supabase.from('audit_log').insert({
      action: 'xoa',
      entity: 'book',
      entity_id: book.id,
      detail: book.title,
    })
    fetchBooks()
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Học liệu</h1>
          <p className="text-gray-500 text-sm mt-1">Quản lý sách và tài liệu giáo dục.</p>
        </div>
        <button
          onClick={() => { setEditing(null); setShowForm(true) }}
          className="btn-dark"
        >
          <Plus className="w-4 h-4" /> Thêm sách
        </button>
      </div>

      <div className="flex flex-wrap gap-3">
        <select
          value={filterStatus}
          onChange={(e) => setFilterStatus(e.target.value)}
          className="px-3 py-2 rounded-lg border border-gray-200 text-sm bg-white"
        >
          <option value="">Tất cả trạng thái</option>
          {Object.entries(STATUS_LABELS).map(([val, label]) => (
            <option key={val} value={val}>{label}</option>
          ))}
        </select>
        <select
          value={filterGrade}
          onChange={(e) => setFilterGrade(e.target.value)}
          className="px-3 py-2 rounded-lg border border-gray-200 text-sm bg-white"
        >
          <option value="">Tất cả lớp</option>
          {grades.map((g) => (
            <option key={g.id} value={g.id}>{g.name}</option>
          ))}
        </select>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-hidden">
        {loading ? (
          <div className="p-8 text-center text-gray-400">Đang tải…</div>
        ) : books.length === 0 ? (
          <div className="p-8 text-center text-gray-400">Chưa có sách nào.</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-gray-50 text-left text-gray-500">
                <tr>
                  <th className="px-4 py-3 font-medium">Tên sách</th>
                  <th className="px-4 py-3 font-medium">Lớp</th>
                  <th className="px-4 py-3 font-medium">Loại</th>
                  <th className="px-4 py-3 font-medium">Trạng thái</th>
                  <th className="px-4 py-3 font-medium text-right">Thao tác</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {books.map((book) => (
                  <tr key={book.id} className="hover:bg-gray-50">
                    <td className="px-4 py-3">
                      <div className="font-medium text-gray-900">{book.title}</div>
                      {book.description && (
                        <div className="text-xs text-gray-400 line-clamp-1">{book.description}</div>
                      )}
                    </td>
                    <td className="px-4 py-3 text-gray-600">
                      {book.grade_id ? `Lớp ${book.grade_id}` : '—'}
                    </td>
                    <td className="px-4 py-3 text-gray-600">
                      {book.source_type === 'nguon' ? 'Nguồn' : 'Hợp nhất'}
                    </td>
                    <td className="px-4 py-3">
                      <select
                        value={book.status}
                        onChange={(e) => changeStatus(book, e.target.value as BookStatus)}
                        className={`text-xs px-2 py-1 rounded-full border-0 cursor-pointer font-medium ${
                          book.status === 'da_xuat_ban' ? 'bg-blue-100 text-blue-700' :
                          book.status === 'da_duyet' ? 'bg-green-100 text-green-700' :
                          book.status === 'cho_duyet' ? 'bg-yellow-100 text-yellow-700' :
                          'bg-gray-100 text-gray-600'
                        }`
                        }
                      >
                        {Object.entries(STATUS_LABELS).map(([val, label]) => (
                          <option key={val} value={val}>{label}</option>
                        ))}
                      </select>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <div className="inline-flex gap-1">
                        <button
                          onClick={() => { setEditing(book); setShowForm(true) }}
                          className="p-1.5 rounded-lg hover:bg-gray-100 transition text-gray-500"
                          title="Sửa"
                        >
                          <Pencil className="w-4 h-4" />
                        </button>
                        <button
                          onClick={() => deleteBook(book)}
                          className="p-1.5 rounded-lg hover:bg-red-50 transition text-red-500"
                          title="Xoá"
                        >
                          <Trash2 className="w-4 h-4" />
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {showForm && (
        <BookForm
          book={editing}
          grades={grades}
          topics={topics}
          onClose={() => setShowForm(false)}
          onSaved={() => { setShowForm(false); fetchBooks() }}
        />
      )}
    </div>
  )
}

function BookForm({
  book, grades, topics, onClose, onSaved,
}: {
  book: Book | null
  grades: Grade[]
  topics: Topic[]
  onClose: () => void
  onSaved: () => void
}) {
  const [title, setTitle] = useState(book?.title || '')
  const [sourceType, setSourceType] = useState<SourceType>(book?.source_type || 'hop_nhat')
  const [sourceRef, setSourceRef] = useState(book?.source_ref || '')
  const [gradeId, setGradeId] = useState<string>(book?.grade_id ? String(book.grade_id) : '')
  const [topicId, setTopicId] = useState<string>(book?.topic_id || '')
  const [description, setDescription] = useState(book?.description || '')
  const [coverImage, setCoverImage] = useState(book?.cover_image || '')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)

  async function handleSave(e: React.FormEvent) {
    e.preventDefault()
    if (!title.trim()) { setError('Tên sách không được để trống.'); return }
    setSaving(true)
    setError(null)

    const payload = {
      title: title.trim(),
      source_type: sourceType,
      source_ref: sourceRef.trim() || null,
      grade_id: gradeId ? parseInt(gradeId) : null,
      topic_id: topicId || null,
      description: description.trim() || null,
      cover_image: coverImage.trim() || null,
    }

    if (book) {
      await supabase.from('books').update(payload).eq('id', book.id)
      await supabase.from('audit_log').insert({
        action: 'sua', entity: 'book', entity_id: book.id, detail: book.title,
      })
    } else {
      const { data } = await supabase.from('books').insert({ ...payload, status: 'nhap' as BookStatus }).select('id').single()
      if (data) {
        await supabase.from('audit_log').insert({
          action: 'tao', entity: 'book', entity_id: data.id, detail: title,
        })
      }
    }

    setSaving(false)
    onSaved()
  }

  return (
    <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div className="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
        <div className="flex items-center justify-between p-5 border-b border-gray-100">
          <h2 className="text-lg font-bold text-gray-900">
            {book ? 'Sửa sách' : 'Thêm sách mới'}
          </h2>
          <button onClick={onClose} className="p-1.5 rounded-lg hover:bg-gray-100 transition">
            <X className="w-5 h-5 text-gray-500" />
          </button>
        </div>

        <form onSubmit={handleSave} className="p-5 space-y-4">
          {error && (
            <div className="rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-red-600 text-sm">
              {error}
            </div>
          )}

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Tên sách *</label>
            <input
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              className="input-dark"
              required
            />
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Loại nguồn</label>
              <select
                value={sourceType}
                onChange={(e) => setSourceType(e.target.value as SourceType)}
                className="input-dark"
              >
                <option value="hop_nhat">Hợp nhất</option>
                <option value="nguon">Tài liệu nguồn</option>
              </select>
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Lớp</label>
              <select
                value={gradeId}
                onChange={(e) => setGradeId(e.target.value)}
                className="input-dark"
              >
                <option value="">—</option>
                {grades.map((g) => (
                  <option key={g.id} value={g.id}>{g.name}</option>
                ))}
              </select>
            </div>
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Chủ đề</label>
            <select
              value={topicId}
              onChange={(e) => setTopicId(e.target.value)}
              className="input-dark"
            >
              <option value="">—</option>
              {topics.map((t) => (
                <option key={t.id} value={t.id}>{t.title}</option>
              ))}
            </select>
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Nguồn đối chiếu</label>
            <input
              value={sourceRef}
              onChange={(e) => setSourceRef(e.target.value)}
              className="input-dark"
              placeholder="Sách / phiên bản / trang nguồn"
            />
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Mô tả</label>
            <textarea
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              className="input-dark"
              rows={3}
            />
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">URL ảnh bìa</label>
            <input
              value={coverImage}
              onChange={(e) => setCoverImage(e.target.value)}
              className="input-dark"
              placeholder="https://…"
            />
          </div>

          <div className="flex justify-end gap-3 pt-2">
            <button type="button" onClick={onClose} className="px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-100 transition">
              Huỷ
            </button>
            <button type="submit" disabled={saving} className="btn-dark disabled:opacity-50">
              {saving ? 'Đang lưu…' : 'Lưu'}
            </button>
          </div>
        </form>
      </div>
    </div>
  )
}
