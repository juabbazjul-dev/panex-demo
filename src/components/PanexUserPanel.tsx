import { useState } from 'react';

const MENUS = [
  { id: 'dashboard', label: 'پیشخوان', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>' },
  { id: 'orders', label: 'سفارشات', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>' },
  { id: 'downloads', label: 'دانلودی‌ها', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>' },
  { id: 'support', label: 'پشتیبانی', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>' },
  { id: 'wallet', label: 'کیف پول', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>' },
  { id: 'club', label: 'کلاب', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>' },
  { id: 'addresses', label: 'آدرس‌ها', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>' },
  { id: 'reviews', label: 'دیدگاه‌ها', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="10" x2="15" y2="10"/></svg>' },
  { id: 'profile', label: 'پروفایل', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>' },
  { id: 'logout', label: 'خروج', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>' },
];

const RECENT_ORDERS = [
  { id: '2847', date: '۳ روز پیش', status: 'processing', total: 587000, items: 3 },
  { id: '2846', date: '۵ روز پیش', status: 'delivered', total: 245000, items: 1 },
  { id: '2845', date: '۱ هفته پیش', status: 'delivered', total: 1200000, items: 5 },
];

const TRANSACTIONS = [
  { desc: 'شارژ کیف پول', amount: 200000, date: '۲ ساعت پیش', type: 'deposit' },
  { desc: 'خرید محصول', amount: -187000, date: '۱ روز پیش', type: 'charge' },
  { desc: 'پاداش ثبت نظر', amount: 5000, date: '۳ روز پیش', type: 'reward' },
  { desc: 'شارژ کیف پول', amount: 500000, date: '۱ هفته پیش', type: 'deposit' },
];

const CLUB_TIERS = [
  { min: 0, label: 'برنزی' },
  { min: 100, label: 'نقره‌ای' },
  { min: 500, label: 'طلایی' },
  { min: 2000, label: 'الماسی' },
];

export default function PanexUserPanel() {
  const [tab, setTab] = useState('dashboard');
  const [walletBalance] = useState(785000);

  const renderTab = () => {
    switch (tab) {
      case 'dashboard': return renderDashboard();
      case 'orders': return renderOrders();
      case 'wallet': return renderWallet();
      case 'club': return renderClub();
      case 'support': return renderSupport();
      case 'profile': return renderProfile();
      default: return renderDashboard();
    }
  };

  const renderDashboard = () => (
    <>
      <div className="pnx-hero">
        <div className="pnx-hero-orb pnx-hero-orb-1"></div>
        <div className="pnx-hero-orb pnx-hero-orb-2"></div>
        <div className="pnx-hero-orb pnx-hero-orb-3"></div>
        <div className="pnx-hero-grid"></div>
        <div className="pnx-hero-content">
          <div className="pnx-hero-main">
            <div className="pnx-hero-avatar-wrap">
              <img src="https://ui-avatars.com/api/?name=کاربر+دمو&background=4f46e5&color=fff&size=80" alt="" className="pnx-hero-avatar" />
              <span className="pnx-hero-online online"></span>
            </div>
            <div className="pnx-hero-text">
              <div className="pnx-hero-greeting">صبح زیبایتان بخیر</div>
              <h1>کاربر دمو</h1>
              <p>به پنل کاربری خود خوش آمدید. از اینجا می‌توانید سفارشات، دانلودی‌ها، پروفایل و سایر بخش‌ها را مدیریت کنید.</p>
              <div className="pnx-hero-meta">
                <span className="pnx-hero-badge">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                  ۱۲۵ روز عضویت
                </span>
                <span className="pnx-hero-badge">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="17"/></svg>
                  ۸ سفارش
                </span>
                <span className="pnx-hero-badge">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"/></svg>
                  ۳۲۰ امتیاز
                </span>
              </div>
            </div>
          </div>
          <div className="pnx-hero-stats">
            <div className="pnx-hero-stat-card">
              <div className="pnx-hero-stat-icon" style={{background:'rgba(16,185,129,0.15)',color:'#10b981'}}>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
              </div>
              <div>
                <span className="pnx-hero-stat-label">کیف پول</span>
                <span className="pnx-hero-stat-value">{walletBalance.toLocaleString('fa-IR')} <small>تومان</small></span>
              </div>
            </div>
            <div className="pnx-hero-stat-card">
              <div className="pnx-hero-stat-icon" style={{background:'rgba(245,158,11,0.15)',color:'#f59e0b'}}>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="10" x2="15" y2="10"/></svg>
              </div>
              <div>
                <span className="pnx-hero-stat-label">نظرات</span>
                <span className="pnx-hero-stat-value">۱۲</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div className="pnx-stats">
        <div className="pnx-stat-card">
          <div className="pnx-stat-icon" style={{background:'#ecfdf5',color:'#059669'}}>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
          </div>
          <div className="pnx-stat-info">
            <p className="pnx-stat-label">موجودی کیف پول</p>
            <p className="pnx-stat-value">{walletBalance.toLocaleString('fa-IR')} تومان</p>
          </div>
        </div>
        <div className="pnx-stat-card">
          <div className="pnx-stat-icon" style={{background:'#eef2ff',color:'#4f46e5'}}>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
          </div>
          <div className="pnx-stat-info">
            <p className="pnx-stat-label">تعداد کل سفارشات</p>
            <p className="pnx-stat-value">۸ سفارش</p>
          </div>
        </div>
        <div className="pnx-stat-card">
          <div className="pnx-stat-icon" style={{background:'#fffbeb',color:'#f59e0b'}}>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="10" x2="15" y2="10"/></svg>
          </div>
          <div className="pnx-stat-info">
            <p className="pnx-stat-label">نظرات ثبت شده</p>
            <p className="pnx-stat-value">۱۲ نظر</p>
          </div>
        </div>
        <div className="pnx-stat-card">
          <div className="pnx-stat-icon" style={{background:'#fef2f2',color:'#dc2626'}}>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          </div>
          <div className="pnx-stat-info">
            <p className="pnx-stat-label">تیکت‌های فعال</p>
            <p className="pnx-stat-value">۲ مورد</p>
          </div>
        </div>
      </div>

      <div className="pnx-card" style={{padding:'24px',marginBottom:'20px'}}>
        <h3 style={{margin:'0 0 16px',fontSize:'15px',fontWeight:700}}>تراکنش‌های اخیر</h3>
        <div className="pnx-transaction-list">
          {TRANSACTIONS.map((tx, i) => (
            <div key={i} className="pnx-transaction-item">
              <div className="pnx-transaction-info">
                <span className="pnx-transaction-desc">{tx.desc}</span>
                <span className="pnx-transaction-date">{tx.date}</span>
              </div>
              <span className={`pnx-transaction-amount ${tx.amount > 0 ? 'pnx-transaction-positive' : 'pnx-transaction-negative'}`}>
                {tx.amount > 0 ? '+' : ''}{Math.abs(tx.amount).toLocaleString('fa-IR')} تومان
              </span>
            </div>
          ))}
        </div>
      </div>

      <div className="pnx-card" style={{padding:'24px',marginBottom:'20px'}}>
        <h3 style={{margin:'0 0 16px',fontSize:'15px',fontWeight:700}}>سفارشات اخیر</h3>
        <div className="pnx-table-wrap">
          <table className="pnx-table">
            <thead>
              <tr>
                <th>شماره</th>
                <th>تاریخ</th>
                <th>وضعیت</th>
                <th>مبلغ</th>
              </tr>
            </thead>
            <tbody>
              {RECENT_ORDERS.map((o, i) => (
                <tr key={i}>
                  <td>#{o.id}</td>
                  <td>{o.date}</td>
                  <td><span className={`pnx-badge ${o.status === 'delivered' ? 'pnx-badge-success' : 'pnx-badge-warning'}`}>{o.status === 'delivered' ? 'تحویل شده' : 'در حال پردازش'}</span></td>
                  <td>{o.total.toLocaleString('fa-IR')} تومان</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </>
  );

  const renderOrders = () => (
    <div className="pnx-card" style={{padding:'24px'}}>
      <h3 style={{margin:'0 0 16px',fontSize:'15px',fontWeight:700}}>سفارشات من</h3>
      {RECENT_ORDERS.map((o, i) => (
        <div key={i} className="pnx-order-item" style={{display:'flex',justifyContent:'space-between',alignItems:'center',padding:'12px 0',borderBottom:'1px solid var(--pnx-border)'}}>
          <div>
            <strong>سفارش #{o.id}</strong>
            <p style={{fontSize:'12px',color:'var(--pnx-text-muted)'}}>{o.date} - {o.items} کالا</p>
          </div>
          <div style={{textAlign:'left'}}>
            <p style={{fontWeight:700}}>{o.total.toLocaleString('fa-IR')} تومان</p>
            <span className={`pnx-badge ${o.status === 'delivered' ? 'pnx-badge-success' : 'pnx-badge-warning'}`}>{o.status === 'delivered' ? 'تحویل شده' : 'در حال پردازش'}</span>
          </div>
        </div>
      ))}
    </div>
  );

  const renderWallet = () => (
    <div className="pnx-wallet-page">
      <div className="pnx-wallet-balance-card">
        <div className="pnx-wallet-balance-icon">
          <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
        </div>
        <div>
          <p className="pnx-wallet-balance-label">موجودی کیف پول</p>
          <p className="pnx-wallet-balance-amount">{walletBalance.toLocaleString('fa-IR')} <span>تومان</span></p>
        </div>
      </div>
      <div className="pnx-card pnx-card-noshadow" style={{padding:'24px'}}>
        <h3 style={{margin:'0 0 16px',fontSize:'15px',fontWeight:700}}>تاریخچه تراکنش‌ها</h3>
        <div className="pnx-transaction-list">
          {TRANSACTIONS.map((tx, i) => (
            <div key={i} className="pnx-transaction-item">
              <div className="pnx-transaction-info">
                <span className="pnx-transaction-desc">{tx.desc}</span>
                <span className="pnx-transaction-date">{tx.date}</span>
              </div>
              <span className={`pnx-transaction-amount ${tx.amount > 0 ? 'pnx-transaction-positive' : 'pnx-transaction-negative'}`}>
                {tx.amount > 0 ? '+' : ''}{Math.abs(tx.amount).toLocaleString('fa-IR')} تومان
              </span>
            </div>
          ))}
        </div>
      </div>
    </div>
  );

  const renderClub = () => {
    const coins = 320;
    const currentTier = 1;
    const nextTier = CLUB_TIERS[currentTier + 1];
    const progress = nextTier ? Math.min(100, Math.round((coins - CLUB_TIERS[currentTier].min) / (nextTier.min - CLUB_TIERS[currentTier].min) * 100)) : 100;
    const remaining = nextTier ? nextTier.min - coins : 0;

    return (
      <div className="pnx-club-page">
        <div className="pnx-club-hero">
          <div className="pnx-club-orb pnx-club-orb-1"></div>
          <div className="pnx-club-orb pnx-club-orb-2"></div>
          <div className="pnx-club-hero-content">
            <div className="pnx-club-coins-card">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
              <div>
                <div className="pnx-club-coins-label">امتیازهای من</div>
                <div className="pnx-club-coins-amount">{coins.toLocaleString('fa-IR')} <span>امتیاز</span></div>
              </div>
            </div>
            <div className="pnx-club-hero-stats">
              <div className="pnx-club-stars">
                {CLUB_TIERS.map((_, s) => (
                  <span key={s} className={`pnx-club-star ${s <= currentTier ? 'active' : ''}`}>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill={s <= currentTier ? 'currentColor' : 'none'} stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                  </span>
                ))}
              </div>
              <div className="pnx-club-level-text">سطح {currentTier + 1} از {CLUB_TIERS.length}</div>
            </div>
          </div>
          {nextTier && (
            <div className="pnx-club-progress">
              <div className="pnx-club-progress-labels">
                <span>{CLUB_TIERS[currentTier].label}</span>
                <span>{remaining.toLocaleString('fa-IR')} امتیاز تا سطح بعدی</span>
                <span>{nextTier.label}</span>
              </div>
              <div className="pnx-club-progress-bar">
                <div className="pnx-club-progress-fill" style={{width:`${progress}%`}}></div>
              </div>
            </div>
          )}
        </div>
      </div>
    );
  };

  const renderSupport = () => (
    <div className="pnx-card" style={{padding:'24px'}}>
      <h3 style={{margin:'0 0 16px',fontSize:'15px',fontWeight:700}}>تیکت‌های پشتیبانی</h3>
      <div className="pnx-empty-state" style={{textAlign:'center',padding:'40px 20px'}}>
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style={{color:'var(--pnx-text-muted)',marginBottom:'12px'}}><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <p style={{color:'var(--pnx-text-muted)'}}>هنوز تیکتی ثبت نکرده‌اید.</p>
        <button className="pnx-btn pnx-btn-primary" style={{marginTop:'12px'}}>ایجاد تیکت جدید</button>
      </div>
    </div>
  );

  const renderProfile = () => (
    <div className="pnx-card" style={{padding:'24px'}}>
      <h3 style={{margin:'0 0 16px',fontSize:'15px',fontWeight:700}}>پروفایل کاربری</h3>
      <div style={{display:'flex',flexDirection:'column',alignItems:'center',gap:'16px',padding:'24px'}}>
        <img src="https://ui-avatars.com/api/?name=کاربر+دمو&background=4f46e5&color=fff&size=96" alt="" style={{width:'96px',height:'96px',borderRadius:'50%',border:'4px solid var(--pnx-border)'}} />
        <h4 style={{margin:0}}>کاربر دمو</h4>
        <p style={{color:'var(--pnx-text-muted)',fontSize:'13px'}}>demo@panex.ir</p>
        <button className="pnx-btn pnx-btn-primary">ویرایش پروفایل</button>
      </div>
    </div>
  );

  return (
    <div className="pnx-wrapper pnx-animate-in" data-pnx-dark-mode="light">
      <header className="pnx-header">
        <div className="pnx-header-inner">
          <div className="pnx-header-left">
            <button className="pnx-hamburger">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <img src="/panex-assets/images/Logo/Panex_Logo.webp" alt="" style={{height:'48px',width:'auto',borderRadius:'12px'}} />
            <div>
              <div className="pnx-header-title">پنل کاربری پَنِکس</div>
              <div className="pnx-header-subtitle">نسخه دمو | تیم ریزمون</div>
            </div>
          </div>
          <div className="pnx-header-right">
            <div className="pnx-wallet-widget">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
              <span>موجودی</span>
              <strong>{walletBalance.toLocaleString('fa-IR')} تومان</strong>
            </div>
            <div className="pnx-notif-btn">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
              <span className="pnx-notif-count">۳</span>
            </div>
            <img src="https://ui-avatars.com/api/?name=کاربر+دمو&background=4f46e5&color=fff&size=36" alt="" className="pnx-avatar-sm" />
          </div>
        </div>
      </header>

      <div className="pnx-mobile-overlay" style={{display:'none'}}>
        <div className="pnx-mobile-backdrop"></div>
        <div className="pnx-mobile-sidebar">
          <div className="pnx-mobile-sidebar-header">
            <span className="pnx-header-title">منوی پنل</span>
            <button className="pnx-mobile-close">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
          </div>
        </div>
      </div>

      <div className="pnx-main-grid">
        <aside className="pnx-sidebar">
          <div className="pnx-profile-card">
            <img src="https://ui-avatars.com/api/?name=کاربر+دمو&background=4f46e5&color=fff&size=48" alt="" className="pnx-avatar-sm" />
            <div>
              <h3>کاربر دمو</h3>
              <span className="pnx-badge pnx-badge-online"><span className="pnx-badge-dot"></span> آنلاین</span>
            </div>
          </div>
          <nav className="pnx-nav">
            {MENUS.filter(m => m.id !== 'logout').map(m => (
              <a key={m.id} href="#" onClick={(e) => { e.preventDefault(); setTab(m.id); }} className={`pnx-nav-item ${tab === m.id ? 'active' : ''}`}>
                <span className="pnx-nav-icon" dangerouslySetInnerHTML={{__html: m.icon + '<span>' + m.label + '</span>'}} />
              </a>
            ))}
            <div className="pnx-nav-divider"></div>
            {MENUS.filter(m => m.id === 'logout').map(m => (
              <a key={m.id} href="#" onClick={(e) => e.preventDefault()} className="pnx-nav-item pnx-nav-bottom">
                <span className="pnx-nav-icon" dangerouslySetInnerHTML={{__html: m.icon + '<span>' + m.label + '</span>'}} />
              </a>
            ))}
          </nav>
          <div className="pnx-support-card">
            <div className="pnx-agent-orb pnx-agent-orb-1"></div>
            <div className="pnx-agent-orb pnx-agent-orb-2"></div>
            <div className="pnx-agent-grid"></div>
            <div className="pnx-agent-header">
              <div className="pnx-agent-info">
                <h4>پشتیبان هوشمند</h4>
                <div className="pnx-agent-online"><span className="pnx-agent-dot"></span> آنلاین</div>
              </div>
            </div>
            <p className="pnx-agent-message">سلام! چطور می‌تونم کمکت کنم؟ تیکت بزن تا در سریع‌ترین زمان پاسخ بگیری.</p>
            <button className="pnx-agent-btn" onClick={() => setTab('support')}>
              شروع مکالمه
              <div className="pnx-agent-typing">
                <span className="pnx-typing-dot"></span>
                <span className="pnx-typing-dot"></span>
                <span className="pnx-typing-dot"></span>
              </div>
            </button>
          </div>
        </aside>
        <main className="pnx-content" id="pnx-content-area">
          {renderTab()}
        </main>
      </div>

      <nav className="pnx-mobile-nav">
        {MENUS.filter(m => !['logout','profile'].includes(m.id)).slice(0, 5).map(m => (
          <button key={m.id} onClick={() => setTab(m.id)} className={`pnx-mobile-nav-item ${tab === m.id ? 'active' : ''}`} dangerouslySetInnerHTML={{__html: m.icon}} />
        ))}
      </nav>
    </div>
  );
}
