import { Head, Link, useForm, usePage } from "@inertiajs/react";
import { ArrowLeft, ArrowRight, Mail, ShieldCheck } from "lucide-react";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

export default function ForgotPassword() {
    const { flash } = usePage().props;
    const { t } = useI18n();
    const form = useForm({ email: "" });

    const submit = (event) => {
        event.preventDefault();
        form.post("/forgot-password");
    };

    return (
        <PublicLayout>
            <Head title={t("auth.forgotHead")} />
            <main className="auth-screen">
                <section className="auth-aside">
                    <span className="public-kicker">
                        <ShieldCheck size={14} />
                        {t("auth.passwordRecovery")}
                    </span>
                    <h1 className="auth-title">{t("auth.forgotTitle")}</h1>
                    <p className="auth-copy">{t("auth.forgotCopy")}</p>
                </section>

                <section className="auth-card">
                    <Link href="/login" className="public-button mb-3">
                        <ArrowLeft />
                        {t("auth.backToLogin")}
                    </Link>
                    <span className="public-kicker">
                        <Mail size={14} />
                        {t("auth.validationEmail")}
                    </span>
                    <h2 className="auth-card__title">{t("auth.forgotCardTitle")}</h2>
                    <p className="auth-card__copy">{t("auth.forgotCardCopy")}</p>
                    {flash?.success && (
                        <div className="appointment-success mb-3" role="status">
                            <ShieldCheck size={18} />
                            {flash.success}
                        </div>
                    )}

                    <form onSubmit={submit} className="form-stack">
                        <div>
                            <label className="field-label" htmlFor="email">
                                {t("fields.email")}
                            </label>
                            <input
                                id="email"
                                type="email"
                                autoComplete="email"
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData("email", event.target.value)
                                }
                                className="field-control"
                                aria-invalid={
                                    form.errors.email ? "true" : undefined
                                }
                                aria-describedby={
                                    form.errors.email
                                        ? "forgot-password-email-error"
                                        : undefined
                                }
                            />
                            {form.errors.email && (
                                <p
                                    id="forgot-password-email-error"
                                    className="field-error"
                                >
                                    {form.errors.email}
                                </p>
                            )}
                        </div>

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="public-button is-primary w-100"
                            aria-busy={form.processing}
                        >
                            {form.processing
                                ? t("auth.sendingResetLink")
                                : t("auth.sendResetLink")}
                            <ArrowRight />
                        </button>
                    </form>
                </section>
            </main>
        </PublicLayout>
    );
}
