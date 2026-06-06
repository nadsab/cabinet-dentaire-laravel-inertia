import { Head, router, usePage } from "@inertiajs/react";
import {
    FileText,
    Lock,
    MapPin,
    Phone,
    Search,
    Trash2,
    Unlock,
    UserRound,
    Users,
    WalletCards,
} from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import AnimatedNumber from "../../Components/UI/AnimatedNumber";
import ConfirmDialog from "../../Components/UI/ConfirmDialog";
import AppLayout from "../../Layouts/AppLayout";
import { useI18n } from "../../i18n";

const patientName = (patient) =>
    `${patient.prenom ?? ""} ${patient.nom ?? ""}`.trim() || "Patient";

const initials = (patient) =>
    patientName(patient)
        .split(" ")
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join("")
        .toUpperCase();

const initialSearchQuery = () => {
    if (typeof window === "undefined") {
        return "";
    }

    return new URLSearchParams(window.location.search).get("search") ?? "";
};

export default function PatientsIndex({ patients }) {
    const authUser = usePage().props.auth?.user;
    const { t } = useI18n();
    const canUnblockPatient = authUser?.role === "MEDECIN";
    const [query, setQuery] = useState(initialSearchQuery);
    const [statusFilter, setStatusFilter] = useState("all");
    const [sortBy, setSortBy] = useState("name");
    const [confirmation, setConfirmation] = useState(null);

    useEffect(() => {
        setQuery(initialSearchQuery());
    }, []);

    const stats = useMemo(
        () => ({
            total: patients.length,
            active: patients.filter((patient) => !patient.est_bloque).length,
            absences: patients.reduce(
                (sum, patient) => sum + (patient.nombre_absences || 0),
                0,
            ),
        }),
        [patients],
    );

    const filteredPatients = useMemo(() => {
        const normalizedQuery = query.trim().toLowerCase();

        return patients
            .filter((patient) => {
                const searchable = [
                    patientName(patient),
                    patient.email,
                    patient.telephone,
                    patient.adresse,
                ]
                    .filter(Boolean)
                    .join(" ")
                    .toLowerCase();
                const matchesQuery =
                    !normalizedQuery || searchable.includes(normalizedQuery);
                const matchesStatus =
                    statusFilter === "all" ||
                    (statusFilter === "blocked" && patient.est_bloque) ||
                    (statusFilter === "active" && !patient.est_bloque);

                return matchesQuery && matchesStatus;
            })
            .sort((first, second) => {
                if (sortBy === "absences") {
                    return (
                        (second.nombre_absences || 0) -
                        (first.nombre_absences || 0)
                    );
                }

                if (sortBy === "recent") {
                    return second.id - first.id;
                }

                return patientName(first).localeCompare(patientName(second));
            });
    }, [patients, query, sortBy, statusFilter]);

    const unblockPatient = (patient) => {
        router.put(`/dashboard/medecin/patients/${patient.id}/deblocage`);
    };

    const removePatient = (patientId) => {
        setConfirmation({
            title: t("common.delete"),
            message: t("patientsPage.deleteConfirm"),
            consequence: t("confirmDialog.deleteConsequence"),
            confirmLabel: t("confirmDialog.delete"),
            tone: "danger",
            onConfirm: () => router.delete(`/patients/${patientId}`),
        });
    };

    const closeConfirmation = () => setConfirmation(null);

    const confirmAction = () => {
        const action = confirmation?.onConfirm;
        setConfirmation(null);
        action?.();
    };

    return (
        <AppLayout
            title={t("patientsPage.title")}
            subtitle={t("patientsPage.subtitle")}
        >
            <Head title={t("patientsPage.title")} />
            <div className="workspace-stack patients-page internal-page-wide">
                <section className="workspace-hero" data-reveal>
                    <div className="workspace-hero__grid">
                        <div>
                            <span className="workspace-kicker">
                                <Users />
                                {t("patientsPage.kicker")}
                            </span>
                            <h1 className="workspace-hero__title">
                                {t("patientsPage.heroTitle")}
                            </h1>
                            <p className="workspace-hero__copy">
                                {t("patientsPage.heroCopy")}
                            </p>
                            <div className="quick-chip-row mt-3">
                                <span className="quick-chip">
                                    <FileText /> {t("patientsPage.medicalFile")}
                                </span>
                                <span className="quick-chip">
                                    <WalletCards /> {t("patientsPage.billing")}
                                </span>
                            </div>
                        </div>
                        <div className="workspace-stats">
                            <article className="stat-tile">
                                <span>{t("patientsPage.total")}</span>
                                <strong>
                                    <AnimatedNumber value={stats.total} />
                                </strong>
                            </article>
                            <article className="stat-tile">
                                <span>{t("patientsPage.active")}</span>
                                <strong>
                                    <AnimatedNumber value={stats.active} />
                                </strong>
                            </article>
                        </div>
                    </div>
                </section>

                <div className="grid gap-4">
                    <section className="surface-card" data-reveal>
                        <div className="surface-card__header">
                            <div>
                                <h2 className="surface-card__title">
                                    {t("patientsPage.clinicPatients")}
                                </h2>
                                <p className="surface-card__copy">
                                    {t("patientsPage.listCopy")}
                                </p>
                            </div>
                            <span className="status-pill">
                                {t("common.displayed", {
                                    count: filteredPatients.length,
                                })}
                            </span>
                        </div>

                        <div className="data-toolbar">
                            <div className="search-box">
                                <Search />
                                <input
                                    type="search"
                                    value={query}
                                    onChange={(event) =>
                                        setQuery(event.target.value)
                                    }
                                    placeholder={t("patientsPage.searchPlaceholder")}
                                    aria-label={t("patientsPage.searchLabel")}
                                />
                            </div>
                            <select
                                value={statusFilter}
                                onChange={(event) =>
                                    setStatusFilter(event.target.value)
                                }
                                className="filter-select"
                                aria-label={t("patientsPage.statusFilterLabel")}
                            >
                                <option value="all">
                                    {t("patientsPage.allStatuses")}
                                </option>
                                <option value="active">
                                    {t("patientsPage.active")}
                                </option>
                                <option value="blocked">
                                    {t("patientsPage.blocked")}
                                </option>
                            </select>
                            <select
                                value={sortBy}
                                onChange={(event) =>
                                    setSortBy(event.target.value)
                                }
                                className="filter-select"
                                aria-label={t("patientsPage.sortLabel")}
                            >
                                <option value="name">{t("patientsPage.sortName")}</option>
                                <option value="recent">
                                    {t("patientsPage.sortRecent")}
                                </option>
                                <option value="absences">
                                    {t("patientsPage.sortAbsences")}
                                </option>
                            </select>
                        </div>

                        {filteredPatients.length === 0 ? (
                            <div className="empty-state">
                                <UserRound />
                                <p className="mb-0">
                                    {t("patientsPage.empty")}
                                </p>
                            </div>
                        ) : (
                            <div className="patients-clean-list">
                                {filteredPatients.map((patient) => {
                                    const isBlocked = Boolean(
                                        patient.est_bloque,
                                    );

                                    return (
                                        <article
                                            key={patient.id}
                                            className={`patients-clean-row ${isBlocked ? "is-blocked" : ""}`}
                                        >
                                            <div className="patients-clean-row__identity">
                                                <span className="patients-clean-row__avatar">
                                                    {initials(patient)}
                                                </span>
                                                <div className="patients-clean-row__main">
                                                    <p className="patients-clean-row__name">
                                                        {patientName(patient)}
                                                    </p>
                                                    <p className="patients-clean-row__email">
                                                        {patient.email ||
                                                            t(
                                                                "patientsPage.noEmail",
                                                            )}
                                                    </p>
                                                    <div className="patients-clean-row__meta">
                                                        <span>
                                                            <Phone
                                                                aria-hidden="true"
                                                                size={14}
                                                            />
                                                            {patient.telephone ||
                                                                t(
                                                                    "patientsPage.noPhone",
                                                                )}
                                                        </span>
                                                        <span>
                                                            <MapPin
                                                                aria-hidden="true"
                                                                size={14}
                                                            />
                                                            {patient.adresse ||
                                                                t(
                                                                    "patientsPage.noAddress",
                                                                )}
                                                        </span>
                                                        <span>
                                                            {t(
                                                                "patientsPage.absenceCount",
                                                                {
                                                                    count:
                                                                        patient.nombre_absences ||
                                                                        0,
                                                                },
                                                            )}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div className="patients-clean-row__actions">
                                                <span
                                                    className={`patients-clean-row__status ${isBlocked ? "is-blocked" : "is-active"}`}
                                                >
                                                    {isBlocked ? (
                                                        <Lock
                                                            aria-hidden="true"
                                                            size={14}
                                                        />
                                                    ) : (
                                                        <span aria-hidden="true" />
                                                    )}
                                                    {isBlocked
                                                        ? t("status.blocked")
                                                        : t("status.active")}
                                                </span>
                                                {canUnblockPatient &&
                                                    isBlocked && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                unblockPatient(
                                                                    patient,
                                                                )
                                                            }
                                                            className="patients-clean-row__unblock"
                                                        >
                                                            <Unlock
                                                                aria-hidden="true"
                                                                size={14}
                                                            />
                                                            {t(
                                                                "patientsPage.unblock",
                                                            )}
                                                        </button>
                                                    )}
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        removePatient(
                                                            patient.id,
                                                        )
                                                    }
                                                    className="patients-clean-row__delete"
                                                    aria-label={t(
                                                        "common.delete",
                                                    )}
                                                    title={t("common.delete")}
                                                >
                                                    <Trash2
                                                        aria-hidden="true"
                                                        className="patients-clean-row__delete-icon"
                                                        size={16}
                                                        strokeWidth={2.25}
                                                    />
                                                    <span>
                                                        {t("common.delete")}
                                                    </span>
                                                </button>
                                            </div>
                                        </article>
                                    );
                                })}
                            </div>
                        )}
                    </section>
                </div>
            </div>
            <ConfirmDialog
                open={Boolean(confirmation)}
                title={confirmation?.title}
                message={confirmation?.message}
                consequence={confirmation?.consequence}
                confirmLabel={confirmation?.confirmLabel}
                tone={confirmation?.tone}
                onCancel={closeConfirmation}
                onConfirm={confirmAction}
            />
        </AppLayout>
    );
}
