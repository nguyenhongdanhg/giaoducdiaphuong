import { useEffect, useState } from 'react'
import { Plus, Trash2, ChevronUp, ChevronDown, AlertCircle, Save } from 'lucide-react'
import { supabase } from '../../lib/supabase'
import type { Book, BookPage, PageBlock, Grade } from '../../lib/types'
import { STATUS_LABELS } from '../../lib/types'

export default function AdminPages() {
  const [books, setBooks] = useState<Book[]>([])
  const [grades, setGrades] = useState<Grade[]>([])
  const [selectedBook, setSelectedBook] = useState<string>('')
  const [pages, setPages] = useState<BookPage[]>([])
  const [selectedPage, setSelectedPage] = useState<BookPage | null>(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    Promise.all([
      supabase.from('books').select('id, title, grade_id, status').order('title'),
      supabase.from('grades').select('*').order('id'),
    ]).then(([bRes, gRes]) => {
      setBooks(bRes.data as Book[])
      setGrades(gRes.data as Grade[])
      setLoading(false)
    })
  }, [])

  useEffect(() => {
    if (!selectedBook) return
    fetchPages(selectedBook)
  }, [selectedBook])

  async function fetchPages(bookId: string) {
    const { data } = await supabase
      .from('pages')
      .select('*')
      .eq('book_id', bookId)
      .order('page_no')
    setPages(data as BookPage[])
    if (data && data.length > 0) {
      setSelectedPage(data[0])
    } else {
      setSelectedPage(null)
    }
  }

  async function addPage() {
    if (!selectedBook) return
    const nextNo = pages.length > 0 ? Math.max(...pages.map((p) => p.page_no)) + 1 : 1
    const { data } = await supabase
      .from('pages')
      .insert({
        book_id: selectedBook,
        page_no: nextNo,
        title: `Trang ${nextNo}`,
        content: [],
        status: 'nhap',
        needs_review: false,
      })
      .select('*')
      .single()
    if (data) {
      await supabase.from('audit_log').insert({
        action: 'tao', entity: 'page', entity_id: data.id, detail: `Trang ${nextNo}`,
      })
      fetchPages(selectedBook)
    }
  }

  async function deletePage(page: BookPage) {
    if (!confirm(`Xoá trang ${page.page_no}?`)) return
    await supabase.from('pages').delete().eq('id', page.id)
    await supabase.from('audit_log').insert({
      action: 'xoa', entity: 'page', entity_id: page.id, detail: `Trang ${page.page_no}`,
    })
    fetchPages(selectedBook)
  }

  async function movePage(page: BookPage, dir: 'up' | 'down') {
    const idx = pages.findIndex((p) => p.id === page.id)
    const swapIdx = dir === 'up' ? idx - 1 : idx + 1
    if (swapIdx < 0 || swapIdx >= pages.length) return
    const swapPage = pages[swapIdx]

    await supabase.from('pages').update({ page_no: swapPage.page_no }).eq('id', page.id)
    await supabase.from('pages').update({ page_no: page.page_no }).eq('id', swapPage.id)
    fetchPages(selectedBook)
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-gray-900">Soạn bài & trang sách</h1>
        <p className="text-gray-500 text-sm mt-1">Chọn sách, soạn nội dung trang và quản lý thứ tự.</p>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 p-4">
        <div className="flex flex-wrap items-end gap-3">
          <div className="flex-1 min-w-[200px]">
            <label className="block text-sm font-medium text-gray-700 mb-1">Chọn sách</label>
            <select
              value={selectedBook}
              onChange={(e) => setSelectedBook(e.target.value)}
              className="input-dark"
            >
              <option value="">— Chọn sách —</option>
              {books.map((b) => (
                <option key={b.id} value={b.id}>
                  {b.title}
                  {b.grade_id ? ` (Lớp ${b.grade_id})` : ''}
                </option>
              ))}
            </select>
          </div>
          {selectedBook && (
            <button onClick={addPage} className="btn-dark">
              <Plus className="w-4 h-4" /> Thêm trang
            </button>
          )}
        </div>
      </div>

      {loading ? (
        <div className="text-center text-gray-400 py-12">Đang tải…</div>
      ) : !selectedBook ? (
        <div className="text-center text-gray-400 py-12">Chọn sách để bắt đầu soạn bài.</div>
      ) : pages.length === 0 ? (
        <div className="text-center text-gray-400 py-12">
          Sách chưa có trang nào. Nhấn "Thêm trang" để bắt đầu.
        </div>
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-[300px_1fr] gap-6">
          <div className="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div className="px-4 py-3 border-b border-gray-100 font-semibold text-gray-900 text-sm">
              Trang ({pages.length})
            </div>
            <div className="max-h-[60vh] overflow-y-auto scrollbar-light">
              {pages.map((page, i) => (
                <div
                  key={page.id}
                  className={`flex items-center gap-2 px-3 py-2.5 border-b border-gray-50 cursor-pointer transition ${
                    selectedPage?.id === page.id ? 'bg-brand-50' : 'hover:bg-gray-50'
                  }`
                  }
                  onClick={() => setSelectedPage(page)}
                >
                  <div className="flex flex-col">
                    <button
                      onClick={(e) => { e.stopPropagation(); movePage(page, 'up') }}
                      disabled={i === 0}
                      className="text-gray-300 hover:text-gray-600 disabled:opacity-20"
                    >
                      <ChevronUp className="w-3.5 h-3.5" />
                    </button>
                    <button
                      onClick={(e) => { e.stopPropagation(); movePage(page, 'down') }}
                      disabled={i === pages.length - 1}
                      className="text-gray-300 hover:text-gray-600 disabled:opacity-20"
                    >
                      <ChevronDown className="w-3.5 h-3.5" />
                    </button>
                  </div>
                  <div className="flex-1 min-w-0">
                    <div className="text-sm font-medium text-gray-900 truncate">
                      {page.page_no}. {page.title || `Trang ${page.page_no}`}
                    </div>
                    <div className="flex items-center gap-2 mt-0.5">
                      <span className={`badge badge-${page.status} !text-[10px]`}>
                        {STATUS_LABELS[page.status]}
                      </span>
                      {page.needs_review && (
                        <AlertCircle className="w-3 h-3 text-yellow-500" />
                      )}
                    </div>
                  </div>
                  <button
                    onClick={(e) => { e.stopPropagation(); deletePage(page) }}
                    className="text-red-400 hover:text-red-600 p-1"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                  </button>
                </div>
              ))}
            </div>
          </div>

          {selectedPage && (
            <PageEditor
              key={selectedPage.id}
              page={selectedPage}
              grades={grades}
              onSaved={() => fetchPages(selectedBook)}
            />
          )}
        </div>
      )}
    </div>
  )
}

function PageEditor({
  page, grades, onSaved,
}: {
  page: BookPage
  grades: Grade[]
  onSaved: () => void
}) {
  const [title, setTitle] = useState(page.title || '')
  const [blocks, setBlocks] = useState<PageBlock[]>(page.content || [])
  const [status, setStatus] = useState(page.status)
  const [needsReview, setNeedsReview] = useState(page.needs_review)
  const [saving, setSaving] = useState(false)
  const [savedMsg, setSavedMsg] = useState(false)

  function updateBlock(i: number, updates: Partial<PageBlock>) {
    setBlocks(blocks.map((b, idx) => (idx === i ? { ...b, ...updates } : b)))
  }

  function addBlock(type: PageBlock['type']) {
    const newBlock: PageBlock = { type }
    if (type === 'paragraph' || type === 'callout' || type === 'quote') newBlock.text = ''
    if (type === 'heading') { newBlock.text = ''; newBlock.level = 2 }
    if (type === 'image') { newBlock.url = ''; newBlock.caption = '' }
    if (type === 'list') { newBlock.items = [''] }
    setBlocks([...blocks, newBlock])
  }

  function removeBlock(i: number) {
    setBlocks(blocks.filter((_, idx) => idx !== i))
  }

  function moveBlock(i: number, dir: 'up' | 'down') {
    const swapIdx = dir === 'up' ? i - 1 : i + 1
    if (swapIdx < 0 || swapIdx >= blocks.length) return
    const newBlocks = [...blocks]
    ;[newBlocks[i], newBlocks[swapIdx]] = [newBlocks[swapIdx], newBlocks[i]]
    setBlocks(newBlocks)
  }

  async function handleSave() {
    setSaving(true)
    await supabase
      .from('pages')
      .update({ title, content: blocks, status, needs_review: needsReview })
      .eq('id', page.id)
    await supabase.from('audit_log').insert({
      action: 'sua', entity: 'page', entity_id: page.id, detail: title,
    })
    setSaving(false)
    setSavedMsg(true)
    setTimeout(() => setSavedMsg(false), 2000)
    onSaved()
  }

  return (
    <div className="bg-white rounded-xl border border-gray-200 p-5 space-y-4">
      <div className="flex items-center justify-between">
        <h2 className="text-lg font-bold text-gray-900">Soạn trang {page.page_no}</h2>
        <button
          onClick={handleSave}
          disabled={saving}
          className="btn-dark btn-sm"
        >
          <Save className="w-4 h-4" />
          {saving ? 'Đang lưu…' : savedMsg ? 'Đã lưu!' : 'Lưu'}
        </button>
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Tiêu đề trang</label>
        <input
          value={title}
          onChange={(e) => setTitle(e.target.value)}
          className="input-dark"
          placeholder="Tiêu đề trang"
        />
      </div>

      <div className="flex flex-wrap items-center gap-4">
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-1">Trạng thái</label>
          <select
            value={status}
            onChange={(e) => setStatus(e.target.value as typeof status)}
            className="input-dark"
          >
            {Object.entries(STATUS_LABELS).map(([val, label]) => (
              <option key={val} value={val}>{label}</option>
            ))}
          </select>
        </div>
        <label className="flex items-center gap-2 mt-6 cursor-pointer">
          <input
            type="checkbox"
            checked={needsReview}
            onChange={(e) => setNeedsReview(e.target.checked)}
            className="w-4 h-4 rounded"
          />
          <span className="text-sm text-gray-700 flex items-center gap-1">
            <AlertCircle className="w-4 h-4 text-yellow-500" /> Cần kiểm tra
          </span>
        </label>
      </div>

      <div className="space-y-3">
        <div className="flex items-center justify-between">
          <label className="text-sm font-medium text-gray-700">Nội dung</label>
          <div className="flex flex-wrap gap-1">
            {(['paragraph', 'heading', 'callout', 'image', 'quote', 'list'] as const).map((type) => (
              <button
                key={type}
                onClick={() => addBlock(type)}
                className="px-2 py-1 rounded text-xs font-medium bg-gray-100 hover:bg-gray-200 transition text-gray-600"
              >
                + {type}
              </button>
            ))}
          </div>
        </div>

        {blocks.length === 0 ? (
          <div className="text-center text-gray-400 text-sm py-8 border-2 border-dashed border-gray-200 rounded-xl">
            Chưa có khối nội dung. Nhấn các nút trên để thêm.
          </div>
        ) : (
          blocks.map((block, i) => (
            <div key={i} className="rounded-xl border border-gray-200 p-3 space-y-2 bg-gray-50/50">
              <div className="flex items-center justify-between">
                <span className="text-xs font-medium text-gray-400 uppercase">{block.type}</span>
                <div className="flex gap-1">
                  <button onClick={() => moveBlock(i, 'up')} disabled={i === 0} className="p-1 text-gray-300 hover:text-gray-600 disabled:opacity-20">
                    <ChevronUp className="w-3.5 h-3.5" />
                  </button>
                  <button onClick={() => moveBlock(i, 'down')} disabled={i === blocks.length - 1} className="p-1 text-gray-300 hover:text-gray-600 disabled:opacity-20">
                    <ChevronDown className="w-3.5 h-3.5" />
                  </button>
                  <button onClick={() => removeBlock(i)} className="p-1 text-red-400 hover:text-red-600">
                    <Trash2 className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              {(block.type === 'paragraph' || block.type === 'callout' || block.type === 'quote') && (
                <textarea
                  value={block.text || ''}
                  onChange={(e) => updateBlock(i, { text: e.target.value })}
                  className="input-dark text-sm"
                  rows={block.type === 'paragraph' ? 4 : 2}
                  placeholder="Nội dung văn bản…"
                />
              )}

              {block.type === 'heading' && (
                <div className="flex gap-2">
                  <select
                    value={block.level || 2}
                    onChange={(e) => updateBlock(i, { level: parseInt(e.target.value) })}
                    className="input-dark w-24 text-sm"
                  >
                    <option value={1}>H1</option>
                    <option value={2}>H2</option>
                    <option value={3}>H3</option>
                  </select>
                  <input
                    value={block.text || ''}
                    onChange={(e) => updateBlock(i, { text: e.target.value })}
                    className="input-dark flex-1 text-sm"
                    placeholder="Tiêu đề…"
                  />
                </div>
              )}

              {block.type === 'image' && (
                <div className="space-y-2">
                  <input
                    value={block.url || ''}
                    onChange={(e) => updateBlock(i, { url: e.target.value })}
                    className="input-dark text-sm"
                    placeholder="URL hình ảnh…"
                  />
                  <input
                    value={block.caption || ''}
                    onChange={(e) => updateBlock(i, { caption: e.target.value })}
                    className="input-dark text-sm"
                    placeholder="Chú thích (tuỳ chọn)…"
                  />
                </div>
              )}

              {block.type === 'list' && (
                <div className="space-y-2">
                  {(block.items || []).map((item, j) => (
                    <div key={j} className="flex gap-2">
                      <input
                        value={item}
                        onChange={(e) => {
                          const items = [...(block.items || [])]
                          items[j] = e.target.value
                          updateBlock(i, { items })
                        }
                        }
                        className="input-dark text-sm flex-1"
                        placeholder={`Mục ${j + 1}…`}
                      />
                      <button
                        onClick={() => {
                          const items = (block.items || []).filter((_, idx) => idx !== j)
                          updateBlock(i, { items })
                        }
                        }
                        className="p-1 text-red-400 hover:text-red-600"
                      >
                        <Trash2 className="w-3.5 h-3.5" />
                      </button>
                    </div>
                  ))}
                  <button
                    onClick={() => updateBlock(i, { items: [...(block.items || []), ''] })}
                    className="text-xs text-brand-600 hover:text-brand-700 font-medium"
                  >
                    + Thêm mục
                  </button>
                </div>
              )}
            </div>
          ))
        )}
      </div>
    </div>
  )
}
