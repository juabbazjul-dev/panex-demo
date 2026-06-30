import { useState } from 'react';

const TABS: Record<string, { label: string; icon: string }> = {
  general: { label: 'عمومی', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="2" y1="14" x2="6" y2="14"/><line x1="10" y1="12" x2="14" y2="12"/><line x1="18" y1="16" x2="22" y2="16"/></svg>' },
  appearance: { label: 'ظاهری', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>' },
  sms: { label: 'پیامک', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>' },
  security: { label: 'امنیت', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>' },
  email: { label: 'ایمیل', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>' },
  coupon: { label: 'کوپن', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>' },
  wallet: { label: 'کیف پول', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>' },
  club: { label: 'کلاب', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>' },
  advanced: { label: 'پیشرفته', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>' },
};

const FIELDS: Record<string, { label: string; type: string; options?: Record<string, string>; placeholder?: string; desc?: string; default?: string }[]> = {
  general: [
    { label: 'ثبت نام کاربران', type: 'checkbox', desc: 'کاربران جدید می‌توانند در سایت ثبت نام کنند' },
    { label: 'تایید خودکار', type: 'checkbox', desc: 'کاربران پس از ثبت نام به صورت خودکار تایید شوند' },
    { label: 'نقش پیشفرض', type: 'select', options: { subscriber: 'مشترک', editor: 'ویرایشگر', author: 'نویسنده' } },
    { label: 'مخفی کردن نوار ادمین', type: 'checkbox', desc: 'نوار ادمین وردپرس برای کاربران معمولی مخفی شود' },
    { label: 'انتقال پس از ورود', type: 'select', options: { dashboard: 'پنل کاربری', home: 'صفحه اصلی', custom: 'لینک دلخواه' } },
    { label: 'لینک انتقال دلخواه', type: 'text', placeholder: 'https://' },
  ],
  appearance: [
    { label: 'تم فرم ورود', type: 'select', options: { light: 'روشن', dark: 'تاریک' } },
    { label: 'برند/نام سایت', type: 'text', default: 'پَنِکس' },
    { label: 'رنگ اصلی', type: 'color', default: '#4F46E5' },
    { label: 'رنگ ثانویه', type: 'color', default: '#a29bfe' },
    { label: 'تم پنل کاربری', type: 'select', options: { theme1: 'کلاسیک', theme2: 'مدرن', theme3: 'مینیمال' } },
    { label: 'عنوان پنل', type: 'text', default: 'پنل کاربری پَنِکس' },
    { label: 'حالت تاریک', type: 'select', options: { light: 'روشن (پیش‌فرض)', dark: 'تاریک', auto: 'همراه با سیستم' } },
    { label: 'رنگ پس‌زمینه صفحه (لایت)', type: 'color', default: '#f1f5f9' },
    { label: 'رنگ پس‌زمینه صفحه (دارک)', type: 'color', default: '#222222' },
    { label: 'رنگ دکمه اصلی (لایت)', type: 'color', default: '#4f46e5' },
    { label: 'رنگ دکمه اصلی (دارک)', type: 'color', default: '#635df0' },
  ],
  sms: [
    { label: 'فعالسازی پیامک', type: 'checkbox', desc: 'فعالسازی سامانه پیامکی برای ارسال کد تایید' },
    { label: 'ورود با کد تایید', type: 'checkbox', desc: 'فعالسازی ورود با کد تایید پیامکی (OTP)' },
    { label: 'سامانه پیامکی', type: 'select', options: { farazsms: 'فراز اس ام اس', kavehnegar: 'کاوه نگار', mellipayamak: 'ملی پیامک' } },
    { label: 'شماره فرستنده', type: 'text', placeholder: '50002710030075' },
    { label: 'شماره موبایل ادمین', type: 'text', placeholder: '9123456789' },
  ],
  security: [
    { label: 'کپچا', type: 'checkbox', desc: 'فعالسازی کپچا در فرم ورود و ثبت نام' },
    { label: 'نوع کپچا', type: 'select', options: { math: 'معادله ریاضی', text: 'متن تصادفی' } },
    { label: 'حداکثر تلاش ورود', type: 'number', default: '5' },
    { label: 'مدت قفل (دقیقه)', type: 'number', default: '30' },
  ],
  email: [
    { label: 'ایمیل خوش آمدگویی', type: 'checkbox', desc: 'ارسال ایمیل خوش آمدگویی پس از ثبت نام' },
    { label: 'ایمیل کد تایید', type: 'checkbox', desc: 'ارسال کد تایید از طریق ایمیل' },
    { label: 'فرستنده ایمیل', type: 'text', placeholder: 'admin@example.com' },
    { label: 'فوتر ایمیل', type: 'textarea', desc: 'متن پایانی تمام ایمیل‌ها' },
  ],
  coupon: [
    { label: 'فعالسازی سیستم کوپن', type: 'checkbox', desc: 'فعالسازی سیستم کوپن تخفیف' },
    { label: 'نوع کوپن', type: 'select', options: { general: 'عمومی — یک کد مشترک', individual: 'اختصاصی — هر کاربر کد مجزا' } },
    { label: 'کد عمومی', type: 'text', placeholder: 'PANEX10' },
    { label: 'نوع تخفیف', type: 'select', options: { percent: 'درصدی', fixed_cart: 'مبلغ ثابت' } },
    { label: 'مقدار تخفیف', type: 'number', default: '10' },
    { label: 'حداقل خرید', type: 'number', default: '0' },
    { label: 'اعتبار (روز)', type: 'number', default: '365' },
  ],
  wallet: [
    { label: 'کیف پول', type: 'checkbox', desc: 'فعالسازی کیف پول کاربران' },
    { label: 'درگاه پرداخت', type: 'select', options: { '': 'فقط ووکامرس', zarinpal: 'زرین‌پال', mellat: 'ملت' } },
    { label: 'کد درگاه زرین‌پال', type: 'text', placeholder: 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx' },
  ],
  club: [
    { label: 'فعالسازی کلاب', type: 'checkbox', desc: 'فعالسازی سیستم کلاب (سکه، امتیاز، ستاره)' },
    { label: 'نام سکه', type: 'text', default: 'سکه' },
    { label: 'نام امتیاز', type: 'text', default: 'امتیاز' },
    { label: 'نرخ سکه خرید', type: 'number', default: '10000', desc: 'به ازای هر چند تومان خرید ۱ سکه' },
    { label: 'نرخ سکه شارژ', type: 'number', default: '10000', desc: 'به ازای هر چند تومان شارژ ۱ سکه' },
    { label: 'سکه ثبت نظر', type: 'number', default: '10' },
  ],
  advanced: [
    { label: 'CSS دلخواه', type: 'textarea', desc: 'استایل‌های سفارشی برای فرم ورود و پنل کاربری' },
    { label: 'JavaScript دلخواه', type: 'textarea', desc: 'اسکریپت‌های سفارشی برای فرم ورود و پنل کاربری' },
  ],
};

export default function PanexAdminPanel() {
  const [tab, setTab] = useState('general');

  return (
    <div className="panex-admin-wrap">
      <div className="panex-admin-header">
        <div className="panex-admin-brand">
          <img className="panex-admin-logo" src="/panex-assets/images/Logo/Panex_Logo.webp" alt="Panex" style={{height:'36px',width:'auto',objectFit:'contain'}} />
          <div>
            <div className="panex-admin-title">تنظیمات پنل کاربری</div>
            <div className="panex-admin-subtitle">پَنِکس نسخه ۱.۳.۲</div>
          </div>
        </div>
        <div className="panex-admin-stats">
          <span className="panex-admin-stat"><span className="panex-admin-stat-dot" style={{background:'#4f46e5'}}></span>۱,۲۸۴ کاربر</span>
          <span className="panex-admin-stat"><span className="panex-admin-stat-dot" style={{background:'#059669'}}></span>۴۷ تیکت</span>
          <span className="panex-admin-stat"><span className="panex-admin-stat-dot" style={{background:'#dc2626'}}></span>۱۲ باز</span>
        </div>
        <a href="#" style={{display:'inline-flex',alignItems:'center',gap:'7px',padding:'8px 16px',background:'#3D37E6',color:'#ffffff',borderRadius:'12px',textDecoration:'none',fontSize:'12px',fontWeight:600,border:'1px solid #e2e8f0'}}>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22" /></svg>
          rizemon.ir
        </a>
      </div>

      <div className="panex-admin-body">
        <nav className="panex-admin-nav">
          {Object.entries(TABS).map(([key, t]) => (
            <a key={key} href="#" onClick={(e) => { e.preventDefault(); setTab(key); }} className={`panex-admin-nav-item ${tab === key ? 'active' : ''}`}>
              <span className="panex-admin-nav-icon" dangerouslySetInnerHTML={{__html: t.icon}} />
              <span className="panex-admin-nav-label">{t.label}</span>
            </a>
          ))}
        </nav>
        <main className="panex-admin-content">
          <div id="panex-tab-content">
            <div className="panex-form">
              {FIELDS[tab]?.map((field, i) => (
                <div key={i} className="panex-field-row">
                  <div className="panex-field-label">
                    <label>{field.label}</label>
                  </div>
                  <div className="panex-field-input">
                    {field.type === 'checkbox' ? (
                      <label>
                        <input type="checkbox" defaultChecked />
                        <span>{field.desc}</span>
                      </label>
                    ) : field.type === 'select' ? (
                      <select className="panex-admin-select">
                        {Object.entries(field.options || {}).map(([val, label]) => (
                          <option key={val} value={val} selected={val === (field.default || '')}>{label}</option>
                        ))}
                      </select>
                    ) : field.type === 'color' ? (
                      <div className="panex-color-picker-wrap">
                        <input type="color" defaultValue={field.default || '#4F46E5'} />
                        <code className="panex-color-code">{field.default || '#4F46E5'}</code>
                      </div>
                    ) : field.type === 'textarea' ? (
                      <textarea className="large-text" rows={4} placeholder={field.placeholder || ''}></textarea>
                    ) : (
                      <input type={field.type} defaultValue={field.default || ''} placeholder={field.placeholder || ''} className="regular-text" />
                    )}
                    {field.desc && field.type !== 'checkbox' && (
                      <p className="description">{field.desc}</p>
                    )}
                  </div>
                </div>
              ))}
            </div>
            <div className="panex-admin-form-footer">
              <button className="panex-admin-submit">ذخیره تنظیمات</button>
            </div>
          </div>
        </main>
      </div>
    </div>
  );
}
