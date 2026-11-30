import { useEffect, useState, useRef, type ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { BookOpen, Map as MapIcon, HelpCircle, Shield, ArrowRight, GraduationCap, Sparkles } from 'lucide-react'
import { supabase } from '../lib/supabase'
import type { HomeSection, Book } from '../lib/types'

const iconMap: Record<string, typeof BookOpen> = {
  book: BookOpen,
  map: MapIcon,
  question: HelpCircle,
  shield: Shield,
}

function useReveal() {
  useEffect(() => {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible')
            observer.unobserve(entry.target)
          }
        })
      },
      { threshold: 0.15 }
    )
    document.querySelectorAll('.reveal').forEach((el) => observer.observe(el))
    return () => observer.disconnect()
  }, [])
}

function useCountUp(target: number, duration: number = 1500, start: boolean = false) {
  const [value, setValue] = useState(0)
  useEffect(() => {
    if (!start) return
    let frame: number
    const startTime = performance.now()
    function tick(now: number) {
      const progress = Math.min((now - startTime) / duration, 1)
      const eased = 1 - Math.pow(1 - progress, 3)
      setValue(Math.floor(eased * target))
      if (progress < 1) frame = requestAnimationFrame(tick)
      else setValue(target)
    }
    frame = requestAnimationFrame(tick)
    return () => cancelAnimationFrame(frame)
  }, [target, duration, start])
  return value
}

function StatCard({ label, value, delay }: { label: string; value: string; delay: number }) {
  const ref = useRef<HTMLDivElement>(null)
  const [inView, setInView] = useState(false)
  const numericPart = parseInt(value.replace(/\D/g, '')) || 0
  const suffix = value.replace(/\d/g, '')
  const count = useCountUp(numericPart, 1500, inView)

  useEffect(() => {
    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          setInView(true)
          observer.disconnect()
        }
      },
      { threshold: 0.3 }
    )
    if (ref.current) observer.observe(ref.current)
    return () => observer.disconnect()
  }, [])

  return (
    <div
      ref={ref}
      className="card text-center reveal"
      style={{ transitionDelay: `${delay}ms` }}
    >
      <div className="text-3xl sm:text-4xl font-extrabold gradient-text">
        {count}{suffix}
      </div>
      <div className="text-sm text-white/60 mt-1">{label}</div>
    </div>
  )
}

function FeatureCard({
  icon: Icon, title, text, delay,
}: {
  icon: typeof BookOpen; title: string; text: string; delay: number
}) {
  return (
    <div
      className="card-hover group reveal"
      style={{ transitionDelay: `${delay}ms` }}
    >
      <div className="w-12 h-12 rounded-xl bg-gradient-to-br from-brand-400/30 to-accent-400/30 border border-white/10 flex items-center justify-center mb-4 group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
        <Icon className="w-6 h-6 text-white" />
      </div>
      <h3 className="text-lg font-semibold text-white mb-2 group-hover:text-brand-200 transition">
        {title}
      </h3>
      <p className="text-sm text-white/60 leading-relaxed">{text}</p>
    </div>
  )
}

export default function Home() {
  const [sections, setSections] = useState<HomeSection[]>([])
  const [books, setBooks] = useState<Book[]>([])
  const [loading, setLoading] = useState(true)

  useReveal()

  useEffect(() => {
    Promise.all([
      supabase
        .from('home_sections')
        .select('*')
        .eq('visible', true)
        .order('sort_no'),
      supabase
        .from('books')
        .select('id, title, grade_id, cover_image, description, status')
        .eq('status', 'da_xuat_ban')
        .order('updated_at', { ascending: false })
        .limit(6),
    ]).then(([secRes, bookRes]) => {
      setSections(secRes.data as HomeSection[])
      setBooks(bookRes.data as Book[])
      setLoading(false)
    })
  }, [])

  const hero = sections.find((s) => s.type === 'hero')
  const gradesSection = sections.find((s) => s.type === 'grades')
  const statsSection = sections.find((s) => s.type === 'stats')
  const featuresSection = sections.find((s) => s.type === 'features')
  const ctaSection = sections.find((s) => s.type === 'cta')

  const stats = statsSection?.body as
    | { stats?: { label: string; value: string }[] }
    | null
  const features = featuresSection?.body as
    | { features?: { icon: string; title: string; text: string }[] }
    | null
  const cta = ctaSection?.body as
    | { buttonText?: string; buttonLink?: string }
    | null

  return (
    <div className="animate-fade-in">
      {/* Hero */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 pt-20 pb-16">
        <div className="text-center max-w-3xl mx-auto">
          <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/10 border border-white/20 backdrop-blur-md text-white/70 text-sm font-medium mb-6 animate-slide-up">
            <Sparkles className="w-4 h-4 text-accent-300" />
            <span>Thư viện học liệu số Tuyên Quang</span>
          </div>
          {hero && (
            <>
              <h1 className="text-4xl sm:text-5xl md:text-6xl font-extrabold leading-tight animate-slide-up" style={{ animationDelay: '0.1s', animationFillMode: 'both' }}>
                <span className="gradient-text">{hero.title}</span>
              </h1>
              <p className="mt-6 text-lg sm:text-xl text-white/70 leading-relaxed animate-slide-up" style={{ animationDelay: '0.2s', animationFillMode: 'both' }}>
                {hero.subtitle}
              </p>
            </>
          )}
          <div className="mt-10 flex flex-wrap items-center justify-center gap-4 animate-slide-up" style={{ animationDelay: '0.3s', animationFillMode: 'both' }}>
            <Link to="/thu-vien" className="btn-primary text-lg px-8 py-3 group">
              <BookOpen className="w-5 h-5 group-hover:scale-110 transition-transform" />
              Khám phá thư viện
              <ArrowRight className="w-5 h-5 group-hover:translate-x-1 transition-transform" />
            </Link>
            <Link to="/ban-do" className="btn-secondary text-lg px-8 py-3 group">
              <MapIcon className="w-5 h-5 group-hover:scale-110 transition-transform" />
              Xem bản đồ
            </Link>
          </div>
        </div>
      </section>

      {/* Grades selector */}
      {gradesSection && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12">
          <div className="text-center mb-8 reveal">
            <div className="inline-flex items-center gap-2 text-white/60 text-sm font-medium mb-2">
              <GraduationCap className="w-4 h-4" />
              {gradesSection.title}
            </div>
            <p className="text-white/50 text-sm">{gradesSection.subtitle}</p>
          </div>
          <div className="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
            {Array.from({ length: 12 }, (_, i) => i + 1).map((grade, i) => (
              <Link
                key={grade}
                to={`/thu-vien?lop=${grade}`}
                className="card-hover text-center group reveal"
                style={{ transitionDelay: `${i * 40}ms` }}
              >
                <div className="text-3xl font-bold text-white group-hover:text-brand-200 transition">
                  {grade}
                </div>
                <div className="text-xs text-white/50 mt-1">Lớp {grade}</div>
              </Link>
            ))}
          </div>
        </section>
      )}

      {/* Stats */}
      {stats?.stats && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 py-8">
          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            {stats.stats.map((stat, i) => (
              <StatCard key={i} label={stat.label} value={stat.value} delay={i * 100} />
            ))}
          </div>
        </section>
      )}

      {/* Features */}
      {features?.features && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12">
          <div className="text-center mb-8 reveal">
            <h2 className="text-2xl sm:text-3xl font-bold text-white">
              {featuresSection?.title}
            </h2>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            {features.features.map((feat, i) => {
              const Icon = iconMap[feat.icon] ?? BookOpen
              return (
                <FeatureCard
                  key={i}
                  icon={Icon}
                  title={feat.title}
                  text={feat.text}
                  delay={i * 100}
                />
              )
            })}
          </div>
        </section>
      )}

      {/* Featured books */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12">
        <div className="flex items-center justify-between mb-8 reveal">
          <h2 className="text-2xl sm:text-3xl font-bold text-white">Sách nổi bật</h2>
          <Link
            to="/thu-vien"
            className="text-white/60 hover:text-white flex items-center gap-1 text-sm font-medium transition group"
          >
            Xem tất cả <ArrowRight className="w-4 h-4 group-hover:translate-x-1 transition-transform" />
          </Link>
        </div>

        {loading ? (
          <div className="text-center text-white/50 py-12">Đang tải…</div>
        ) : books.length === 0 ? (
          <div className="text-center text-white/50 py-12">
            Chưa có sách nào được xuất bản.
          </div>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {books.map((book, i) => (
              <Link
                key={book.id}
                to={`/doc/${book.id}`}
                className="card-hover group flex gap-4 reveal"
                style={{ transitionDelay: `${i * 80}ms` }}
              >
                <div className="w-20 h-28 rounded-lg bg-gradient-to-br from-brand-400 to-accent-500 flex items-center justify-center shrink-0 overflow-hidden group-hover:shadow-lg transition-shadow">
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
                  <div className="text-xs text-white/50 mb-1">
                    {book.grade_id ? `Lớp ${book.grade_id}` : 'Tất cả lớp'}
                  </div>
                  <h3 className="font-semibold text-white group-hover:text-brand-200 transition line-clamp-2">
                    {book.title}
                  </h3>
                  <p className="text-sm text-white/50 mt-1 line-clamp-2">
                    {book.description || 'Không có mô tả'}
                  </p>
                </div>
              </Link>
            ))}
          </div>
        )}
      </section>

      {/* CTA */}
      {cta && (
        <section className="max-w-7xl mx-auto px-4 sm:px-6 py-16">
          <div className="card text-center py-12 reveal relative overflow-hidden">
            <div className="absolute inset-0 shimmer-line opacity-30" />
            <div className="relative">
              <h2 className="text-2xl sm:text-3xl font-bold gradient-text mb-3">
                {ctaSection?.title}
              </h2>
              <p className="text-white/60 mb-6">{ctaSection?.subtitle}</p>
              <Link
                to={cta.buttonLink || '/thu-vien'}
                className="btn-primary text-lg px-8 py-3 group"
              >
                {cta.buttonText || 'Vào thư viện'}
                <ArrowRight className="w-5 h-5 group-hover:translate-x-1 transition-transform" />
              </Link>
            </div>
          </div>
        </section>
      )}
    </div>
  )
}
