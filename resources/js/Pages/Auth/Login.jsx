import { Head, Link, useForm, usePage } from "@inertiajs/react";
import {
    ArrowRight,
    CalendarCheck,
    LockKeyhole,
    Settings,
    ShieldCheck,
    Stethoscope,
} from "lucide-react";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

export default function Login() {
    const { flash } = usePage().props;
    const { t } = useI18n();
    const form = useForm({ email: "", password: "" });
    const features = [
        { label: t("nav.appointments"), icon: CalendarCheck },
        { label: t("auth.cabinetSettingsFeature"), icon: Settings },
        { label: t("nav.care"), icon: Stethoscope },
    ];

    const submit = (event) => {
        event.preventDefault();
        form.post("/login");
    };

    return (
        <PublicLayout>
            <Head title={t("auth.loginHead")} />
            <main className="auth-screen">
                <section className="auth-aside">
                    <span className="public-kicker">
                        <ShieldCheck size={14} />
                        {t("auth.teamSpace")}
                    </span>
                    <h1 className="auth-title">{t("auth.internalLogin")}</h1>
                    <p className="auth-copy">{t("auth.loginCopy")}</p>
                    <div className="auth-feature-grid">
                        {features.map((item) => {
                            const Icon = item.icon;

                            return (
                                <div className="auth-feature" key={item.label}>
                                    <Icon />
                                    {item.label}
                                </div>
                            );
                        })}
                    </div>
                </section>

                <section className="auth-card">
                    <span className="public-kicker">
                        <LockKeyhole size={14} />
                        {t("auth.auth")}
                    </span>
                    <h2 className="auth-card__title">{t("auth.openSpace")}</h2>
                    <p className="auth-card__copy">{t("auth.credentialsCopy")}</p>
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
                                        ? "login-email-error"
                                        : undefined
                                }
                            />
                            {form.errors.email && (
                                <p
                                    id="login-email-error"
                                    className="field-error"
                                >
                                    {form.errors.email}
                                </p>
                            )}
                        </div>

                        <div>
                            <label className="field-label" htmlFor="password">
                                {t("fields.password")}
                            </label>
                            <input
                                id="password"
                                type="password"
                                autoComplete="current-password"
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
                                        ? "login-password-error"
                                        : undefined
                                }
                            />
                            {form.errors.password && (
                                <p
                                    id="login-password-error"
                                    className="field-error"
                                >
                                    {form.errors.password}
                                </p>
                            )}
                            <div className="d-flex justify-content-end mt-2">
                                <Link
                                    href="/forgot-password"
                                    className="auth-inline-link"
                                >
                                    {t("auth.forgotPassword")}
                                </Link>
                            </div>
                        </div>

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="public-button is-primary w-100"
                            aria-busy={form.processing}
                        >
                            {form.processing ? t("auth.signingIn") : t("auth.signIn")}
                            <ArrowRight />
                        </button>
                    </form>

                    <div className="auth-secondary-action">
                        <span>{t("auth.noAccess")}</span>
                        <Link
                            href="/register"
                            className="public-button"
                        >
                            {t("auth.createTeamAccess")}
                        </Link>
                    </div>
                </section>
            </main>
        </PublicLayout>
    );
}
