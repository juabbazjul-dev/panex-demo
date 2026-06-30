import { useState, useEffect } from 'react';
import { motion, AnimatePresence } from 'motion/react';
import { 
  Sparkles, ShieldCheck, Check, Zap, ChevronDown, 
  Layers, Cpu, Smartphone,
  Wallet, Gift, Ticket, MapPin, Bell, Award,
  ShoppingCart, PlayCircle, Rocket, MonitorPlay, MessageCircleQuestion
} from 'lucide-react';
import DemoHome from './components/DemoSite';
import CustomCursor from './components/CustomCursor';

export default function App() {
  const [isDemoActive, setIsDemoActive] = useState(false);
  const [activeFaq, setActiveFaq] = useState<number | null>(null);
  const [activeFeatureTab, setActiveFeatureTab] = useState('financial');

  useEffect(() => {
    document.documentElement.style.scrollBehavior = 'smooth';
  }, []);

  if (isDemoActive) {
    return <DemoHome onExit={() => setIsDemoActive(false)} />;
  }

  const featureTabs = [
  {
    id: 'financial', label: 'امور مالی',
    icon: <Wallet className="w-4 h-4" />,
    items: [
      { icon: <Wallet className="w-5 h-5" />, title: 'سیستم پیشرفته کیف پول', desc: 'کاربران به راحتی موجودی‌شون رو شارژ می‌کنن و برای خرید و دریافت پاداش‌ها ازش استفاده می‌کنن.' },
      { icon: <Gift className="w-5 h-5" />, title: 'کوپن و تخفیف', desc: 'سیستم کوپن تخفیف هوشمند با قابلیت تعیین کوپن اختصاصی برای هر کاربر.' },
    ],
  },
  {
    id: 'support', label: 'پشتیبانی',
    icon: <Ticket className="w-4 h-4" />,
    items: [
      { icon: <Ticket className="w-5 h-5" />, title: 'تیکتینگ و پشتیبانی کامل', desc: 'یک دپارتمان کامل تیکتینگ با رابط چت زنده برای کاربران و بخش ادمین پیشرفته.' },
      { icon: <Bell className="w-5 h-5" />, title: 'اعلان‌های هوشمند', desc: 'اطلاع‌رسانی خودکار وضعیت تیکت‌ها، سفارش‌ها و رویدادهای مهم از طریق پیامک و ایمیل.' },
    ],
  },
  {
    id: 'engagement', label: 'مشتریان و فروش',
    icon: <Award className="w-4 h-4" />,
    items: [
      { icon: <Gift className="w-5 h-5" />, title: 'باشگاه مشتریان و وفاداری', desc: 'با خرید مشتری بهش امتیاز بده. مشتری می‌تونه با امتیازهاش جوایز شگفت‌انگیز هدیه بگیره!' },
      { icon: <Award className="w-5 h-5" />, title: 'رهگیری پستی مرسولات', desc: 'تایم‌لاین گرافیکی مراحل آماده‌سازی و ارسال کالا برای خریدار همراه با دکمه رهگیری مستقیم مرسوله.' },
      { icon: <ShoppingCart className="w-5 h-5" />, title: 'مدیریت سفارش‌ها', desc: 'مشتریان همه سفارش‌هاشون رو با جزئیات کامل می‌بینن، فاکتور دریافت می‌کنن و وضعیت را دنبال می‌کنن.' },
    ],
  },
  {
    id: 'security', label: 'ورود و امنیت',
    icon: <Smartphone className="w-4 h-4" />,
    items: [
      { icon: <Smartphone className="w-5 h-5" />, title: 'ورود سریع بدون پسورد با پیامک', desc: 'پشتیبانی از بهترین پنل‌های پیامکی کشور. سیستم ورود با شماره موبایل و کد تایید.' },
      { icon: <ShieldCheck className="w-5 h-5" />, title: 'امنیت پیشرفته', desc: 'محافظت در برابر حملات Brute Force، محدودیت تلاش ورود، کپچا و تایید دو مرحله‌ای.' },
    ],
  },
  {
    id: 'profile', label: 'حساب کاربری',
    icon: <MapPin className="w-4 h-4" />,
    items: [
      { icon: <MapPin className="w-5 h-5" />, title: 'مدیریت آدرس‌های زیبا', desc: 'سیستم ثبت آدرس مشتریان ووکامرس رو بازطراحی کردیم. کاربران آدرس‌های متعدد خود را ذخیره می‌کنند.' },
      { icon: <Layers className="w-5 h-5" />, title: 'پروفایل کاربری پیشرفته', desc: 'ویرایش اطلاعات شخصی، تصویر پروفایل، تغییر رمز عبور و مدیریت تنظیمات حساب کاربری.' },
    ],
  },
];

  const faqs = [
    { q: 'آیا افزونه پنکس با قالب‌های مختلف ووکامرس سازگاری دارد؟', a: 'بله، پنکس به گونه‌ای طراحی شده که با تمام قالب‌های استاندارد ووکامرس و وردپرس کاملا سازگار است.' },
    { q: 'آیا برای کیف پول، تیکتینگ یا باشگاه مشتریان نیاز به خرید افزونه جداگانه است؟', a: 'خیر! یکی از بزرگ‌ترین مزیت‌های پنکس اینه که خودش شامل ماژول کامل کیف پول، باشگاه مشتریان، سیستم پیشرفته تیکت پشتیبانی و... است.' },
    { q: 'پنکس چه تاثیری بر سرعت و عملکرد سایت من می‌گذارد؟', a: 'ما کدهای پنکس را با معماری نوین نوشته‌ایم. سرعت لود کمتر از ۵۰ میلی‌ثانیه و لود منابع فقط در برگه پنل کاربری صورت می‌گیرد.' },
    { q: 'کدام پنل‌های پیامکی کشور در درگاه پیامکی پنکس پشتیبانی می‌شوند؟', a: 'در حال حاضر تمام پنل‌های معروف مانند فراز اس‌ام‌اس، آی‌پی پنل، کاوه نگار و ملی پیامک به صورت پیش‌فرض در پنکس تعبیه شده‌اند.' },
  ];

  return (
    <div className="min-h-screen bg-[#fafafa] dark:bg-slate-950 font-sans selection:bg-indigo-500 selection:text-white relative overflow-x-hidden transition-colors duration-300">
      <CustomCursor />
      
      <div className="absolute top-0 left-1/2 -translate-x-1/2 w-full max-w-7xl h-[600px] pointer-events-none opacity-40 dark:opacity-20 z-0">
        <div className="absolute top-[-10%] left-[-10%] w-[50vw] h-[50vw] rounded-full bg-indigo-400/30 blur-[120px] animate-pulse"></div>
        <div className="absolute top-[20%] right-[-10%] w-[45vw] h-[45vw] rounded-full bg-purple-400/20 blur-[100px] animate-pulse" style={{ animationDelay: '2s' }}></div>
      </div>

      <header className="sticky top-0 z-40 w-full bg-white/70 dark:bg-slate-950/70 backdrop-blur-md border-b border-slate-200/50 dark:border-slate-900/50 transition-colors">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-2xl bg-gradient-to-tr from-indigo-600 to-purple-600 flex items-center justify-center text-white shadow-md shadow-indigo-500/20">
              <span className="font-black text-xl">P</span>
            </div>
            <div>
              <span className="font-extrabold text-base tracking-tight text-slate-800 dark:text-slate-100">پنکس <span className="text-xs text-indigo-500 font-bold bg-indigo-500/10 px-1.5 py-0.5 rounded-md mr-1">Panex</span></span>
              <p className="text-[10px] text-slate-400">تحول پنل کاربری ووکامرس</p>
            </div>
          </div>
          <nav className="hidden md:flex items-center gap-6 text-xs font-semibold text-slate-600 dark:text-slate-300">
            <a href="#features" className="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">ویژگی‌ها</a>
            <a href="#performance" className="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">سرعت</a>
            <a href="#faqs" className="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">سوالات</a>
          </nav>
          <div className="flex items-center gap-2">
            <button onClick={() => setIsDemoActive(true)} className="bg-indigo-600 hover:bg-indigo-500 dark:bg-indigo-600 dark:hover:bg-indigo-500 text-white text-xs font-extrabold px-4 py-2.5 rounded-xl shadow-lg shadow-indigo-500/10 transition-transform active:scale-95 flex items-center gap-1.5">
              <PlayCircle className="w-3.5 h-3.5" />
              <span>مشاهده دمو</span>
            </button>
          </div>
        </div>
      </header>

      <section className="relative z-10 w-full pt-20 pb-24 md:pt-36 md:pb-48 overflow-hidden flex flex-col items-center justify-center text-center">
        <div className="absolute inset-0 pointer-events-none flex items-center justify-center overflow-hidden">
          <motion.div animate={{ rotate: 360, scale: [1, 1.1, 1] }} transition={{ duration: 100, repeat: Infinity, ease: "linear" }} className="w-[120vw] h-[120vw] max-w-[1000px] max-h-[1000px] absolute opacity-30 dark:opacity-40 rounded-full" style={{ background: 'conic-gradient(from 0deg, transparent 0%, #6366f1 20%, #ec4899 40%, #8b5cf6 60%, transparent 80%)', filter: 'blur(100px)' }} />
          <div className="absolute inset-0 bg-[radial-gradient(circle_at_center,transparent_0%,#fafafa_60%)] dark:bg-[radial-gradient(circle_at_center,transparent_0%,#020617_60%)]"></div>
          <div className="absolute inset-0 bg-[linear-gradient(to_right,#8080801a_1px,transparent_1px),linear-gradient(to_bottom,#8080801a_1px,transparent_1px)] bg-[size:60px_60px] [mask-image:radial-gradient(ellipse_70%_70%_at_50%_50%,#000_20%,transparent_100%)]"></div>
        </div>

        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-20 space-y-12 flex flex-col items-center">
          <motion.div initial={{ opacity: 0, y: -20, scale: 0.9 }} animate={{ opacity: 1, y: 0, scale: 1 }} transition={{ duration: 0.7, type: "spring", stiffness: 200, damping: 20 }} className="group relative inline-flex items-center gap-3 px-5 py-2.5 rounded-full bg-white/40 dark:bg-slate-900/40 border border-slate-200/50 dark:border-slate-700/50 backdrop-blur-xl shadow-2xl overflow-hidden cursor-pointer hover:bg-white/60 dark:hover:bg-slate-800/50 hover:scale-105 transition-all duration-500">
            <div className="absolute inset-0 bg-gradient-to-r from-indigo-500/20 via-purple-500/20 to-pink-500/20 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
            <span className="relative flex items-center justify-center w-7 h-7 rounded-full bg-gradient-to-tr from-indigo-600 to-purple-600 text-white shadow-[0_0_20px_rgba(99,102,241,0.6)]"><Zap className="w-4 h-4 fill-current" /></span>
            <span className="relative text-sm sm:text-base font-bold text-slate-800 dark:text-slate-200 tracking-tight flex items-center gap-2">انقلاب در تجربه کاربری ووکامرس <span className="bg-gradient-to-l from-indigo-600 to-pink-600 text-transparent bg-clip-text ml-1">نسخه ۱.۳.۲ منتشر شد</span></span>
          </motion.div>

          <div className="space-y-8 max-w-5xl mx-auto">
            <motion.h1 initial={{ opacity: 0, y: 30 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.8, delay: 0.1, ease: [0.16, 1, 0.3, 1] }} className="text-6xl sm:text-7xl md:text-[6rem] lg:text-[7rem] font-black text-slate-900 dark:text-white leading-[1.05] tracking-tighter">
              فروشگاهت رو به یک{' '}
              <span className="relative inline-block mt-4 md:mt-0">
                <span className="absolute -inset-4 bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 blur-3xl opacity-30 dark:opacity-50 animate-pulse"></span>
                <span className="relative bg-gradient-to-br from-indigo-600 via-purple-600 to-pink-600 bg-clip-text text-transparent drop-shadow-sm">سوپراپ</span>
              </span>
              <br />تبدیل کن.
            </motion.h1>
            <motion.p initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.8, delay: 0.2, ease: [0.16, 1, 0.3, 1] }} className="text-slate-600 dark:text-slate-400 text-base sm:text-lg md:text-xl lg:text-2xl leading-relaxed max-w-4xl mx-auto font-medium">
              کامل‌ترین، سریع‌ترین و زیباترین پنل کاربری که تا به حال برای ووکامرس ساخته شده است. تمام نیازهای مشتریان شما در یک رابط کاربری <strong className="text-indigo-600 dark:text-indigo-400">شاهکار</strong> گردآوری شده‌اند.
            </motion.p>
          </div>

          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.8, delay: 0.3, ease: [0.16, 1, 0.3, 1] }} className="flex flex-col sm:flex-row items-center justify-center gap-5 sm:gap-6 pt-6 w-full px-6">
            <button onClick={() => setIsDemoActive(true)} className="group relative w-full sm:w-auto overflow-hidden rounded-2xl p-[2px] focus:outline-none transform hover:-translate-y-1 transition-all duration-300 shadow-[0_0_40px_-10px_rgba(99,102,241,0.5)]">
              <span className="absolute inset-0 bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 rounded-2xl animate-[spin_4s_linear_infinite] group-hover:opacity-100 opacity-80"></span>
              <div className="relative bg-slate-900 dark:bg-slate-950 px-10 py-5 rounded-[14px] flex items-center justify-center gap-4 transition-all duration-300 group-hover:bg-slate-800 dark:group-hover:bg-slate-900 cursor-pointer">
                <span className="text-white font-extrabold text-base sm:text-lg">ورود به محیط شبیه‌ساز (دمو)</span>
                <div className="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center group-hover:scale-110 group-hover:bg-white/20 group-hover:rotate-12 transition-all duration-300"><Rocket className="w-4 h-4 text-white" /></div>
              </div>
            </button>
          </motion.div>

          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 1, delay: 0.6 }} className="pt-16 flex flex-wrap justify-center gap-8 sm:gap-16">
            {[
              { label: 'سرعت لود ۵۰ میلی‌ثانیه', icon: <Zap className="w-6 h-6 text-amber-500" /> },
              { label: 'بدون تداخل با قالب', icon: <ShieldCheck className="w-6 h-6 text-emerald-500" /> },
              { label: 'کدنویسی کلین و مدرن', icon: <Cpu className="w-6 h-6 text-indigo-500" /> },
              { label: 'ده ماژول در یک افزونه', icon: <Layers className="w-6 h-6 text-pink-500" /> }
            ].map((badge, idx) => (
              <div key={idx} className="flex flex-col items-center gap-4 group cursor-default">
                <div className="w-16 h-16 rounded-[1.25rem] bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 flex items-center justify-center shadow-sm group-hover:scale-110 group-hover:-translate-y-2 transition-all duration-500 group-hover:shadow-xl group-hover:shadow-indigo-500/10 relative">
                  <div className="absolute inset-0 bg-indigo-500/5 dark:bg-indigo-500/10 rounded-[1.25rem] opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                  {badge.icon}
                </div>
                <span className="block text-xs sm:text-sm font-extrabold text-slate-700 dark:text-slate-300">{badge.label}</span>
              </div>
            ))}
          </motion.div>
        </div>
      </section>

      <section id="features" className="bg-slate-100/50 dark:bg-slate-900/40 py-16 md:py-24 border-y border-slate-200/40 dark:border-slate-800/40 scroll-mt-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center space-y-4 mb-12 relative">
            <div className="absolute top-0 left-1/2 -translate-x-1/2 w-32 h-1 bg-gradient-to-r from-transparent via-indigo-500 to-transparent opacity-50 rounded-full"></div>
            <motion.h2 initial={{ opacity: 0, y: 10 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} className="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white pt-4">امکاناتی بی‌نظیر</motion.h2>
          </div>

          <div className="flex flex-wrap justify-center gap-2 mb-12">
            {featureTabs.map(tab => (
              <button key={tab.id} onClick={() => setActiveFeatureTab(tab.id)}
                className={`flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-all duration-300 border ${
                  activeFeatureTab === tab.id
                    ? 'bg-indigo-600 text-white border-indigo-500 shadow-lg shadow-indigo-500/20'
                    : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-indigo-300 dark:hover:border-indigo-600'
                }`}>
                {tab.icon}
                {tab.label}
              </button>
            ))}
          </div>

          <AnimatePresence mode="wait">
            {featureTabs.filter(t => t.id === activeFeatureTab).map(tab => (
              <motion.div key={tab.id} initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} transition={{ duration: 0.3, ease: "easeOut" }} className="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8 max-w-4xl mx-auto">
                {tab.items.map((feat, idx) => (
                  <motion.div key={idx} initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: idx * 0.1, duration: 0.4 }} className="group relative bg-white dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800 rounded-3xl p-8 hover:shadow-2xl hover:shadow-indigo-500/5 transition-all duration-500 hover:-translate-y-1 overflow-hidden">
                    <div className="absolute inset-0 bg-gradient-to-br from-indigo-50 to-transparent dark:from-indigo-500/5 dark:to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                    <div className="relative z-10 space-y-5">
                      <div className="w-14 h-14 rounded-2xl bg-indigo-50 dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 flex items-center justify-center group-hover:scale-110 group-hover:bg-indigo-600 group-hover:text-white dark:group-hover:bg-indigo-500 transition-all duration-500 shadow-sm">
                        {feat.icon}
                      </div>
                      <div className="space-y-3">
                        <h4 className="font-extrabold text-lg text-slate-800 dark:text-white">{feat.title}</h4>
                        <p className="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">{feat.desc}</p>
                      </div>
                    </div>
                  </motion.div>
                ))}
              </motion.div>
            ))}
          </AnimatePresence>
        </div>
      </section>

      <section id="performance" className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 md:py-32 text-right relative overflow-hidden">
        <div className="absolute top-1/2 right-0 -translate-y-1/2 w-[500px] h-[500px] bg-emerald-500/5 blur-[120px] rounded-full pointer-events-none"></div>
        <div className="absolute top-1/2 left-0 -translate-y-1/2 w-[400px] h-[400px] bg-indigo-500/5 blur-[100px] rounded-full pointer-events-none"></div>
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-16 lg:gap-20 items-center relative z-10">
          <motion.div initial={{ opacity: 0, x: 20 }} whileInView={{ opacity: 1, x: 0 }} viewport={{ once: true }} className="lg:col-span-6 space-y-8">
            <div className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-xs font-bold shadow-sm"><Cpu className="w-4 h-4" /><span>فوق‌العاده سبک و بهینه‌سازی شده</span></div>
            <div className="space-y-4">
              <h3 className="text-3xl sm:text-4xl md:text-5xl font-black text-slate-900 dark:text-white leading-[1.15] tracking-tight">سرعت لود ۵۰ میلی‌ثانیه‌ای؛<br /><span className="text-transparent bg-clip-text bg-gradient-to-l from-emerald-500 to-teal-500">خداحافظی با افزونه‌های سنگین!</span></h3>
              <p className="text-sm sm:text-base text-slate-600 dark:text-slate-400 leading-relaxed font-medium">نصب کردن افزونه‌های متعدد برای تیکتینگ، باشگاه مشتریان و کیف پول، حجم کدهای وب‌سایت شما را به شدت سنگین می‌کند. پنکس با ادغام هوشمند این ماژول‌ها، تداخل‌ها را به صفر رسانده و بالاترین نمره سرعت گوگل را هدیه می‌دهد.</p>
            </div>
          </motion.div>
          <motion.div initial={{ opacity: 0, x: -20 }} whileInView={{ opacity: 1, x: 0 }} viewport={{ once: true }} className="lg:col-span-6 relative">
            <div className="relative bg-white dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800 p-8 sm:p-10 rounded-[2.5rem] shadow-2xl shadow-slate-200/50 dark:shadow-black/50 space-y-8 overflow-hidden">
              <div className="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-emerald-400 via-teal-500 to-indigo-500"></div>
              <div className="space-y-3">
                <div className="flex justify-between items-end text-sm font-bold text-slate-600 dark:text-slate-400"><span>سایر افزونه‌های مجزا</span><span className="font-mono text-base">۱,۲۰۰ ms</span></div>
                <div className="w-full bg-slate-100 dark:bg-slate-800 h-4 rounded-full overflow-hidden"><motion.div initial={{ width: 0 }} whileInView={{ width: '100%' }} viewport={{ once: true }} transition={{ duration: 1.5, ease: "easeOut" }} className="bg-gradient-to-l from-rose-400 to-rose-600 h-full rounded-full"></motion.div></div>
              </div>
              <div className="space-y-3">
                <div className="flex justify-between items-end text-sm font-black text-emerald-600 dark:text-emerald-400"><span>پلاگین یکپارچه پنکس</span><span className="font-mono text-xl">۵۰ ms</span></div>
                <div className="w-full bg-slate-100 dark:bg-slate-800 h-4 rounded-full overflow-hidden"><motion.div initial={{ width: 0 }} whileInView={{ width: '8%' }} viewport={{ once: true }} transition={{ duration: 1.5, ease: "easeOut", delay: 0.5 }} className="bg-gradient-to-l from-emerald-400 to-teal-500 h-full rounded-full"></motion.div></div>
              </div>
            </div>
          </motion.div>
        </div>
      </section>

      <section id="faqs" className="relative py-20 md:py-32 bg-slate-50 dark:bg-slate-950 scroll-mt-20 overflow-hidden border-y border-slate-200/40 dark:border-slate-800/40">
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-right relative z-10">
          <div className="text-center space-y-4 mb-16">
            <motion.h2 initial={{ opacity: 0, y: 10 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} className="text-3xl sm:text-4xl font-black text-slate-900 dark:text-white">سوالات متداول</motion.h2>
          </div>
          <div className="space-y-4">
            {faqs.map((faq, idx) => (
              <motion.div key={idx} initial={{ opacity: 0, y: 10 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ delay: idx * 0.1 }} className={`bg-white dark:bg-slate-900/80 backdrop-blur-sm border rounded-2xl overflow-hidden transition-all duration-300 ${activeFaq === idx ? 'border-indigo-500/30 shadow-lg shadow-indigo-500/5' : 'border-slate-200 dark:border-slate-800 hover:border-indigo-500/20 shadow-sm'}`}>
                <button onClick={() => setActiveFaq(activeFaq === idx ? null : idx)} className="w-full p-5 sm:p-6 flex items-center justify-between text-right focus:outline-none group cursor-pointer">
                  <span className={`font-extrabold text-sm sm:text-base transition-colors duration-300 ${activeFaq === idx ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-800 dark:text-slate-200'}`}>{faq.q}</span>
                  <ChevronDown className={`w-4 h-4 text-slate-400 transition-transform duration-300 ${activeFaq === idx ? 'rotate-180' : 'rotate-0'}`} />
                </button>
                <AnimatePresence>
                  {activeFaq === idx && (
                    <motion.div initial={{ height: 0, opacity: 0 }} animate={{ height: 'auto', opacity: 1 }} exit={{ height: 0, opacity: 0 }} transition={{ duration: 0.3, ease: [0.16, 1, 0.3, 1] }} className="border-t border-slate-100 dark:border-slate-800/50">
                      <p className="p-5 sm:p-6 text-sm text-slate-600 dark:text-slate-400 leading-relaxed font-medium">{faq.a}</p>
                    </motion.div>
                  )}
                </AnimatePresence>
              </motion.div>
            ))}
          </div>
        </div>
      </section>

      <section className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24 text-center">
        <div className="bg-gradient-to-l from-indigo-900 to-slate-900 text-white rounded-3xl p-8 md:p-12 shadow-2xl relative overflow-hidden border border-indigo-500/20">
          <div className="absolute top-[-20%] right-[-10%] w-[350px] h-[350px] rounded-full bg-indigo-500/10 blur-[80px]"></div>
          <div className="relative z-10 space-y-6 max-w-2xl mx-auto">
            <h3 className="text-2xl sm:text-3xl font-black">پنل کاربری ووکامرس خودت رو امروز متحول کن!</h3>
            <p className="text-xs sm:text-sm text-indigo-200/80 leading-relaxed">با کلیک روی دکمه زیر، محیط دموی پنکس را به صورت زنده تجربه کنید.</p>
            <button onClick={() => setIsDemoActive(true)} className="bg-white text-indigo-900 font-extrabold text-sm px-8 py-3.5 rounded-xl shadow-lg hover:bg-indigo-50 transition-all active:scale-95 flex items-center gap-2 mx-auto">
              <MonitorPlay className="w-4 h-4" />
              <span>مشاهده دموی زنده</span>
            </button>
          </div>
        </div>
      </section>
      {/* Floating Buy Button */}
      <a href="https://rizemon.ir" target="_blank" rel="noopener noreferrer"
        style={{
          position:'fixed', right:0, top:'50%', transform:'translateY(-50%)',
          zIndex:999, display:'flex', alignItems:'center', gap:'10px',
          background:'linear-gradient(135deg, #6366f1, #8b5cf6)',
          color:'#fff', padding:'14px 18px 14px 22px',
          borderRadius:'60px 0 0 60px',
          boxShadow:'0 8px 32px rgba(99,102,241,0.35)',
          textDecoration:'none', fontSize:'13px', fontWeight:800,
          fontFamily:'inherit', border:'none', cursor:'pointer',
          transition:'all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1)',
        }}
        onMouseEnter={(e) => { e.currentTarget.style.right = '8px'; e.currentTarget.style.boxShadow = '0 12px 40px rgba(99,102,241,0.5)'; }}
        onMouseLeave={(e) => { e.currentTarget.style.right = '0'; e.currentTarget.style.boxShadow = '0 8px 32px rgba(99,102,241,0.35)'; }}
      >
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
          <line x1="7" y1="7" x2="7.01" y2="7"/>
        </svg>
        خرید پنکس
      </a>
    </div>
  );
}
