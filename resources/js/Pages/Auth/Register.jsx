import { Head, Link, useForm } from "@inertiajs/react";
import {
    ArrowRight,
    BadgeCheck,
    LockKeyhole,
    Mail,
    Phone,
    Stethoscope,
    UserRound,
    Users,
} from "lucide-react";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

export default function Register({ options }) {
    const { t } = useI18n();
    const hasAvailableOption = options.some((option) => !option.disabled);
    const fallbackStatus =
        options.find((option) => !option.disabled)?.value || "SECRETAIRE";
    const form = useForm({
        name: "",
        email: "",
        telephone: "",
        password: "",
        password_confirmation: "",
        statut: fallbackStatus,
    });
    const selectedOption = options.find(
        (option) => option.value === form.data.statut,
    );

    const submit = (event) => {
        event.preventDefault();
        form.post("/register");
    };

    return (
        <PublicLayout>
            <Head title={t("auth.registerHead")} />
            <main className="auth-screen">
                <section className="auth-aside">
                    <span className="public-kicker">
                        <BadgeCheck size={14} />
                        {t("auth.teamAccess")}
                    </span>
                    <h1 className="auth-title">{t("auth.personalAccount")}</h1>
                    <p className="auth-copy">{t("auth.registerCopy")}</p>

                    <div className="form-stack">
                        {options.map((option) => {
                            const selected = form.data.statut === option.value;
                            const Icon =
                                option.value === "MEDECIN"
                                    ? Stethoscope
                                    : Users;

                            return (
                                <div
                                    key={option.value}
                                    className={`role-option ${selected ? "is-selected" : ""}`}
                                >
                                    <div className="d-flex align-items-start justify-content-between gap-3">
                                        <div className="d-flex gap-3">
                                            <Icon
                                                size={18}
                                                className="text-teal-600 mt-1"
                                            />
                                            <div>
                                                <p className="role-option__title">
                                                    {t(
                                                        `roles.${option.value}`,
                                                        option.label,
                                                    )}
                                                </p>
                                                <p className="role-option__copy">
                                                    {option.disabled
                                                        ? t("auth.alreadyAssigned")
                                                        : t("auth.availableInternal")}
                                                </p>
                                            </div>
                                        </div>
                                        <span className="role-card__status">
                                            {option.disabled
                                                ? t("status.locked")
                                                : t("status.available")}
                                        </span>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </section>

                <section className="auth-card">
                    <span className="public-kicker">
                        <UserRound size={14} />
                        {t("auth.newAccount")}
                    </span>
                    <h2 className="auth-card__title">
                        {t("auth.openInternalAccess")}
                    </h2>
                    <p className="auth-card__copy">{t("auth.registerFormCopy")}</p>
                    {!hasAvailableOption && (
                        <div className="appointment-warning mt-3" role="status">
                            {t("auth.noInternalAccessAvailable")}
                        </div>
                    )}

                    {hasAvailableOption ? (
                        <>
                            <form onSubmit={submit} className="form-stack">
                                <div>
                                    <label className="field-label" htmlFor="name">
                                        {t("fields.fullName")}
                                    </label>
                                    <input
                                        id="name"
                                        type="text"
                                        autoComplete="name"
                                        value={form.data.name}
                                        onChange={(event) =>
                                            form.setData("name", event.target.value)
                                        }
                                        className="field-control"
                                        aria-invalid={
                                            form.errors.name ? "true" : undefined
                                        }
                                        aria-describedby={
                                            form.errors.name
                                                ? "register-name-error"
                                                : undefined
                                        }
                                    />
                                    {form.errors.name && (
                                        <p
                                            id="register-name-error"
                                            className="field-error"
                                        >
                                            {form.errors.name}
                                        </p>
                                    )}
                                </div>

                                <div className="row g-3">
                                    <div className="col-md-6">
                                        <label
                                            className="field-label"
                                            htmlFor="email"
                                        >
                                            {t("fields.email")}
                                        </label>
                                        <div className="position-relative">
                                            <Mail
                                                size={16}
                                                className="position-absolute top-50 translate-middle-y ms-3 text-slate-400"
                                            />
                                            <input
                                                id="email"
                                                type="email"
                                                autoComplete="email"
                                                value={form.data.email}
                                                onChange={(event) =>
                                                    form.setData(
                                                        "email",
                                                        event.target.value,
                                                    )
                                                }
                                                className="field-control ps-5"
                                                aria-invalid={
                                                    form.errors.email
                                                        ? "true"
                                                        : undefined
                                                }
                                                aria-describedby={
                                                    form.errors.email
                                                        ? "register-email-error"
                                                        : undefined
                                                }
                                            />
                                        </div>
                                        {form.errors.email && (
                                            <p
                                                id="register-email-error"
                                                className="field-error"
                                            >
                                                {form.errors.email}
                                            </p>
                                        )}
                                    </div>

                                    <div className="col-md-6">
                                        <label
                                            className="field-label"
                                            htmlFor="telephone"
                                        >
                                            {t("fields.phone")}
                                        </label>
                                        <div className="position-relative">
                                            <Phone
                                                size={16}
                                                className="position-absolute top-50 translate-middle-y ms-3 text-slate-400"
                                            />
                                            <input
                                                id="telephone"
                                                type="text"
                                                autoComplete="tel"
                                                value={form.data.telephone}
                                                onChange={(event) =>
                                                    form.setData(
                                                        "telephone",
                                                        event.target.value,
                                                    )
                                                }
                                                className="field-control ps-5"
                                                aria-invalid={
                                                    form.errors.telephone
                                                        ? "true"
                                                        : undefined
                                                }
                                                aria-describedby={
                                                    form.errors.telephone
                                                        ? "register-phone-error"
                                                        : undefined
                                                }
                                            />
                                        </div>
                                        {form.errors.telephone && (
                                            <p
                                                id="register-phone-error"
                                                className="field-error"
                                            >
                                                {form.errors.telephone}
                                            </p>
                                        )}
                                    </div>
                                </div>

                                <div>
                                    <label className="field-label" htmlFor="statut">
                                        {t("fields.role")}
                                    </label>
                                    <select
                                        id="statut"
                                        value={form.data.statut}
                                        onChange={(event) =>
                                            form.setData(
                                                "statut",
                                                event.target.value,
                                            )
                                        }
                                        className="field-control"
                                        aria-invalid={
                                            form.errors.statut ||
                                            selectedOption?.disabled
                                                ? "true"
                                                : undefined
                                        }
                                        aria-describedby={
                                            form.errors.statut
                                                ? "register-role-error"
                                                : selectedOption?.disabled
                                                  ? "register-role-unavailable"
                                                  : undefined
                                        }
                                    >
                                        {options.map((option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                                disabled={option.disabled}
                                            >
                                                {t(
                                                    `roles.${option.value}`,
                                                    option.label,
                                                )}
                                                {option.disabled
                                                    ? t(
                                                          "auth.alreadyCreatedSuffix",
                                                      )
                                                    : ""}
                                            </option>
                                        ))}
                                    </select>
                                    {form.errors.statut && (
                                        <p
                                            id="register-role-error"
                                            className="field-error"
                                        >
                                            {form.errors.statut}
                                        </p>
                                    )}
                                    {selectedOption?.disabled && (
                                        <p
                                            id="register-role-unavailable"
                                            className="field-error text-amber-700"
                                        >
                                            {t("auth.roleUnavailable")}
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
                                        <div className="position-relative">
                                            <LockKeyhole
                                                size={16}
                                                className="position-absolute top-50 translate-middle-y ms-3 text-slate-400"
                                            />
                                            <input
                                                id="password"
                                                type="password"
                                                autoComplete="new-password"
                                                value={form.data.password}
                                                onChange={(event) =>
                                                    form.setData(
                                                        "password",
                                                        event.target.value,
                                                    )
                                                }
                                                className="field-control ps-5"
                                                aria-invalid={
                                                    form.errors.password
                                                        ? "true"
                                                        : undefined
                                                }
                                                aria-describedby={
                                                    form.errors.password
                                                        ? "register-password-error"
                                                        : undefined
                                                }
                                            />
                                        </div>
                                        {form.errors.password && (
                                            <p
                                                id="register-password-error"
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
                                            value={
                                                form.data.password_confirmation
                                            }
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
                                    disabled={
                                        form.processing ||
                                        selectedOption?.disabled
                                    }
                                    className="public-button is-primary w-100"
                                    aria-busy={form.processing}
                                >
                                    {form.processing
                                        ? t("auth.creating")
                                        : t("auth.createAccount")}
                                    <ArrowRight />
                                </button>
                            </form>

                            <p className="mt-4 mb-0 text-sm text-slate-500">
                                {t("auth.alreadyAccount")}{" "}
                                <Link
                                    href="/login"
                                    className="font-semibold text-teal-700 hover:text-teal-800"
                                >
                                    {t("auth.signIn")}
                                </Link>
                            </p>
                        </>
                    ) : (
                        <Link
                            href="/login"
                            className="public-button is-primary w-100 mt-3"
                        >
                            {t("auth.signIn")}
                            <ArrowRight />
                        </Link>
                    )}
                </section>
            </main>
        </PublicLayout>
    );
}
