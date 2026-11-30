import { useEffect, useState } from 'react'
import { useParams, useSearchParams, Link } from 'react-router-dom'
import { ChevronLeft, ChevronRight, List, BookOpen, AlertCircle, HelpCircle } from 'lucide-react'
import { supabase } from '../lib/supabase'
import type { Book, BookPage, PageBlock, Question } from '../lib/types'

export default function BookReader() {
  const { bookId } = useParams<{ bookId: string }>()
  const [searchParams, setSearchParams] = useSearchParams()
  const currentPage = parseInt(searchParams.get('p') || '1')

  const [book, setBook] = useState<Book | null>(null)
  const [pages, setPages] = useState<BookPage[]>([])
  const [questions, setQuestions] = useState<Question[]>([])
  const [loading, setLoading] = useState(true)
  const [showToc, setShowToc] = useState(false)
  const [showQuestions, setShowQuestions] = useState(false)

  useEffect(() => {
    if (!bookId) return
    Promise.all([
      supabase
        .from('books')
        .select('*, grades(*)')
        .eq('id', bookId)
        .maybeSingle(),
      supabase
        .from('pages')
        .select('*')
        .eq('book_id', bookId)
        .order('page_no'),
      supabase
        .from('questions')
        .select('id, question, answer, explanation, status')
        .eq('book_id', bookId)
        .eq('status', 'da_duyet'),
    ]).then(([bookRes, pageRes, qRes]) => {
      setBook(bookRes.data as Book | null)
      setPages(pageRes.data as BookPage[])
      setQuestions(qRes.data as Question[])
      setLoading(false)
    })
  }, [bookId])

  const page = pages.find((p) => p.page_no === currentPage) || pages[0]

  function goToPage(p: number) {
    const params = new URLSearchParams(searchParams)
    params.set('p', String(p))
    setSearchParams(params)
    setShowToc(false)
  }

  if (loading) {
    return (
      <div className="max-w-4xl mx-auto px-4 py-20 text-center text-white/50">
        Đang tải…
      </div>
    )
  }

  if (!book || pages.length === 0) {
    return (
      <div className="max-w-4xl mx-auto px-4 py-20 text-center">
        <p className="text-white/60 text-lg">Không tìm thấy sách hoặc sách chưa có nội dung.</p>
        <Link to="/thu-vien" className="btn-primary mt-4 inline-flex">
          Quay lại thư viện
        </Link>
      </div>
    )
  }

  const pageIdx = pages.findIndex((p) => p.page_no === (page?.page_no ?? 1))
  const hasPrev = pageIdx > 0
  const hasNext = pageIdx < pages.length - 1

  return (
    <div className="max-w-6xl mx-auto px-4 sm:px-6 py-6 animate-fade-in">
      {/* Breadcrumb */}
      <div className="flex items-center gap-2 text-sm text-white/50 mb-4">
        <Link to="/thu-vien" className="hover:text-white transition">
          Thư viện
        </Link>
        <span>/</span>
        <span className="text-white/70">{book.title}</span>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-[300px_1fr] gap-6">
        {/* Table of contents */}
        <aside className={`${showToc ? 'block' : 'hidden'} lg:block`}>
          <div className="card sticky top-20">
            <div className="flex items-center justify-between mb-4">
              <h3 className="font-semibold text-white flex items-center gap-2">
                <List className="w-4 h-4" /> Mục lục
              </h3>
              <span className="text-xs text-white/40">{pages.length} trang</span>
            </div>
            <div className="space-y-1 max-h-[60vh] overflow-y-auto">
              {pages.map((p) => (
                <button
                  key={p.id}
                  onClick={() => goToPage(p.page_no)}
                  className={`w-full text-left px-3 py-2 rounded-lg text-sm transition flex items-start gap-2 ${
                    p.page_no === currentPage
                      ? 'bg-white/15 text-white font-medium'
                      : 'text-white/60 hover:bg-white/10'
                  }`}
                >
                  <span className="text-white/40 text-xs mt-0.5 shrink-0">
                    {p.page_no}
                  </span>
                  <span className="flex-1 line-clamp-2">
                    {p.title || `Trang ${p.page_no}`}
                  </span>
                  {p.needs_review && (
                    <AlertCircle className="w-3.5 h-3.5 text-yellow-400 shrink-0 mt-0.5" />
                  )}
                </button>
              ))}
            </div>
          </div>
        </aside>

        {/* Page content */}
        <article className="card min-h-[60vh]">
          <div className="flex items-center justify-between mb-6 pb-4 border-b border-white/10">
            <div>
              <h1 className="text-xl font-bold text-white">
                {page?.title || `Trang ${page?.page_no}`}
              </h1>
              <p className="text-sm text-white/40 mt-1">
                {book.title} · Trang {page?.page_no}/{pages.length}
              </p>
            </div>
            <div className="flex items-center gap-2">
              {questions.length > 0 && (
                <button
                  onClick={() => setShowQuestions(!showQuestions)}
                  className="btn-secondary btn-sm"
                >
                  <HelpCircle className="w-4 h-4" />
                  <span className="hidden sm:inline">Câu hỏi</span>
                  <span className="bg-white/20 px-1.5 rounded text-xs">
                    {questions.length}
                  </span>
                </button>
              )}
              <button
                onClick={() => setShowToc(!showToc)}
                className="btn-secondary btn-sm lg:hidden"
              >
                <List className="w-4 h-4" />
              </button>
            </div>
          </div>

          {/* Content blocks */}
          <div className="space-y-4 text-white/80 leading-relaxed">
            {page?.content && Array.isArray(page.content) ? (
              page.content.map((block: PageBlock, i: number) => (
                <BlockRenderer key={i} block={block} />
              ))
            ) : (
              <p className="text-white/40 italic">Trang này chưa có nội dung.</p>
            )}
          </div>

          {/* Questions panel */}
          {showQuestions && questions.length > 0 && (
            <div className="mt-8 pt-6 border-t border-white/10 space-y-4">
              <h3 className="font-semibold text-white flex items-center gap-2">
                <HelpCircle className="w-5 h-5" /> Câu hỏi luyện tập
              </h3>
              {questions.map((q, i) => (
                <details key={q.id} className="card !bg-white/5">
                  <summary className="cursor-pointer text-white font-medium">
                    Câu {i + 1}: {q.question}
                  </summary>
                  <div className="mt-3 space-y-2 text-sm">
                    <p className="text-green-300">
                      <strong>Đáp án:</strong> {q.answer}
                    </p>
                    {q.explanation && (
                      <p className="text-white/60">
                        <strong>Giải thích:</strong> {q.explanation}
                      </p>
                    )}
                  </div>
                </details>
              ))}
            </div>
          )}

          {/* Navigation */}
          <div className="flex items-center justify-between mt-8 pt-6 border-t border-white/10">
            <button
              onClick={() => hasPrev && goToPage(pages[pageIdx - 1].page_no)}
              disabled={!hasPrev}
              className="btn-secondary disabled:opacity-30 disabled:cursor-not-allowed"
            >
              <ChevronLeft className="w-4 h-4" />
              <span className="hidden sm:inline">Trang trước</span>
            </button>
            <span className="text-sm text-white/40">
              {page?.page_no} / {pages.length}
            </span>
            <button
              onClick={() => hasNext && goToPage(pages[pageIdx + 1].page_no)}
              disabled={!hasNext}
              className="btn-secondary disabled:opacity-30 disabled:cursor-not-allowed"
            >
              <span className="hidden sm:inline">Trang sau</span>
              <ChevronRight className="w-4 h-4" />
            </button>
          </div>
        </article>
      </div>
    </div>
  )
}

function BlockRenderer({ block }: { block: PageBlock }) {
  switch (block.type) {
    case 'paragraph':
      return <p>{block.text}</p>

    case 'heading':
      const Tag = (`h${block.level || 2}` as keyof React.JSX.IntrinsicElements)
      return (
        <Tag className="text-xl font-bold text-white mt-4">
          {block.text}
        </Tag>
      )

    case 'callout':
      return (
        <div className="rounded-xl bg-yellow-500/15 border border-yellow-400/30 px-4 py-3 text-yellow-100">
          <AlertCircle className="w-5 h-5 inline mr-2 -mt-1" />
          {block.text}
        </div>
      )

    case 'image':
      return (
        <figure className="my-4">
          <img
            src={block.url}
            alt={block.caption || ''}
            className="rounded-xl w-full"
          />
          {block.caption && (
            <figcaption className="text-sm text-white/40 text-center mt-2">
              {block.caption}
            </figcaption>
          )}
        </figure>
      )

    case 'quote':
      return (
        <blockquote className="border-l-4 border-brand-300 pl-4 italic text-white/70 text-lg">
          {block.text}
        </blockquote>
      )

    case 'list':
      return (
        <ul className="list-disc list-inside space-y-1">
          {block.items?.map((item, i) => (
            <li key={i}>{item}</li>
          ))}
        </ul>
      )

    default:
      return null
  }
}
