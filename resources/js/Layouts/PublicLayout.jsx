import { Link, usePage } from "@inertiajs/react";
import { LayoutDashboard, LogIn } from "lucide-react";
import { useEffect } from "react";
import LanguageSwitcher from "../Components/UI/LanguageSwitcher";
import ThemeToggle from "../Components/UI/ThemeToggle";
import { useI18n } from "../i18n";
import { revealOnScroll } from "../utils/revealOnScroll";

export default function PublicLayout({ children }) {
    const page = usePage();
    const { t } = useI18n();
    const { auth, cabinet } = page.props;
    const user = auth?.user;
    const path = page.url.split("?")[0];
    const cabinetName = cabinet?.nom || "Cabinet Dentaire";
    const cabinetSlogan = cabinet?.slogan || "Soins et suivi patient";
    const cabinetInitials = cabinet?.initiales || "CD";
    const cabinetLogo = cabinet?.logo;
    const navLinkClass = (targetPath) =>
        `public-nav__link ${path === targetPath ? "is-active" : ""}`;

    useEffect(() => {
        return revealOnScroll(
            [
                "[data-reveal]",
                ".public-section",
                ".patient-access-card",
                ".auth-card",
                ".auth-aside",
                ".appointment-slot-panel",
                ".payment-demo-card",
            ].join(","),
        );
    }, [path]);

    return (
        <div className="public-shell">
            <header className="public-header">
                <div className="public-header__inner">
                    <Link href="/" className="public-brand">
                        <span
                            className={`public-brand__mark ${cabinetLogo ? "has-image" : ""}`}
                        >
                            {cabinetLogo ? (
                                <img src={cabinetLogo} alt="" />
                            ) : (
                                cabinetInitials
                            )}
                        </span>
                        <span className="min-w-0">
                            <span className="public-brand__name">
                                {cabinetName}
                            </span>
                            <span className="public-brand__sub">
                                {cabinetSlogan}
                            </span>
                        </span>
                    </Link>

                    <nav className="public-nav" aria-label={t("nav.navigation")}>
                        <Link href="/" className={navLinkClass("/")}>
                            {t("nav.home")}
                        </Link>
                        <a href="/#soins" className="public-nav__link">
                            {t("nav.care")}
                        </a>
                        <Link
                            href="/demande-rendez-vous"
                            className={navLinkClass("/demande-rendez-vous")}
                        >
                            {t("nav.appointment")}
                        </Link>
                        <Link
                            href="/espace-patient"
                            className={navLinkClass("/espace-patient")}
                        >
                            {t("nav.patientSpace")}
                        </Link>
                        <a href="/#contact" className="public-nav__link">
                            {t("nav.contact")}
                        </a>
                        {user ? (
                            <Link
                                href="/dashboard"
                                className="public-nav__link is-primary"
                            >
                                <LayoutDashboard size={16} />
                                {t("nav.teamSpace")}
                            </Link>
                        ) : (
                            <Link
                                href="/login"
                                className="public-nav__link is-primary"
                            >
                                <LogIn size={16} />
                                {t("nav.teamSpace")}
                            </Link>
                        )}
                        <LanguageSwitcher />
                        <ThemeToggle />
                    </nav>
                </div>
            </header>

            <div key={path} className="public-page-transition">
                {children}
            </div>
        </div>
    );
}
