export default function AuroraBackground() {
  return (
    <>
      <div className="aurora-bg fixed inset-0 -z-10" />
      <div className="blob w-[480px] h-[480px] bg-brand-400 top-[-140px] left-[-120px]" />
      <div
        className="blob w-[400px] h-[400px] bg-accent-400 top-[25%] right-[-140px]"
        style={{ animationDelay: '-6s' }}
      />
      <div
        className="blob w-[360px] h-[360px] bg-brand-300 bottom-[-120px] left-[35%]"
        style={{ animationDelay: '-12s' }}
      />
      <div
        className="blob w-[300px] h-[300px] bg-accent-300 top-[55%] left-[-80px]"
        style={{ animationDelay: '-3s' }}
      />
      {/* Grid overlay */}
      <div className="fixed inset-0 -z-10 opacity-[0.03] pointer-events-none"
        style={{
          backgroundImage: 'linear-gradient(rgba(255,255,255,1) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,1) 1px, transparent 1px)',
          backgroundSize: '64px 64px',
        }}
      />
    </>
  )
}
