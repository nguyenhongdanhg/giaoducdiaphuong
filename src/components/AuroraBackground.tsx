export default function AuroraBackground() {
  return (
    <>
      <div className="aurora-bg fixed inset-0 -z-10" />
      <div className="blob w-[420px] h-[420px] bg-brand-400 top-[-120px] left-[-100px]" />
      <div
        className="blob w-[360px] h-[360px] bg-accent-400 top-[30%] right-[-120px]"
        style={{ animationDelay: '-6s' }}
      />
      <div
        className="blob w-[320px] h-[320px] bg-brand-300 bottom-[-100px] left-[40%]"
        style={{ animationDelay: '-12s' }}
      />
    </>
  )
}
