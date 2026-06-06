import { Head, Link, useForm } from "@inertiajs/react";
import { ArrowLeft, ArrowRight, LockKeyhole, ShieldCheck } from "lucide-react";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

export default function ResetPassword({ token, email }) {
    const { t } = useI18n();
    const form = useForm({
        token,
        email: email || "",
        password: "",
        password_confirmation: "",
    });

    const submit = (event) => {
        event.preventDefault();
        form.post("/reset-password");
    };

    return (
        <PublicLayout>
            <Head title={t("auth.resetHead")} />
            <main className="auth-screen">
                <section className="auth-aside">
                    <span className="public-kicker">
                        <ShieldCheck size={14} />
                        {t("auth.passwordRecovery")}
                    </span>
                    <h1 className="auth-title">{t("auth.resetTitle")}</h1>
                    <p className="auth-copy">{t("auth.resetCopy")}</p>
                </section>

                <section className="auth-card">
                    <Link href="/login" className="public-button mb-3">
                        <ArrowLeft />
                        {t("auth.backToLogin")}
                    </Link>
                    <span className="public-kicker">
                        <LockKeyhole size={14} />
                        {t("auth.newPassword")}
                    </span>
                    <h2 className="auth-card__title">{t("auth.resetCardTitle")}</h2>
                    <p className="auth-card__copy">{t("auth.resetCardCopy")}</p>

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
                                        ? "reset-password-email-error"
                                        : undefined
                                }
                            />
                            {form.errors.email && (
                                <p
                                    id="reset-password-email-error"
                                    className="field-error"
                                >
                                    {form.errors.email}
                                </p>
                            )}
                        </div>

                        <div className="row g-3">
                            <div className="col-md-6">
                                <label
                                    className="field-label"
                                    htmlFor="password"
                                >
                                    {t("fields.password")}
                                </label>
                                <input
                                    id="password"
                                    type="password"
                                    autoComplete="new-password"
                                    value={form.data.password}
                                    onChange={(event) =>
                                        form.setData("password", event.target.value)
                                    }
                                    className="field-control"
                                    aria-invalid={
                                        form.errors.password ? "true" : undefined
                                    }
                                    aria-describedby={
                                        form.errors.password
                                            ? "reset-password-password-error"
                                            : undefined
                                    }
                                />
                                {form.errors.password && (
                                    <p
                                        id="reset-password-password-error"
                                        className="field-error"
                                    >
                                        {form.errors.password}
                                    </p>
                                )}
                            </div>

                            <div className="col-md-6">
                                <label
                                    className="field-label"
                                    htmlFor="password_confirmation"
                                >
                                    {t("fields.passwordConfirmation")}
                                </label>
                                <input
                                    id="password_confirmation"
                                    type="password"
                                    autoComplete="new-password"
                                    value={form.data.password_confirmation}
                                    onChange={(event) =>
                                        form.setData(
                                            "password_confirmation",
                                            event.target.value,
                                        )
                                    }
                                    className="field-control"
                                />
                            </div>
                        </div>

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="public-button is-primary w-100"
                            aria-busy={form.processing}
                        >
                            {form.processing
                                ? t("auth.updatingPassword")
                                : t("auth.updatePassword")}
                            <ArrowRight />
                        </button>
                    </form>
                </section>
            </main>
        </PublicLayout>
    );
}
