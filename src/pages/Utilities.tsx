import { useEffect, useRef, useState } from 'react'
import { Play, Pause, RotateCcw, Plus, X, Timer as TimerIcon, Dices, Hourglass } from 'lucide-react'

type Tab = 'wheel' | 'timer'

export default function Utilities() {
  const [tab, setTab] = useState<Tab>('wheel')

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 animate-fade-in">
      <div className="text-center mb-8">
        <h1 className="text-3xl sm:text-4xl font-extrabold">
          <span className="gradient-text">Tiện ích lớp học</span>
        </h1>
        <p className="text-white/60 mt-3">
          Công cụ hỗ trợ dạy học: quay ngẫu nhiên gọi tên học sinh, đồng hồ đếm ngược và bấm giờ.
        </p>
      </div>

      <div className="flex justify-center gap-2 mb-8">
        <button
          onClick={() => setTab('wheel')}
          className={`btn ${tab === 'wheel' ? 'bg-white text-brand-700 shadow-lg' : 'btn-secondary'}`}
        >
          <Dices className="w-4 h-4" /> Vòng quay may mắn
        </button>
        <button
          onClick={() => setTab('timer')}
          className={`btn ${tab === 'timer' ? 'bg-white text-brand-700 shadow-lg' : 'btn-secondary'}`}
        >
          <Hourglass className="w-4 h-4" /> Đồng hồ
        </button>
      </div>

      {tab === 'wheel' ? <LuckyWheel /> : <TimerTools />}
    </div>
  )
}

/* ================= LUCKY WHEEL ================= */

const WHEEL_COLORS = [
  '#1535e1', '#fe4a16', '#1a2c8f', '#ffa070',
  '#3266ff', '#c62309', '#8eb5ff', '#7e1b11',
]

function LuckyWheel() {
  const [names, setNames] = useState<string>('')
  const [entries, setEntries] = useState<string[]>([])
  const [nameInput, setNameInput] = useState('')
  const [spinning, setSpinning] = useState(false)
  const [winner, setWinner] = useState<string | null>(null)
  const [rotation, setRotation] = useState(0)
  const canvasRef = useRef<HTMLCanvasElement>(null)
  const spinTimeout = useRef<number | null>(null)

  useEffect(() => {
    try {
      const saved = localStorage.getItem('gddp_wheel_names')
      if (saved) setNames(saved)
    } catch { /* ignore */ }
  }, [])

  useEffect(() => {
    const list = names.split(/[\n,;]+/).map((n) => n.trim()).filter(Boolean)
    setEntries(list)
    try { localStorage.setItem('gddp_wheel_names', names) } catch { /* ignore */ }
  }, [names])

  useEffect(() => {
    return () => {
      if (spinTimeout.current) window.clearTimeout(spinTimeout.current)
    }
  }, [])

  useEffect(() => {
    drawWheel(0)
  }, [entries])

  function drawWheel(currentRotation: number) {
    const canvas = canvasRef.current
    if (!canvas) return
    const ctx = canvas.getContext('2d')
    if (!ctx) return

    const size = canvas.width
    const center = size / 2
    const radius = center - 8
    ctx.clearRect(0, 0, size, size)

    if (entries.length === 0) {
      ctx.beginPath()
      ctx.arc(center, center, radius, 0, Math.PI * 2)
      ctx.fillStyle = 'rgba(255,255,255,0.1)'
      ctx.fill()
      ctx.fillStyle = 'rgba(255,255,255,0.5)'
      ctx.font = '16px "Be Vietnam Pro", sans-serif'
      ctx.textAlign = 'center'
      ctx.fillText('Thêm tên để bắt đầu', center, center)
      return
    }

    const arc = (Math.PI * 2) / entries.length

    for (let i = 0; i < entries.length; i++) {
      const startAngle = currentRotation + i * arc - Math.PI / 2
      ctx.beginPath()
      ctx.moveTo(center, center)
      ctx.arc(center, center, radius, startAngle, startAngle + arc)
      ctx.closePath()
      ctx.fillStyle = WHEEL_COLORS[i % WHEEL_COLORS.length]
      ctx.fill()

      // Separator
      ctx.strokeStyle = 'rgba(255,255,255,0.25)'
      ctx.lineWidth = 1
      ctx.stroke()

      // Label
      ctx.save()
      ctx.translate(center, center)
      ctx.rotate(startAngle + arc / 2)
      ctx.textAlign = 'right'
      ctx.fillStyle = '#ffffff'
      ctx.font = `600 ${entries.length > 16 ? 11 : 14}px "Be Vietnam Pro", sans-serif`
      const label = entries[i].length > 18 ? entries[i].slice(0, 17) + '…' : entries[i]
      ctx.fillText(label, radius - 14, 5)
      ctx.restore()
    }

    // Outer ring
    ctx.beginPath()
    ctx.arc(center, center, radius, 0, Math.PI * 2)
    ctx.strokeStyle = 'rgba(255,255,255,0.4)'
    ctx.lineWidth = 4
    ctx.stroke()

    // Center hub
    ctx.beginPath()
    ctx.arc(center, center, 24, 0, Math.PI * 2)
    ctx.fillStyle = 'rgba(255,255,255,0.9)'
    ctx.fill()
    ctx.fillStyle = '#1a2c8f'
    ctx.font = 'bold 12px "Be Vietnam Pro", sans-serif'
    ctx.textAlign = 'center'
    ctx.textBaseline = 'middle'
    ctx.fillText('QUAY', center, center)
  }

  function addName() {
    const value = nameInput.trim()
    if (!value) return
    setNames((prev) => (prev ? prev + '\n' + value : value))
    setNameInput('')
    setWinner(null)
  }

  function removeName(index: number) {
    const list = names.split(/[\n,;]+/).filter(Boolean)
    list.splice(index, 1)
    setNames(list.join('\n'))
    setWinner(null)
  }

  function spin() {
    if (spinning || entries.length === 0) return
    setSpinning(true)
    setWinner(null)

    const winnerIndex = Math.floor(Math.random() * entries.length)
    const arc = 360 / entries.length
    // Pointer at top (0deg). Wheel rotates clockwise.
    // To land winner segment under the pointer:
    const targetRotation =
      360 * 6 + (360 - (winnerIndex * arc + arc / 2))

    const startRotation = rotation % 360
    const duration = 4500
    const startTime = performance.now()

    function animate(now: number) {
      const progress = Math.min((now - startTime) / duration, 1)
      // ease-out quint
      const eased = 1 - Math.pow(1 - progress, 5)
      const current = startRotation + (targetRotation - startRotation) * eased
      setRotation(current)
      drawWheel((current * Math.PI) / 180)
      if (progress < 1) {
        requestAnimationFrame(animate)
      } else {
        setSpinning(false)
        setWinner(entries[winnerIndex])
      }
    }
    requestAnimationFrame(animate)
  }

  return (
    <div className="grid grid-cols-1 lg:grid-cols-5 gap-6">
      {/* Wheel */}
      <div className="lg:col-span-3 card flex flex-col items-center">
        <div className="relative">
          {/* Pointer */}
          <div className="absolute top-[-6px] left-1/2 -translate-x-1/2 z-10">
            <div className="w-0 h-0 border-l-[12px] border-r-[12px] border-t-[20px] border-l-transparent border-r-transparent border-t-accent-500 drop-shadow-lg" />
          </div>
          <canvas
            ref={canvasRef}
            width={360}
            height={360}
            className="max-w-full h-auto"
          />
        </div>

        <button
          onClick={spin}
          disabled={spinning || entries.length === 0}
          className="btn-dark mt-6 text-lg px-10 py-3 disabled:opacity-40 disabled:cursor-not-allowed"
        >
          {spinning ? 'Đang quay…' : 'Quay ngay'}
        </button>

        {winner && !spinning && (
          <div className="mt-4 text-center animate-slide-up">
            <div className="text-sm text-white/60">Người được chọn là:</div>
            <div className="text-2xl font-extrabold gradient-text mt-1">{winner}</div>
          </div>
        )}

        <div className="mt-4 text-xs text-white/40 text-center">
          Mẹo: bấm F11 để chiếu toàn màn hình trước khi quay cho học sinh dễ xem.
        </div>
      </div>

      {/* Name list */}
      <div className="lg:col-span-2 card">
        <h3 className="font-semibold text-white mb-3 flex items-center gap-2">
          <Dices className="w-4 h-4" /> Danh sách tên
        </h3>

        <div className="flex gap-2 mb-3">
          <input
            value={nameInput}
            onChange={(e) => setNameInput(e.target.value)}
            onKeyDown={(e) => e.key === 'Enter' && addName()}
            placeholder="Nhập tên học sinh…"
            className="input-dark flex-1"
          />
          <button onClick={addName} className="btn-dark shrink-0">
            <Plus className="w-4 h-4" />
          </button>
        </div>

        {entries.length === 0 ? (
          <p className="text-sm text-white/40 py-6 text-center">
            Chưa có tên nào. Nhập từng tên hoặc dán danh sách vào ô bên dưới.
          </p>
        ) : (
          <div className="flex flex-wrap gap-2 mb-3 max-h-48 overflow-y-auto scrollbar-light">
            {entries.map((name, i) => (
              <span
                key={`${name}-${i}`}
                className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-sm text-white"
              >
                {name}
                <button
                  onClick={() => removeName(i)}
                  className="text-white/50 hover:text-white transition"
                  aria-label={`Xoá ${name}`}
                >
                  <X className="w-3.5 h-3.5" />
                </button>
              </span>
            ))}
          </div>
        )}

        <div className="mt-3">
          <label className="block text-sm font-medium text-white/70 mb-1">
            Danh sách nhanh (mỗi tên một dòng)
          </label>
          <textarea
            value={names}
            onChange={(e) => setNames(e.target.value)}
            rows={5}
            placeholder={'Nguyễn Văn A\nTrần Thị B\nLê Văn C'}
            className="input-dark text-sm"
          />
        </div>

        <div className="mt-2 text-xs text-white/40">
          {entries.length} tên trong vòng quay. Danh sách được lưu tự động trên máy bạn.
        </div>
      </div>
    </div>
  )
}

/* ================= TIMERS ================= */

function formatClock(seconds: number) {
  const m = Math.floor(seconds / 60)
  const s = seconds % 60
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
}

function formatStopwatch(ms: number) {
  const total = Math.floor(ms / 1000)
  const m = Math.floor(total / 60)
  const s = total % 60
  const cs = Math.floor((ms % 1000) / 10)
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}.${String(cs).padStart(2, '0')}`
}

function TimerTools() {
  return (
    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <CountdownTimer />
      <Stopwatch />
    </div>
  )
}

function CountdownTimer() {
  const [minutes, setMinutes] = useState(5)
  const [secondsLeft, setSecondsLeft] = useState(5 * 60)
  const [running, setRunning] = useState(false)
  const [done, setDone] = useState(false)
  const intervalRef = useRef<number | null>(null)

  useEffect(() => {
    if (!running) return
    intervalRef.current = window.setInterval(() => {
      setSecondsLeft((prev) => {
        if (prev <= 1) {
          setRunning(false)
          setDone(true)
          playBeep()
          return 0
        }
        return prev - 1
      })
    }, 1000)
    return () => {
      if (intervalRef.current) window.clearInterval(intervalRef.current)
    }
  }, [running])

  useEffect(() => {
    if (!running) {
      setSecondsLeft(minutes * 60)
      setDone(false)
    }
  }, [minutes])

  function playBeep() {
    try {
      const ctx = new AudioContext()
      const osc = ctx.createOscillator()
      const gain = ctx.createGain()
      osc.connect(gain)
      gain.connect(ctx.destination)
      osc.frequency.value = 880
      gain.gain.setValueAtTime(0.3, ctx.currentTime)
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 1)
      osc.start(ctx.currentTime)
      osc.stop(ctx.currentTime + 1)
    } catch { /* ignore */ }
  }

  function reset() {
    setRunning(false)
    setDone(false)
    setSecondsLeft(minutes * 60)
  }

  const progress = minutes > 0 ? secondsLeft / (minutes * 60) : 0
  const low = secondsLeft <= 30 && secondsLeft > 0

  return (
    <div className="card flex flex-col items-center">
      <h3 className="font-semibold text-white mb-6 flex items-center gap-2 self-start">
        <TimerIcon className="w-4 h-4" /> Đếm ngược
      </h3>

      <div className="relative w-48 h-48">
        <svg viewBox="0 0 100 100" className="w-full h-full -rotate-90">
          <circle cx="50" cy="50" r="45" fill="none" stroke="rgba(255,255,255,0.1)" strokeWidth="6" />
          <circle
            cx="50" cy="50" r="45" fill="none"
            stroke={done ? '#22c55e' : low ? '#fe4a16' : '#598dff'}
            strokeWidth="6"
            strokeLinecap="round"
            strokeDasharray={2 * Math.PI * 45}
            strokeDashoffset={2 * Math.PI * 45 * (1 - progress)}
            className="transition-all duration-1000 ease-linear"
          />
        </svg>
        <div className="absolute inset-0 flex flex-col items-center justify-center">
          <div className={`text-4xl font-extrabold tabular-nums ${done ? 'text-green-400' : low ? 'text-accent-400' : 'text-white'} ${low && running ? 'animate-pulse' : ''}`}>
            {formatClock(secondsLeft)}
          </div>
          {done && <div className="text-sm text-green-400 mt-1">Hết giờ!</div>}
        </div>
      </div>

      <div className="flex items-center gap-2 mt-6">
        {[1, 3, 5, 10, 15].map((m) => (
          <button
            key={m}
            onClick={() => { setMinutes(m); reset(); setSecondsLeft(m * 60) }}
            disabled={running}
            className={`px-3 py-1.5 rounded-lg text-sm font-medium transition disabled:opacity-40 ${
              minutes === m
                ? 'bg-white text-brand-700'
                : 'bg-white/10 text-white/70 hover:bg-white/20'
            }`}
          >
            {m}p
          </button>
        ))}
      </div>

      <div className="flex gap-3 mt-5">
        <button
          onClick={() => { if (done) reset(); setRunning(!running) }}
          disabled={done}
          className={`btn ${running ? 'bg-white/20 text-white' : 'btn-dark'} disabled:opacity-40`}
        >
          {running ? <Pause className="w-4 h-4" /> : <Play className="w-4 h-4" />}
          {running ? 'Tạm dừng' : 'Bắt đầu'}
        </button>
        <button onClick={reset} className="btn-secondary">
          <RotateCcw className="w-4 h-4" /> Đặt lại
        </button>
      </div>
    </div>
  )
}

function Stopwatch() {
  const [elapsed, setElapsed] = useState(0)
  const [running, setRunning] = useState(false)
  const [laps, setLaps] = useState<number[]>([])
  const startRef = useRef<number>(0)
  const intervalRef = useRef<number | null>(null)

  useEffect(() => {
    if (!running) return
    startRef.current = performance.now() - elapsed
    intervalRef.current = window.setInterval(() => {
      setElapsed(performance.now() - startRef.current)
    }, 50)
    return () => {
      if (intervalRef.current) window.clearInterval(intervalRef.current)
    }
  }, [running])

  function reset() {
    setRunning(false)
    setElapsed(0)
    setLaps([])
  }

  function addLap() {
    if (!running) return
    setLaps((prev) => [elapsed, ...prev])
  }

  return (
    <div className="card flex flex-col items-center">
      <h3 className="font-semibold text-white mb-6 flex items-center gap-2 self-start">
        <Hourglass className="w-4 h-4" /> Bấm giờ
      </h3>

      <div className="text-5xl font-extrabold text-white tabular-nums tracking-tight">
        {formatStopwatch(elapsed)}
      </div>

      <div className="flex gap-3 mt-6">
        <button
          onClick={() => setRunning(!running)}
          className={`btn ${running ? 'bg-white/20 text-white' : 'btn-dark'}`}
        >
          {running ? <Pause className="w-4 h-4" /> : <Play className="w-4 h-4" />}
          {running ? 'Dừng' : elapsed > 0 ? 'Tiếp tục' : 'Bắt đầu'}
        </button>
        <button onClick={addLap} disabled={!running} className="btn-secondary disabled:opacity-40">
          Lap
        </button>
        <button onClick={reset} className="btn-secondary">
          <RotateCcw className="w-4 h-4" /> Đặt lại
        </button>
      </div>

      {laps.length > 0 && (
        <div className="w-full mt-5 max-h-40 overflow-y-auto scrollbar-light">
          <table className="w-full text-sm">
            <tbody className="divide-y divide-white/10">
              {laps.map((lap, i) => (
                <tr key={i}>
                  <td className="py-1.5 text-white/60">Lượt {laps.length - i}</td>
                  <td className="py-1.5 text-right text-white tabular-nums">
                    {formatStopwatch(lap)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}
