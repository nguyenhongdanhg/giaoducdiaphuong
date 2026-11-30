import { useEffect, useState } from 'react'
import { Plus, Trash2, Eye, EyeOff, ChevronUp, ChevronDown } from 'lucide-react'
import { supabase } from '../../lib/supabase'
import type { HomeSection } from '../../lib/types'

export default function AdminHome() {
  const [sections, setSections] = useState<HomeSection[]>([])
  const [loading, setLoading] = useState(true)
  const [editing, setEditing] = useState<HomeSection | null>(null)
  const [showForm, setShowForm] = useState(false)

  useEffect(() => {
    fetchSections()
  }, [])

  async function fetchSections() {
    const { data } = await supabase
      .from('home_sections')
      .select('*')
      .order('sort_no')
    setSections(data as HomeSection[])
    setLoading(false)
  }

  async function toggleVisible(section: HomeSection) {
    await supabase
      .from('home_sections')
      .update({ visible: !section.visible })
      .eq('id', section.id)
    fetchSections()
  }

  async function moveSection(section: HomeSection, dir: 'up' | 'down') {
    const idx = sections.findIndex((s) => s.id === section.id)
    const swapIdx = dir === 'up' ? idx - 1 : idx + 1
    if (swapIdx < 0 || swapIdx >= sections.length) return
    const swapSection = sections[swapIdx]
    await supabase.from('home_sections').update({ sort_no: swapSection.sort_no }).eq('id', section.id)
    await supabase.from('home_sections').update({ sort_no: section.sort_no }).eq('id', swapSection.id)
    fetchSections()
  }

  async function deleteSection(section: HomeSection) {
    if (!confirm('Xoá section này?')) return
    await supabase.from('home_sections').delete().eq('id', section.id)
    fetchSections()
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Nội dung trang chủ</h1>
          <p className="text-gray-500 text-sm mt-1">Quản lý các section hiển thị trên trang chủ.</p>
        </div>
        <button
          onClick={() => { setEditing(null); setShowForm(true) }}
          className="btn-dark"
        >
          <Plus className="w-4 h-4" /> Thêm section
        </button>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-hidden">
        {loading ? (
          <div className="p-8 text-center text-gray-400">Đang tải…</div>
        ) : sections.length === 0 ? (
          <div className="p-8 text-center text-gray-400">Chưa có section nào.</div>
        ) : (
          <div className="divide-y divide-gray-100">
            {sections.map((section, i) => (
              <div key={section.id} className="flex items-center gap-3 px-4 py-3 hover:bg-gray-50">
                <div className="flex flex-col">
                  <button
                    onClick={() => moveSection(section, 'up')}
                    disabled={i === 0}
                    className="text-gray-300 hover:text-gray-600 disabled:opacity-20"
                  >
                    <ChevronUp className="w-4 h-4" />
                  </button>
                  <button
                    onClick={() => moveSection(section, 'down')}
                    disabled={i === sections.length - 1}
                    className="text-gray-300 hover:text-gray-600 disabled:opacity-20"
                  >
                    <ChevronDown className="w-4 h-4" />
                  </button>
                </div>

                <div className="flex-1 min-w-0">
                  <div className="flex items-center gap-2">
                    <span className="text-xs font-mono text-gray-400">{section.type}</span>
                    {!section.visible && (
                      <span className="text-xs text-gray-400 flex items-center gap-0.5">
                        <EyeOff className="w-3 h-3" /> Ẩn
                      </span>
                    )}
                  </div>
                  <div className="font-medium text-gray-900 text-sm mt-0.5">
                    {section.title || '(không có tiêu đề)'}
                  </div>
                  {section.subtitle && (
                    <div className="text-xs text-gray-400 line-clamp-1">{section.subtitle}</div>
                  )}
                </div>

                <div className="flex gap-1">
                  <button
                    onClick={() => toggleVisible(section)}
                    className="p-1.5 rounded-lg hover:bg-gray-100 transition text-gray-500"
                    title={section.visible ? 'Ẩn' : 'Hiện'}
                  >
                    {section.visible ? <Eye className="w-4 h-4" /> : <EyeOff className="w-4 h-4" />}
                  </button>
                  <button
                    onClick={() => { setEditing(section); setShowForm(true) }}
                    className="p-1.5 rounded-lg hover:bg-gray-100 transition text-gray-500"
                  >
                    <span className="text-xs font-medium">Sửa</span>
                  </button>
                  <button
                    onClick={() => deleteSection(section)}
                    className="p-1.5 rounded-lg hover:bg-red-50 transition text-red-500"
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

      {showForm && (
        <SectionForm
          section={editing}
          onClose={() => setShowForm(false)}
          onSaved={() => { setShowForm(false); fetchSections() }}
        />
      )}
    </div>
  )
}

function SectionForm({
  section, onClose, onSaved,
}: {
  section: HomeSection | null
  onClose: () => void
  onSaved: () => void
}) {
  const [type, setType] = useState(section?.type || 'hero')
  const [title, setTitle] = useState(section?.title || '')
  const [subtitle, setSubtitle] = useState(section?.subtitle || '')
  const [bodyText, setBodyText] = useState(
    section?.body ? JSON.stringify(section.body, null, 2) : ''
  )
  const [image, setImage] = useState(section?.image || '')
  const [linkUrl, setLinkUrl] = useState(section?.link_url || '')
  const [linkText, setLinkText] = useState(section?.link_text || '')
  const [visible, setVisible] = useState(section?.visible ?? true)
  const [sortNo, setSortNo] = useState(section?.sort_no ?? 0)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState<string | null>(null)

  async function handleSave(e: React.FormEvent) {
    e.preventDefault()
    setSaving(true)
    setError(null)

    let body: Record<string, unknown> | null = null
    if (bodyText.trim()) {
      try {
        body = JSON.parse(bodyText)
      } catch {
        setError('JSON không hợp lệ trong trường body.')
        setSaving(false)
        return
      }
    }

    const payload = {
      type,
      title: title.trim() || null,
      subtitle: subtitle.trim() || null,
      body,
      image: image.trim() || null,
      link_url: linkUrl.trim() || null,
      link_text: linkText.trim() || null,
      visible,
      sort_no: sortNo,
    }

    if (section) {
      await supabase.from('home_sections').update(payload).eq('id', section.id)
    } else {
      await supabase.from('home_sections').insert(payload)
    }

    setSaving(false)
    onSaved()
  }

  return (
    <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div className="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
        <div className="flex items-center justify-between p-5 border-b border-gray-100">
          <h2 className="text-lg font-bold text-gray-900">
            {section ? 'Sửa section' : 'Thêm section'}
          </h2>
          <button onClick={onClose} className="p-1.5 rounded-lg hover:bg-gray-100 transition">
            <span className="text-gray-500 text-lg">×</span>
          </button>
        </div>

        <form onSubmit={handleSave} className="p-5 space-y-4">
          {error && (
            <div className="rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-red-600 text-sm">
              {error}
            </div>
          )}

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Loại section</label>
            <select value={type} onChange={(e) => setType(e.target.value)} className="input-dark">
              <option value="hero">Hero</option>
              <option value="grades">Grades</option>
              <option value="stats">Stats</option>
              <option value="features">Features</option>
              <option value="cta">CTA</option>
              <option value="html">HTML</option>
            </select>
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Tiêu đề</label>
            <input value={title} onChange={(e) => setTitle(e.target.value)} className="input-dark" />
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Phụ đề</label>
            <input value={subtitle} onChange={(e) => setSubtitle(e.target.value)} className="input-dark" />
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Body (JSON)</label>
            <textarea
              value={bodyText}
              onChange={(e) => setBodyText(e.target.value)}
              className="input-dark font-mono text-xs"
              rows={4}
              placeholder='{"key": "value"}'
            />
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Thứ tự</label>
              <input type="number" value={sortNo} onChange={(e) => setSortNo(parseInt(e.target.value) || 0)} className="input-dark" />
            </div>
            <label className="flex items-center gap-2 mt-6 cursor-pointer">
              <input type="checkbox" checked={visible} onChange={(e) => setVisible(e.target.checked)} className="w-4 h-4 rounded" />
              <span className="text-sm text-gray-700">Hiển thị</span>
            </label>
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">URL hình</label>
            <input value={image} onChange={(e) => setImage(e.target.value)} className="input-dark" />
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Link URL</label>
              <input value={linkUrl} onChange={(e) => setLinkUrl(e.target.value)} className="input-dark" />
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Link text</label>
              <input value={linkText} onChange={(e) => setLinkText(e.target.value)} className="input-dark" />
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
