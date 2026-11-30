import { Link } from 'react-router-dom'

export default function Footer() {
  return (
    <footer className="mt-20 border-t border-white/10 backdrop-blur-md bg-white/5">
      <div className="max-w-7xl mx-auto px-6 py-12">
        <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
          <div>
            <div className="flex items-center gap-2 text-white font-bold text-lg mb-3">
              <span className="text-2xl">📖</span>
              Giáo dục địa phương
            </div>
            <p className="text-white/60 text-sm leading-relaxed">
              Nền tảng học liệu số giáo dục địa phương Tuyên Quang — sách theo lớp 1–12,
              bản đồ di sản, ngân hàng câu hỏi.
            </p>
          </div>

          <div>
            <h3 className="text-white font-semibold mb-3">Liên kết</h3>
            <ul className="space-y-2 text-sm">
              <li><Link to="/thu-vien" className="text-white/60 hover:text-white transition">Thư viện sách</Link></li>
              <li><Link to="/ban-do" className="text-white/60 hover:text-white transition">Bản đồ di sản</Link></li>
              <li><Link to="/hoc-tap" className="text-white/60 hover:text-white transition">Học tập</Link></li>
              <li><Link to="/admin" className="text-white/60 hover:text-white transition">Khu quản trị</Link></li>
            </ul>
          </div>

          <div>
            <h3 className="text-white font-semibold mb-3">Về dự án</h3>
            <p className="text-white/60 text-sm leading-relaxed">
              Dữ liệu hiện tại là dữ liệu mẫu để kiểm thử. Nội dung học liệu thật
              phải được đối chiếu và đi qua quy trình duyệt trước khi xuất bản.
            </p>
          </div>
        </div>

        <div className="mt-8 pt-8 border-t border-white/10 text-center text-white/40 text-sm">
          © {new Date().getFullYear()} Giáo dục địa phương Tuyên Quang
        </div>
      </div>
    </footer>
  )
}
