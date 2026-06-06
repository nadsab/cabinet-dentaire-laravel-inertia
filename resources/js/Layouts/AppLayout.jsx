import { Link, router, usePage } from "@inertiajs/react";
import {
    Bell,
    CalendarDays,
    ChevronRight,
    Home,
    LayoutDashboard,
    LogOut,
    Menu,
    Search,
    Sparkles,
    Stethoscope,
    Users,
    X,
} from "lucide-react";
import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import LanguageSwitcher from "../Components/UI/LanguageSwitcher";
import RouteSkeleton from "../Components/UI/RouteSkeleton";
import ThemeToggle from "../Components/UI/ThemeToggle";
import { useI18n } from "../i18n";
import { revealOnScroll } from "../utils/revealOnScroll";

const dashboardPathByRole = {
    MEDECIN: "/dashboard/medecin",
    SECRETAIRE: "/dashboard/secretaire",
};

const primaryNavigationByRole = {
    MEDECIN: [
        {
            labelKey: "nav.dashboard",
            href: "/dashboard/medecin",
            icon: Stethoscope,
        },
        { labelKey: "nav.appointments", href: "/rendezvous", icon: CalendarDays },
        { labelKey: "nav.patients", href: "/patients", icon: Users },
    ],
    SECRETAIRE: [
        {
            labelKey: "nav.dashboard",
            href: "/dashboard/secretaire",
            icon: LayoutDashboard,
        },
        { labelKey: "nav.appointments", href: "/rendezvous", icon: CalendarDays },
        { labelKey: "nav.patients", href: "/patients", icon: Users },
    ],
};

const emptyQuickLinks = [];

const pageTitles = {
    dashboard: "nav.dashboard",
    medecin: "pages.medecin",
    secretaire: "pages.secretaire",
    patients: "pages.patients",
    rendezvous: "pages.rendezvous",
};

const normalizeError = (value) => {
    if (Array.isArray(value)) {
        return value[0];
    }

    if (typeof value === "string") {
        return value;
    }

    return null;
};

const patientName = (patient) =>
    `${patient?.prenom ?? ""} ${patient?.nom ?? ""}`.trim() || "Patient";

const patientSearchValue = (patient) =>
    [
        patientName(patient),
        patient?.nom,
        patient?.prenom,
        patient?.email,
        patient?.telephone,
        patient?.adresse,
    ]
        .filter(Boolean)
        .join(" ");

const patientHrefForRole = (patient, role) => {
    if (role === "MEDECIN") {
        return `/dashboard/medecin?patient=${patient.id}`;
    }

    const search = encodeURIComponent(patient?.email || patientName(patient));

    return `/patients?search=${search}`;
};

function initialsFrom(user) {
    if (!user?.name) {
        return "CD";
    }

    return user.name
        .split(" ")
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join("")
        .toUpperCase();
}

function initialsFromCabinet(cabinet) {
    return cabinet?.initiales || "CD";
}

function isActivePath(path, href) {
    return path === href || (href !== "/dashboard" && path.startsWith(`${href}/`));
}

function buildBreadcrumbs(path, roleDashboardHref, t) {
    const segments = path.split("/").filter(Boolean);

    if (segments.length === 0) {
        return [{ label: t("nav.home"), href: "/" }];
    }

    return segments.map((segment, index) => {
        const href = `/${segments.slice(0, index + 1).join("/")}`;
        const label = pageTitles[segment]
            ? t(pageTitles[segment])
            : segment.replaceAll("-", " ");

        if (href === "/dashboard") {
            return { label: t("nav.dashboard"), href: roleDashboardHref };
        }

        return { label, href };
    });
}

function Sidebar({
    navigation,
    quickLinks,
    activeQuickLinkId,
    role,
    roleDashboardHref,
    path,
    user,
    cabinet,
    isOpen,
    onClose,
    onLogout,
    onQuickLinkClick,
}) {
    const { t } = useI18n();
    const cabinetName = cabinet?.nom || "Cabinet Dentaire";
    const cabinetSlogan = cabinet?.slogan || "Practice OS";
    const cabinetLogo = cabinet?.logo;
    const primaryItems = navigation.slice(0, 1);
    const workflowItems = navigation.slice(1);
    const renderNavigationItem = (item) => {
        const Icon = item.icon;

        return (
            <Link
                key={item.href}
                href={item.href}
                className={`app-nav-item ${isActivePath(path, item.href) ? "is-active" : ""}`}
                onClick={onClose}
            >
                <Icon />
                <span>{item.label}</span>
            </Link>
        );
    };

    return (
        <>
            {isOpen && (
                <button
                    type="button"
                    className="app-sidebar-scrim"
                    aria-label={t("common.closeMenu")}
                    onClick={onClose}
                />
            )}

            <aside className={`app-sidebar ${isOpen ? "is-open" : ""}`}>
                <div className="app-sidebar__brand">
                    <Link
                        href={roleDashboardHref}
                        className="app-logo"
                        aria-label={cabinetName}
                        onClick={onClose}
                    >
                        {cabinetLogo ? (
                            <img src={cabinetLogo} alt="" />
                        ) : (
                            initialsFromCabinet(cabinet)
                        )}
                    </Link>
                    <div>
                        <p className="app-brand-kicker">{cabinetName}</p>
                        <p className="app-brand-title">{cabinetSlogan}</p>
                    </div>
                    <button
                        type="button"
                        className="app-icon-button app-mobile-only ms-auto"
                        aria-label={t("common.closeMenu")}
                        title={t("common.closeMenu")}
                        onClick={onClose}
                    >
                        <X />
                    </button>
                </div>

                <div className="app-sidebar-scroll">
                    <p className="app-sidebar-section">
                        {t("nav.primary", "Principal")}
                    </p>
                    <nav className="app-nav" aria-label={t("nav.navigation")}>
                        {primaryItems.map(renderNavigationItem)}
                    </nav>

                    {workflowItems.length > 0 && (
                        <>
                            <p className="app-sidebar-section">
                                {t("nav.workspace", "Workspace")}
                            </p>
                            <nav
                                className="app-nav"
                                aria-label={t("nav.workspace", "Workspace")}
                            >
                                {workflowItems.map(renderNavigationItem)}
                            </nav>
                        </>
                    )}

                    {quickLinks.length > 0 && (
                        <>
                            <p className="app-sidebar-section">
                                {t("nav.quickAccess")}
                            </p>
                            <nav
                                className="app-quick-nav"
                                aria-label={t("nav.quickAccess")}
                            >
                                {quickLinks.map((link) => {
                                    const isActive =
                                        activeQuickLinkId === link.id;

                                    return (
                                        <button
                                            key={link.id}
                                            type="button"
                                            className={`app-quick-link ${isActive ? "is-active" : ""}`}
                                            aria-current={
                                                isActive ? "location" : undefined
                                            }
                                            onClick={() =>
                                                onQuickLinkClick(link.id)
                                            }
                                        >
                                            <span
                                                className="app-quick-link__dot"
                                                aria-hidden="true"
                                            />
                                            <span>{link.label}</span>
                                        </button>
                                    );
                                })}
                            </nav>
                        </>
                    )}

                </div>

                <div className="app-sidebar__footer">
                    <div className="app-user">
                        <div className="app-avatar">{initialsFrom(user)}</div>
                        <div className="min-w-0 flex-1">
                            <p className="app-user__name text-truncate">
                                {user?.name}
                            </p>
                            <p className="app-user__role">
                                {t(`roles.${role}`, role)}
                            </p>
                        </div>
                        <button
                            type="button"
                            className="app-icon-button"
                            onClick={onLogout}
                            aria-label={t("common.logout")}
                            title={t("common.logout")}
                        >
                            <LogOut />
                        </button>
                    </div>
                </div>
            </aside>
        </>
    );
}

function GlobalSearch({ items }) {
    const { t } = useI18n();
    const [query, setQuery] = useState("");
    const inputRef = useRef(null);
    const hasQuery = query.trim().length > 0;
    const results = useMemo(() => {
        const normalizedQuery = query.trim().toLowerCase();

        if (!normalizedQuery) {
            return [];
        }

        return items
            .filter((item) =>
                `${item.label} ${item.group} ${item.description ?? ""} ${item.keywords ?? ""}`
                    .toLowerCase()
                    .includes(normalizedQuery),
            )
            .slice(0, 5);
    }, [items, query]);
    const showEmptyState = hasQuery && results.length === 0;

    useEffect(() => {
        const onKeyDown = (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
                event.preventDefault();
                inputRef.current?.focus();
            }

            if (event.key === "Escape") {
                setQuery("");
                inputRef.current?.blur();
            }
        };

        window.addEventListener("keydown", onKeyDown);

        return () => window.removeEventListener("keydown", onKeyDown);
    }, []);

    const goToFirstResult = (event) => {
        if (event.key !== "Enter" || results.length === 0) {
            return;
        }

        event.preventDefault();
        router.visit(results[0].href);
        setQuery("");
    };

    return (
        <div className="app-search">
            <Search className="app-search__icon" aria-hidden="true" />
            <input
                ref={inputRef}
                type="search"
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                onKeyDown={goToFirstResult}
                placeholder={t("common.search")}
                aria-label={t("common.search")}
                aria-expanded={hasQuery}
                aria-controls="global-search-results"
            />
            <span className="app-search__kbd">Ctrl K</span>
            {hasQuery && (
                <div
                    id="global-search-results"
                    className="app-search-results"
                    role={showEmptyState ? "status" : "listbox"}
                    aria-live={showEmptyState ? "polite" : undefined}
                >
                    {showEmptyState ? (
                        <div className="app-search-empty">
                            <span>
                                {t(
                                    "common.noSearchResults",
                                    "Aucun patient correspondant.",
                                )}
                            </span>
                            <small>
                                {t(
                                    "common.searchHint",
                                    "Essayez avec un nom, un email ou un téléphone.",
                                )}
                            </small>
                        </div>
                    ) : (
                        results.map((item) => (
                            <Link
                                key={`${item.group}-${item.href}`}
                                href={item.href}
                                className="app-search-result"
                                role="option"
                                onClick={() => setQuery("")}
                            >
                                <span>{item.label}</span>
                                <small>{item.description || item.group}</small>
                            </Link>
                        ))
                    )}
                </div>
            )}
        </div>
    );
}

export default function AppLayout({
    title,
    children,
    subtitle = null,
    quickLinks = emptyQuickLinks,
    activeQuickLinkId: controlledActiveQuickLinkId = null,
    onQuickLinkChange = null,
}) {
    const page = usePage();
    const { t } = useI18n();
    const { auth, flash, errors, cabinet, patients = [] } = page.props;
    const user = auth?.user;
    const role = user?.role;
    const path = page.url.split("?")[0];
    const roleDashboardHref = dashboardPathByRole[role] || "/dashboard";
    const baseNavigation = primaryNavigationByRole[role] || [
        { labelKey: "nav.dashboard", href: roleDashboardHref, icon: LayoutDashboard },
    ];
    const navigation = useMemo(
        () =>
            baseNavigation.map((item) => ({
                ...item,
                label: t(item.labelKey),
            })),
        [baseNavigation, t],
    );
    const normalizedQuickLinks = useMemo(
        () =>
            (Array.isArray(quickLinks) ? quickLinks : []).filter(
                (link) => link?.id && link?.label,
            ),
        [quickLinks],
    );
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [isNavigating, setIsNavigating] = useState(false);
    const [activeQuickLinkId, setActiveQuickLinkId] = useState(
        normalizedQuickLinks[0]?.id ?? "",
    );
    const isQuickLinkControlled = typeof onQuickLinkChange === "function";
    const currentQuickLinkId =
        controlledActiveQuickLinkId || activeQuickLinkId;
    const breadcrumbs = useMemo(
        () => buildBreadcrumbs(path, roleDashboardHref, t),
        [path, roleDashboardHref, t],
    );
    const searchItems = useMemo(
        () => {
            const patientItems = Array.isArray(patients)
                ? patients
                      .filter((patient) => !patient.est_bloque)
                      .map((patient) => ({
                          label: patientName(patient),
                          href: patientHrefForRole(patient, role),
                          group: t("fields.patient"),
                          description:
                              patient.email ||
                              patient.telephone ||
                              t("fields.patient"),
                          keywords: patientSearchValue(patient),
                      }))
                : [];

            return patientItems;
        },
        [patients, role, t],
    );
    const generalError = normalizeError(errors?.general);
    const [visibleSuccess, setVisibleSuccess] = useState(null);
    const [visibleError, setVisibleError] = useState(null);
    const closeSidebar = useCallback(() => setSidebarOpen(false), []);

    useEffect(() => {
        if (!flash?.success) {
            setVisibleSuccess(null);
            return undefined;
        }

        setVisibleSuccess(flash.success);
        const timer = window.setTimeout(() => setVisibleSuccess(null), 3000);

        return () => window.clearTimeout(timer);
    }, [flash?.success]);

    useEffect(() => {
        if (!generalError) {
            setVisibleError(null);
            return undefined;
        }

        setVisibleError(generalError);
        const timer = window.setTimeout(() => setVisibleError(null), 3000);

        return () => window.clearTimeout(timer);
    }, [generalError]);

    useEffect(() => {
        const removeStart = router.on("start", () => setIsNavigating(true));
        const removeFinish = router.on("finish", () => setIsNavigating(false));

        return () => {
            removeStart?.();
            removeFinish?.();
        };
    }, []);

    useEffect(() => {
        if (isQuickLinkControlled) {
            return undefined;
        }

        if (normalizedQuickLinks.length === 0) {
            setActiveQuickLinkId("");
            return undefined;
        }

        setActiveQuickLinkId((current) =>
            normalizedQuickLinks.some((link) => link.id === current)
                ? current
                : normalizedQuickLinks[0].id,
        );

        let ticking = false;

        const updateActiveSection = () => {
            const sections = normalizedQuickLinks
                .map((link) => document.getElementById(link.id))
                .filter(Boolean);

            if (sections.length === 0) {
                return;
            }

            const anchorOffset = Math.min(window.innerHeight * 0.28, 220);
            let activeSection = sections[0];

            sections.forEach((section) => {
                if (section.getBoundingClientRect().top <= anchorOffset) {
                    activeSection = section;
                }
            });

            if (activeSection?.id) {
                setActiveQuickLinkId(activeSection.id);
            }
        };

        const onScroll = () => {
            if (ticking) {
                return;
            }

            ticking = true;
            window.requestAnimationFrame(() => {
                updateActiveSection();
                ticking = false;
            });
        };

        updateActiveSection();
        window.addEventListener("scroll", onScroll, { passive: true });
        window.addEventListener("resize", onScroll);

        return () => {
            window.removeEventListener("scroll", onScroll);
            window.removeEventListener("resize", onScroll);
        };
    }, [isQuickLinkControlled, normalizedQuickLinks, path]);

    useEffect(() => {
        return revealOnScroll("[data-reveal]");
    }, [path]);

    const logout = useCallback(() => {
        router.post("/logout");
    }, []);

    const scrollToQuickSection = useCallback(
        (sectionId) => {
            setActiveQuickLinkId(sectionId);
            onQuickLinkChange?.(sectionId);
            setSidebarOpen(false);

            if (isQuickLinkControlled) {
                window.requestAnimationFrame(() => {
                    const selectedSection = document.getElementById(sectionId);

                    if (!selectedSection) {
                        return;
                    }

                    selectedSection.setAttribute("tabindex", "-1");
                    selectedSection.scrollIntoView({
                        behavior: window.matchMedia(
                            "(prefers-reduced-motion: reduce)",
                        ).matches
                            ? "auto"
                            : "smooth",
                        block: "start",
                    });
                    selectedSection.focus({ preventScroll: true });
                });
                return;
            }

            const section = document.getElementById(sectionId);

            if (!section) {
                return;
            }

            section.setAttribute("tabindex", "-1");
            section.scrollIntoView({
                behavior: window.matchMedia("(prefers-reduced-motion: reduce)")
                    .matches
                    ? "auto"
                    : "smooth",
                block: "start",
            });
            section.focus({ preventScroll: true });
        },
        [isQuickLinkControlled, onQuickLinkChange],
    );

    return (
        <div className="app-shell">
            {isNavigating && (
                <div
                    className="app-progress"
                    role="status"
                    aria-live="polite"
                    aria-label={t("common.loading")}
                >
                    <span />
                    <span className="sr-only">{t("common.loading")}</span>
                </div>
            )}

            <Sidebar
                navigation={navigation}
                quickLinks={normalizedQuickLinks}
                activeQuickLinkId={currentQuickLinkId}
                role={role}
                roleDashboardHref={roleDashboardHref}
                path={path}
                user={user}
                cabinet={cabinet}
                isOpen={sidebarOpen}
                onClose={closeSidebar}
                onLogout={logout}
                onQuickLinkClick={scrollToQuickSection}
            />

            <div className="app-main">
                <header className="app-topbar">
                    <div className="app-topbar__inner">
                        <button
                            type="button"
                            className="app-icon-button app-mobile-only"
                            aria-label={t("common.openMenu")}
                            title={t("common.openMenu")}
                            onClick={() => setSidebarOpen(true)}
                        >
                            <Menu />
                        </button>

                        <div className="app-title-block">
                            <nav
                                className="app-breadcrumbs"
                                aria-label={t("nav.navigation")}
                            >
                                <Link href={roleDashboardHref}>
                                    <Home size={14} />
                                </Link>
                                {breadcrumbs.map((item, index) => (
                                    <span
                                        key={`${item.href}-${index}`}
                                        className="d-inline-flex align-items-center gap-2"
                                    >
                                        <ChevronRight />
                                        {index === breadcrumbs.length - 1 ? (
                                            <span>{item.label}</span>
                                        ) : (
                                            <Link href={item.href}>
                                                {item.label}
                                            </Link>
                                        )}
                                    </span>
                                ))}
                            </nav>
                            <h1 className="app-page-title">{title}</h1>
                            {subtitle && (
                                <p className="app-page-subtitle">
                                    {subtitle}
                                </p>
                            )}
                        </div>

                        <div className="app-actions">
                            <GlobalSearch items={searchItems} />
                            <div className="app-topbar-tools">
                                <LanguageSwitcher compact />
                                <ThemeToggle />
                                <div
                                    className="app-topbar-profile"
                                    title={user?.name}
                                    aria-label={user?.name}
                                >
                                    <span className="app-avatar">
                                        {initialsFrom(user)}
                                    </span>
                                    <span className="app-topbar-profile__meta">
                                        <strong>{user?.name}</strong>
                                        <small>{t(`roles.${role}`, role)}</small>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    {isNavigating && (
                        <div className="app-route-skeleton-wrap">
                            <RouteSkeleton />
                        </div>
                    )}
                </header>

                <main className="app-page">
                    <div key={path} className="app-page-transition">
                        {children}
                    </div>
                </main>
            </div>

            <div className="app-toast-stack" aria-live="polite">
                {visibleSuccess && (
                    <div key={visibleSuccess} role="status" className="app-toast">
                        <Sparkles />
                        <div>
                            <p>{visibleSuccess}</p>
                            <small>{t("common.synchronized")}</small>
                        </div>
                    </div>
                )}
                {visibleError && (
                    <div key={visibleError} role="alert" className="app-toast is-danger">
                        <Bell />
                        <div>
                            <p>{visibleError}</p>
                            <small>{t("common.verificationRequired")}</small>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
