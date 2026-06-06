import { Head, useForm } from "@inertiajs/react";
import { MessageCircle, Star } from "lucide-react";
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

export default function PatientReview({ token, patient, appointment }) {
    const { t, intlLocale } = useI18n();
    const form = useForm({
        note: 5,
        commentaire: "",
    });

    const submit = (event) => {
        event.preventDefault();
        form.post(`/patient/avis/${token}`);
    };

    return (
        <PublicLayout>
            <Head title={t("reviewPage.head")} />
            <main className="public-main">
                <section className="public-section patient-access-shell">
                    <div className="public-section__header">
                        <div>
                            <span className="public-kicker">
                                <MessageCircle size={14} />
                                {t("reviewPage.kicker")}
                            </span>
                            <h1 className="public-section__title">
                                {t("reviewPage.title")}
                            </h1>
                            <p className="public-section__copy">
                                {t("reviewPage.consultation", {
                                    name: `${patient.prenom} ${patient.nom}`,
                                    date: formatDate(
                                        appointment.date_debut,
                                        intlLocale,
                                    ),
                                })}
                            </p>
                        </div>
                    </div>

                    <form className="patient-access-card" onSubmit={submit}>
                        <label className="patient-access-field">
                            <span>{t("fields.note")}</span>
                            <select
                                value={form.data.note}
                                onChange={(event) =>
                                    form.setData(
                                        "note",
                                        Number(event.target.value),
                                    )
                                }
                                aria-invalid={
                                    form.errors.note ? "true" : undefined
                                }
                                aria-describedby={
                                    form.errors.note
                                        ? "patient-review-note-error"
                                        : undefined
                                }
                            >
                                {[5, 4, 3, 2, 1].map((note) => (
                                    <option key={note} value={note}>
                                        {note} / 5
                                    </option>
                                ))}
                            </select>
                            {form.errors.note && (
                                <small
                                    id="patient-review-note-error"
                                    className="field-error"
                                >
                                    {form.errors.note}
                                </small>
                            )}
                        </label>

                        <label className="patient-access-field">
                            <span>{t("fields.comment")}</span>
                            <textarea
                                value={form.data.commentaire}
                                onChange={(event) =>
                                    form.setData(
                                        "commentaire",
                                        event.target.value,
                                    )
                                }
                                rows="5"
                                placeholder={t("reviewPage.placeholder")}
                                aria-invalid={
                                    form.errors.commentaire ? "true" : undefined
                                }
                                aria-describedby={
                                    form.errors.commentaire
                                        ? "patient-review-comment-error"
                                        : undefined
                                }
                            />
                            {form.errors.commentaire && (
                                <small
                                    id="patient-review-comment-error"
                                    className="field-error"
                                >
                                    {form.errors.commentaire}
                                </small>
                            )}
                        </label>

                        <button
                            type="submit"
                            className="public-button is-primary"
                            disabled={form.processing}
                            aria-busy={form.processing}
                        >
                            <Star />
                                {form.processing
                                ? t("common.sending")
                                : t("reviewPage.submit")}
                        </button>
                    </form>
                </section>
            </main>
        </PublicLayout>
    );
}
