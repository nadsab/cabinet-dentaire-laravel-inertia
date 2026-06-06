import { Head, router } from "@inertiajs/react";
import {
    CalendarCheck,
    CalendarClock,
    Clock3,
    CreditCard,
    GripVertical,
    Search,
    TimerReset,
    Trash2,
    UserRound,
} from "lucide-react";
import { useMemo, useState } from "react";
import AnimatedNumber from "../../Components/UI/AnimatedNumber";
import ConfirmDialog from "../../Components/UI/ConfirmDialog";
import AppLayout from "../../Layouts/AppLayout";
import { useI18n } from "../../i18n";

const statusTone = {
    DEMANDE: "is-warning",
    CONFIRME: "is-success",
    ANNULE: "",
};

const presenceTone = {
    PREVU: "",
    PRESENT: "is-success",
    ABSENT: "is-danger",
};

const formatDateTime = (value, intlLocale, t) => {
    if (!value) {
        return t("appointmentsPage.dateUndefined");
    }

    return new Date(String(value).replace(" ", "T")).toLocaleString(intlLocale, {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};

const formatMoney = (value, intlLocale) =>
    `${Number(value || 0).toLocaleString(intlLocale, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })} DH`;

const patientName = (appointment) =>
    `${appointment.patient?.prenom ?? ""} ${appointment.patient?.nom ?? ""}`.trim() ||
    "Patient";

export default function RendezvousIndex({
    appointments,
    planningMeta,
}) {
    const { t, intlLocale } = useI18n();
    const [query, setQuery] = useState("");
    const [statusFilter, setStatusFilter] = useState("all");
    const [sortBy, setSortBy] = useState("date");
    const [confirmation, setConfirmation] = useState(null);
    const configuredDeposit = Number(planningMeta?.montant_acompte ?? 0);
    const paymentRequired = planningMeta?.paiement_obligatoire ?? true;

    const stats = useMemo(
        () => ({
            total: appointments.length,
            pending: appointments.filter(
                (appointment) => appointment.statut === "DEMANDE",
            ).length,
            confirmed: appointments.filter(
                (appointment) => appointment.statut === "CONFIRME",
            ).length,
            paid: appointments.filter(
                (appointment) =>
                    (appointment.paiement_statut ||
                        appointment.statut_paiement) === "PAYE",
            ).length,
        }),
        [appointments],
    );

    const filteredAppointments = useMemo(() => {
        const normalizedQuery = query.trim().toLowerCase();

        return appointments
            .filter((appointment) => {
                const searchable = [
                    patientName(appointment),
                    appointment.patient?.email,
                    appointment.patient?.telephone,
                    appointment.motif,
                    appointment.statut,
                ]
                    .filter(Boolean)
                    .join(" ")
                    .toLowerCase();
                const matchesQuery =
                    !normalizedQuery || searchable.includes(normalizedQuery);
                const matchesStatus =
                    statusFilter === "all" ||
                    appointment.statut === statusFilter;

                return matchesQuery && matchesStatus;
            })
            .sort((first, second) => {
                if (sortBy === "patient") {
                    return patientName(first).localeCompare(
                        patientName(second),
                    );
                }

                if (sortBy === "status") {
                    return String(first.statut).localeCompare(
                        String(second.statut),
                    );
                }

                return (
                    new Date(String(first.date_debut).replace(" ", "T")) -
                    new Date(String(second.date_debut).replace(" ", "T"))
                );
            });
    }, [appointments, query, sortBy, statusFilter]);

    const updatePresence = (appointmentId, presence) => {
        router.put(`/rendezvous/${appointmentId}/presence`, {
            presence_statut: presence,
        });
    };

    const cancelAppointment = (appointmentId) => {
        setConfirmation({
            title: t("appointmentsPage.cancelAndReprogram"),
            message: t("appointmentsPage.cancelAndReprogramConfirm"),
            consequence: t("confirmDialog.workflowConsequence"),
            confirmLabel: t("confirmDialog.continue"),
            tone: "danger",
            onConfirm: () => router.delete(`/rendezvous/${appointmentId}`),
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
            title={t("appointmentsPage.title")}
            subtitle={t("appointmentsPage.subtitle")}
        >
            <Head title={t("appointmentsPage.title")} />
            <div className="workspace-stack rendezvous-page internal-page-wide">
                <section className="workspace-hero" data-reveal>
                    <div className="workspace-hero__grid">
                        <div>
                            <span className="workspace-kicker">
                                <CalendarClock />
                                {t("appointmentsPage.kicker")}
                            </span>
                            <h1 className="workspace-hero__title">
                                {t("appointmentsPage.heroTitle")}
                            </h1>
                            <p className="workspace-hero__copy">
                                {t("appointmentsPage.heroCopy")}
                            </p>
                        </div>
                        <div className="workspace-stats">
                            <article className="stat-tile">
                                <span>{t("appointmentsPage.total")}</span>
                                <strong>
                                    <AnimatedNumber value={stats.total} />
                                </strong>
                            </article>
                            <article className="stat-tile">
                                <span>{t("appointmentsPage.confirmed")}</span>
                                <strong>
                                    <AnimatedNumber value={stats.confirmed} />
                                </strong>
                            </article>
                            <article className="stat-tile">
                                <span>{t("appointmentsPage.paid")}</span>
                                <strong>
                                    <AnimatedNumber value={stats.paid} />
                                </strong>
                            </article>
                        </div>
                    </div>

                    <details className="rendezvous-meta-bar">
                        <summary>{t("appointmentsPage.settingsSummary")}</summary>
                        <div className="quick-chip-row">
                            <span className="quick-chip">
                                <GripVertical /> {t("appointmentsPage.dragHint")}
                            </span>
                            <span className="quick-chip">
                                <TimerReset />{" "}
                                {t("appointmentsPage.slot", {
                                    minutes: planningMeta?.slot_minutes || 30,
                                })}
                            </span>
                            <span className="quick-chip">
                                <CalendarCheck />{" "}
                                {planningMeta?.profile_label || "Standard"}
                            </span>
                            <span className="quick-chip">
                                <CreditCard />{" "}
                                {t("appointmentsPage.deposit", {
                                    amount: formatMoney(
                                        configuredDeposit,
                                        intlLocale,
                                    ),
                                    required: paymentRequired
                                        ? t("appointmentsPage.required")
                                        : t("appointmentsPage.optional"),
                                })}
                            </span>
                        </div>
                    </details>
                </section>

                <div className="grid gap-4">
                    <section className="surface-card" data-reveal>
                        <div className="surface-card__header">
                            <div>
                                <h2 className="surface-card__title">
                                    {t("appointmentsPage.flowTitle")}
                                </h2>
                                <p className="surface-card__copy">
                                    {t("appointmentsPage.flowCopy")}
                                </p>
                            </div>
                            <span className="status-pill">
                                {t("common.displayed", {
                                    count: filteredAppointments.length,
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
                                    placeholder={t(
                                        "appointmentsPage.searchPlaceholder",
                                    )}
                                    aria-label={t("appointmentsPage.searchLabel")}
                                />
                            </div>
                            <select
                                value={statusFilter}
                                onChange={(event) =>
                                    setStatusFilter(event.target.value)
                                }
                                className="filter-select"
                                aria-label={t(
                                    "appointmentsPage.statusFilterLabel",
                                )}
                            >
                                <option value="all">
                                    {t("appointmentsPage.allStatuses")}
                                </option>
                                <option value="DEMANDE">
                                    {t("appointmentsPage.requests")}
                                </option>
                                <option value="CONFIRME">
                                    {t("appointmentsPage.confirmed")}
                                </option>
                                <option value="ANNULE">
                                    {t("appointmentsPage.cancelled")}
                                </option>
                            </select>
                            <select
                                value={sortBy}
                                onChange={(event) =>
                                    setSortBy(event.target.value)
                                }
                                className="filter-select"
                                aria-label={t("appointmentsPage.sortLabel")}
                            >
                                <option value="date">{t("appointmentsPage.date")}</option>
                                <option value="patient">{t("fields.patient")}</option>
                                <option value="status">{t("appointmentsPage.status")}</option>
                            </select>
                        </div>

                        {filteredAppointments.length === 0 ? (
                            <div className="empty-state">
                                <CalendarClock />
                                <p className="mb-0">
                                    {t("appointmentsPage.empty")}
                                </p>
                            </div>
                        ) : (
                            <div className="premium-table-wrap">
                                <table className="premium-table">
                                    <thead>
                                        <tr>
                                            <th>{t("fields.patient")}</th>
                                            <th>{t("appointmentsPage.date")}</th>
                                            <th>{t("appointmentsPage.status")}</th>
                                            <th>{t("appointmentsPage.payment")}</th>
                                            <th>{t("appointmentsPage.presence")}</th>
                                            <th className="text-end">
                                                {t("common.actions")}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {filteredAppointments.map(
                                            (appointment) => {
                                                const payment =
                                                    appointment.paiement_statut ||
                                                    appointment.statut_paiement ||
                                                    "NON_PAYE";
                                                const presence =
                                                    appointment.presence_statut ||
                                                    appointment.statut_presence ||
                                                    "PREVU";
                                                const deposit = Number(
                                                    appointment.montant_acompte ??
                                                        configuredDeposit,
                                                );
                                                return (
                                                    <tr key={appointment.id}>
                                                        <td>
                                                            <div className="entity-cell">
                                                                <span className="entity-avatar">
                                                                    <UserRound size={17} />
                                                                </span>
                                                                <div>
                                                                    <p className="entity-title">
                                                                        {patientName(
                                                                            appointment,
                                                                        )}
                                                                    </p>
                                                                    <p className="entity-subtitle">
                                                                        {appointment.motif ||
                                                                            t("appointmentsPage.noReason")}
                                                                    </p>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span className="quick-chip">
                                                                <Clock3 />
                                                                {formatDateTime(
                                                                    appointment.date_debut,
                                                                    intlLocale,
                                                                    t,
                                                                )}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span
                                                                className={`status-pill ${statusTone[appointment.statut] || ""}`}
                                                            >
                                                                {
                                                                    t(
                                                                        `status.appointment.${appointment.statut}`,
                                                                        appointment.statut,
                                                                    )}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <span
                                                                className={`status-pill ${payment === "PAYE" ? "is-success" : "is-warning"}`}
                                                            >
                                                                <CreditCard
                                                                    size={13}
                                                                />
                                                                {payment ===
                                                                "PAYE"
                                                                    ? t("appointmentsPage.paidDeposit", {
                                                                          amount: formatMoney(
                                                                              deposit,
                                                                              intlLocale,
                                                                          ),
                                                                      })
                                                                    : t("appointmentsPage.pendingDeposit", {
                                                                          amount: formatMoney(
                                                                              deposit,
                                                                              intlLocale,
                                                                          ),
                                                                      })}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <select
                                                                value={presence}
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    updatePresence(
                                                                        appointment.id,
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                                className={`filter-select ${presenceTone[presence] || ""}`}
                                                                aria-label={t("appointmentsPage.changePresence")}
                                                            >
                                                                <option value="PREVU">
                                                                    {t("status.presence.PREVU")}
                                                                </option>
                                                                <option value="PRESENT">
                                                                    {t("status.presence.PRESENT")}
                                                                </option>
                                                                <option value="ABSENT">
                                                                    {t("status.presence.ABSENT")}
                                                                </option>
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <div className="action-row">
                                                                {appointment.statut === "CONFIRME" ? (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() =>
                                                                            cancelAppointment(
                                                                                appointment.id,
                                                                            )
                                                                        }
                                                                        className="icon-action is-danger"
                                                                    >
                                                                        <Trash2 />
                                                                        {t("appointmentsPage.cancelAndReprogram")}
                                                                    </button>
                                                                ) : (
                                                                    <span className="text-muted small">
                                                                        {t("common.none")}
                                                                    </span>
                                                                )}
                                                            </div>
                                                        </td>
                                                    </tr>
                                                );
                                            },
                                        )}
                                    </tbody>
                                </table>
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
