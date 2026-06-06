import { Head, Link } from "@inertiajs/react";
import { CalendarDays, Clock3, CreditCard, ShieldCheck } from "lucide-react";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

function formatDate(value, intlLocale) {
    if (!value) {
        return "-";
    }

    return new Intl.DateTimeFormat(intlLocale, {
        dateStyle: "medium",
        timeStyle: "short",
    }).format(new Date(value));
}

function formatMoney(value, intlLocale) {
    return `${Number(value || 0).toLocaleString(intlLocale, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })} DH`;
}

export default function PatientAppointments({ access, patient, appointments, rules }) {
    const { t, intlLocale } = useI18n();
    const patientFullName = `${patient.prenom} ${patient.nom}`;

    return (
        <PublicLayout>
            <Head title={t("patientAccess.appointmentsTitle")} />
            <main className="public-main">
                <section className="public-section patient-access-shell">
                    <div className="public-section__header">
                        <div>
                            <span className="public-kicker">
                                <ShieldCheck size={14} />
                                {t("patientAccess.temporaryLink")}
                            </span>
                            <h1 className="public-section__title">
                                {t("patientAccess.appointmentsOf", {
                                    name: patientFullName,
                                })}
                            </h1>
                            <p className="public-section__copy">
                                {t("patientAccess.accessUntil", {
                                    date: formatDate(
                                        access.expires_at,
                                        intlLocale,
                                    ),
                                })}
                            </p>
                        </div>
                    </div>

                    <div className="patient-list">
                        {appointments.length === 0 && (
                            <article className="patient-access-card">
                                <h2>{t("patientAccess.noAppointmentsTitle")}</h2>
                                <p>{t("patientAccess.noAppointmentsBody")}</p>
                            </article>
                        )}

                        {appointments.map((appointment) => (
                            <article
                                className="patient-record-card"
                                key={appointment.id}
                            >
                                <div>
                                    <span className="patient-record-card__icon">
                                        <CalendarDays aria-hidden="true" />
                                    </span>
                                </div>
                                <div>
                                    <h2>
                                        {formatDate(
                                            appointment.date_debut,
                                            intlLocale,
                                        )}
                                    </h2>
                                    <p>
                                        {appointment.motif ||
                                            t("patientAccess.defaultAppointmentReason")}
                                    </p>
                                    {Number(
                                        appointment.montant_acompte_rembourse ||
                                            0,
                                    ) > 0 && (
                                        <p className="patient-access-note">
                                            {t("patientAccess.depositRefunded", {
                                                amount: formatMoney(
                                                    appointment.montant_acompte_rembourse,
                                                    intlLocale,
                                                ),
                                            })}
                                        </p>
                                    )}
                                    <div className="patient-record-meta">
                                        <span>
                                            <Clock3 aria-hidden="true" />
                                            {t(
                                                `status.appointment.${appointment.statut}`,
                                                appointment.statut,
                                            )}
                                        </span>
                                        <span>
                                            <CreditCard aria-hidden="true" />
                                            {t(
                                                `status.payment.${appointment.paiement_statut}`,
                                                appointment.paiement_statut,
                                            )}{" "}
                                            -{" "}
                                            {formatMoney(
                                                appointment.montant_acompte,
                                                intlLocale,
                                            )}
                                        </span>
                                    </div>
                                    {appointment.can_request_change ? (
                                        <p className="patient-access-note">
                                            {t("patientAccess.changeAllowed", {
                                                hours:
                                                    rules.delai_annulation_heures,
                                            })}
                                        </p>
                                    ) : (
                                        <p className="patient-access-note">
                                            {t("patientAccess.changeUnavailable")}
                                        </p>
                                    )}
                                </div>
                            </article>
                        ))}
                    </div>

                    <Link href="/espace-patient" className="public-button mt-4">
                        {t("patientAccess.requestAnotherLink")}
                    </Link>
                </section>
            </main>
        </PublicLayout>
    );
}
