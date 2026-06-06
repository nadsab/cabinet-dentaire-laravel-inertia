import { Head, Link, usePage } from "@inertiajs/react";
import {
    ArrowRight,
    CalendarCheck,
    Clock3,
    HeartPulse,
    MapPin,
    MessageCircle,
    Phone,
    ShieldCheck,
    Smile,
    Sparkles,
    Star,
    Stethoscope,
} from "lucide-react";
import PatientAiAssistant from "../../Components/UI/PatientAiAssistant";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

function PatientPreview({ cabinetContact }) {
    const { t } = useI18n();
    const phone = cabinetContact?.telephone || t("home.phoneMissing");
    const address = cabinetContact?.adresse || t("home.addressMissing");
    const phoneHref = cabinetContact?.telephone
        ? `tel:${cabinetContact.telephone.replace(/[^\d+]/g, "")}`
        : null;
    const steps = [
        {
            title: t("home.steps.online.title"),
            body: t("home.steps.online.body"),
            icon: CalendarCheck,
        },
        {
            title: t("home.steps.deposit.title"),
            body: t("home.steps.deposit.body"),
            icon: ShieldCheck,
        },
        {
            title: t("home.steps.reminder.title"),
            body: t("home.steps.reminder.body"),
            icon: MessageCircle,
        },
    ];

    return (
        <div className="patient-brief-card">
            <div className="patient-brief-card__header">
                <span className="public-kicker mb-0">
                    <Smile size={13} />
                    {t("home.patientSide")}
                </span>
                <h2>{t("home.previewTitle")}</h2>
                <p>{t("home.previewCopy")}</p>
            </div>

            <div className="patient-brief-card__steps">
                {steps.map((step, index) => {
                    const Icon = step.icon;

                    return (
                        <div className="patient-brief-step" key={step.title}>
                            <span className="patient-brief-step__index">
                                {index + 1}
                            </span>
                            <Icon aria-hidden="true" />
                            <div>
                                <strong>{step.title}</strong>
                                <p>{step.body}</p>
                            </div>
                        </div>
                    );
                })}
            </div>

            <div className="patient-brief-card__notice">
                <Phone aria-hidden="true" />
                <div>
                    <strong>{t("home.urgentTitle")}</strong>
                    <span>{t("home.urgentCopy")}</span>
                    <div className="patient-brief-card__contact">
                        {phoneHref ? (
                            <a href={phoneHref}>{phone}</a>
                        ) : (
                            <span>{phone}</span>
                        )}
                        <span>
                            <MapPin aria-hidden="true" />
                            {address}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    );
}

export default function Home() {
    const { auth, cabinetContact, cabinet } = usePage().props;
    const { t } = useI18n();
    const user = auth?.user;
    const contactInfo = cabinetContact || cabinet;
    const cabinetName = cabinet?.nom || "Cabinet Dentaire";
    const cabinetAddress = contactInfo?.adresse || t("home.addressMissing");
    const cabinetPhone = contactInfo?.telephone || t("home.phoneMissing");
    const cabinetPhoneHref = contactInfo?.telephone
        ? `tel:${contactInfo.telephone.replace(/[^\d+]/g, "")}`
        : null;
    const primaryAction = user
        ? { href: "/dashboard", label: t("home.primaryDashboard") }
        : { href: "/demande-rendez-vous", label: t("home.primaryAppointment") };
    const patientBenefits = [
        {
            title: t("home.benefits.prepared.title"),
            body: t("home.benefits.prepared.body"),
            icon: Smile,
        },
        {
            title: t("home.benefits.follow.title"),
            body: t("home.benefits.follow.body"),
            icon: ShieldCheck,
        },
        {
            title: t("home.benefits.reminders.title"),
            body: t("home.benefits.reminders.body"),
            icon: MessageCircle,
        },
    ];
    const services = [
        {
            title: t("home.services.consultation.title"),
            body: t("home.services.consultation.body"),
            icon: Stethoscope,
        },
        {
            title: t("home.services.care.title"),
            body: t("home.services.care.body"),
            icon: HeartPulse,
        },
        {
            title: t("home.services.appointments.title"),
            body: t("home.services.appointments.body"),
            icon: CalendarCheck,
        },
    ];

    return (
        <PublicLayout>
            <Head title={t("home.head")} />
            <main className="public-main">
                <section className="public-hero">
                    <div className="public-hero__plant" aria-hidden="true">
                        <span />
                        <span />
                        <span />
                        <span />
                        <span />
                    </div>
                    <div className="public-hero__content">
                        <span className="public-kicker">
                            <Sparkles size={14} />
                            {cabinetName}
                        </span>
                        <h1 className="public-hero__title">
                            {t("home.heroTitle")}
                        </h1>
                        <p className="public-hero__copy">{t("home.heroCopy")}</p>
                        <div className="public-actions">
                            <a
                                href={primaryAction.href}
                                className="public-button is-primary"
                            >
                                {primaryAction.label}
                                <ArrowRight />
                            </a>
                            <Link href="/espace-patient" className="public-button">
                                {t("nav.patientSpace")}
                            </Link>
                        </div>
                        <PatientAiAssistant />
                    </div>

                    <div className="public-hero__preview">
                        <PatientPreview cabinetContact={contactInfo} />
                    </div>
                </section>

                <section className="public-section">
                    <div className="public-section__header">
                        <div>
                            <h2 className="public-section__title">
                                {t("home.comfortTitle")}
                            </h2>
                            <p className="public-section__copy">
                                {t("home.comfortCopy")}
                            </p>
                        </div>
                    </div>
                    <div className="public-module-grid">
                        {patientBenefits.map((benefit) => {
                            const Icon = benefit.icon;

                            return (
                                <article
                                    className="public-module-card"
                                    key={benefit.title}
                                >
                                    <Icon />
                                    <h3>{benefit.title}</h3>
                                    <p>{benefit.body}</p>
                                </article>
                            );
                        })}
                    </div>
                </section>

                <section className="public-section" id="soins">
                    <div className="public-section__header">
                        <div>
                            <h2 className="public-section__title">
                                {t("home.servicesTitle")}
                            </h2>
                            <p className="public-section__copy">
                                {t("home.servicesCopy")}
                            </p>
                        </div>
                    </div>
                    <div className="public-module-grid">
                        {services.map((service) => {
                            const Icon = service.icon;

                            return (
                                <article
                                    className="public-module-card"
                                    key={service.title}
                                >
                                    <Icon />
                                    <h3>{service.title}</h3>
                                    <p>{service.body}</p>
                                </article>
                            );
                        })}
                    </div>
                </section>

                <section className="public-section public-visit-section" id="contact">
                    <div className="public-section__header">
                        <div>
                            <h2 className="public-section__title">
                                {t("home.visitTitle")}
                            </h2>
                            <p className="public-section__copy">
                                {t("home.visitCopy")}
                            </p>
                        </div>
                    </div>
                    <div className="role-grid public-visit-grid">
                        <article className="role-card">
                            <div className="role-card__top">
                                <Phone />
                                <span className="role-card__status">
                                    {t("home.cards.reception")}
                                </span>
                            </div>
                            <h2>{t("home.cards.appointmentTitle")}</h2>
                            <p>{t("home.cards.appointmentBody")}</p>
                            <Link
                                href="/demande-rendez-vous"
                                className="public-button mt-3"
                            >
                                {t("home.cards.askAppointment")}
                            </Link>
                            <Link
                                href="/espace-patient"
                                className="public-button mt-3 ms-2"
                            >
                                {t("home.cards.viewAppointments")}
                            </Link>
                        </article>
                        <article className="role-card">
                            <div className="role-card__top">
                                <Clock3 />
                                <span className="role-card__status">
                                    {t("home.cards.reminder")}
                                </span>
                            </div>
                            <h2>{t("home.cards.followTitle")}</h2>
                            <p>{t("home.cards.followBody")}</p>
                        </article>
                        <article className="role-card">
                            <div className="role-card__top">
                                <MapPin />
                                <span className="role-card__status">
                                    {t("home.cards.clinic")}
                                </span>
                            </div>
                            <h2>{t("home.cards.comeTitle")}</h2>
                            <p>{t("home.cards.comeBody")}</p>
                            <div className="role-card__address">
                                <div className="role-card__contact-row">
                                    <MapPin aria-hidden="true" />
                                    <div>
                                        <span>{t("dashboard.clinicAddress")}</span>
                                        <strong>{cabinetAddress}</strong>
                                    </div>
                                </div>
                                <div className="role-card__contact-row">
                                    <Phone aria-hidden="true" />
                                    <div>
                                        <span>{t("dashboard.clinicPhone")}</span>
                                        {cabinetPhoneHref ? (
                                            <a href={cabinetPhoneHref}>
                                                {cabinetPhone}
                                            </a>
                                        ) : (
                                            <strong>{cabinetPhone}</strong>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </article>
                        <article className="role-card">
                            <div className="role-card__top">
                                <MessageCircle />
                                <span className="role-card__status">
                                    {t("home.cards.team")}
                                </span>
                            </div>
                            <h2>{t("home.cards.internalTitle")}</h2>
                            <p>{t("home.cards.internalBody")}</p>
                            <Link href="/login" className="public-button mt-3">
                                {t("home.cards.teamAccess")}
                            </Link>
                        </article>
                    </div>
                </section>

                <section className="public-section">
                    <div className="public-module-card">
                        <Star />
                        <h3>{t("home.cards.calmTitle")}</h3>
                        <p>{t("home.cards.calmBody")}</p>
                    </div>
                </section>
            </main>
        </PublicLayout>
    );
}
