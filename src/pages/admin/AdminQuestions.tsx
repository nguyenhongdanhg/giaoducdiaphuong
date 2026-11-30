import { useEffect, useState } from 'react'
import { Plus, Pencil, Trash2, X } from 'lucide-react'
import { supabase } from '../../lib/supabase'
import type { Question, Book, QuestionStatus } from '../../lib/types'
import { STATUS_LABELS } from '../../lib/types'

export default function AdminQuestions() {
  const [questions, setQuestions] = useState<Question[]>([])
  const [books, setBooks] = useState<Book[]>([])
  const [loading, setLoading] = useState(true)
  const [editing, setEditing] = useState<Question | null>(null)
  const [showForm, setShowForm] = useState(false)

  useEffect(() => {
    fetchQuestions()
    supabase
      .from('books')
      .select('id, title')
      .order('title')
      .then(({ data }) => setBooks(data as Book[]))
  }, [])

  async function fetchQuestions() {
    const { data } = await supabase
      .from('questions')
      .select('*, books(id, title)')
      .order('created_at', { ascending: false })
    setQuestions(data as Question[])
    setLoading(false)
  }

  async function deleteQuestion(q: Question) {
    if (!confirm('Xoá câu hỏi này?')) return
    await supabase.from('questions').delete().eq('id', q.id)
    await supabase.from('audit_log').insert({
      action: 'xoa', entity: 'question', entity_id: q.id, detail: q.question,
    })
    fetchQuestions()
  }

  async function changeStatus(q: Question, status: QuestionStatus) {
    await supabase.from('questions').update({ status }).eq('id', q.id)
    fetchQuestions()
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Ngân hàng câu hỏi</h1>
          <p className="text-gray-500 text-sm mt-1">Câu hỏi luyện tập gắn với sách và trang.</p>
        </div>
        <button
          onClick={() => { setEditing(null); setShowForm(true) }}
          className="btn-dark"
        >
          <Plus className="w-4 h-4" /> Thêm câu hỏi
        </button>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-hidden">
        {loading ? (
          <div className="p-8 text-center text-gray-400">Đang tải…</div>
        ) : questions.length === 0 ? (
          <div className="p-8 text-center text-gray-400">Chưa có câu hỏi nào.</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-gray-50 text-left text-gray-500">
                <tr>
                  <th className="px-4 py-3 font-medium">Câu hỏi</th>
                  <th className="px-4 py-3 font-medium">Sách</th>
                  <th className="px-4 py-3 font-medium">Trạng thái</th>
                  <th className="px-4 py-3 font-medium text-right">Thao tác</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {questions.map((q) => (
                  <tr key={q.id} className="hover:bg-gray-50">
                    <td className="px-4 py-3">
                      <div className="font-medium text-gray-900 line-clamp-2">{q.question}</div>
                      <div className="text-xs text-green-600 mt-0.5 line-clamp-1">{q.answer}</div>
                    </td>
                    <td className="px-4 py-3 text-gray-500 text-xs">
                      {q.books?.title || '—'}
                    </td>
                    <td className="px-4 py-3">
                      <select
                        value={q.status}
                        onChange={(e) => changeStatus(q, e.target.value as QuestionStatus)}
                        className={`text-xs px-2 py-1 rounded-full border-0 cursor-pointer font-medium ${
                          q.status === 'da_duyet' ? 'bg-green-100 text-green-700' :
                          q.status === 'cho_duyet' ? 'bg-yellow-100 text-yellow-700' :
                          'bg-gray-100 text-gray-600'
                        }`}
                      >
                        <option value="nhap">Nháp</option>
                        <option value="cho_duyet">Chờ duyệt</option>
                        <option value="da_duyet">Đã duyệt</option>
                      </select>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <div className="inline-flex gap-1">
                        <button
                          onClick={() => { setEditing(q); setShowForm(true) }}
                          className="p-1.5 rounded-lg hover:bg-gray-100 transition text-gray-500"
                        >
                          <Pencil className="w-4 h-4" />
                        </button>
                        <button
                          onClick={() => deleteQuestion(q)}
                          className="p-1.5 rounded-lg hover:bg-red-50 transition text-red-500"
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
        <QuestionForm
          question={editing}
          books={books}
          onClose={() => setShowForm(false)}
          onSaved={() => { setShowForm(false); fetchQuestions() }}
        />
      )}
    </div>
  )
}

function QuestionForm({
  question, books, onClose, onSaved,
}: {
  question: Question | null
  books: Book[]
  onClose: () => void
  onSaved: () => void
}) {
  const [qText, setQText] = useState(question?.question || '')
  const [answer, setAnswer] = useState(question?.answer || '')
  const [explanation, setExplanation] = useState(question?.explanation || '')
  const [source, setSource] = useState(question?.source || '')
  const [bookId, setBookId] = useState(question?.book_id || '')
  const [status, setStatus] = useState<QuestionStatus>(question?.status || 'nhap')
  const [saving, setSaving] = useState(false)

  async function handleSave(e: React.FormEvent) {
    e.preventDefault()
    if (!qText.trim() || !answer.trim()) return
    setSaving(true)

    const payload = {
      question: qText.trim(),
      answer: answer.trim(),
      explanation: explanation.trim() || null,
      source: source.trim() || null,
      book_id: bookId || null,
      status,
    }

    if (question) {
      await supabase.from('questions').update(payload).eq('id', question.id)
    } else {
      const { data } = await supabase.from('questions').insert(payload).select('id').single()
      if (data) {
        await supabase.from('audit_log').insert({
          action: 'tao', entity: 'question', entity_id: data.id, detail: qText,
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
            {question ? 'Sửa câu hỏi' : 'Thêm câu hỏi'}
          </h2>
          <button onClick={onClose} className="p-1.5 rounded-lg hover:bg-gray-100 transition">
            <X className="w-5 h-5 text-gray-500" />
          </button>
        </div>

        <form onSubmit={handleSave} className="p-5 space-y-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Câu hỏi *</label>
            <textarea value={qText} onChange={(e) => setQText(e.target.value)} className="input-dark" rows={2} required />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Đáp án *</label>
            <textarea value={answer} onChange={(e) => setAnswer(e.target.value)} className="input-dark" rows={2} required />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Giải thích</label>
            <textarea value={explanation} onChange={(e) => setExplanation(e.target.value)} className="input-dark" rows={2} />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Nguồn</label>
            <input value={source} onChange={(e) => setSource(e.target.value)} className="input-dark" />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Sách liên kết</label>
              <select value={bookId} onChange={(e) => setBookId(e.target.value)} className="input-dark">
                <option value="">—</option>
                {books.map((b) => (
                  <option key={b.id} value={b.id}>{b.title}</option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Trạng thái</label>
              <select value={status} onChange={(e) => setStatus(e.target.value as QuestionStatus)} className="input-dark">
                {Object.entries(STATUS_LABELS).filter(([v]) => v !== 'da_xuat_ban').map(([val, label]) => (
                  <option key={val} value={val}>{label}</option>
                ))}
              </select>
            </div>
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
