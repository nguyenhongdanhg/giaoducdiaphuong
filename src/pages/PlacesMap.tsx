import { useEffect, useState } from 'react'
import { MapPin, CheckCircle, AlertTriangle } from 'lucide-react'
import { supabase } from '../lib/supabase'
import type { Place } from '../lib/types'

export default function PlacesMap() {
  const [places, setPlaces] = useState<Place[]>([])
  const [loading, setLoading] = useState(true)
  const [selected, setSelected] = useState<Place | null>(null)

  useEffect(() => {
    supabase
      .from('places')
      .select('*')
      .order('name')
      .then(({ data }) => {
        setPlaces(data as Place[])
        setLoading(false)
      })
  }, [])

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-8 animate-fade-in">
      <div className="mb-8">
        <h1 className="text-3xl font-bold text-white mb-2">Bản đồ di sản</h1>
        <p className="text-white/60">
          Các địa danh lịch sử và văn hóa trong học liệu giáo dục địa phương Tuyên Quang.
        </p>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-[1fr_360px] gap-6">
        <div className="card min-h-[400px] lg:min-h-[500px] flex items-center justify-center relative overflow-hidden">
          <div className="absolute inset-0 bg-gradient-to-br from-brand-900/40 to-accent-900/40" />
          <div className="relative text-center">
            <MapPin className="w-16 h-16 text-white/30 mx-auto mb-4" />
            <p className="text-white/40">
              Bản đồ tương tác sẽ hiển thị tại đây khi có dữ liệu địa danh đã kiểm chứng.
            </p>
            {places.length > 0 && (
              <p className="text-white/30 text-sm mt-2">
                {places.length} địa danh trong hệ thống
              </p>
            )}
          </div>
        </div>

        <aside className="card max-h-[500px] overflow-y-auto">
          <h3 className="font-semibold text-white mb-4">Danh sách địa danh</h3>
          {loading ? (
            <p className="text-white/40 text-sm">Đang tải…</p>
          ) : places.length === 0 ? (
            <p className="text-white/40 text-sm">Chưa có địa danh nào.</p>
          ) : (
            <div className="space-y-2">
              {places.map((place) => (
                <button
                  key={place.id}
                  onClick={() => setSelected(place)}
                  className={`w-full text-left p-3 rounded-lg transition ${
                    selected?.id === place.id ? 'bg-white/15' : 'hover:bg-white/10'
                  }`}
                >
                  <div className="flex items-start gap-2">
                    <MapPin className="w-4 h-4 text-white/40 mt-0.5 shrink-0" />
                    <div className="flex-1 min-w-0">
                      <div className="text-white font-medium text-sm">
                        {place.name}
                      </div>
                      {place.address && (
                        <div className="text-xs text-white/40 mt-0.5">
                          {place.address}
                        </div>
                      )}
                      <div className="flex items-center gap-1 mt-1">
                        {place.verified ? (
                          <span className="text-xs text-green-300 flex items-center gap-1">
                            <CheckCircle className="w-3 h-3" /> Đã kiểm chứng
                          </span>
                        ) : (
                          <span className="text-xs text-yellow-300 flex items-center gap-1">
                            <AlertTriangle className="w-3 h-3" /> Chưa kiểm chứng
                          </span>
                        )}
                      </div>
                    </div>
                  </div>
                </button>
              ))}
            </div>
          )}
        </aside>
      </div>

      {selected && (
        <div className="card mt-6 animate-slide-up">
          <div className="flex items-start justify-between gap-4">
            <div>
              <h2 className="text-xl font-bold text-white">{selected.name}</h2>
              {selected.address && (
                <p className="text-white/50 text-sm mt-1">{selected.address}</p>
              )}
              <p className="text-white/40 text-xs mt-2">
                Tọa độ: {selected.lat}, {selected.lng}
              </p>
              {selected.description && (
                <p className="text-white/70 mt-3">{selected.description}</p>
              )}
              {selected.aliases && (
                <p className="text-white/40 text-sm mt-2">
                  <strong>Tên gọi khác:</strong> {selected.aliases}
                </p>
              )}
            </div>
            <button
              onClick={() => setSelected(null)}
              className="btn-ghost btn-sm"
            >
              Đóng
            </button>
          </div>
        </div>
      )}
    </div>
  )
}
