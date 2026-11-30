import { useEffect, useState, useMemo } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { BookOpen, Search, Filter, X, ChevronDown, Tag, Layers, ArrowUpDown } from 'lucide-react'
import { supabase } from '../lib/supabase'
import type { Book, Grade, Topic, SourceType, BookStatus } from '../lib/types'
import { STATUS_LABELS } from '../lib/types'

type SortKey = 'updated' | 'title' | 'grade'

const SOURCE_LABELS: Record<SourceType, string> = {
  nguon: 'Tài liệu nguồn',
  hop_nhat: 'Nội dung hợp nhất',
}

export default function Library() {
  const [searchParams, setSearchParams] = useSearchParams()
  const grade = searchParams.get('lop') || ''
  const topic = searchParams.get('chu_de') || ''
  const sourceType = searchParams.get('loai') || ''
  const status = searchParams.get('trang_thai') || ''
  const query = searchParams.get('q') || ''
  const sort = (searchParams.get('sort') as SortKey) || 'updated'

  const [books, setBooks] = useState<Book[]>([])
  const [grades, setGrades] = useState<Grade[]>([])
  const [topics, setTopics] = useState<Topic[]>([])
  const [loading, setLoading] = useState(true)
  const [searchInput, setSearchInput] = useState(query)
  const [mobileFiltersOpen, setMobileFiltersOpen] = useState(false)

  useEffect(() => {
    Promise.all([
      supabase
        .from('books')
        .select('*, grades(*), topics(*)')
        .in('status', ['da_duyet', 'da_xuat_ban'])
        .order('grade_id', { ascending: true })
        .order('updated_at', { ascending: false }),
      supabase.from('grades').select('*').order('id'),
      supabase.from('topics').select('*').order('title'),
    ]).then(([bookRes, gradeRes, topicRes]) => {
      setBooks(bookRes.data as Book[])
      setGrades(gradeRes.data as Grade[])
      setTopics(topicRes.data as Topic[])
      setLoading(false)
    })
  }, [])

  const activeFilterCount =
    (grade ? 1 : 0) +
    (topic ? 1 : 0) +
    (sourceType ? 1 : 0) +
    (status ? 1 : 0) +
    (query ? 1 : 0)

  const filtered = useMemo(() => {
    let result = books
    if (grade) result = result.filter((b) => b.grade_id === parseInt(grade))
    if (topic) result = result.filter((b) => b.topic_id === topic)
    if (sourceType) result = result.filter((b) => b.source_type === sourceType)
    if (status) result = result.filter((b) => b.status === status)
    if (query) {
      const q = query.toLowerCase()
      result = result.filter(
        (b) =>
          b.title.toLowerCase().includes(q) ||
          (b.description?.toLowerCase().includes(q) ?? false) ||
          (b.source_ref?.toLowerCase().includes(q) ?? false),
      )
    }

    result = [...result]
    if (sort === 'title') {
      result.sort((a, b) => a.title.localeCompare(b.title, 'vi'))
    } else if (sort === 'grade') {
      result.sort((a, b) => (a.grade_id ?? 99) - (b.grade_id ?? 99))
    } else {
      result.sort(
        (a, b) =>
          new Date(b.updated_at).getTime() - new Date(a.updated_at).getTime(),
      )
    }
    return result
  }, [books, grade, topic, sourceType, status, query, sort])

  const groupedByGrade = useMemo(() => {
    if (sort !== 'grade') {
      return [[0, filtered] as [number, Book[]]]
    }
    const map = new Map<number, Book[]>()
    for (const book of filtered) {
      const g = book.grade_id ?? 0
      if (!map.has(g)) map.set(g, [])
      map.get(g)!.push(book)
    }
    return Array.from(map.entries()).sort((a, b) => a[0] - b[0])
  }, [filtered, sort])

  function updateParam(key: string, value: string) {
    const params = new URLSearchParams(searchParams)
    if (value) params.set(key, value)
    else params.delete(key)
    setSearchParams(params)
  }

  function handleSearch(e: React.FormEvent) {
    e.preventDefault()
    updateParam('q', searchInput)
  }

  function selectGrade(g: string) {
    updateParam('lop', g)
  }

  function clearAllFilters() {
    setSearchParams(new URLSearchParams())
    setSearchInput('')
  }

  const activeTopic = topics.find((t) => t.id === topic)

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-8 animate-fade-in">
      <div className="grid grid-cols-1 lg:grid-cols-[280px_1fr] gap-8">
        <aside className="space-y-5">
          <div>
            <h1 className="text-2xl font-bold text-white mb-2">Thư viện</h1>
            <p className="text-white/50 text-sm">
              Giáo dục địa phương<br />Tuyên Quang
            </p>
          </div>

          <button
            onClick={() => setMobileFiltersOpen(!mobileFiltersOpen)}
            className="lg:hidden w-full flex items-center justify-between px-4 py-2.5 rounded-xl bg-white/10 border border-white/20 text-white font-medium text-sm"
          >
            <span className="flex items-center gap-2">
              <Filter className="w-4 h-4" />
              Bộ lọc
              {activeFilterCount > 0 && (
                <span className="bg-brand-500 text-white text-xs px-1.5 rounded-full">
                  {activeFilterCount}
                </span>
              )}
            </span>
            <ChevronDown
              className={`w-4 h-4 transition-transform ${mobileFiltersOpen ? 'rotate-180' : ''}`}
            />
          </button>

          <div className={`${mobileFiltersOpen ? 'block' : 'hidden'} lg:block space-y-5`}>
            <div className="card">
              <h3 className="text-white font-semibold text-sm mb-3 flex items-center gap-2">
                <Layers className="w-4 h-4" /> Khối lớp
              </h3>
              <div className="flex flex-wrap gap-1.5">
                <button
                  onClick={() => selectGrade('')}
                  className={`px-2.5 py-1 rounded-lg text-xs font-medium transition ${
                    !grade ? 'bg-white/20 text-white' : 'bg-white/5 text-white/50 hover:bg-white/10'
                  }`}
                >
                  Tất cả
                </button>
                {grades.map((g) => (
                  <button
                    key={g.id}
                    onClick={() => selectGrade(String(g.id))}
                    className={`px-2.5 py-1 rounded-lg text-xs font-medium transition ${
                      grade === String(g.id) ? 'bg-white/20 text-white' : 'bg-white/5 text-white/50 hover:bg-white/10'
                    }`}
                  >
                    {g.id}
                  </button>
                ))}
              </div>
            </div>

            <div className="card">
              <h3 className="text-white font-semibold text-sm mb-3 flex items-center gap-2">
                <Tag className="w-4 h-4" /> Chủ đề
              </h3>
              <div className="space-y-1.5">
                <button
                  onClick={() => updateParam('chu_de', '')}
                  className={`w-full text-left px-3 py-1.5 rounded-lg text-sm transition ${
                    !topic ? 'bg-white/15 text-white font-medium' : 'text-white/50 hover:bg-white/10'
                  }`}
                >
                  Tất cả chủ đề
                </button>
                {topics.map((t) => (
                  <button
                    key={t.id}
                    onClick={() => updateParam('chu_de', t.id)}
                    className={`w-full text-left px-3 py-1.5 rounded-lg text-sm transition ${
                      topic === t.id ? 'bg-white/15 text-white font-medium' : 'text-white/50 hover:bg-white/10'
                    }`}
                  >
                    {t.title}
                  </button>
                ))}
              </div>
            </div>

            <div className="card">
              <h3 className="text-white font-semibold text-sm mb-3 flex items-center gap-2">
                <BookOpen className="w-4 h-4" /> Loại học liệu
              </h3>
              <div className="space-y-1.5">
                <button
                  onClick={() => updateParam('loai', '')}
                  className={`w-full text-left px-3 py-1.5 rounded-lg text-sm transition ${
                    !sourceType ? 'bg-white/15 text-white font-medium' : 'text-white/50 hover:bg-white/10'
                  }`}
                >
                  Tất cả loại
                </button>
                {(Object.keys(SOURCE_LABELS) as SourceType[]).map((st) => (
                  <button
                    key={st}
                    onClick={() => updateParam('loai', st)}
                    className={`w-full text-left px-3 py-1.5 rounded-lg text-sm transition ${
                      sourceType === st ? 'bg-white/15 text-white font-medium' : 'text-white/50 hover:bg-white/10'
                    }`}
                  >
                    {SOURCE_LABELS[st]}
                  </button>
                ))}
              </div>
            </div>

            <div className="card">
              <h3 className="text-white font-semibold text-sm mb-3 flex items-center gap-2">
                <Filter className="w-4 h-4" /> Trạng thái
              </h3>
              <div className="space-y-1.5">
                <button
                  onClick={() => updateParam('trang_thai', '')}
                  className={`w-full text-left px-3 py-1.5 rounded-lg text-sm transition ${
                    !status ? 'bg-white/15 text-white font-medium' : 'text-white/50 hover:bg-white/10'
                  }`}
                >
                  Tất cả
                </button>
                {(['da_duyet', 'da_xuat_ban'] as BookStatus[]).map((s) => (
                  <button
                    key={s}
                    onClick={() => updateParam('trang_thai', s)}
                    className={`w-full text-left px-3 py-1.5 rounded-lg text-sm transition ${
                      status === s ? 'bg-white/15 text-white font-medium' : 'text-white/50 hover:bg-white/10'
                    }`}
                  >
                    {STATUS_LABELS[s]}
                  </button>
                ))}
              </div>
            </div>

            {activeFilterCount > 0 && (
              <button
                onClick={clearAllFilters}
                className="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-red-500/15 border border-red-400/30 text-red-300 text-sm font-medium hover:bg-red-500/25 transition"
              >
                <X className="w-4 h-4" /> Xoá tất cả bộ lọc ({activeFilterCount})
              </button>
            )}
          </div>
        </aside>

        <section>
          <div className="flex flex-col sm:flex-row gap-3 mb-4">
            <form onSubmit={handleSearch} className="flex gap-2 flex-1">
              <div className="relative flex-1">
                <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-white/40" />
                <input
                  type="search"
                  value={searchInput}
                  onChange={(e) => setSearchInput(e.target.value)}
                  placeholder="Tìm theo tên, mô tả hoặc nguồn…"
                  className="input pl-10"
                />
              </div>
              <button type="submit" className="btn-primary whitespace-nowrap">
                Tìm kiếm
              </button>
            </form>

            <div className="relative">
              <ArrowUpDown className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-white/40 pointer-events-none" />
              <select
                value={sort}
                onChange={(e) => updateParam('sort', e.target.value)}
                className="input pl-9 pr-8 appearance-none cursor-pointer text-sm"
              >
                <option value="updated">Mới cập nhật</option>
                <option value="title">Theo tên A–Z</option>
                <option value="grade">Theo lớp</option>
              </select>
            </div>
          </div>

          {activeFilterCount > 0 && (
            <div className="flex flex-wrap items-center gap-2 mb-5">
              <span className="text-white/40 text-xs">Đang lọc:</span>
              {grade && (
                <FilterChip label={`Lớp ${grade}`} onRemove={() => selectGrade('')} />
              )}
              {activeTopic && (
                <FilterChip label={activeTopic.title} onRemove={() => updateParam('chu_de', '')} />
              )}
              {sourceType && (
                <FilterChip label={SOURCE_LABELS[sourceType as SourceType]} onRemove={() => updateParam('loai', '')} />
              )}
              {status && (
                <FilterChip label={STATUS_LABELS[status]} onRemove={() => updateParam('trang_thai', '')} />
              )}
              {query && (
                <FilterChip
                  label={`"${query}"`}
                  onRemove={() => {
                    setSearchInput('')
                    updateParam('q', '')
                  }}
                />
              )}
            </div>
          )}

          {!loading && (
            <div className="text-white/40 text-sm mb-4">
              {filtered.length} tài liệu
              {grade && ` · Lớp ${grade}`}
              {activeTopic && ` · ${activeTopic.title}`}
            </div>
          )}

          {loading ? (
            <div className="text-center text-white/50 py-12">Đang tải…</div>
          ) : filtered.length === 0 ? (
            <div className="text-center text-white/50 py-16">
              <BookOpen className="w-12 h-12 mx-auto mb-3 text-white/20" />
              <p className="text-lg">Không tìm thấy tài liệu phù hợp.</p>
              {activeFilterCount > 0 && (
                <button
                  onClick={clearAllFilters}
                  className="btn-secondary mt-4 inline-flex"
                >
                  <X className="w-4 h-4" /> Xoá bộ lọc
                </button>
              )}
            </div>
          ) : (
            <div className="space-y-8">
              {groupedByGrade.map(([g, gradeBooks]) => (
                <div key={g}>
                  {sort === 'grade' && g > 0 && (
                    <h2 className="text-lg font-bold text-white/80 mb-3">
                      Lớp {g}
                    </h2>
                  )}
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {gradeBooks.map((book) => (
                      <Link
                        key={book.id}
                        to={`/doc/${book.id}`}
                        className="card-hover group flex gap-4"
                      >
                        <div className="w-20 h-28 rounded-lg bg-gradient-to-br from-brand-400 to-accent-500 flex items-center justify-center shrink-0 overflow-hidden">
                          {book.cover_image ? (
                            <img
                              src={book.cover_image}
                              alt={book.title}
                              className="w-full h-full object-cover"
                            />
                          ) : (
                            <BookOpen className="w-8 h-8 text-white/80" />
                          )}
                        </div>
                        <div className="flex-1 min-w-0">
                          <div className="flex items-center gap-2 mb-1 flex-wrap">
                            <span className="text-xs text-white/50">
                              {book.grade_id ? `Lớp ${book.grade_id}` : 'Tất cả'}
                            </span>
                            <span
                              className={`badge badge-${book.status} !text-[10px] !px-2 !py-0.5`}
                            >
                              {STATUS_LABELS[book.status]}
                            </span>
                          </div>
                          <h3 className="font-semibold text-white group-hover:text-brand-200 transition line-clamp-2">
                            {book.title}
                          </h3>
                          <p className="text-sm text-white/50 mt-1 line-clamp-2">
                            {book.description || 'Không có mô tả'}
                          </p>
                          <div className="flex items-center gap-2 mt-2 flex-wrap">
                            {book.topics && (
                              <span className="inline-flex items-center gap-1 text-xs text-white/40 bg-white/5 px-2 py-0.5 rounded-full">
                                <Tag className="w-3 h-3" />
                                {book.topics.title}
                              </span>
                            )}
                            <span className="text-xs text-white/40">
                              {book.source_type === 'nguon'
                                ? 'Tài liệu nguồn'
                                : 'Nội dung hợp nhất'}
                            </span>
                          </div>
                        </div>
                      </Link>
                    ))}
                  </div>
                </div>
              ))}
            </div>
          )}
        </section>
      </div>
    </div>
  )
}

function FilterChip({ label, onRemove }: { label: string; onRemove: () => void }) {
  return (
    <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-white/80 text-xs font-medium">
      {label}
      <button
        onClick={onRemove}
        className="hover:text-white text-white/50 transition"
        aria-label={`Xoá bộ lọc ${label}`}
      >
        <X className="w-3 h-3" />
      </button>
    </span>
  )
}
