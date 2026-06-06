import { Head, Link } from "@inertiajs/react";
import { ShieldAlert } from "lucide-react";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

export default function PatientAccessInvalid({ message, status }) {
    const { t } = useI18n();

    return (
        <PublicLayout>
            <Head title={t("patientAccess.invalidHead")} />
            <main className="public-main">
                <section className="public-section patient-access-shell">
                    <article className="patient-access-card is-muted">
                        <span className="patient-record-card__icon">
                            <ShieldAlert aria-hidden="true" />
                        </span>
                        <h1 className="public-section__title">
                            {t("patientAccess.unavailableTitle")}
                        </h1>
                        <p className="public-section__copy">
                            {message || t("patientAccess.invalidMessage")}
                        </p>
                        {status && (
                            <p className="patient-access-note">
                                {t("patientAccess.accessCode", { status })}
                            </p>
                        )}
                        <Link
                            href="/espace-patient"
                            className="public-button is-primary mt-3"
                        >
                            {t("patientAccess.requestNewLink")}
                        </Link>
                    </article>
                </section>
            </main>
        </PublicLayout>
    );
}
