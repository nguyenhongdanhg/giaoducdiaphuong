import { useEffect, useState } from 'react'
import { Plus, Pencil, Trash2, X, CheckCircle, AlertTriangle } from 'lucide-react'
import { supabase } from '../../lib/supabase'
import type { Place } from '../../lib/types'

export default function AdminPlaces() {
  const [places, setPlaces] = useState<Place[]>([])
  const [loading, setLoading] = useState(true)
  const [editing, setEditing] = useState<Place | null>(null)
  const [showForm, setShowForm] = useState(false)

  useEffect(() => {
    fetchPlaces()
  }, [])

  async function fetchPlaces() {
    const { data } = await supabase.from('places').select('*').order('name')
    setPlaces(data as Place[])
    setLoading(false)
  }

  async function deletePlace(place: Place) {
    if (!confirm(`Xoá địa danh "${place.name}"?`)) return
    await supabase.from('places').delete().eq('id', place.id)
    await supabase.from('audit_log').insert({
      action: 'xoa', entity: 'place', entity_id: place.id, detail: place.name,
    })
    fetchPlaces()
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Địa danh</h1>
          <p className="text-gray-500 text-sm mt-1">Quản lý địa danh trong bài đọc.</p>
        </div>
        <button
          onClick={() => { setEditing(null); setShowForm(true) }}
          className="btn-dark"
        >
          <Plus className="w-4 h-4" /> Thêm địa danh
        </button>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-hidden">
        {loading ? (
          <div className="p-8 text-center text-gray-400">Đang tải…</div>
        ) : places.length === 0 ? (
          <div className="p-8 text-center text-gray-400">Chưa có địa danh nào.</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-gray-50 text-left text-gray-500">
                <tr>
                  <th className="px-4 py-3 font-medium">Tên</th>
                  <th className="px-4 py-3 font-medium">Địa chỉ</th>
                  <th className="px-4 py-3 font-medium">Tọa độ</th>
                  <th className="px-4 py-3 font-medium">Kiểm chứng</th>
                  <th className="px-4 py-3 font-medium text-right">Thao tác</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {places.map((place) => (
                  <tr key={place.id} className="hover:bg-gray-50">
                    <td className="px-4 py-3">
                      <div className="font-medium text-gray-900">{place.name}</div>
                      {place.aliases && (
                        <div className="text-xs text-gray-400">aka: {place.aliases}</div>
                      )}
                    </td>
                    <td className="px-4 py-3 text-gray-600 text-xs">{place.address || '—'}</td>
                    <td className="px-4 py-3 text-gray-400 text-xs font-mono">
                      {place.lat}, {place.lng}
                    </td>
                    <td className="px-4 py-3">
                      {place.verified ? (
                        <span className="text-xs text-green-600 flex items-center gap-1">
                          <CheckCircle className="w-3.5 h-3.5" /> Đã kiểm chứng
                        </span>
                      ) : (
                        <span className="text-xs text-yellow-600 flex items-center gap-1">
                          <AlertTriangle className="w-3.5 h-3.5" /> Chưa
                        </span>
                      )}
                    </td>
                    <td className="px-4 py-3 text-right">
                      <div className="inline-flex gap-1">
                        <button
                          onClick={() => { setEditing(place); setShowForm(true) }}
                          className="p-1.5 rounded-lg hover:bg-gray-100 transition text-gray-500"
                        >
                          <Pencil className="w-4 h-4" />
                        </button>
                        <button
                          onClick={() => deletePlace(place)}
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
        <PlaceForm
          place={editing}
          onClose={() => setShowForm(false)}
          onSaved={() => { setShowForm(false); fetchPlaces() }}
        />
      )}
    </div>
  )
}

function PlaceForm({
  place, onClose, onSaved,
}: {
  place: Place | null
  onClose: () => void
  onSaved: () => void
}) {
  const [name, setName] = useState(place?.name || '')
  const [lat, setLat] = useState(place ? String(place.lat) : '')
  const [lng, setLng] = useState(place ? String(place.lng) : '')
  const [address, setAddress] = useState(place?.address || '')
  const [aliases, setAliases] = useState(place?.aliases || '')
  const [verified, setVerified] = useState(place?.verified ?? false)
  const [description, setDescription] = useState(place?.description || '')
  const [saving, setSaving] = useState(false)

  async function handleSave(e: React.FormEvent) {
    e.preventDefault()
    if (!name.trim() || !lat || !lng) return
    setSaving(true)

    const payload = {
      name: name.trim(),
      lat: parseFloat(lat),
      lng: parseFloat(lng),
      address: address.trim() || null,
      aliases: aliases.trim() || null,
      verified,
      description: description.trim() || null,
    }

    if (place) {
      await supabase.from('places').update(payload).eq('id', place.id)
    } else {
      const { data } = await supabase.from('places').insert(payload).select('id').single()
      if (data) {
        await supabase.from('audit_log').insert({
          action: 'tao', entity: 'place', entity_id: data.id, detail: name,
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
            {place ? 'Sửa địa danh' : 'Thêm địa danh'}
          </h2>
          <button onClick={onClose} className="p-1.5 rounded-lg hover:bg-gray-100 transition">
            <X className="w-5 h-5 text-gray-500" />
          </button>
        </div>

        <form onSubmit={handleSave} className="p-5 space-y-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Tên *</label>
            <input value={name} onChange={(e) => setName(e.target.value)} className="input-dark" required />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Vĩ độ *</label>
              <input value={lat} onChange={(e) => setLat(e.target.value)} className="input-dark" type="number" step="any" required />
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Kinh độ *</label>
              <input value={lng} onChange={(e) => setLng(e.target.value)} className="input-dark" type="number" step="any" required />
            </div>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Địa chỉ</label>
            <input value={address} onChange={(e) => setAddress(e.target.value)} className="input-dark" />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Tên gọi khác</label>
            <input value={aliases} onChange={(e) => setAliases(e.target.value)} className="input-dark" placeholder="Cách nhau bởi dấu phẩy" />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Mô tả</label>
            <textarea value={description} onChange={(e) => setDescription(e.target.value)} className="input-dark" rows={3} />
          </div>
          <label className="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" checked={verified} onChange={(e) => setVerified(e.target.checked)} className="w-4 h-4 rounded" />
            <span className="text-sm text-gray-700">Tọa độ đã kiểm chứng</span>
          </label>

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
