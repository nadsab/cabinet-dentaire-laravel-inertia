import { Head, Link, router, usePage } from "@inertiajs/react";
import { Download, FileText, ShieldCheck, Stethoscope } from "lucide-react";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

function formatDate(value, intlLocale) {
    if (!value) {
        return "-";
    }

    return new Intl.DateTimeFormat(intlLocale, {
        dateStyle: "medium",
    }).format(new Date(value));
}

export default function PatientCareHistory({
    access,
    patient,
    histories,
    prescriptions,
}) {
    const { flash } = usePage().props;
    const { t, intlLocale } = useI18n();
    const patientFullName = `${patient.prenom} ${patient.nom}`;

    const requestDownload = (prescriptionId) => {
        router.post(
            `/espace-patient/${access.token}/ordonnances/${prescriptionId}/lien`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <PublicLayout>
            <Head title={t("patientAccess.historyTitle")} />
            <main className="public-main">
                <section className="public-section patient-access-shell">
                    <div className="public-section__header">
                        <div>
                            <span className="public-kicker">
                                <ShieldCheck size={14} />
                                {t("patientAccess.readOnly")}
                            </span>
                            <h1 className="public-section__title">
                                {t("patientAccess.historyOf", {
                                    name: patientFullName,
                                })}
                            </h1>
                            <p className="public-section__copy">
                                {t("patientAccess.historyCopy")}
                            </p>
                        </div>
                    </div>

                    {flash?.patient_download_link && (
                        <div className="patient-access-link mb-4">
                            <strong>
                                {t("patientAccess.generatedPrescriptionLink")}
                            </strong>
                            <a href={flash.patient_download_link}>
                                {t("patientAccess.downloadPdfNow")}
                            </a>
                        </div>
                    )}

                    <div className="patient-access-grid">
                        <section className="patient-access-card">
                            <h2>{t("patientAccess.careDone")}</h2>
                            <div className="patient-list">
                                {histories.length === 0 && (
                                    <p className="patient-access-note">
                                        {t("patientAccess.noCare")}
                                    </p>
                                )}
                                {histories.map((history) => (
                                    <article
                                        className="patient-record-card is-compact"
                                        key={history.id}
                                    >
                                        <span className="patient-record-card__icon">
                                            <Stethoscope aria-hidden="true" />
                                        </span>
                                        <div>
                                            <h3>{history.titre}</h3>
                                            <p>{history.description}</p>
                                            <div className="patient-record-meta">
                                                <span>
                                                    {formatDate(
                                                        history.date_soin,
                                                        intlLocale,
                                                    )}
                                                </span>
                                                {history.numero_dent && (
                                                    <span>
                                                        {t("patientAccess.tooth", {
                                                            number: history.numero_dent,
                                                        })}
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        </section>

                        <section className="patient-access-card">
                            <h2>{t("patientAccess.prescriptions")}</h2>
                            <div className="patient-list">
                                {prescriptions.length === 0 && (
                                    <p className="patient-access-note">
                                        {t("patientAccess.noPrescription")}
                                    </p>
                                )}
                                {prescriptions.map((prescription) => (
                                    <article
                                        className="patient-record-card is-compact"
                                        key={prescription.id}
                                    >
                                        <span className="patient-record-card__icon">
                                            <FileText aria-hidden="true" />
                                        </span>
                                        <div>
                                            <h3>{prescription.titre}</h3>
                                            <p>
                                                {formatDate(
                                                    prescription.date_prescription,
                                                    intlLocale,
                                                )}
                                            </p>
                                            <button
                                                type="button"
                                                className="public-button mt-2"
                                                onClick={() =>
                                                    requestDownload(
                                                        prescription.id,
                                                    )
                                                }
                                            >
                                                <Download />
                                                {t("patientAccess.generatePdfLink")}
                                            </button>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        </section>
                    </div>

                    <Link href="/espace-patient" className="public-button mt-4">
                        {t("patientAccess.requestAnotherLink")}
                    </Link>
                </section>
            </main>
        </PublicLayout>
    );
}
