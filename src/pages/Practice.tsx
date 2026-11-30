import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { HelpCircle, BookOpen } from 'lucide-react'
import { supabase } from '../lib/supabase'
import type { Question, Book } from '../lib/types'

export default function Practice() {
  const [questions, setQuestions] = useState<Question[]>([])
  const [books, setBooks] = useState<Book[]>([])
  const [loading, setLoading] = useState(true)
  const [filterGrade, setFilterGrade] = useState<string>('')

  useEffect(() => {
    Promise.all([
      supabase
        .from('questions')
        .select('*, books(id, title)')
        .eq('status', 'da_duyet')
        .order('created_at', { ascending: false }),
      supabase
        .from('books')
        .select('id, title, grade_id')
        .eq('status', 'da_xuat_ban')
        .order('title'),
    ]).then(([qRes, bRes]) => {
      setQuestions(qRes.data as Question[])
      setBooks(bRes.data as Book[])
      setLoading(false)
    })
  }, [])

  const filtered = filterGrade
    ? questions.filter((q) => books.some((b) => b.id === q.book_id && String(b.grade_id) === filterGrade))
    : questions

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 py-8 animate-fade-in">
      <div className="mb-8">
        <h1 className="text-3xl font-bold text-white mb-2">Học tập và đánh giá</h1>
        <p className="text-white/60">
          Ngân hàng câu hỏi luyện tập gắn với từng bài học giáo dục địa phương.
        </p>
      </div>

      <div className="flex flex-wrap items-center gap-2 mb-6">
        <button
          onClick={() => setFilterGrade('')}
          className={`px-3 py-1.5 rounded-lg text-sm font-medium transition ${
            !filterGrade ? 'bg-white/15 text-white' : 'text-white/60 hover:bg-white/10'
          }`}
        >
          Tất cả
        </button>
        {Array.from({ length: 12 }, (_, i) => i + 1).map((g) => {
          const hasBooks = books.some((b) => b.grade_id === g)
          if (!hasBooks) return null
          return (
            <button
              key={g}
              onClick={() => setFilterGrade(String(g))}
              className={`px-3 py-1.5 rounded-lg text-sm font-medium transition ${
                filterGrade === String(g) ? 'bg-white/15 text-white' : 'text-white/60 hover:bg-white/10'
              }`}
            >
              Lớp {g}
            </button>
          )
        })}
      </div>

      {loading ? (
        <div className="text-center text-white/50 py-12">Đang tải…</div>
      ) : filtered.length === 0 ? (
        <div className="text-center text-white/50 py-12">
          <HelpCircle className="w-12 h-12 mx-auto mb-3 text-white/20" />
          <p>Chưa có câu hỏi nào được duyệt.</p>
          <Link to="/thu-vien" className="btn-secondary mt-4 inline-flex">
            <BookOpen className="w-4 h-4" /> Đọc sách
          </Link>
        </div>
      ) : (
        <div className="space-y-4">
          {filtered.map((q, i) => (
            <details key={q.id} className="card-hover">
              <summary className="cursor-pointer">
                <div className="flex items-start gap-3">
                  <span className="text-white/40 text-sm font-bold shrink-0 mt-0.5">
                    {i + 1}.
                  </span>
                  <div className="flex-1">
                    <p className="text-white font-medium">{q.question}</p>
                    {q.books && (
                      <Link
                        to={`/doc/${q.book_id}`}
                        className="text-xs text-white/40 hover:text-white/60 transition mt-1 inline-flex items-center gap-1"
                      >
                        <BookOpen className="w-3 h-3" />
                        {q.books.title}
                      </Link>
                    )}
                  </div>
                </div>
              </summary>
              <div className="mt-4 pl-8 space-y-2 text-sm">
                <p className="text-green-300">
                  <strong>Đáp án:</strong> {q.answer}
                </p>
                {q.explanation && (
                  <p className="text-white/60">
                    <strong>Giải thích:</strong> {q.explanation}
                  </p>
                )}
                {q.source && (
                  <p className="text-white/30 text-xs mt-2">Nguồn: {q.source}</p>
                )}
              </div>
            </details>
          ))}
        </div>
      )}
    </div>
  )
}
