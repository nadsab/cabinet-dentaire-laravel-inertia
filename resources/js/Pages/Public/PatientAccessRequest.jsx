import { Head, Link, useForm, usePage } from "@inertiajs/react";
import { CalendarDays, FileClock, ShieldCheck } from "lucide-react";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

export default function PatientAccessRequest() {
    const { flash } = usePage().props;
    const { t } = useI18n();
    const form = useForm({
        type: "appointments_access",
        identifier: "",
        date_naissance: "",
    });
    const accessTypes = [
        {
            value: "appointments_access",
            title: t("patientAccess.appointmentsTitle"),
            body: t("patientAccess.appointmentsBody"),
            icon: CalendarDays,
        },
        {
            value: "care_history_access",
            title: t("patientAccess.historyTitle"),
            body: t("patientAccess.historyBody"),
            icon: FileClock,
        },
    ];

    const submit = (event) => {
        event.preventDefault();
        form.post("/espace-patient", { preserveScroll: true });
    };

    return (
        <PublicLayout>
            <Head title={t("patientAccess.head")} />
            <main className="public-main">
                <section className="public-section patient-access-shell">
                    <div className="public-section__header">
                        <div>
                            <span className="public-kicker">
                                <ShieldCheck size={14} />
                                {t("patientAccess.temporaryAccess")}
                            </span>
                            <h1 className="public-section__title">
                                {t("patientAccess.title")}
                            </h1>
                            <p className="public-section__copy">
                                {t("patientAccess.copy")}
                            </p>
                        </div>
                    </div>

                    <div className="patient-access-grid">
                        <form className="patient-access-card" onSubmit={submit}>
                            <div className="patient-access-choice-grid">
                                {accessTypes.map((item) => {
                                    const Icon = item.icon;
                                    const selected =
                                        form.data.type === item.value;

                                    return (
                                        <button
                                            key={item.value}
                                            type="button"
                                            className={`patient-access-choice ${selected ? "is-selected" : ""}`}
                                            onClick={() =>
                                                form.setData(
                                                    "type",
                                                    item.value,
                                                )
                                            }
                                            aria-pressed={selected}
                                        >
                                            <Icon aria-hidden="true" />
                                            <strong>{item.title}</strong>
                                            <span>{item.body}</span>
                                        </button>
                                    );
                                })}
                            </div>

                            <label className="patient-access-field">
                                <span>{t("patientAccess.identifier")}</span>
                                <input
                                    type="text"
                                    value={form.data.identifier}
                                    onChange={(event) =>
                                        form.setData(
                                            "identifier",
                                            event.target.value,
                                        )
                                    }
                                    placeholder={t(
                                        "patientAccess.identifierPlaceholder",
                                    )}
                                    aria-invalid={
                                        form.errors.identifier ? "true" : undefined
                                    }
                                    aria-describedby={
                                        form.errors.identifier
                                            ? "patient-access-identifier-error"
                                            : undefined
                                    }
                                />
                                {form.errors.identifier && (
                                    <small
                                        id="patient-access-identifier-error"
                                        className="field-error"
                                    >
                                        {form.errors.identifier}
                                    </small>
                                )}
                            </label>

                            <label className="patient-access-field">
                                <span>{t("fields.birthDate")}</span>
                                <input
                                    type="date"
                                    value={form.data.date_naissance}
                                    onChange={(event) =>
                                        form.setData(
                                            "date_naissance",
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={
                                        form.errors.date_naissance
                                            ? "true"
                                            : undefined
                                    }
                                    aria-describedby={
                                        form.errors.date_naissance
                                            ? "patient-access-birthdate-error"
                                            : undefined
                                    }
                                />
                                {form.errors.date_naissance && (
                                    <small
                                        id="patient-access-birthdate-error"
                                        className="field-error"
                                    >
                                        {form.errors.date_naissance}
                                    </small>
                                )}
                            </label>

                            <button
                                type="submit"
                                className="public-button is-primary w-100"
                                disabled={form.processing}
                                aria-busy={form.processing}
                            >
                                {form.processing
                                    ? t("common.generating")
                                    : t("patientAccess.receiveLink")}
                            </button>
                        </form>

                        <aside className="patient-access-card is-muted">
                            <h2>{t("patientAccess.howTitle")}</h2>
                            <p>{t("patientAccess.howCopy1")}</p>
                            <p>{t("patientAccess.howCopy2")}</p>
                            {flash?.patient_access_link && (
                                <div className="patient-access-link">
                                    <strong>{t("patientAccess.demoLink")}</strong>
                                    <Link href={flash.patient_access_link}>
                                        {t("patientAccess.openTemporarySpace")}
                                    </Link>
                                </div>
                            )}
                        </aside>
                    </div>
                </section>
            </main>
        </PublicLayout>
    );
}
