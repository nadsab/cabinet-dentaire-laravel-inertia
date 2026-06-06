import { Head, router, useForm } from "@inertiajs/react";
import { useEffect, useMemo, useState } from "react";
import {
    CalendarDays,
    FileText,
    Printer,
    Stethoscope,
    Users,
} from "lucide-react";
import {
    PatientClinicRow,
    PatientContextBadge,
} from "../../Components/Dashboard/DoctorPatientComponents";
import SectionCard from "../../Components/Dashboard/DashboardSectionCard";
import MetricCard from "../../Components/Dashboard/DashboardMetricCard";
import OdontogramArcade from "../../Components/OdontogramArcade";
import {
    createDefaultOdontogram,
    getNextToothState,
} from "../../Components/odontogramConfig";
import PlanningSettingsForm from "../../Components/Dashboard/PlanningSettingsForm";
import ConfirmDialog from "../../Components/UI/ConfirmDialog";
import usePlanningSettingsForm from "../../hooks/usePlanningSettingsForm";
import AppLayout from "../../Layouts/AppLayout";
import { useI18n } from "../../i18n";
const formatDateTime = (value, intlLocale = "fr-FR") =>
    new Date(String(value).replace(" ", "T")).toLocaleString(intlLocale, {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
export default function MedecinDashboard({
    appointments,
    patients,
    blockedSlots = [],
    selectedPatientId,
    dossier,
    planningSettings,
}) {
    const { t, intlLocale } = useI18n();
    const selectedPatient = dossier?.patient ?? null;
    const summary = dossier?.resume ?? null;
    const soinForm = useForm({
        patient_id: selectedPatient?.id ?? "",
        rendezvous_id: "",
        numero_dent: "",
        titre: "",
        categorie_soin: "",
        description: "",
        montant: "",
    });
    const ordonnanceForm = useForm({
        patient_id: selectedPatient?.id ?? "",
        rendezvous_id: "",
        titre: "",
        contenu: "",
    });
    const [odontogramData, setOdontogramData] = useState(
        selectedPatient?.odontogramme?.schema_dentaire ??
            createDefaultOdontogram(),
    );
    const { form: planningForm, submit: submitPlanning } =
        usePlanningSettingsForm(
            planningSettings,
            "/dashboard/medecin/planning",
        );
    const blockForm = useForm({
        date_debut: "",
        date_fin: "",
        raison: "",
    });
    const [confirmation, setConfirmation] = useState(null);
    useEffect(() => {
        soinForm.setData("patient_id", selectedPatient?.id ?? "");
        soinForm.setData("rendezvous_id", "");
        ordonnanceForm.setData("patient_id", selectedPatient?.id ?? "");
        ordonnanceForm.setData("rendezvous_id", "");
        setOdontogramData(
            selectedPatient?.odontogramme?.schema_dentaire ??
                createDefaultOdontogram(),
        );
    }, [selectedPatientId]);
    const confirmedAppointmentsForSelectedPatient = useMemo(
        () =>
            (selectedPatient?.rendezvous ?? []).filter(
                (appointment) => appointment.statut === "CONFIRME",
            ),
        [selectedPatient],
    );
    const selectPatient = (patientId) => {
        router.get(
            "/dashboard/medecin",
            { patient: patientId },
            { preserveScroll: true },
        );
    };
    const submitSoin = (event) => {
        event.preventDefault();
        soinForm.post("/dashboard/medecin/historiques-soins", {
            preserveScroll: true,
            onSuccess: () => {
                soinForm.reset(
                    "titre",
                    "categorie_soin",
                    "description",
                    "montant",
                    "numero_dent",
                    "rendezvous_id",
                );
                soinForm.setData("patient_id", selectedPatient?.id ?? "");
            },
        });
    };
    const submitOrdonnance = (event) => {
        event.preventDefault();
        ordonnanceForm.post("/dashboard/medecin/ordonnances", {
            preserveScroll: true,
            onSuccess: () => {
                ordonnanceForm.reset("titre", "contenu", "rendezvous_id");
                ordonnanceForm.setData("patient_id", selectedPatient?.id ?? "");
            },
        });
    };
    const saveOdontogram = () => {
        if (!selectedPatient) {
            return;
        }
        router.put(
            `/dashboard/medecin/patients/${selectedPatient.id}/odontogramme`,
            { schema_dentaire: odontogramData },
            { preserveScroll: true },
        );
    };
    const unblockPatient = (patientId = selectedPatient?.id) => {
        if (!patientId) {
            return;
        }
        router.put(
            `/dashboard/medecin/patients/${patientId}/deblocage`,
            {},
            { preserveScroll: true },
        );
    };
    const submitBlock = (event) => {
        event.preventDefault();
        blockForm.post("/dashboard/medecin/indisponibilites", {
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
                router.delete(`/dashboard/medecin/indisponibilites/${blockId}`, {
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
    const printPrescriptionPdf = (ordonnanceId) => {
        window.open(
            `/ordonnances/${ordonnanceId}/pdf`,
            "_blank",
            "noopener,noreferrer",
        );
    };
    const quickLinks = useMemo(() => {
        const baseLinks = [
            {
                id: "planning-confirme",
                label: t("dashboard.confirmedPlanning"),
            },
            {
                id: "indisponibilites-cabinet",
                label: t("dashboard.unavailableManagement"),
            },
            {
                id: "patients-clinique",
                label: t("dashboard.patients"),
            },
            {
                id: "parametres-cabinet",
                label: t("dashboard.cabinetSettings"),
            },
        ];

        if (!selectedPatient) {
            return baseLinks;
        }

        return [
            ...baseLinks,
            {
                id: "saisie-soin",
                label: t("dashboard.addCare"),
            },
            {
                id: "creation-ordonnance",
                label: t("dashboard.createPrescription"),
            },
            {
                id: "odontogramme-patient",
                label: t("dashboard.odontogram"),
            },
            {
                id: "historique-soins",
                label: t("dashboard.careHistory"),
            },
            {
                id: "ordonnances-patient",
                label: t("dashboard.prescriptions"),
            },
        ];
    }, [selectedPatient, t]);
    const [activeSectionId, setActiveSectionId] = useState(
        quickLinks[0]?.id ?? "planning-confirme",
    );
    const [patientSearchQuery, setPatientSearchQuery] = useState("");
    const [patientPage, setPatientPage] = useState(1);
    useEffect(() => {
        if (!quickLinks.some((link) => link.id === activeSectionId)) {
            setActiveSectionId(quickLinks[0]?.id ?? "");
        }
    }, [activeSectionId, quickLinks]);
    useEffect(() => {
        setPatientPage(1);
    }, [patientSearchQuery, activeSectionId]);
    const filteredDoctorPatients = useMemo(() => {
        const query = patientSearchQuery.trim().toLocaleLowerCase();

        if (!query) {
            return patients;
        }

        return patients.filter((patient) => {
            const fullName = `${patient.prenom ?? ""} ${patient.nom ?? ""}`;
            const searchable = [
                fullName,
                patient.email,
                patient.telephone,
                patient.adresse,
            ]
                .filter(Boolean)
                .join(" ")
                .toLocaleLowerCase();

            return searchable.includes(query);
        });
    }, [patientSearchQuery, patients]);
    const doctorPatientPageSize = 5;
    const doctorPatientPageCount = Math.max(
        1,
        Math.ceil(filteredDoctorPatients.length / doctorPatientPageSize),
    );
    useEffect(() => {
        if (patientPage > doctorPatientPageCount) {
            setPatientPage(doctorPatientPageCount);
        }
    }, [doctorPatientPageCount, patientPage]);
    const paginatedDoctorPatients = filteredDoctorPatients.slice(
        (patientPage - 1) * doctorPatientPageSize,
        patientPage * doctorPatientPageSize,
    );
    const patientStart = filteredDoctorPatients.length
        ? (patientPage - 1) * doctorPatientPageSize + 1
        : 0;
    const patientEnd = Math.min(
        patientPage * doctorPatientPageSize,
        filteredDoctorPatients.length,
    );
    const patientPaginationPages = Array.from(
        { length: doctorPatientPageCount },
        (_, index) => index + 1,
    );
    const showPatientSummary =
        selectedPatient &&
        [
            "saisie-soin",
            "creation-ordonnance",
            "odontogramme-patient",
            "historique-soins",
            "ordonnances-patient",
        ].includes(activeSectionId);

    return (
        <AppLayout
            title={t("dashboard.doctorTitle")}
            subtitle={t("dashboard.doctorSubtitle")}
            quickLinks={quickLinks}
            activeQuickLinkId={activeSectionId}
            onQuickLinkChange={setActiveSectionId}
        >
            <Head title={t("dashboard.doctorTitle")} />
            {activeSectionId === "planning-confirme" && (
                <section className="dashboard-hero" data-reveal>
                    <div className="grid gap-8 lg:grid-cols-[1.1fr_0.9fr] lg:items-end">
                        <div>
                            <p className="text-xs font-semibold uppercase text-teal-700">
                                {t("dashboard.doctorKicker")}
                            </p>
                            <h1 className="mt-3 text-3xl font-semibold text-slate-950">
                                {t("dashboard.doctorHeroTitle")}
                            </h1>
                            <p className="mt-3 max-w-2xl text-sm leading-7 text-slate-600">
                                {t("dashboard.doctorHeroCopy")}
                            </p>
                        </div>
                        <div className="dashboard-glass-panel">
                            <p className="text-sm text-slate-500">
                                {t("dashboard.selectedPatient")}
                            </p>
                            <p className="mt-2 text-2xl font-semibold text-slate-950">
                                {selectedPatient
                                    ? `${selectedPatient.prenom} ${selectedPatient.nom}`
                                    : t("dashboard.noPatient")}
                            </p>
                            <p className="mt-2 text-sm text-slate-600">
                                {selectedPatient?.email ||
                                    t("dashboard.choosePatientHint")}
                            </p>
                        </div>
                    </div>
                </section>
            )}
            <div className="dashboard-section-switch mt-8">
                <div className="dashboard-section-switch__group">
                    <SectionCard
                        id="planning-confirme"
                        title={t("dashboard.confirmedPlanning")}
                        description={t("dashboard.confirmedPlanningHint")}
                        active={activeSectionId === "planning-confirme"}
                        className="doctor-wide-panel"
                    >
                        <div className="space-y-3">
                            {appointments.length === 0 && (
                                <p className="text-sm text-slate-500">
                                    {t("dashboard.noConfirmedAppointment")}
                                </p>
                            )}
                            {appointments.map((appointment) => {
                                const patientBlocked = Boolean(
                                    appointment.patient?.est_bloque,
                                );

                                return (
                                    <button
                                        key={appointment.id}
                                        type="button"
                                        onClick={() =>
                                            !patientBlocked &&
                                            selectPatient(
                                                appointment.patient_id,
                                            )
                                        }
                                        disabled={patientBlocked}
                                        aria-disabled={patientBlocked}
                                        className={`doctor-appointment-card ${appointment.patient_id === selectedPatientId ? "is-active" : ""} ${patientBlocked ? "is-disabled" : ""}`}
                                    >
                                        <p className="doctor-appointment-card__name">
                                            {`${appointment.patient?.prenom ?? ""} ${appointment.patient?.nom ?? ""}`}
                                        </p>
                                        <p className="doctor-appointment-card__date">
                                            {formatDateTime(
                                                appointment.date_debut,
                                                intlLocale,
                                            )}
                                        </p>
                                    </button>
                                );
                            })}
                        </div>
                    </SectionCard>
                    <SectionCard
                        id="indisponibilites-cabinet"
                        title={t("dashboard.unavailableManagement")}
                        description={t("dashboard.unavailableHint")}
                        active={activeSectionId === "indisponibilites-cabinet"}
                        className="doctor-wide-panel"
                    >
                        <form
                            onSubmit={submitBlock}
                            className="grid gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4 md:grid-cols-2"
                        >
                            <div>
                                <label className="mb-2 block text-sm font-semibold text-slate-900">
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
                                    className="w-full rounded-md border border-slate-200 px-4 py-3"
                                />
                                {blockForm.errors.date_debut && (
                                    <p className="mt-1 text-xs text-rose-600">
                                        {blockForm.errors.date_debut}
                                    </p>
                                )}
                            </div>
                            <div>
                                <label className="mb-2 block text-sm font-semibold text-slate-900">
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
                                    className="w-full rounded-md border border-slate-200 px-4 py-3"
                                />
                                {blockForm.errors.date_fin && (
                                    <p className="mt-1 text-xs text-rose-600">
                                        {blockForm.errors.date_fin}
                                    </p>
                                )}
                            </div>
                            <div className="md:col-span-2">
                                <label className="mb-2 block text-sm font-semibold text-slate-900">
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
                                    className="w-full rounded-md border border-slate-200 px-4 py-3"
                                />
                                {blockForm.errors.raison && (
                                    <p className="mt-1 text-xs text-rose-600">
                                        {blockForm.errors.raison}
                                    </p>
                                )}
                            </div>
                            <div className="md:col-span-2">
                                <button
                                    type="submit"
                                    disabled={blockForm.processing}
                                    className="w-full rounded-md bg-teal-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:opacity-60"
                                >
                                    {blockForm.processing
                                        ? t("dashboard.adding")
                                        : t("dashboard.addUnavailability")}
                                </button>
                            </div>
                        </form>
                        <div className="mt-5 space-y-4">
                            {blockedSlots.length === 0 && (
                                <p className="clinical-record-empty">
                                    {t("dashboard.noUnavailableSlot")}
                                </p>
                            )}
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
                                            <p className="mt-2 text-sm text-slate-600">
                                                {formatDateTime(
                                                    block.date_debut,
                                                    intlLocale,
                                                )}{" "}
                                                -&gt;{" "}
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
                    <SectionCard
                        id="patients-clinique"
                        title={t("dashboard.patients")}
                        description={t("dashboard.patientsHint")}
                        active={activeSectionId === "patients-clinique"}
                        className="doctor-patients-panel"
                        headerAction={
                            <label
                                className="doctor-patient-search"
                                aria-label={t("patientsPage.searchLabel")}
                            >
                                <input
                                    type="search"
                                    value={patientSearchQuery}
                                    onChange={(event) =>
                                        setPatientSearchQuery(
                                            event.target.value,
                                        )
                                    }
                                    placeholder={t(
                                        "patientsPage.searchPlaceholder",
                                    )}
                                />
                            </label>
                        }
                    >
                        <div className="doctor-patients-shell">
                            <div className="doctor-patient-list">
                                {paginatedDoctorPatients.length > 0 ? (
                                    paginatedDoctorPatients.map((patient) => (
                                        <PatientClinicRow
                                            key={patient.id}
                                            patient={patient}
                                            selected={
                                                patient.id ===
                                                selectedPatientId
                                            }
                                            onSelect={selectPatient}
                                            onUnblock={unblockPatient}
                                            t={t}
                                        />
                                    ))
                                ) : (
                                    <div className="doctor-patients-empty">
                                        <Users aria-hidden="true" size={22} />
                                        <p>{t("patientsPage.empty")}</p>
                                    </div>
                                )}
                            </div>
                            {filteredDoctorPatients.length > 0 && (
                                <div className="doctor-patient-pagination">
                                    <span>
                                        {t("dashboard.patientResultsRange", {
                                            start: patientStart,
                                            end: patientEnd,
                                            total: filteredDoctorPatients.length,
                                        })}
                                    </span>
                                    <div className="doctor-patient-page-controls">
                                        <button
                                            type="button"
                                            className="doctor-patient-page-btn"
                                            onClick={() =>
                                                setPatientPage((page) =>
                                                    Math.max(1, page - 1),
                                                )
                                            }
                                            disabled={patientPage === 1}
                                            aria-label={t(
                                                "dashboard.previousPage",
                                            )}
                                        >
                                            ‹
                                        </button>
                                        {patientPaginationPages.map((page) => (
                                            <button
                                                key={page}
                                                type="button"
                                                className={[
                                                    "doctor-patient-page-btn",
                                                    page === patientPage
                                                        ? "is-active"
                                                        : "",
                                                ]
                                                    .filter(Boolean)
                                                    .join(" ")}
                                                onClick={() =>
                                                    setPatientPage(page)
                                                }
                                                aria-current={
                                                    page === patientPage
                                                        ? "page"
                                                        : undefined
                                                }
                                            >
                                                {page}
                                            </button>
                                        ))}
                                        <button
                                            type="button"
                                            className="doctor-patient-page-btn"
                                            onClick={() =>
                                                setPatientPage((page) =>
                                                    Math.min(
                                                        doctorPatientPageCount,
                                                        page + 1,
                                                    ),
                                                )
                                            }
                                            disabled={
                                                patientPage ===
                                                doctorPatientPageCount
                                            }
                                            aria-label={t("dashboard.nextPage")}
                                        >
                                            ›
                                        </button>
                                    </div>
                                </div>
                            )}
                        </div>
                    </SectionCard>
                    <SectionCard
                        id="parametres-cabinet"
                        title={t("dashboard.cabinetSettings")}
                        description={t("dashboard.cabinetSettingsHint")}
                        active={activeSectionId === "parametres-cabinet"}
                    >
                        <PlanningSettingsForm
                            form={planningForm}
                            planningSettings={planningSettings}
                            formIdPrefix="medecin"
                            onSubmit={submitPlanning}
                        />
                    </SectionCard>
                </div>
                <div className="dashboard-section-switch__group">
                    {selectedPatient ? (
                        <>
                            {showPatientSummary && (
                            <section className="doctor-summary-grid">
                                <MetricCard
                                    label={t("dashboard.visitsDone")}
                                    value={summary.visites_realisees}
                                />
                                <MetricCard
                                    label={t("dashboard.loyaltyReduction")}
                                    value={`${summary.reduction_fidelite}%`}
                                />
                                <MetricCard
                                    label={t("dashboard.absencesMetric")}
                                    value={summary.nombre_absences}
                                />
                                <MetricCard
                                    label={t("dashboard.stateMetric")}
                                    value={
                                        summary.est_bloque
                                            ? t("dashboard.blocked")
                                            : t("dashboard.active")
                                    }
                                />
                            </section>
                            )}
                            <div className="dashboard-section-switch__group">
                                <SectionCard
                                    id="saisie-soin"
                                    title={t("dashboard.addCare")}
                                    description={t("dashboard.addCareHint")}
                                    active={activeSectionId === "saisie-soin"}
                                    className="doctor-care-panel"
                                >
                                    <PatientContextBadge
                                        label={t("dashboard.patientLabel")}
                                        patient={selectedPatient}
                                    />
                                    <form
                                        onSubmit={submitSoin}
                                        className="doctor-care-form"
                                    >
                                        <div className="doctor-care-form__grid">
                                            <div className="doctor-care-field doctor-care-field--title">
                                                <label className="mb-2 block text-sm font-medium text-slate-700">
                                                    {t("dashboard.titleField")}
                                                </label>
                                                <input
                                                    type="text"
                                                    value={soinForm.data.titre}
                                                    onChange={(event) =>
                                                        soinForm.setData(
                                                            "titre",
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                                />
                                                {soinForm.errors.titre && (
                                                    <p className="mt-2 text-xs text-red-600">
                                                        {soinForm.errors.titre}
                                                    </p>
                                                )}
                                            </div>
                                            <div className="doctor-care-field">
                                                <label className="mb-2 block text-sm font-medium text-slate-700">
                                                    {t(
                                                        "dashboard.toothNumber",
                                                    )}
                                                </label>
                                                <input
                                                    type="number"
                                                    min="1"
                                                    max="32"
                                                    value={
                                                        soinForm.data
                                                            .numero_dent
                                                    }
                                                    onChange={(event) =>
                                                        soinForm.setData(
                                                            "numero_dent",
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                                />
                                                {soinForm.errors
                                                    .numero_dent && (
                                                    <p className="mt-2 text-xs text-red-600">
                                                        {
                                                            soinForm.errors
                                                                .numero_dent
                                                        }
                                                    </p>
                                                )}
                                            </div>
                                            <div className="doctor-care-field">
                                                <label className="mb-2 block text-sm font-medium text-slate-700">
                                                    {t("dashboard.category")}
                                                </label>
                                                <input
                                                    type="text"
                                                    value={
                                                        soinForm.data
                                                            .categorie_soin
                                                    }
                                                    onChange={(event) =>
                                                        soinForm.setData(
                                                            "categorie_soin",
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                                />
                                            </div>
                                            <div className="doctor-care-field doctor-care-field--description">
                                                <label className="mb-2 block text-sm font-medium text-slate-700">
                                                    {t(
                                                        "dashboard.descriptionField",
                                                    )}
                                                </label>
                                                <textarea
                                                    rows="3"
                                                    value={
                                                        soinForm.data
                                                            .description
                                                    }
                                                    onChange={(event) =>
                                                        soinForm.setData(
                                                            "description",
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                                />
                                            </div>
                                            <div className="doctor-care-field">
                                                <label className="mb-2 block text-sm font-medium text-slate-700">
                                                    {t("dashboard.amount")}
                                                </label>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    value={
                                                        soinForm.data.montant
                                                    }
                                                    onChange={(event) =>
                                                        soinForm.setData(
                                                            "montant",
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                                />
                                            </div>
                                            <div className="doctor-care-field">
                                                <label className="mb-2 block text-sm font-medium text-slate-700">
                                                    {t(
                                                        "dashboard.linkedAppointment",
                                                    )}
                                                </label>
                                                <select
                                                    value={
                                                        soinForm.data
                                                            .rendezvous_id
                                                    }
                                                    onChange={(event) =>
                                                        soinForm.setData(
                                                            "rendezvous_id",
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                                >
                                                    <option value="">
                                                        {t("dashboard.none")}
                                                    </option>
                                                    {confirmedAppointmentsForSelectedPatient.map(
                                                        (appointment) => (
                                                            <option
                                                                key={
                                                                    appointment.id
                                                                }
                                                                value={
                                                                    appointment.id
                                                                }
                                                            >
                                                                {formatDateTime(
                                                                    appointment.date_debut,
                                                                    intlLocale,
                                                                )}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </div>
                                        </div>
                                        <div className="doctor-care-actions">
                                            <button
                                                type="submit"
                                                disabled={soinForm.processing}
                                                className="w-full rounded-md bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                                            >
                                                {soinForm.processing
                                                    ? t("dashboard.recording")
                                                    : t("dashboard.saveCare")}
                                            </button>
                                        </div>
                                    </form>
                                </SectionCard>
                                <SectionCard
                                    id="creation-ordonnance"
                                    title={t("dashboard.createPrescription")}
                                    description={t(
                                        "dashboard.createPrescriptionHint",
                                    )}
                                    active={
                                        activeSectionId ===
                                        "creation-ordonnance"
                                    }
                                    className="doctor-prescription-panel"
                                >
                                    <PatientContextBadge
                                        label={t("dashboard.patientLabel")}
                                        patient={selectedPatient}
                                    />
                                    <form
                                        onSubmit={submitOrdonnance}
                                        className="space-y-4"
                                    >
                                        <div>
                                            <label className="mb-2 block text-sm font-medium text-slate-700">
                                                {t("dashboard.titleField")}
                                            </label>
                                            <input
                                                type="text"
                                                value={
                                                    ordonnanceForm.data.titre
                                                }
                                                onChange={(event) =>
                                                    ordonnanceForm.setData(
                                                        "titre",
                                                        event.target.value,
                                                    )
                                                }
                                                className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                            />
                                        </div>
                                        <div>
                                            <label className="mb-2 block text-sm font-medium text-slate-700">
                                                {t("dashboard.contentField")}
                                            </label>
                                            <textarea
                                                rows="6"
                                                value={
                                                    ordonnanceForm.data.contenu
                                                }
                                                onChange={(event) =>
                                                    ordonnanceForm.setData(
                                                        "contenu",
                                                        event.target.value,
                                                    )
                                                }
                                                className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                            />
                                            {ordonnanceForm.errors.contenu && (
                                                <p className="mt-2 text-xs text-red-600">
                                                    {
                                                        ordonnanceForm.errors
                                                            .contenu
                                                    }
                                                </p>
                                            )}
                                        </div>
                                        <div>
                                            <label className="mb-2 block text-sm font-medium text-slate-700">
                                                {t("dashboard.linkedAppointment")}
                                            </label>
                                            <select
                                                value={
                                                    ordonnanceForm.data
                                                        .rendezvous_id
                                                }
                                                onChange={(event) =>
                                                    ordonnanceForm.setData(
                                                        "rendezvous_id",
                                                        event.target.value,
                                                    )
                                                }
                                                className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                                            >
                                                <option value="">
                                                    {t("dashboard.none")}
                                                </option>
                                                {confirmedAppointmentsForSelectedPatient.map(
                                                    (appointment) => (
                                                        <option
                                                            key={appointment.id}
                                                            value={
                                                                appointment.id
                                                            }
                                                        >
                                                            {formatDateTime(
                                                                appointment.date_debut,
                                                                intlLocale,
                                                            )}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={ordonnanceForm.processing}
                                            className="w-full rounded-md bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            {ordonnanceForm.processing
                                                ? t("dashboard.recording")
                                                : t("dashboard.savePrescription")}
                                        </button>
                                    </form>
                                </SectionCard>
                            </div>
                            <SectionCard
                                id="odontogramme-patient"
                                title={t("dashboard.odontogram")}
                                description={t("dashboard.odontogramHint")}
                                active={activeSectionId === "odontogramme-patient"}
                                className="doctor-wide-panel"
                            >
                                <div className="patient-context-toolbar">
                                    <PatientContextBadge
                                        label={t("dashboard.patientLabel")}
                                        patient={selectedPatient}
                                    />
                                    <button
                                        type="button"
                                        onClick={saveOdontogram}
                                        className="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800"
                                    >
                                        {t("dashboard.saveOdontogram")}
                                    </button>
                                </div>
                                <OdontogramArcade
                                    schema={odontogramData}
                                    editable
                                    onToothClick={(tooth) =>
                                        setOdontogramData((current) => ({
                                            ...current,
                                            [tooth]: getNextToothState(
                                                current[tooth] || "SAIN",
                                            ),
                                        }))
                                    }
                                />
                            </SectionCard>
                            <div className="dashboard-section-switch__group">
                                <SectionCard
                                    id="historique-soins"
                                    title={t("dashboard.careHistory")}
                                    description={t("dashboard.careHistoryHint")}
                                    active={activeSectionId === "historique-soins"}
                                    className="doctor-wide-panel"
                                >
                                    <PatientContextBadge
                                        label={t("dashboard.patientLabel")}
                                        patient={selectedPatient}
                                    />
                                    <div className="clinical-record-list">
                                        {selectedPatient.historiques_soins
                                            .length === 0 && (
                                            <p className="clinical-record-empty">
                                                {t("dashboard.noCareHistory")}
                                            </p>
                                        )}
                                        {selectedPatient.historiques_soins.map(
                                            (history) => (
                                                <article
                                                    key={history.id}
                                                    className="clinical-record-card clinical-record-card--care"
                                                >
                                                    <div className="clinical-record-card__icon">
                                                        <Stethoscope
                                                            aria-hidden="true"
                                                            size={18}
                                                        />
                                                    </div>
                                                    <div className="clinical-record-card__body">
                                                        <div className="clinical-record-card__head">
                                                            <div className="clinical-record-card__identity">
                                                                <h3 className="clinical-record-card__title">
                                                                    {
                                                                        history.titre
                                                                    }
                                                                </h3>
                                                                <div className="clinical-record-card__meta">
                                                                    <span>
                                                                        {t(
                                                                            "dashboard.dentalTooth",
                                                                        )}{" "}
                                                                        {history.numero_dent ||
                                                                            "-"}
                                                                    </span>
                                                                    <span>
                                                                        {history.categorie_soin ||
                                                                            t(
                                                                                "dashboard.categoryUnknown",
                                                                            )}
                                                                    </span>
                                                                </div>
                                                            </div>
                                                            <span className="clinical-record-card__date">
                                                                <CalendarDays
                                                                    aria-hidden="true"
                                                                    size={14}
                                                                />
                                                                {
                                                                    history.date_soin
                                                                }
                                                            </span>
                                                        </div>
                                                        <p className="clinical-record-card__description">
                                                            {
                                                                history.description
                                                            }
                                                        </p>
                                                    </div>
                                                </article>
                                            ),
                                        )}
                                    </div>
                                </SectionCard>
                                <SectionCard
                                    id="ordonnances-patient"
                                    title={t("dashboard.prescriptions")}
                                    description={t("dashboard.prescriptionsHint")}
                                    active={
                                        activeSectionId ===
                                        "ordonnances-patient"
                                    }
                                    className="doctor-wide-panel"
                                >
                                    <PatientContextBadge
                                        label={t("dashboard.patientLabel")}
                                        patient={selectedPatient}
                                    />
                                    <div className="clinical-record-list">
                                        {selectedPatient.ordonnances.length ===
                                            0 && (
                                            <p className="clinical-record-empty">
                                                {t("dashboard.noPrescription")}
                                            </p>
                                        )}
                                        {selectedPatient.ordonnances.map(
                                            (ordonnance) => (
                                                <article
                                                    key={ordonnance.id}
                                                    className="clinical-record-card clinical-record-card--prescription"
                                                >
                                                    <div className="clinical-record-card__icon">
                                                        <FileText
                                                            aria-hidden="true"
                                                            size={18}
                                                        />
                                                    </div>
                                                    <div className="clinical-record-card__body">
                                                        <div className="clinical-record-card__head">
                                                            <div className="clinical-record-card__identity">
                                                                <h3 className="clinical-record-card__title">
                                                                    {ordonnance.titre ||
                                                                        t(
                                                                            "dashboard.prescriptionFallback",
                                                                        )}
                                                                </h3>
                                                                <span className="clinical-record-card__date clinical-record-card__date--inline">
                                                                    <CalendarDays
                                                                        aria-hidden="true"
                                                                        size={
                                                                            14
                                                                        }
                                                                    />
                                                                    {
                                                                        ordonnance.date_prescription
                                                                    }
                                                                </span>
                                                            </div>
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    printPrescriptionPdf(
                                                                        ordonnance.id,
                                                                    )
                                                                }
                                                                className="clinical-record-card__action"
                                                            >
                                                                <Printer
                                                                    aria-hidden="true"
                                                                    size={15}
                                                                />
                                                                {t(
                                                                    "dashboard.print",
                                                                )}
                                                            </button>
                                                        </div>
                                                        <p className="clinical-record-card__description clinical-record-card__description--prescription">
                                                            {ordonnance.contenu}
                                                        </p>
                                                    </div>
                                                </article>
                                            ),
                                        )}
                                    </div>
                                </SectionCard>
                            </div>
                        </>
                    ) : null}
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
