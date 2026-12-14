import { Head, Link } from '@inertiajs/react';
import { motion, useReducedMotion } from 'motion/react';
import {
    ArrowRight,
    ArrowUpRight,
    BarChart3,
    Boxes,
    CalendarDays,
    Car,
    Check,
    ChevronDown,
    ClipboardList,
    CreditCard,
    Menu,
    Moon,
    Sun,
    UsersRound,
    X,
} from 'lucide-react';
import { useState } from 'react';
import '../../../css/landing.css';
import BrandLogo from '../../components/BrandLogo';
import { contactLinks, type SupportContact } from '../../lib/contacts';
import { DeviceComparison, FloatingDashboardCard, MacBrowserMockup, ProductShowcase } from './components/ProductMockups';

type Plan = {
    key: string;
    name: string;
    price: number;
    currency: string;
    max_users: number | null;
    max_branches: number | null;
    features: string[];
};

type Props = { plans: Plan[]; canonical: string; workspaceUrl: string | null; isDemo: boolean; contact: SupportContact };

const featureNames: Record<string, string> = {
    clients: 'Клиентская база',
    cars: 'Карточки автомобилей',
    appointments: 'Записи и календарь',
    orders: 'Заказ-наряды',
    kanban: 'Этапы и доска заказов',
    services: 'Справочник услуг',
    employees: 'Управление сотрудниками',
    vehicle_history: 'История автомобиля',
    photos: 'Фотографии заказов',
    payments: 'Учёт оплат',
    debt_control: 'Контроль задолженности',
    basic_analytics: 'Базовая аналитика',
    notifications: 'Системные уведомления',
    public_order: 'Ссылка на страницу заказа',
    inventory: 'Склад и запчасти',
    expenses: 'Учёт расходов',
    advanced_analytics: 'Расширенная аналитика',
    financial_reports: 'Финансовые отчёты',
    employee_workload: 'Загрузка сотрудников',
    branches: 'Управление филиалами',
};

const capabilities = [
    {
        icon: Car,
        title: 'Клиент и автомобиль',
        description: 'Храните контакты, карточки автомобилей и связанную историю заказов в одном месте.',
    },
    {
        icon: CalendarDays,
        title: 'Записи без накладок',
        description: 'Планируйте визиты по дням, неделям или месяцам и проверяйте занятость мастера.',
    },
    {
        icon: ClipboardList,
        title: 'Заказ по этапам',
        description: 'Создайте заказ из записи, назначьте механика и следите за ходом работ.',
    },
    {
        icon: CreditCard,
        title: 'Оплаты и остаток',
        description: 'Фиксируйте полученные оплаты и проверяйте баланс заказа без ручного пересчёта.',
    },
    {
        icon: Boxes,
        title: 'Склад и расходы',
        description: 'В Business ведите остатки запчастей, движения по складу и расходы автосервиса.',
    },
    {
        icon: BarChart3,
        title: 'Операционные отчёты',
        description: 'В Business смотрите заказы, оплаты, расходы, долги и загрузку сотрудников.',
    },
];

const planHighlights: Record<string, string[]> = {
    start: ['clients', 'cars', 'appointments', 'orders', 'vehicle_history', 'payments', 'basic_analytics'],
    business: ['inventory', 'expenses', 'advanced_analytics', 'financial_reports', 'employee_workload', 'branches'],
};

const questions = [
    {
        question: 'Что такое GarageOS?',
        answer: 'Веб-система для ведения клиентов, автомобилей, записей и заказ-нарядов автосервиса. Она связывает рабочие записи, этапы заказа, историю и учёт внесённых оплат.',
    },
    {
        question: 'Для какого автосервиса подходит GarageOS?',
        answer: 'Для сервиса, которому нужно связать клиента, автомобиль, запись и заказ. Start покрывает основной рабочий процесс; Business добавляет склад, расходы, расширенные отчёты и филиалы.',
    },
    {
        question: 'Можно ли посмотреть систему до регистрации?',
        answer: 'Да. Откройте часовое демо с отдельной демонстрационной организацией. В нём используются синтетические данные, а не рабочие данные клиентов.',
    },
    {
        question: 'Есть ли лимит сотрудников?',
        answer: 'В текущем каталоге лимит сотрудников не задан ни для Start, ни для Business. Доступ к действиям зависит от роли пользователя.',
    },
    {
        question: 'Есть ли мобильное приложение?',
        answer: 'GarageOS открывается в браузере телефона как адаптивная веб-версия. Отдельное приложение для iOS или Android не заявляется.',
    },
    {
        question: 'Можно ли вести несколько филиалов?',
        answer: 'Да, филиалы доступны в Business. Рабочие данные привязаны к выбранной точке; это не автоматический сводный отчёт по всем филиалам.',
    },
    {
        question: 'GarageOS принимает оплату картой или через Kaspi?',
        answer: 'В GarageOS можно вручную зафиксировать сумму и способ полученной оплаты. Интегрированный платёжный шлюз или эквайринг не подтверждён.',
    },
    {
        question: 'Заменяет ли финансовый раздел бухгалтерию?',
        answer: 'Нет. GarageOS показывает зарегистрированные платежи, расходы и операционные показатели. Это не бухгалтерская и не налоговая система.',
    },
    {
        question: 'Есть ли интеграция с WhatsApp, 1С, re:Kassa или поставщиками?',
        answer: 'Такие интеграции не подтверждены в текущей версии GarageOS. Если это обязательное условие, проверьте его до выбора тарифа.',
    },
    {
        question: 'Можно ли импортировать базу из Excel?',
        answer: 'Стандартный автоматический импорт не подтверждён. До перехода уточните, как будут перенесены нужные вам данные.',
    },
    {
        question: 'Как подключается платный тариф?',
        answer: 'После регистрации 14 дней открыты все возможности Business, карта не нужна. Затем владелец выбирает тариф в кабинете, оплачивает переводом, и доступ включается после подтверждения оплаты.',
    },
];

const formatPrice = (price: number) => new Intl.NumberFormat('ru-RU').format(price);

function getPlanHighlights(plan: Plan): string[] {
    const preferredFeatures = planHighlights[plan.key] ?? plan.features;

    return preferredFeatures
        .filter((feature) => plan.features.includes(feature) && featureNames[feature])
        .slice(0, 7);
}

export default function Landing({ plans, canonical, workspaceUrl, isDemo, contact }: Props) {
    const [menuOpen, setMenuOpen] = useState(false);
    const [theme, setTheme] = useState<'light' | 'dark'>('light');
    const reduceMotion = useReducedMotion();
    const entryHref = workspaceUrl ?? '/demo/start';
    const entryMethod = workspaceUrl ? 'get' : 'post';
    const entryLabel = workspaceUrl ? 'Открыть систему' : 'Открыть демо на 1 час';
    // A demo visitor is signed in, so registration has to leave the demo first.
    const canRegister = !workspaceUrl || isDemo;
    const registerHref = isDemo ? '/demo/register' : (workspaceUrl ?? '/register');
    const contacts = contactLinks(contact, 'Здравствуйте! Хочу узнать про GarageOS для автосервиса.');
    const heroMotion = reduceMotion
        ? {}
        : {
              initial: { opacity: 0, y: 18 },
              animate: { opacity: 1, y: 0 },
              transition: { duration: 0.55, ease: 'easeOut' as const },
          };

    return (
        <div className="landing-shell" data-theme={theme}>
            <Head title="GarageOS — CRM для автосервиса и программа для СТО">
                <meta
                    name="description"
                    content="Свяжите клиентов, автомобили, записи и заказ-наряды в GarageOS. Склад, расходы и филиалы доступны в Business. Посмотрите часовое демо."
                />
                <meta property="og:title" content="GarageOS — рабочая система для автосервиса" />
                <meta
                    property="og:description"
                    content="Клиент, автомобиль, запись, заказ и учёт оплат связаны в одном рабочем процессе."
                />
                <meta property="og:type" content="website" />
                <meta property="og:url" content={canonical} />
                <link rel="canonical" href={canonical} />
            </Head>

            <header className="landing-header">
                <nav className="landing-nav" aria-label="Основная навигация">
                    <a className="landing-brand" href="#top" aria-label="GarageOS — на главную">
                        <BrandLogo className="h-[50px] w-[89px]" theme="landing" />
                    </a>
                    <div id="landing-navigation" className={`landing-nav-links${menuOpen ? ' is-open' : ''}`}>
                        <a href="#features" onClick={() => setMenuOpen(false)}>Возможности</a>
                        <a href="#workflow" onClick={() => setMenuOpen(false)}>Как работает</a>
                        <a href="#pricing" onClick={() => setMenuOpen(false)}>Тарифы</a>
                        <a href="#faq" onClick={() => setMenuOpen(false)}>FAQ</a>
                        <Link href={workspaceUrl ?? '/login'} onClick={() => setMenuOpen(false)}>
                            {workspaceUrl ? 'Рабочее пространство' : 'Войти'}
                        </Link>
                        <button
                            className="landing-theme-toggle"
                            type="button"
                            onClick={() => setTheme(theme === 'light' ? 'dark' : 'light')}
                            aria-label={theme === 'light' ? 'Включить тёмную тему' : 'Включить светлую тему'}
                        >
                            {theme === 'light' ? <Moon size={16} /> : <Sun size={16} />}
                            <span>{theme === 'light' ? 'Тёмная тема' : 'Светлая тема'}</span>
                        </button>
                        <Link className="landing-nav-cta" href={entryHref} method={entryMethod}>
                            {entryLabel}
                            <ArrowUpRight size={15} />
                        </Link>
                    </div>
                    <button
                        className="landing-menu-toggle"
                        type="button"
                        aria-label={menuOpen ? 'Закрыть меню' : 'Открыть меню'}
                        aria-expanded={menuOpen}
                        aria-controls="landing-navigation"
                        onClick={() => setMenuOpen(!menuOpen)}
                    >
                        {menuOpen ? <X size={20} /> : <Menu size={20} />}
                    </button>
                </nav>
            </header>

            <main id="top">
                <section className="landing-hero">
                    <div className="landing-hero-inner landing-hero-grid">
                        <motion.div className="landing-hero-copy" {...heroMotion}>
                            <p className="landing-eyebrow"><span /> CRM ДЛЯ АВТОСЕРВИСА · GARAGEOS</p>
                            <h1>Клиент, автомобиль и заказ <span>в одной рабочей цепочке.</span></h1>
                            <p className="landing-hero-description">
                                Свяжите запись с заказ-нарядом, назначьте мастера и следите за этапами и учётом оплат — в одном рабочем пространстве.
                            </p>
                            <div className="landing-actions">
                                <Link
                                    className="landing-button landing-button-primary"
                                    href={entryHref}
                                    method={entryMethod}
                                >
                                    {workspaceUrl ? 'Открыть систему' : 'Открыть демо на 1 час'}
                                    <ArrowRight size={17} />
                                </Link>
                                <a className="landing-button landing-button-secondary" href="#workflow">
                                    Как это работает
                                </a>
                            </div>
                            <p className="landing-demo-note">
                                <Check size={15} /> Отдельная демо-организация · Только синтетические данные
                            </p>
                        </motion.div>

                        <motion.div
                            className="landing-hero-showcase"
                            id="showcase"
                            {...(reduceMotion
                                ? {}
                                : {
                                      initial: { opacity: 0, y: 20, scale: 0.99 },
                                      animate: { opacity: 1, y: 0, scale: 1 },
                                      transition: { delay: 0.1, duration: 0.65, ease: 'easeOut' as const },
                                  })}
                        >
                            <MacBrowserMockup
                                src="/images/product/dashboard-desktop.png"
                                alt="Панель GarageOS с обзором демонстрационного автосервиса и синтетическими данными"
                                label="Реальный интерфейс"
                                priority
                            />
                            <FloatingDashboardCard />
                        </motion.div>
                        <div className="landing-hero-caption">
                            <span>Реальные экраны GarageOS</span>
                            <span>Демо не связано с рабочими организациями</span>
                        </div>
                    </div>
                </section>

                <section className="landing-proof-strip" aria-label="Основные процессы GarageOS">
                    <div className="landing-content">
                        <span>От первого обращения до закрытия заказа</span>
                        <ul>
                            <li><UsersRound size={16} /> Клиенты и авто</li>
                            <li><CalendarDays size={16} /> Записи</li>
                            <li><ClipboardList size={16} /> Заказ-наряды</li>
                            <li><CreditCard size={16} /> Учёт оплат</li>
                        </ul>
                    </div>
                </section>

                <section className="landing-intro" aria-labelledby="landing-problem-heading">
                    <div className="landing-content landing-intro-grid">
                        <p className="landing-section-index">РАБОЧИЙ ПРОЦЕСС</p>
                        <div>
                            <h2 id="landing-problem-heading">На вопрос о машине — <span>ответ в её заказе.</span></h2>
                            <p className="landing-lead">
                                Когда данные клиента, автомобиля и ремонта связаны, команде проще продолжить работу с нужного этапа. GarageOS сохраняет этот контекст в карточках и заказах.
                            </p>
                        </div>
                        <ol className="landing-flow" aria-label="Путь заказа в GarageOS">
                            <li>Клиент и авто</li>
                            <li>Запись</li>
                            <li>Заказ-наряд</li>
                            <li>Этапы работ</li>
                            <li>Учёт оплаты</li>
                        </ol>
                    </div>
                </section>

                <section className="landing-features" id="features" aria-labelledby="landing-features-heading">
                    <div className="landing-content">
                        <div className="landing-section-heading">
                            <p className="landing-section-index">ВОЗМОЖНОСТИ</p>
                            <h2 id="landing-features-heading">Всё важное — <span>вокруг заказа.</span></h2>
                            <p>Инструменты для ежедневной работы автосервиса — без обещаний за функции, которых пока нет.</p>
                        </div>
                        <div className="landing-capability-grid">
                            {capabilities.map(({ icon: Icon, title, description }, index) => (
                                <article className="landing-capability-card" key={title}>
                                    <span className="landing-capability-icon"><Icon size={19} strokeWidth={1.8} /></span>
                                    <span className="landing-capability-number">0{index + 1}</span>
                                    <h3>{title}</h3>
                                    <p>{description}</p>
                                </article>
                            ))}
                        </div>
                    </div>
                </section>

                <section className="landing-showcase" aria-labelledby="landing-showcase-heading">
                    <div className="landing-content">
                        <div className="landing-section-heading">
                            <p className="landing-section-index">ИНТЕРФЕЙС GARAGEOS</p>
                            <h2 id="landing-showcase-heading">Посмотрите, <span>как это выглядит.</span></h2>
                            <p>Скриншоты реального приложения. Демонстрационные записи вымышлены.</p>
                        </div>
                        <div className="landing-feature-showcases">
                            <ProductShowcase
                                index="01"
                                title="Заказы по этапам"
                                description="Видно, какие работы приняты, выполняются, ждут запчасти или готовы к выдаче."
                                src="/images/product/orders-kanban-desktop.png"
                                alt="Доска заказов GarageOS по этапам на синтетических демонстрационных данных"
                            />
                            <ProductShowcase
                                index="02"
                                title="Клиенты и автомобили"
                                description="Откройте карточку и найдите связанные автомобили и историю заказов."
                                src="/images/product/clients-desktop.png"
                                alt="Клиентская база GarageOS с синтетическими демонстрационными данными"
                            />
                            <ProductShowcase
                                index="03"
                                title="Операционные показатели"
                                description="В Business доступны отчёты по заказам, оплатам, расходам и загрузке сотрудников."
                                src="/images/product/analytics-desktop.png"
                                alt="Экран аналитики GarageOS на синтетических демонстрационных данных"
                            />
                        </div>
                    </div>
                </section>

                <section className="landing-mobile" id="mobile" aria-labelledby="landing-mobile-heading">
                    <div className="landing-content landing-mobile-grid">
                        <motion.div
                            className="landing-mobile-copy"
                            initial={reduceMotion ? false : { opacity: 0, x: -18 }}
                            whileInView={reduceMotion ? undefined : { opacity: 1, x: 0 }}
                            viewport={{ once: true, amount: 0.25 }}
                            transition={{ duration: reduceMotion ? 0 : 0.5 }}
                        >
                            <p className="landing-section-index">МОБИЛЬНАЯ ВЕРСИЯ</p>
                            <h2 id="landing-mobile-heading">Работайте с GarageOS <span>в браузере телефона.</span></h2>
                            <p>
                                Откройте то же рабочее пространство на компьютере или смартфоне. Проверьте нужные карточки и действия на своём устройстве до регистрации.
                            </p>
                            <ul>
                                <li><Check size={16} /> Адаптивный веб-интерфейс</li>
                                <li><Check size={16} /> Те же данные организации</li>
                                <li><Check size={16} /> Без отдельного приложения</li>
                            </ul>
                            <Link className="landing-text-link" href={entryHref} method={entryMethod}>
                                {workspaceUrl ? 'Открыть рабочее пространство' : 'Проверить демо на телефоне'}
                                <ArrowUpRight size={15} />
                            </Link>
                        </motion.div>
                        <motion.div
                            className="landing-device-scene"
                            initial={reduceMotion ? false : { opacity: 0, y: 20 }}
                            whileInView={reduceMotion ? undefined : { opacity: 1, y: 0 }}
                            viewport={{ once: true, amount: 0.2 }}
                            transition={{ duration: reduceMotion ? 0 : 0.6 }}
                        >
                            <DeviceComparison />
                        </motion.div>
                    </div>
                </section>

                <section className="landing-steps" id="workflow" aria-labelledby="landing-workflow-heading">
                    <div className="landing-content landing-steps-grid">
                        <div>
                            <p className="landing-section-index">КАК РАБОТАЕТ</p>
                            <h2 id="landing-workflow-heading">От записи <span>до закрытия заказа.</span></h2>
                            <p className="landing-workflow-intro">Один сценарий, в котором клиент, автомобиль и выполненная работа остаются связаны.</p>
                        </div>
                        <ol>
                            <li><span>01</span><p>Добавьте клиента и автомобиль</p><Check size={17} /></li>
                            <li><span>02</span><p>Запланируйте визит и выберите мастера</p><Check size={17} /></li>
                            <li><span>03</span><p>Создайте заказ-наряд и ведите его по этапам</p><Check size={17} /></li>
                            <li><span>04</span><p>Зафиксируйте оплату и вернитесь к истории</p><Check size={17} /></li>
                        </ol>
                    </div>
                </section>

                <section className="landing-pricing" id="pricing" aria-labelledby="landing-pricing-heading">
                    <div className="landing-content">
                        <div className="landing-section-heading landing-pricing-heading">
                            <p className="landing-section-index">ТАРИФЫ</p>
                            <h2 id="landing-pricing-heading">Начните с нужного масштаба.</h2>
                            <p>Состав и цены загружаются из действующего каталога GarageOS.</p>
                        </div>
                        <div className="landing-plans">
                            {plans.map((plan) => {
                                const isBusiness = plan.key === 'business';
                                const highlights = getPlanHighlights(plan);
                                const employeeLimit = plan.max_users === null
                                    ? 'Без ограничений по числу сотрудников'
                                    : `До ${plan.max_users} сотрудников`;
                                const branchLimit = plan.features.includes('branches')
                                    ? plan.max_branches === null
                                        ? 'Филиалы без заданного лимита'
                                        : `Филиалов: до ${plan.max_branches}`
                                    : null;

                                return (
                                    <article className={`landing-plan${isBusiness ? ' landing-plan-featured' : ''}`} key={plan.key}>
                                        <div className="landing-plan-top">
                                            <div>
                                                <p className="landing-plan-eyebrow">{isBusiness ? 'РАСШИРЕННЫЙ КОНТУР' : 'ОСНОВНОЙ РАБОЧИЙ ПРОЦЕСС'}</p>
                                                <h3>{plan.name}</h3>
                                            </div>
                                            {isBusiness && <span>Для склада и филиалов</span>}
                                        </div>
                                        <p className="landing-plan-price">
                                            {formatPrice(plan.price)}
                                            <span>{plan.currency === 'KZT' ? '₸' : plan.currency}<small> / месяц</small></span>
                                        </p>
                                        <p className="landing-plan-limit">{employeeLimit}</p>
                                        {branchLimit && <p className="landing-plan-limit">{branchLimit}</p>}
                                        {isBusiness && <p className="landing-plan-includes">Все возможности тарифа Start, плюс:</p>}
                                        <ul>
                                            {highlights.map((feature) => (
                                                <li key={feature}><Check size={15} /><span>{featureNames[feature]}</span></li>
                                            ))}
                                        </ul>
                                        <Link className="landing-button landing-button-plan" href={registerHref} method={isDemo ? 'post' : 'get'}>
                                            {canRegister ? 'Попробовать 14 дней бесплатно' : 'Открыть систему'}
                                            <ArrowRight size={16} />
                                        </Link>
                                        <p className="landing-plan-note">
                                            {isBusiness
                                                ? 'Пробный период открывает все возможности Business.'
                                                : 'Пробный период идёт на Business, затем можно выбрать Start.'}
                                        </p>
                                    </article>
                                );
                            })}
                        </div>
                        <p className="landing-pricing-footnote">
                            Карта для пробного периода не нужна. Тариф оплачивается переводом и включается после подтверждения оплаты.
                        </p>
                    </div>
                </section>

                <section className="landing-faq" id="faq" aria-labelledby="landing-faq-heading">
                    <div className="landing-content landing-faq-grid">
                        <div>
                            <p className="landing-section-index">ВОПРОСЫ</p>
                            <h2 id="landing-faq-heading">Коротко <span>о важном.</span></h2>
                            <p className="landing-faq-intro">Возможности и ограничения — до регистрации, а не после.</p>
                            <Link href={entryHref} method={entryMethod} className="landing-text-link">
                                {workspaceUrl ? 'Открыть систему' : 'Открыть демо на 1 час'}
                                <ArrowUpRight size={15} />
                            </Link>
                        </div>
                        <div className="landing-questions">
                            {questions.map(({ question, answer }) => (
                                <details key={question}>
                                    <summary>{question}<ChevronDown size={18} /></summary>
                                    <p>{answer}</p>
                                </details>
                            ))}
                        </div>
                    </div>
                </section>

                <section className="landing-final-cta" aria-labelledby="landing-final-heading">
                    <div className="landing-content landing-final-grid">
                        <div>
                            <p className="landing-section-index">GARAGEOS · ДЕМО НА 1 ЧАС</p>
                            <h2 id="landing-final-heading">Проверьте путь заказа <span>на реальных экранах.</span></h2>
                            <p>Откройте отдельную демо-организацию и пройдите сценарий на синтетических данных.</p>
                            {contacts.length > 0 && (
                                <div className="landing-contacts" id="contacts">
                                    <p>Есть вопрос? Свяжитесь с нами:</p>
                                    {contacts.map(({ key, label, href, external }) => (
                                        <a href={href} key={key} {...(external ? { rel: 'noreferrer', target: '_blank' } : {})}>{label}</a>
                                    ))}
                                </div>
                            )}
                        </div>
                        <Link className="landing-button landing-button-primary" href={entryHref} method={entryMethod}>
                            {workspaceUrl ? 'Открыть систему' : 'Открыть демо на 1 час'}
                            <ArrowRight size={17} />
                        </Link>
                    </div>
                </section>
            </main>

            <footer className="landing-footer">
                <div className="landing-content">
                    <a className="landing-brand" href="#top">
                        <BrandLogo className="h-[38px] w-[68px]" theme="landing" />
                    </a>
                    <p>Клиенты, автомобили и заказы автосервиса — в одной рабочей цепочке.</p>
                    <div>
                        <a href="#features">Возможности</a>
                        <a href="#mobile">Мобильная версия</a>
                        <a href="#pricing">Тарифы</a>
                        <a href="#faq">FAQ</a>
                        {contacts.length > 0 && <a href="#contacts">Контакты</a>}
                        <Link href={entryHref} method={entryMethod}>{entryLabel}</Link>
                        <Link href={workspaceUrl ?? '/login'}>{workspaceUrl ? 'Рабочее пространство' : 'Войти'}</Link>
                    </div>
                    <small>© {new Date().getFullYear()} GarageOS</small>
                </div>
            </footer>
        </div>
    );
}
