import { Head, router, useForm } from "@inertiajs/react";
import { useEffect, useMemo, useState } from "react";
import SectionCard from "../../Components/Dashboard/DashboardSectionCard";
import MetricCard from "../../Components/Dashboard/DashboardMetricCard";
import PlanningSettingsForm from "../../Components/Dashboard/PlanningSettingsForm";
import ConfirmDialog from "../../Components/UI/ConfirmDialog";
import usePlanningSettingsForm from "../../hooks/usePlanningSettingsForm";
import AppLayout from "../../Layouts/AppLayout";
import { useI18n } from "../../i18n";
import {
    normalizeSearchText,
    patientFullName,
    patientInitials,
} from "../../utils/patientSearch";
const APPOINTMENT_STATUS = {
    DEMANDE: { label: "Demande", badge: "bg-amber-100 text-amber-800" },
    CONFIRME: { label: "Confirmé", badge: "bg-emerald-100 text-emerald-800" },
    ANNULE: { label: "Annulé", badge: "bg-slate-200 text-slate-700" },
};
const PRESENCE_STATUS = {
    PREVU: { label: "Prévu", badge: "bg-slate-200 text-slate-700" },
    PRESENT: { label: "Présent", badge: "bg-emerald-100 text-emerald-800" },
    ABSENT: { label: "Absent", badge: "bg-rose-100 text-rose-800" },
};
const REVIEW_STATUS = {
    EN_ATTENTE: { label: "En attente", badge: "bg-amber-100 text-amber-800" },
    VALIDE: { label: "Valide", badge: "bg-emerald-100 text-emerald-800" },
    REFUSE: { label: "Refusé", badge: "bg-rose-100 text-rose-800" },
};
const formatDateTime = (value, intlLocale = "fr-FR") =>
    new Date(String(value).replace(" ", "T")).toLocaleString(intlLocale, {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
const formatMoney = (value, intlLocale = "fr-FR") =>
    `${Number(value || 0).toLocaleString(intlLocale, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })} DH`;
const formatSmsType = (type, labels = {}) =>
    labels[type] ||
    String(type || "SMS")
        .replaceAll("_", " ")
        .toLowerCase()
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
const renderSmsContent = (content) =>
    String(content || "")
        .split(/(https?:\/\/\S+)/g)
        .filter(Boolean)
        .map((part, index) =>
            part.startsWith("http") ? (
                <a
                    key={`${part}-${index}`}
                    href={part}
                    target="_blank"
                    rel="noreferrer"
                    className="sms-history-card__link"
                >
                    {part}
                </a>
            ) : (
                <span key={`${part}-${index}`}>{part}</span>
            ),
        );
const formatSmsSentAt = (value, intlLocale = "fr-FR") =>
    value
        ? new Date(String(value).replace(" ", "T")).toLocaleString(intlLocale, {
              day: "2-digit",
              month: "short",
              hour: "2-digit",
              minute: "2-digit",
          })
        : "";
const resolvePlanningProfile = (profiles = [], key = "standard", fallback = null) =>
    profiles.find((profile) => profile.key === key) || fallback || profiles[0] || {};
function Badge({ label, tone }) {
    return (
        <span
            className={`rounded-full px-3 py-1 text-xs font-semibold ${tone}`}
        >
            {label}
        </span>
    );
}
export default function SecretaireDashboard({
    appointments,
    patients,
    blockedSlots,
    pendingReviews,
    planningSettings,
    smsHistory = [],
}) {
    const { t, intlLocale } = useI18n();
    const smsTypeLabels = useMemo(
        () => ({
            ACCES_RDV_PATIENT: t("dashboard.smsTypes.appointmentsAccess"),
            ACCES_HISTORIQUE_PATIENT: t("dashboard.smsTypes.careHistoryAccess"),
            LIEN_AVIS_PATIENT: t("dashboard.smsTypes.reviewLink"),
            LIEN_ORDONNANCE: t("dashboard.smsTypes.prescriptionLink"),
            CONFIRMATION_RDV: t("dashboard.smsTypes.appointmentConfirmation"),
            ANNULATION_RDV: t("dashboard.smsTypes.appointmentCancellation"),
            RAPPEL_RDV: t("dashboard.smsTypes.appointmentReminder"),
        }),
        [t],
    );
    const appointmentStatusLabels = useMemo(
        () => ({
            DEMANDE: {
                ...APPOINTMENT_STATUS.DEMANDE,
                label: t("dashboard.statusRequest"),
            },
            CONFIRME: {
                ...APPOINTMENT_STATUS.CONFIRME,
                label: t("dashboard.statusConfirmed"),
            },
            ANNULE: {
                ...APPOINTMENT_STATUS.ANNULE,
                label: t("dashboard.statusCancelled"),
            },
        }),
        [t],
    );
    const presenceStatusLabels = useMemo(
        () => ({
            PREVU: {
                ...PRESENCE_STATUS.PREVU,
                label: t("dashboard.presencePlanned"),
            },
            PRESENT: {
                ...PRESENCE_STATUS.PRESENT,
                label: t("dashboard.presencePresent"),
            },
            ABSENT: {
                ...PRESENCE_STATUS.ABSENT,
                label: t("dashboard.presenceAbsent"),
            },
        }),
        [t],
    );
    const reviewStatusLabels = useMemo(
        () => ({
            EN_ATTENTE: {
                ...REVIEW_STATUS.EN_ATTENTE,
                label: t("dashboard.reviewPending"),
            },
            VALIDE: {
                ...REVIEW_STATUS.VALIDE,
                label: t("dashboard.reviewApproved"),
            },
            REFUSE: {
                ...REVIEW_STATUS.REFUSE,
                label: t("dashboard.statusRefused"),
            },
        }),
        [t],
    );
    const [chosenReprogrammingDates, setChosenReprogrammingDates] = useState(
        {},
    );
    const [smsPatientSearch, setSmsPatientSearch] = useState("");
    const [patientFollowSearch, setPatientFollowSearch] = useState("");
    const [appointmentFlowSearch, setAppointmentFlowSearch] = useState("");
    const [confirmation, setConfirmation] = useState(null);
    const blockForm = useForm({ date_debut: "", date_fin: "", raison: "" });
    const { form: planningForm, submit: submitPlanning } =
        usePlanningSettingsForm(
            planningSettings,
            "/dashboard/secretaire/planning",
        );
    const total = appointments.length;
    const configuredDeposit = Number(
        planningSettings?.current?.montant_acompte ?? 0,
    );
    const confirmed = appointments.filter(
        (appointment) => appointment.statut === "CONFIRME",
    ).length;
    const absent = appointments.filter(
        (appointment) => appointment.statut_presence === "ABSENT",
    ).length;
    const activePlanningProfile = useMemo(
        () =>
            resolvePlanningProfile(
                planningSettings?.profiles || [],
                planningForm.data.active_profile,
                planningSettings?.current
                    ? {
                          key: planningSettings.current.active_profile,
                          label: planningSettings.current.profile_label,
                          description:
                              planningSettings.current.profile_description,
                      }
                    : null,
            ),
        [
            planningForm.data.active_profile,
            planningSettings?.current,
            planningSettings?.profiles,
        ],
    );
    const normalizedSmsPatientSearch = normalizeSearchText(smsPatientSearch);
    const filteredSmsHistory = useMemo(() => {
        if (!normalizedSmsPatientSearch) {
            return smsHistory;
        }

        return smsHistory.filter((sms) =>
            normalizeSearchText(patientFullName(sms.patient)).includes(
                normalizedSmsPatientSearch,
            ),
        );
    }, [normalizedSmsPatientSearch, smsHistory]);
    const normalizedPatientFollowSearch =
        normalizeSearchText(patientFollowSearch);
    const filteredPatientsToFollow = useMemo(() => {
        if (!normalizedPatientFollowSearch) {
            return patients;
        }

        return patients.filter((patient) =>
            normalizeSearchText(patientFullName(patient)).includes(
                normalizedPatientFollowSearch,
            ),
        );
    }, [normalizedPatientFollowSearch, patients]);
    const normalizedAppointmentFlowSearch = normalizeSearchText(
        appointmentFlowSearch,
    );
    const filteredAppointmentFlow = useMemo(() => {
        if (!normalizedAppointmentFlowSearch) {
            return appointments;
        }

        return appointments.filter((appointment) =>
            normalizeSearchText(patientFullName(appointment.patient)).includes(
                normalizedAppointmentFlowSearch,
            ),
        );
    }, [appointments, normalizedAppointmentFlowSearch]);
    const updatePresence = (appointmentId, presence) => {
        router.put(
            `/dashboard/secretaire/rendezvous/${appointmentId}/presence`,
            { statut_presence: presence },
            { preserveScroll: true },
        );
    };
    const cancelAppointment = (appointmentId) => {
        setConfirmation({
            title: t("dashboard.cancelAndReprogram"),
            message: t("dashboard.cancelAndReprogramConfirm"),
            consequence: t("confirmDialog.workflowConsequence"),
            confirmLabel: t("confirmDialog.continue"),
            tone: "danger",
            onConfirm: () =>
                router.delete(`/dashboard/secretaire/rendezvous/${appointmentId}`, {
                    preserveScroll: true,
                }),
        });
    };
    const respondToReprogramming = (appointmentId, status) => {
        const payload = { statut_proposition: status };
        if (status === "ACCEPTEE") {
            payload.date_heure_choisie =
                chosenReprogrammingDates[appointmentId] ?? "";
        }
        router.put(
            `/dashboard/secretaire/rendezvous/${appointmentId}/reprogrammation`,
            payload,
            { preserveScroll: true },
        );
    };
    const updateChosenReprogrammingDate = (appointmentId, value) => {
        setChosenReprogrammingDates((current) => ({
            ...current,
            [appointmentId]: value,
        }));
    };
    const submitBlock = (event) => {
        event.preventDefault();
        blockForm.post("/dashboard/secretaire/indisponibilites", {
            preserveScroll: true,
            onSuccess: () => blockForm.reset(),
        });
    };
    const deleteBlock = (blockId) => {
        setConfirmation({
            title: t("dashboard.deleteUnavailability"),
            message: t("dashboard.deleteUnavailability"),
            consequence: t("confirmDialog.deleteConsequence"),
            confirmLabel: t("confirmDialog.delete"),
            tone: "danger",
            onConfirm: () =>
                router.delete(`/dashboard/secretaire/indisponibilites/${blockId}`, {
                    preserveScroll: true,
                }),
        });
    };
    const closeConfirmation = () => setConfirmation(null);
    const confirmAction = () => {
        const action = confirmation?.onConfirm;
        setConfirmation(null);
        action?.();
    };
    const moderateReview = (reviewId, statut) => {
        router.put(
            `/dashboard/secretaire/avis/${reviewId}`,
            { statut },
            { preserveScroll: true },
        );
    };
    const quickLinks = useMemo(
        () => [
            {
                id: "flux-rendezvous",
                label: t("dashboard.appointmentFlow"),
            },
            {
                id: "indisponibilites-cabinet",
                label: t("dashboard.unavailableManagement"),
            },
            {
                id: "regles-planning",
                label: t("dashboard.planningSettings"),
            },
            {
                id: "suivi-patients",
                label: t("dashboard.patientsToFollow"),
            },
            {
                id: "historique-sms",
                label: t("dashboard.smsHistory"),
            },
            {
                id: "avis-attente",
                label: t("dashboard.pendingReviews"),
            },
        ],
        [t],
    );
    const [activeSectionId, setActiveSectionId] = useState(
        quickLinks[0]?.id ?? "flux-rendezvous",
    );
    useEffect(() => {
        if (!quickLinks.some((link) => link.id === activeSectionId)) {
            setActiveSectionId(quickLinks[0]?.id ?? "");
        }
    }, [activeSectionId, quickLinks]);

    return (
        <AppLayout
            title={t("dashboard.secretaryTitle")}
            subtitle={t("dashboard.secretarySubtitle")}
            quickLinks={quickLinks}
            activeQuickLinkId={activeSectionId}
            onQuickLinkChange={setActiveSectionId}
        >
            <Head title={t("dashboard.secretaryTitle")} />
            {activeSectionId === "flux-rendezvous" && (
                <>
                    <section className="dashboard-hero" data-reveal>
                        <div className="grid gap-8 lg:grid-cols-[1.08fr_0.92fr] lg:items-end">
                            <div>
                                <p className="text-xs font-semibold uppercase text-teal-700">
                                    {t("dashboard.secretaryKicker")}
                                </p>
                                <h1 className="mt-3 text-3xl font-semibold text-slate-950">
                                    {t("dashboard.secretaryHeroTitle")}
                                </h1>
                                <p className="mt-3 max-w-2xl text-sm leading-7 text-slate-600">
                                    {t("dashboard.secretaryHeroCopy")}
                                </p>
                            </div>
                            <div className="dashboard-glass-panel">
                                <p className="text-sm text-slate-500">
                                    {t("dashboard.activePlanningProfile")}
                                </p>
                                <p className="mt-2 text-2xl font-semibold text-slate-950">
                                    {activePlanningProfile?.label}
                                </p>
                                <p className="mt-2 text-sm text-slate-600">
                                    {activePlanningProfile?.description}
                                </p>
                            </div>
                        </div>
                    </section>
                    <section className="dashboard-metric-strip secretary-metric-strip mt-8">
                        <MetricCard
                            label={t("dashboard.totalAppointments")}
                            value={total}
                        />
                        <MetricCard
                            label={t("dashboard.confirmed")}
                            value={confirmed}
                        />
                        <MetricCard
                            label={t("dashboard.absent")}
                            value={absent}
                        />
                    </section>
                </>
            )}
            <div className="dashboard-section-switch mt-8">
                <div className="dashboard-section-switch__group">
                    <SectionCard
                        id="flux-rendezvous"
                        title={t("dashboard.appointmentFlow")}
                        description={t("dashboard.appointmentFlowHint")}
                        active={activeSectionId === "flux-rendezvous"}
                        className="secretary-wide-panel"
                    >
                        <div className="appointment-flow-toolbar">
                            <input
                                type="search"
                                value={appointmentFlowSearch}
                                onChange={(event) =>
                                    setAppointmentFlowSearch(event.target.value)
                                }
                                placeholder={t(
                                    "dashboard.appointmentFlowSearchPlaceholder",
                                )}
                                aria-label={t(
                                    "dashboard.appointmentFlowSearchPlaceholder",
                                )}
                                autoComplete="off"
                            />
                        </div>
                        <div className="space-y-4">
                            {appointments.length === 0 && (
                                <p className="text-sm text-slate-500">
                                    {t("dashboard.noAppointmentFlow")}
                                </p>
                            )}
                            {appointments.length > 0 &&
                                filteredAppointmentFlow.length === 0 && (
                                    <p className="dashboard-empty-note">
                                        {t(
                                            "dashboard.noAppointmentFlowSearch",
                                        )}
                                    </p>
                                )}
                            {filteredAppointmentFlow.map((appointment) => {
                                const appointmentState =
                                    appointmentStatusLabels[
                                        appointment.statut
                                    ] || appointmentStatusLabels.DEMANDE;
                                const payment =
                                    appointment.statut_paiement ||
                                    appointment.paiement_statut ||
                                    "NON_PAYE";
                                const deposit = Number(
                                    appointment.montant_acompte ??
                                        configuredDeposit,
                                );
                                const refundedDeposit = Number(
                                    appointment.montant_acompte_rembourse || 0,
                                );
                                const presenceState =
                                    presenceStatusLabels[
                                        appointment.statut_presence
                                    ] || presenceStatusLabels.PREVU;
                                const hasPendingReprogramming =
                                    appointment.reprogrammation_statut ===
                                    "EN_ATTENTE";
                                return (
                                    <article
                                        key={appointment.id}
                                        className="appointment-flow-card"
                                    >
                                        <div className="appointment-flow-card__grid">
                                            <div className="appointment-flow-card__details">
                                                <p className="appointment-flow-card__patient">
                                                    {`${appointment.patient?.prenom ?? ""} ${appointment.patient?.nom ?? ""}`}
                                                </p>
                                                <p className="appointment-flow-card__date">
                                                    {formatDateTime(
                                                        appointment.date_debut,
                                                        intlLocale,
                                                    )}
                                                </p>
                                                <div className="appointment-flow-card__badges">
                                                    <Badge
                                                        label={
                                                            appointmentState.label
                                                        }
                                                        tone={
                                                            appointmentState.badge
                                                        }
                                                    />
                                                    <Badge
                                                        label={
                                                            payment === "PAYE"
                                                                ? t(
                                                                      "dashboard.paid",
                                                                  )
                                                                : t(
                                                                      "dashboard.unpaid",
                                                                  )
                                                        }
                                                        tone={
                                                            payment === "PAYE"
                                                                ? "bg-emerald-100 text-emerald-800"
                                                                : "bg-amber-100 text-amber-800"
                                                        }
                                                    />
                                                    <Badge
                                                        label={t(
                                                            "dashboard.depositBadge",
                                                            {
                                                                amount: formatMoney(
                                                                    deposit,
                                                                    intlLocale,
                                                                ),
                                                            },
                                                        )}
                                                        tone="bg-sky-100 text-sky-800"
                                                    />
                                                    {refundedDeposit > 0 && (
                                                        <Badge
                                                            label={t(
                                                                "dashboard.depositRefunded",
                                                                {
                                                                    amount: formatMoney(
                                                                        refundedDeposit,
                                                                        intlLocale,
                                                                    ),
                                                                },
                                                            )}
                                                            tone="bg-teal-100 text-teal-800"
                                                        />
                                                    )}
                                                    <Badge
                                                        label={
                                                            presenceState.label
                                                        }
                                                        tone={
                                                            presenceState.badge
                                                        }
                                                    />
                                                </div>
                                                {appointment.motif && (
                                                    <p className="appointment-flow-card__reason">
                                                        {t("dashboard.reason")}
                                                        {appointment.motif}
                                                    </p>
                                                )}
                                                {hasPendingReprogramming && (
                                                    <div className="mt-4 space-y-3">
                                                        <div className="rounded-md border border-sky-100 bg-white p-3">
                                                            <p className="text-sm font-semibold text-slate-900">
                                                                {t(
                                                                    "dashboard.reprogrammingRequested",
                                                                )}
                                                            </p>
                                                            <p className="mt-1 text-xs text-slate-500">
                                                                {t(
                                                                    "dashboard.reprogrammingDeadline",
                                                                    {
                                                                        date: appointment.reprogrammation_date_limite_reponse,
                                                                    },
                                                                )}
                                                            </p>
                                                            <input
                                                                type="datetime-local"
                                                                value={
                                                                    chosenReprogrammingDates[
                                                                        appointment
                                                                            .id
                                                                    ] ?? ""
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    updateChosenReprogrammingDate(
                                                                        appointment.id,
                                                                        event
                                                                            .target
                                                                            .value,
                                                                    )
                                                                }
                                                                className="mt-3 w-full rounded-md border border-slate-300 px-3 py-2 text-xs outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                                            />
                                                            <div className="mt-3 flex flex-wrap gap-2">
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        respondToReprogramming(
                                                                            appointment.id,
                                                                            "ACCEPTEE",
                                                                        )
                                                                    }
                                                                    className="rounded-md bg-emerald-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800"
                                                                >
                                                                    {t(
                                                                        "dashboard.validateChosenSlot",
                                                                    )}
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        respondToReprogramming(
                                                                            appointment.id,
                                                                            "REFUSEE",
                                                                        )
                                                                    }
                                                                    className="rounded-md border border-rose-300 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
                                                                >
                                                                    {t(
                                                                        "dashboard.reject",
                                                                    )}
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                )}
                                            </div>
                                            <div className="appointment-action-strip">
                                                {appointment.statut ===
                                                    "DEMANDE" && (
                                                    <span className="appointment-action-note">
                                                        {t(
                                                            "dashboard.awaitingPatientPayment",
                                                        )}
                                                    </span>
                                                )}
                                                {appointment.statut ===
                                                    "CONFIRME" && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                updatePresence(
                                                                    appointment.id,
                                                                    "PRESENT",
                                                                )
                                                            }
                                                            className="appointment-action is-success"
                                                        >
                                                            {t(
                                                                "dashboard.present",
                                                            )}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                updatePresence(
                                                                    appointment.id,
                                                                    "ABSENT",
                                                                )
                                                            }
                                                            className="appointment-action is-danger"
                                                        >
                                                            {t(
                                                                "dashboard.absent",
                                                            )}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                updatePresence(
                                                                    appointment.id,
                                                                    "PREVU",
                                                                )
                                                            }
                                                            className="appointment-action"
                                                        >
                                                            {t(
                                                                "dashboard.reset",
                                                            )}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                cancelAppointment(
                                                                    appointment.id,
                                                                )
                                                            }
                                                            className="appointment-action is-cancel"
                                                        >
                                                            {t(
                                                                "dashboard.cancelAndReprogram",
                                                            )}
                                                        </button>
                                                    </>
                                                )}
                                            </div>
                                        </div>
                                    </article>
                                );
                            })}
                        </div>
                    </SectionCard>
                    <SectionCard
                        id="indisponibilites-cabinet"
                        title={t("dashboard.unavailableManagement")}
                        description={t("dashboard.unavailableHint")}
                        active={activeSectionId === "indisponibilites-cabinet"}
                        className="secretary-wide-panel"
                    >
                        <form
                            onSubmit={submitBlock}
                            className="grid gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4 md:grid-cols-2"
                        >
                            <div>
                                <label className="mb-2 block text-sm font-medium text-slate-700">
                                    {t("dashboard.unavailableStart")}
                                </label>
                                <input
                                    type="datetime-local"
                                    value={blockForm.data.date_debut}
                                    onChange={(event) =>
                                        blockForm.setData(
                                            "date_debut",
                                            event.target.value,
                                        )
                                    }
                                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                />
                            </div>
                            <div>
                                <label className="mb-2 block text-sm font-medium text-slate-700">
                                    {t("dashboard.unavailableEnd")}
                                </label>
                                <input
                                    type="datetime-local"
                                    value={blockForm.data.date_fin}
                                    onChange={(event) =>
                                        blockForm.setData(
                                            "date_fin",
                                            event.target.value,
                                        )
                                    }
                                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                />
                            </div>
                            <div className="md:col-span-2">
                                <label className="mb-2 block text-sm font-medium text-slate-700">
                                    {t("dashboard.unavailableReason")}
                                </label>
                                <input
                                    type="text"
                                    value={blockForm.data.raison}
                                    onChange={(event) =>
                                        blockForm.setData(
                                            "raison",
                                            event.target.value,
                                        )
                                    }
                                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                />
                                {blockForm.errors.raison && (
                                    <p className="mt-2 text-xs text-red-600">
                                        {blockForm.errors.raison}
                                    </p>
                                )}
                            </div>
                            <div className="md:col-span-2">
                                <button
                                    type="submit"
                                    disabled={blockForm.processing}
                                    className="w-full rounded-md bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {blockForm.processing
                                        ? t("dashboard.adding")
                                        : t("dashboard.addUnavailability")}
                                </button>
                            </div>
                        </form>
                        <div className="mt-5 space-y-4">
                            {blockedSlots.map((block) => (
                                <article
                                    key={block.id}
                                    className="rounded-lg border border-slate-200 bg-slate-50 p-5"
                                >
                                    <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                        <div>
                                            <p className="text-sm font-semibold text-slate-900">
                                                {block.raison}
                                            </p>
                                            <p className="mt-2 text-sm text-slate-500">
                                                {formatDateTime(
                                                    block.date_debut,
                                                    intlLocale,
                                                )}
                                                {" -> "}
                                                {formatDateTime(
                                                    block.date_fin,
                                                    intlLocale,
                                                )}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                deleteBlock(block.id)
                                            }
                                            className="rounded-md border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50"
                                        >
                                            {t("dashboard.delete")}
                                        </button>
                                    </div>
                                </article>
                            ))}
                        </div>
                    </SectionCard>
                </div>
                <div className="dashboard-section-switch__group">
                    <SectionCard
                        id="regles-planning"
                        title={t("dashboard.planningSettings")}
                        description={t("dashboard.planningSettingsHint")}
                        active={activeSectionId === "regles-planning"}
                    >
                        <PlanningSettingsForm
                            form={planningForm}
                            planningSettings={planningSettings}
                            formIdPrefix="secretaire"
                            onSubmit={submitPlanning}
                        />
                    </SectionCard>
                    <SectionCard
                        id="suivi-patients"
                        title={t("dashboard.patientsToFollow")}
                        description={t("dashboard.patientsToFollowHint")}
                        active={activeSectionId === "suivi-patients"}
                        className="secretary-wide-panel"
                    >
                        <div className="patient-follow-toolbar">
                            <input
                                type="search"
                                value={patientFollowSearch}
                                onChange={(event) =>
                                    setPatientFollowSearch(event.target.value)
                                }
                                placeholder={t(
                                    "dashboard.patientFollowSearchPlaceholder",
                                )}
                                aria-label={t(
                                    "dashboard.patientFollowSearchPlaceholder",
                                )}
                                autoComplete="off"
                            />
                        </div>
                        <div className="patient-follow-list">
                            {patients.length === 0 && (
                                <p className="dashboard-empty-note">
                                    {t("common.noData")}
                                </p>
                            )}
                            {patients.length > 0 &&
                                filteredPatientsToFollow.length === 0 && (
                                    <p className="dashboard-empty-note">
                                        {t("dashboard.noPatientFollowSearch")}
                                    </p>
                                )}
                            {filteredPatientsToFollow.map((patient) => {
                                const fullName =
                                    patientFullName(patient) ||
                                    t("fields.patient");
                                return (
                                    <article
                                        key={patient.id}
                                        className="patient-follow-card"
                                    >
                                        <div className="patient-follow-card__identity">
                                            <span className="patient-follow-card__avatar">
                                                {patientInitials(patient)}
                                            </span>
                                            <div className="patient-follow-card__main">
                                                <div className="patient-follow-card__header">
                                                    <h3>{fullName}</h3>
                                                </div>
                                                <div className="patient-follow-card__contacts">
                                                    <span>
                                                        {patient.email ||
                                                            t("common.none")}
                                                    </span>
                                                    <span>
                                                        {patient.telephone ||
                                                            t(
                                                                "dashboard.phoneMissing",
                                                            )}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div className="patient-follow-card__metrics">
                                            <span>
                                                <small>
                                                    {t(
                                                        "dashboard.absencesMetric",
                                                    )}
                                                </small>
                                                <strong>
                                                    {patient.nombre_absences ||
                                                        0}
                                                </strong>
                                            </span>
                                            <span>
                                                <small>
                                                    {t("dashboard.visits")}
                                                </small>
                                                <strong>
                                                    {patient.visites_realisees ??
                                                        0}
                                                </strong>
                                            </span>
                                        </div>
                                    </article>
                                );
                            })}
                        </div>
                    </SectionCard>
                    <SectionCard
                        id="historique-sms"
                        title={t("dashboard.smsHistory")}
                        description={t("dashboard.smsHistoryHint")}
                        active={activeSectionId === "historique-sms"}
                        className="secretary-wide-panel"
                    >
                        <div className="sms-history-toolbar">
                            <label
                                className="sms-history-search"
                                htmlFor="sms-patient-search"
                            >
                                <span>{t("dashboard.smsSearchLabel")}</span>
                                <input
                                    id="sms-patient-search"
                                    type="search"
                                    value={smsPatientSearch}
                                    onChange={(event) =>
                                        setSmsPatientSearch(event.target.value)
                                    }
                                    placeholder={t(
                                        "dashboard.smsSearchPlaceholder",
                                    )}
                                    autoComplete="off"
                                />
                            </label>
                            {normalizedSmsPatientSearch && (
                                <span className="sms-history-count">
                                    {t("dashboard.smsSearchCount", {
                                        count: filteredSmsHistory.length,
                                    })}
                                </span>
                            )}
                        </div>
                        <div className="sms-history-list">
                            {smsHistory.length === 0 && (
                                <p className="sms-history-empty">
                                    {t("dashboard.noRecentSms")}
                                </p>
                            )}
                            {smsHistory.length > 0 &&
                                filteredSmsHistory.length === 0 && (
                                    <p className="sms-history-empty">
                                        {t("dashboard.noSmsForPatient")}
                                    </p>
                                )}
                            {filteredSmsHistory.map((sms) => (
                                <article
                                    key={sms.id}
                                    className="sms-history-card"
                                >
                                    <div className="sms-history-card__top">
                                        <div className="sms-history-card__identity">
                                            <span className="sms-history-card__avatar">
                                                {patientInitials(sms.patient)}
                                            </span>
                                            <div className="sms-history-card__meta">
                                                <p className="sms-history-card__name">
                                                    {patientFullName(
                                                        sms.patient,
                                                    ) ||
                                                        t(
                                                            "common.patient",
                                                        )}
                                                </p>
                                                <p className="sms-history-card__phone">
                                                    {sms.telephone_destinataire ||
                                                        t(
                                                            "dashboard.phoneMissing",
                                                        )}
                                                </p>
                                            </div>
                                        </div>
                                        <span className="sms-history-card__badge">
                                            {formatSmsType(
                                                sms.type_notification,
                                                smsTypeLabels,
                                            )}
                                        </span>
                                    </div>
                                    <div className="sms-history-card__body">
                                        <p className="sms-history-card__content">
                                            {renderSmsContent(sms.contenu)}
                                        </p>
                                        {sms.envoye_le && (
                                            <time
                                                className="sms-history-card__date"
                                                dateTime={sms.envoye_le}
                                            >
                                                {formatSmsSentAt(
                                                    sms.envoye_le,
                                                    intlLocale,
                                                )}
                                            </time>
                                        )}
                                    </div>
                                </article>
                            ))}
                        </div>
                    </SectionCard>
                    <SectionCard
                        id="avis-attente"
                        title={t("dashboard.pendingReviews")}
                        description={t("dashboard.pendingReviewsHint")}
                        active={activeSectionId === "avis-attente"}
                        className="secretary-wide-panel"
                    >
                        <div className="review-workflow-list">
                            {pendingReviews.length === 0 && (
                                <p className="dashboard-empty-note">
                                    {t("dashboard.noPendingReviews")}
                                </p>
                            )}
                            {pendingReviews.map((review) => {
                                const state =
                                    reviewStatusLabels[review.statut] ||
                                    reviewStatusLabels.EN_ATTENTE;
                                return (
                                    <article
                                        key={review.id}
                                        className="review-workflow-card"
                                    >
                                        <div className="review-workflow-card__content">
                                            <div className="review-workflow-card__top">
                                                <div>
                                                    <p className="review-workflow-card__patient">
                                                        {patientFullName(
                                                            review.patient,
                                                        ) ||
                                                            t(
                                                                "fields.patient",
                                                            )}
                                                    </p>
                                                    <p className="review-workflow-card__meta">
                                                        {t("dashboard.note")}:{" "}
                                                        <strong>
                                                            {review.note}/5
                                                        </strong>
                                                    </p>
                                                </div>
                                                <span className="review-workflow-card__status">
                                                    {state.label}
                                                </span>
                                            </div>
                                            <p className="review-workflow-card__comment">
                                                {review.commentaire}
                                            </p>
                                        </div>
                                        <div className="review-workflow-card__actions">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    moderateReview(
                                                        review.id,
                                                        "VALIDE",
                                                    )
                                                }
                                                className="review-action is-approve"
                                            >
                                                {t("dashboard.approve")}
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    moderateReview(
                                                        review.id,
                                                        "REFUSE",
                                                    )
                                                }
                                                className="review-action is-reject"
                                            >
                                                {t("dashboard.reject")}
                                            </button>
                                        </div>
                                    </article>
                                );
                            })}
                        </div>
                    </SectionCard>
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
