import { useState, useEffect, useRef, useCallback } from 'react';
import { motion, AnimatePresence } from 'motion/react';
import PanexUserPanel from './PanexUserPanel';
import PanexAdminPanel from './PanexAdminPanel';

const DEMO_DURATION = 5 * 60;

type ViewMode = 'user' | 'admin';

interface DemoSiteProps {
  onExit: () => void;
}

export default function DemoSite({ onExit }: DemoSiteProps) {
  const [timeLeft, setTimeLeft] = useState(DEMO_DURATION);
  const [viewMode, setViewMode] = useState<ViewMode>('user');
  const [showDemoNotice, setShowDemoNotice] = useState(false);
  const intervalRef = useRef<ReturnType<typeof setInterval> | null>(null);

  useEffect(() => {
    setShowDemoNotice(true);
  }, []);

  const clearTimer = useCallback(() => {
    if (intervalRef.current) {
      clearInterval(intervalRef.current);
      intervalRef.current = null;
    }
  }, []);

  useEffect(() => {
    intervalRef.current = setInterval(() => {
      setTimeLeft((prev) => {
        if (prev <= 1) {
          clearTimer();
          onExit();
          return 0;
        }
        return prev - 1;
      });
    }, 1000);

    return clearTimer;
  }, [onExit, clearTimer]);

  const minutes = Math.floor(timeLeft / 60);
  const seconds = timeLeft % 60;
  const timeStr = `${minutes}:${seconds.toString().padStart(2, '0')}`;
  const progress = (timeLeft / DEMO_DURATION) * 100;

  return (
    <div className="demo-site-wrapper" style={{
      minHeight: '100vh',
      background: '#0f172a',
      display: 'flex',
      flexDirection: 'column',
      fontFamily: 'Vazirmatn, -apple-system, sans-serif',
    }}>
      {/* DEMO HEADER BAR */}
      <header style={{
        background: 'linear-gradient(135deg, #1e293b, #0f172a)',
        borderBottom: '1px solid rgba(99,102,241,0.2)',
        padding: '0 16px',
        height: '56px',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'space-between',
        direction: 'rtl',
        position: 'sticky',
        top: 0,
        zIndex: 9999,
      }}>
        <div style={{display:'flex',alignItems:'center',gap:'12px'}}>
          <div style={{
            width:'32px',height:'32px',borderRadius:'10px',
            background:'linear-gradient(135deg, #6366f1, #8b5cf6)',
            display:'flex',alignItems:'center',justifyContent:'center',
            color:'white',fontWeight:900,fontSize:'16px'
          }}>P</div>
          <span style={{color:'#e2e8f0',fontWeight:700,fontSize:'13px'}}>محیط دموی پَنِکس</span>
          <span style={{
            background:'rgba(52,211,153,0.15)',color:'#34d399',
            fontSize:'10px',fontWeight:700,padding:'2px 8px',
            borderRadius:'20px',border:'1px solid rgba(52,211,153,0.2)'
          }}>● زنده</span>
        </div>

        {/* VIEW MODE SELECTOR */}
        <div style={{display:'flex',gap:'4px',background:'rgba(15,23,42,0.8)',padding:'3px',borderRadius:'10px',border:'1px solid rgba(99,102,241,0.15)'}}>
          {([
            { key: 'user' as ViewMode, label: 'پنل کاربری' },
            { key: 'admin' as ViewMode, label: 'پیشخوان ادمین' },
          ]).map(v => (
            <button key={v.key} onClick={() => setViewMode(v.key)} style={{
              padding:'6px 14px',borderRadius:'8px',border:'none',
              background: viewMode === v.key ? '#6366f1' : 'transparent',
              color: viewMode === v.key ? 'white' : '#64748b',
              fontSize:'11px',fontWeight:700,cursor:'pointer',
              transition:'all 0.2s',
            }}>{v.label}</button>
          ))}
        </div>

        <div style={{display:'flex',alignItems:'center',gap:'16px'}}>
          {/* TIMER */}
          <div style={{display:'flex',alignItems:'center',gap:'8px',direction:'ltr'}}>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2">
              <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
            </svg>
            <div style={{display:'flex',flexDirection:'column',alignItems:'center',gap:'2px'}}>
              <span style={{color:'#f59e0b',fontWeight:700,fontSize:'14px',fontFamily:'monospace',direction:'ltr'}}>{timeStr}</span>
              <div style={{width:'60px',height:'3px',background:'rgba(255,255,255,0.1)',borderRadius:'2px',overflow:'hidden'}}>
                <div style={{width:`${progress}%`,height:'100%',background:'#f59e0b',borderRadius:'2px',transition:'width 1s linear'}} />
              </div>
            </div>
          </div>

          <button onClick={onExit} style={{
            background:'rgba(239,68,68,0.12)',color:'#f87171',
            border:'1px solid rgba(239,68,68,0.2)',
            padding:'6px 16px',borderRadius:'10px',
            fontSize:'12px',fontWeight:700,cursor:'pointer',
            display:'flex',alignItems:'center',gap:'6px',
          }}>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            خروج از دمو
          </button>
        </div>
      </header>

      {/* CONTENT */}
      <div style={{flex:1,overflow:'auto',background:'#f1f5f9'}}>
        {viewMode === 'admin' ? <PanexAdminPanel /> : <PanexUserPanel />}
      </div>

      <AnimatePresence>
        {showDemoNotice && (
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 0.3 }}
            style={{
              position:'fixed',inset:0,zIndex:100000,
              background:'rgba(15,23,42,0.7)',backdropFilter:'blur(8px)',
              display:'flex',alignItems:'center',justifyContent:'center',
              direction:'rtl',padding:'20px',
            }}
            onClick={() => setShowDemoNotice(false)}
          >
            <motion.div
              initial={{ opacity:0, scale:0.9, y:30 }}
              animate={{ opacity:1, scale:1, y:0 }}
              exit={{ opacity:0, scale:0.95, y:20 }}
              transition={{ type:'spring', stiffness:300, damping:25 }}
              onClick={(e: React.MouseEvent) => e.stopPropagation()}
              style={{
                background:'linear-gradient(145deg, #1e293b, #0f172a)',
                border:'1px solid rgba(99,102,241,0.2)',
                borderRadius:'24px',padding:'40px 36px',
                maxWidth:'480px',width:'100%',
                textAlign:'center',position:'relative',
                boxShadow:'0 25px 60px rgba(0,0,0,0.5)',
              }}
            >
              <div style={{
                width:'64px',height:'64px',borderRadius:'20px',
                background:'linear-gradient(135deg, #6366f1, #8b5cf6)',
                display:'flex',alignItems:'center',justifyContent:'center',
                margin:'0 auto 20px',fontSize:'28px',fontWeight:900,color:'white',
              }}>P</div>

              <h2 style={{
                color:'#f1f5f9',fontSize:'20px',fontWeight:800,
                margin:'0 0 8px',lineHeight:1.4,
              }}>
                نسخه دمو / پیش‌نمایش
              </h2>

              <p style={{
                color:'#94a3b8',fontSize:'13px',lineHeight:1.8,
                margin:'0 0 24px',fontWeight:500,
              }}>
                این محیط صرفاً برای نمایش <strong style={{color:'#c7d2fe'}}>حداقلی</strong> از امکانات پنل کاربری پَنِکس آماده شده است.
                نسخه خریداری شده شامل تمام ماژول‌ها، قابلیت‌ها و تنظیمات حرفه‌ای می‌باشد.
              </p>

              <div style={{
                background:'rgba(99,102,241,0.08)',
                border:'1px solid rgba(99,102,241,0.15)',
                borderRadius:'12px',padding:'14px 16px',marginBottom:'24px',
                display:'flex',alignItems:'center',gap:'10px',
                fontSize:'12px',color:'#a5b4fc',fontWeight:600,textAlign:'right',
              }}>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#818cf8" stroke-width="2" style={{flexShrink:0}}>
                  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
                <span>نسخه کامل با گارانتی بازگشت وجه و پشتیبانی مادام‌العرض ارائه می‌شود.</span>
              </div>

              <button
                onClick={() => setShowDemoNotice(false)}
                style={{
                  width:'100%',padding:'12px 24px',border:'none',borderRadius:'12px',
                  background:'linear-gradient(135deg, #6366f1, #8b5cf6)',
                  color:'white',fontSize:'14px',fontWeight:700,cursor:'pointer',
                  transition:'all 0.2s',display:'flex',alignItems:'center',justifyContent:'center',gap:'8px',
                  boxShadow:'0 4px 20px rgba(99,102,241,0.3)',
                }}
                onMouseEnter={(e) => { e.currentTarget.style.transform = 'translateY(-1px)'; e.currentTarget.style.boxShadow = '0 6px 28px rgba(99,102,241,0.4)'; }}
                onMouseLeave={(e) => { e.currentTarget.style.transform = 'none'; e.currentTarget.style.boxShadow = '0 4px 20px rgba(99,102,241,0.3)'; }}
              >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                  <polyline points="20 6 9 17 4 12"/>
                </svg>
                شروع کن!
              </button>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}
