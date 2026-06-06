import { Head, Link, useForm, usePage } from "@inertiajs/react";
import {
    ArrowLeft,
    BadgePercent,
    CalendarCheck,
    CheckCircle2,
    Clock3,
    CreditCard,
    FileText,
    LockKeyhole,
    Mail,
    MessageCircle,
    Phone,
    ShieldCheck,
    UserRound,
} from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import PublicLayout from "../../Layouts/PublicLayout";
import { useI18n } from "../../i18n";

const toDateTimeInputValue = (value) =>
    String(value || "").replace(" ", "T").slice(0, 16);

const toIsoDateKey = (value) =>
    String(value || "").replace(" ", "T").slice(0, 10);

const formatSlot = (value, intlLocale) => {
    if (!value) {
        return "";
    }

    return new Date(String(value).replace(" ", "T")).toLocaleString(intlLocale, {
        weekday: "short",
        day: "2-digit",
        month: "short",
        hour: "2-digit",
        minute: "2-digit",
    });
};

const formatSelectedDate = (value, intlLocale) => {
    if (!value) {
        return "";
    }

    return new Date(`${value}T12:00:00`).toLocaleDateString(intlLocale, {
        weekday: "long",
        day: "2-digit",
        month: "long",
    });
};

const formatMoney = (value) => `${Number(value || 0).toFixed(2)} DH`;

const formatDateOnly = (value) => {
    const [year, month, day] = String(value || "").split("-");

    return year && month && day ? `${day}/${month}/${year}` : "";
};

// Le patient saisit JJ/MM/AAAA, puis le formulaire envoie une date ISO au backend.
const formatTypedDateInput = (rawValue) => {
    const digits = String(rawValue || "")
        .replace(/\D/g, "")
        .slice(0, 8);

    if (digits.length <= 2) {
        return digits;
    }

    if (digits.length <= 4) {
        return `${digits.slice(0, 2)}/${digits.slice(2)}`;
    }

    return `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
};

const parseTypedDateInput = (rawValue) => {
    const value = String(rawValue || "").trim();

    if (!value) {
        return { key: "", complete: false, valid: false };
    }

    const frenchMatch = value.match(/^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$/);
    const isoMatch = value.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);

    if (!frenchMatch && !isoMatch) {
        return { key: "", complete: value.length >= 8, valid: false };
    }

    const [, first, second, third] = frenchMatch || isoMatch;
    const year = isoMatch ? Number(first) : Number(third);
    const month = isoMatch ? Number(second) : Number(second);
    const day = isoMatch ? Number(third) : Number(first);
    const date = new Date(year, month - 1, day, 12, 0, 0);
    const valid =
        date.getFullYear() === year &&
        date.getMonth() === month - 1 &&
        date.getDate() === day;

    if (!valid) {
        return { key: "", complete: true, valid: false };
    }

    return {
        key: `${year}-${String(month).padStart(2, "0")}-${String(day).padStart(2, "0")}`,
        complete: true,
        valid: true,
    };
};

export default function AppointmentRequest({ availability, pendingPayment }) {
    const { flash, errors } = usePage().props;
    const { t, intlLocale } = useI18n();
    const planningMeta = availability?.meta || {};
    const isPaymentStep = Boolean(pendingPayment);
    const [desiredDateInput, setDesiredDateInput] = useState("");
    const form = useForm({
        nom: "",
        prenom: "",
        email: "",
        telephone: "",
        date_naissance: "",
        adresse: "",
        date_debut: "",
        motif: "",
    });
    const paymentForm = useForm({
        titulaire: "",
        numero_carte: "",
        expiration: "",
        cvc: "",
    });
    const errorId = (scope, name) =>
        `${scope}-${String(name).replaceAll("_", "-")}-error`;
    const fieldA11y = (name, describedBy = []) => {
        const ids = [...describedBy];

        if (form.errors[name]) {
            ids.push(errorId("appointment", name));
        }

        return {
            "aria-invalid": form.errors[name] ? "true" : undefined,
            "aria-describedby": ids.length ? ids.join(" ") : undefined,
        };
    };
    const paymentFieldA11y = (name) => ({
        "aria-invalid": paymentForm.errors[name] ? "true" : undefined,
        "aria-describedby": paymentForm.errors[name]
            ? errorId("payment", name)
            : undefined,
    });
    const [slotsSyncing, setSlotsSyncing] = useState(false);
    const [showAllRules, setShowAllRules] = useState(false);
    const parsedDesiredDate = useMemo(
        () => parseTypedDateInput(desiredDateInput),
        [desiredDateInput],
    );
    const parsedDateKey = parsedDesiredDate.key;
    const dateInsideBookingWindow =
        Boolean(parsedDateKey) &&
        (!planningMeta.window_start ||
            parsedDateKey >= planningMeta.window_start) &&
        (!planningMeta.window_end || parsedDateKey <= planningMeta.window_end);
    const selectedDate = dateInsideBookingWindow ? parsedDateKey : "";

    const dayByDate = useMemo(
        () =>
            new Map(
                (availability?.days || []).map((day) => [day.date, day]),
            ),
        [availability],
    );
    const selectedDay = dayByDate.get(selectedDate);
    const hasDateInput = desiredDateInput.trim().length > 0;
    const hasValidDate = Boolean(selectedDate);
    const dateSyntaxInvalid =
        hasDateInput && parsedDesiredDate.complete && !parsedDesiredDate.valid;
    const dateRangeInvalid =
        hasDateInput &&
        parsedDesiredDate.complete &&
        parsedDesiredDate.valid &&
        !dateInsideBookingWindow;
    const dateInputInvalid = dateSyntaxInvalid || dateRangeInvalid;
    const dateInputError = dateRangeInvalid
        ? t("appointmentRequest.dateOutOfWindow")
        : t("appointmentRequest.invalidDate");
    const availableSlots = useMemo(
        () =>
            (selectedDay?.slots || [])
                .filter((slot) => slot.bookable)
                .sort(
                    (first, second) =>
                        new Date(String(first.start).replace(" ", "T")) -
                        new Date(String(second.start).replace(" ", "T")),
                ),
        [selectedDay],
    );
    const selectedDateLabel =
        hasValidDate
            ? formatSelectedDate(selectedDate, intlLocale) || selectedDay?.label_full
            : "";
    const selectedSlotValue = toDateTimeInputValue(form.data.date_debut);
    const selectedSlotAvailable =
        Boolean(selectedSlotValue) &&
        availableSlots.some(
            (slot) => toDateTimeInputValue(slot.start) === selectedSlotValue,
        );
    const noSlotsMessage = selectedDay?.is_today
        ? t("appointmentRequest.noSlotsForToday", {
              schedule: selectedDay?.schedule_label || selectedDay?.schedule_detail || "",
          })
        : t("appointmentRequest.noSlotsForDay");
    const slotFeedback = (() => {
        if (!hasDateInput) {
            return null;
        }

        if (dateInputInvalid) {
            return {
                tone: "warning",
                text: dateInputError,
            };
        }

        if (!hasValidDate) {
            return null;
        }

        if (slotsSyncing) {
            return {
                tone: "info",
                text: t("appointmentRequest.slotsSyncing"),
            };
        }

        if (selectedSlotAvailable) {
            return {
                tone: "success",
                text: t("appointmentRequest.selectedSlotFeedback", {
                    slot: formatSlot(form.data.date_debut, intlLocale),
                }),
            };
        }

        if (form.data.date_debut) {
            return {
                tone: "warning",
                text:
                    availableSlots.length === 0
                        ? noSlotsMessage
                        : t("appointmentRequest.slotUnavailableFeedback"),
            };
        }

        if (availableSlots.length === 0) {
            return {
                tone: "warning",
                text: selectedDay
                    ? noSlotsMessage
                    : t("appointmentRequest.dateOutOfWindow"),
            };
        }

        return {
            tone: "info",
            text: t("appointmentRequest.chooseSlotFeedback"),
        };
    })();

    useEffect(() => {
        if (!selectedDate) {
            setSlotsSyncing(false);

            return undefined;
        }

        setSlotsSyncing(true);
        const timer = window.setTimeout(() => setSlotsSyncing(false), 180);

        return () => window.clearTimeout(timer);
    }, [selectedDate]);
    const depositRequired = Boolean(planningMeta.paiement_obligatoire);
    const depositLabel = depositRequired
        ? t("appointmentRequest.depositRequired", {
              amount: formatMoney(planningMeta.montant_acompte),
          })
        : t("appointmentRequest.noDeposit");
    const bookingWindowLabel =
        planningMeta.window_start && planningMeta.window_end
            ? t("appointmentRequest.bookingWindowDates", {
                  start: formatDateOnly(planningMeta.window_start),
                  end: formatDateOnly(planningMeta.window_end),
                  days: planningMeta.max_booking_days || 30,
              })
            : t("appointmentRequest.bookingWindowFallback", {
                  days: planningMeta.max_booking_days || 30,
              });
    const fidelityText = planningMeta.reduction_fidelite_activee
        ? t("appointmentRequest.fidelityActive", {
              percent: planningMeta.valeur_reduction_fidelite || 0,
              visits: planningMeta.seuil_visites_reduction_fidelite || 1,
          })
        : t("appointmentRequest.fidelityInactive");
    const patientRules = [
        {
            icon: CreditCard,
            title: t("appointmentRequest.rules.depositTitle"),
            text: depositRequired
                ? t("appointmentRequest.rules.depositRequired")
                : t("appointmentRequest.rules.depositOptional"),
        },
        {
            icon: Clock3,
            title: t("appointmentRequest.rules.cancelTitle"),
            text: t("appointmentRequest.rules.cancel", {
                hours: planningMeta.delai_annulation_heures || 0,
            }),
        },
        {
            icon: MessageCircle,
            title: t("appointmentRequest.rules.clinicCancelTitle"),
            text: t("appointmentRequest.rules.clinicCancel", {
                days: planningMeta.delai_reponse_reprogrammation_jours || 1,
            }),
        },
        {
            icon: ShieldCheck,
            title: t("appointmentRequest.rules.absencesTitle"),
            text: t("appointmentRequest.rules.absences", {
                count: planningMeta.seuil_absences_blocage || 1,
            }),
        },
        {
            icon: BadgePercent,
            title: t("appointmentRequest.rules.fidelityTitle"),
            text: fidelityText,
        },
        {
            icon: FileText,
            title: t("appointmentRequest.rules.afterTitle"),
            text: t("appointmentRequest.rules.after"),
        },
    ];
    const [depositRule, ...supportRules] = patientRules;
    const visibleSupportRules = showAllRules
        ? supportRules
        : supportRules.slice(0, 3);
    const hasHiddenRules = supportRules.length > visibleSupportRules.length;
    const patientSteps = [
        {
            icon: UserRound,
            label: t("appointmentRequest.features.file"),
            number: "01",
        },
        {
            icon: Clock3,
            label: t("appointmentRequest.features.slot"),
            number: "02",
        },
        {
            icon: MessageCircle,
            label: t("appointmentRequest.features.confirmation"),
            number: "03",
        },
    ];
    const patientStats = [
        {
            value: `${planningMeta.slot_minutes || 30} min`,
            label: t("appointmentRequest.statSlot"),
        },
        {
            value: `${planningMeta.max_booking_days || 30} j`,
            label: t("appointmentRequest.statWindow"),
        },
        {
            value: depositRequired
                ? formatMoney(planningMeta.montant_acompte)
                : "0 DH",
            label: t("appointmentRequest.statDeposit"),
        },
    ];

    const submit = (event) => {
        event.preventDefault();
        form.post("/demande-rendez-vous", {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const submitPayment = (event) => {
        event.preventDefault();
        paymentForm.post("/demande-rendez-vous/paiement-demo", {
            preserveScroll: true,
            onSuccess: () => paymentForm.reset(),
        });
    };

    const selectSlot = (slot) => {
        setDesiredDateInput(formatDateOnly(toIsoDateKey(slot.start)));
        form.setData("date_debut", toDateTimeInputValue(slot.start));
    };

    const updateDesiredDate = (value) => {
        const formattedValue = formatTypedDateInput(value);
        const parsedDate = parseTypedDateInput(formattedValue);

        setDesiredDateInput(formattedValue);

        if (toIsoDateKey(form.data.date_debut) !== parsedDate.key) {
            form.setData("date_debut", "");
        }
    };

    return (
        <PublicLayout>
            <Head title={t("appointmentRequest.head")} />
            <main className="public-main">
                <section className="appointment-request-layout">
                    <aside className="auth-aside appointment-info-panel">
                        <div className="appointment-info-split">
                            <section className="appointment-info-card appointment-info-card--intro">
                                <div className="appointment-info-panel__hero">
                                    <div className="appointment-info-panel__intro">
                                        <span className="public-kicker">
                                            <CalendarCheck size={14} />
                                            {t("appointmentRequest.kicker")}
                                        </span>
                                        <h1 className="auth-title">
                                            {t("appointmentRequest.title")}
                                        </h1>
                                        <p className="auth-copy">
                                            {t("appointmentRequest.copy")}
                                        </p>
                                    </div>

                                    <div className="appointment-info-stats">
                                        {patientStats.map((stat) => (
                                            <div
                                                className="appointment-info-stat"
                                                key={stat.label}
                                            >
                                                <strong>{stat.value}</strong>
                                                <span>{stat.label}</span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            </section>

                            <div className="appointment-info-card appointment-info-card--details">
                                <div className="appointment-journey-grid">
                                    {patientSteps.map((step) => {
                                        const Icon = step.icon;

                                        return (
                                            <div className="appointment-journey-card" key={step.label}>
                                                <span className="appointment-journey-card__icon">
                                                    <Icon />
                                                </span>
                                                <span className="appointment-journey-card__label">
                                                    <strong>{step.label}</strong>
                                                </span>
                                                <small>{step.number}</small>
                                            </div>
                                        );
                                    })}
                                </div>

                                <section
                                    className="appointment-patient-rules"
                                    aria-label={t("appointmentRequest.rulesLabel")}
                                >
                                    <div className="appointment-rules-heading">
                                        <h2 className="appointment-rules-title">
                                            {t("appointmentRequest.rulesLabel")}
                                        </h2>
                                        <p>{t("appointmentRequest.rulesIntro")}</p>
                                    </div>

                                    <div className="appointment-rule-grid">
                                        <article className="appointment-rule-card is-featured">
                                            <span className="appointment-rule-card__icon">
                                                <CreditCard />
                                            </span>
                                            <div>
                                                <h3>{depositRule.title}</h3>
                                                <p>
                                                    {depositRequired
                                                        ? t(
                                                              "appointmentRequest.depositRequiredHint",
                                                          )
                                                        : t(
                                                              "appointmentRequest.noDepositHint",
                                                          )}
                                                </p>
                                            </div>
                                        </article>

                                        <div className="appointment-rule-secondary-grid">
                                            {visibleSupportRules.map((rule) => {
                                                const Icon = rule.icon;

                                                return (
                                                    <article
                                                        className="appointment-rule-card"
                                                        key={rule.title}
                                                    >
                                                        <span className="appointment-rule-card__icon">
                                                            <Icon />
                                                        </span>
                                                        <div>
                                                            <h3>{rule.title}</h3>
                                                            <p>{rule.text}</p>
                                                        </div>
                                                    </article>
                                                );
                                            })}

                                            {(hasHiddenRules || showAllRules) && (
                                                <button
                                                    type="button"
                                                    className="appointment-rules-toggle"
                                                    aria-expanded={showAllRules}
                                                    onClick={() =>
                                                        setShowAllRules((current) => !current)
                                                    }
                                                >
                                                    {showAllRules
                                                        ? t(
                                                              "appointmentRequest.rulesToggleLess",
                                                          )
                                                        : t(
                                                              "appointmentRequest.rulesToggleMore",
                                                          )}
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                </section>
                            </div>
                        </div>
                    </aside>

                    {!isPaymentStep && (
                        <aside
                            className="appointment-slot-panel"
                            aria-live="polite"
                        >
                            <div className="surface-card__header">
                                <div>
                                    <h2 className="surface-card__title">
                                        {t("appointmentRequest.slotsTitle")}
                                    </h2>
                                    <p className="surface-card__copy">
                                        {selectedDateLabel
                                            ? t(
                                                  "appointmentRequest.slotsForDate",
                                                  { date: selectedDateLabel },
                                              )
                                            : t("appointmentRequest.profile", {
                                                  profile:
                                                      planningMeta.profile_label ||
                                                      "Standard",
                                              })}
                                    </p>
                                </div>
                                <span className="status-pill is-info">
                                    {planningMeta.slot_minutes || 30} min
                                </span>
                            </div>
                            <div
                                className={`appointment-slot-grid ${slotsSyncing ? "is-syncing" : ""}`}
                            >
                                {!hasDateInput || (!hasValidDate && !dateInputInvalid) ? null : !hasValidDate ? (
                                    <p className="appointment-note">
                                        <Clock3 />
                                        {dateInputError}
                                    </p>
                                ) : slotsSyncing ? (
                                    <p className="appointment-note">
                                        <Clock3 />
                                        {t("appointmentRequest.slotsSyncing")}
                                    </p>
                                ) : !selectedDay ? (
                                    <p className="appointment-note">
                                        {t("appointmentRequest.dateOutOfWindow")}
                                    </p>
                                ) : availableSlots.length === 0 ? (
                                    <p className="appointment-note">
                                        {noSlotsMessage}
                                    </p>
                                ) : (
                                    availableSlots.map((slot) => {
                                        const value = toDateTimeInputValue(slot.start);
                                        const selected =
                                            selectedSlotValue === value;

                                        return (
                                            <button
                                                type="button"
                                                key={slot.start}
                                                onClick={() => selectSlot(slot)}
                                                aria-pressed={selected}
                                                aria-label={formatSlot(
                                                    slot.start,
                                                    intlLocale,
                                                )}
                                                className={`appointment-slot ${selected ? "is-selected" : ""}`}
                                            >
                                                <span className="appointment-slot__time">
                                                    {formatSlot(
                                                        slot.start,
                                                        intlLocale,
                                                    )}
                                                </span>
                                                <span className="appointment-slot__state">
                                                    {selected && (
                                                        <span className="appointment-slot__badge">
                                                            {t(
                                                                "appointmentRequest.selectedSlot",
                                                            )}
                                                        </span>
                                                    )}
                                                    <CheckCircle2 />
                                                </span>
                                            </button>
                                        );
                                    })
                                )}
                            </div>
                        </aside>
                    )}

                    <section
                        className={`auth-card appointment-form-card ${isPaymentStep ? "is-payment" : ""}`}
                    >
                        <Link href="/" className="public-button mb-3">
                            <ArrowLeft />
                            {t("common.backHome")}
                        </Link>
                        <h2 className="auth-card__title">
                            {isPaymentStep
                                ? t("appointmentRequest.paymentFinalTitle")
                                : t("appointmentRequest.requestTitle")}
                        </h2>
                        <p className="auth-card__copy">
                            {isPaymentStep
                                ? t("appointmentRequest.paymentFinalCopy")
                                : t("appointmentRequest.requestCopy")}
                        </p>

                        {flash?.success && (
                            <div className="appointment-success" role="status">
                                <CheckCircle2 />
                                {flash.success}
                            </div>
                        )}

                        {isPaymentStep && (
                            <section
                                className="payment-demo-card"
                                aria-label={t("appointmentRequest.demoPaymentLabel")}
                            >
                                <div className="payment-demo-card__header">
                                    <span className="payment-demo-card__icon">
                                        <CreditCard />
                                    </span>
                                    <div>
                                        <h3>{t("appointmentRequest.demoPaymentTitle")}</h3>
                                        <p>{t("appointmentRequest.demoPaymentCopy")}</p>
                                    </div>
                                    <strong>
                                        {formatMoney(
                                            pendingPayment.montant_acompte,
                                        )}
                                    </strong>
                                </div>

                                {errors?.payment && (
                                    <p
                                        id="payment-general-error"
                                        className="field-error"
                                        role="alert"
                                    >
                                        {errors.payment}
                                    </p>
                                )}

                                <form
                                    onSubmit={submitPayment}
                                    className="form-stack"
                                    aria-busy={paymentForm.processing}
                                    aria-describedby={
                                        errors?.payment
                                            ? "payment-general-error"
                                            : undefined
                                    }
                                >
                                    <div>
                                        <label
                                            className="field-label"
                                            htmlFor="titulaire"
                                        >
                                            {t("fields.holderName")}
                                        </label>
                                        <input
                                            id="titulaire"
                                            value={paymentForm.data.titulaire}
                                            onChange={(event) =>
                                                paymentForm.setData(
                                                    "titulaire",
                                                    event.target.value,
                                                )
                                            }
                                            className="field-control"
                                            autoComplete="cc-name"
                                            {...paymentFieldA11y("titulaire")}
                                        />
                                        {paymentForm.errors.titulaire && (
                                            <p
                                                id={errorId(
                                                    "payment",
                                                    "titulaire",
                                                )}
                                                className="field-error"
                                            >
                                                {paymentForm.errors.titulaire}
                                            </p>
                                        )}
                                    </div>

                                    <div>
                                        <label
                                            className="field-label"
                                            htmlFor="numero_carte"
                                        >
                                            {t("fields.demoCardNumber")}
                                        </label>
                                        <input
                                            id="numero_carte"
                                            value={
                                                paymentForm.data.numero_carte
                                            }
                                            onChange={(event) =>
                                                paymentForm.setData(
                                                    "numero_carte",
                                                    event.target.value,
                                                )
                                            }
                                            className="field-control"
                                            inputMode="numeric"
                                            autoComplete="cc-number"
                                            placeholder="4242 4242 4242 4242"
                                            {...paymentFieldA11y("numero_carte")}
                                        />
                                        {paymentForm.errors.numero_carte && (
                                            <p
                                                id={errorId(
                                                    "payment",
                                                    "numero_carte",
                                                )}
                                                className="field-error"
                                            >
                                                {
                                                    paymentForm.errors
                                                        .numero_carte
                                                }
                                            </p>
                                        )}
                                    </div>

                                    <div className="row g-3">
                                        <div className="col-md-6">
                                            <label
                                                className="field-label"
                                                htmlFor="expiration"
                                            >
                                                {t("fields.expiration")}
                                            </label>
                                            <input
                                                id="expiration"
                                                value={
                                                    paymentForm.data.expiration
                                                }
                                                onChange={(event) =>
                                                    paymentForm.setData(
                                                        "expiration",
                                                        event.target.value,
                                                    )
                                                }
                                                className="field-control"
                                                placeholder="MM/AA"
                                                autoComplete="cc-exp"
                                                {...paymentFieldA11y(
                                                    "expiration",
                                                )}
                                            />
                                            {paymentForm.errors.expiration && (
                                                <p
                                                    id={errorId(
                                                        "payment",
                                                        "expiration",
                                                    )}
                                                    className="field-error"
                                                >
                                                    {
                                                        paymentForm.errors
                                                            .expiration
                                                    }
                                                </p>
                                            )}
                                        </div>
                                        <div className="col-md-6">
                                            <label
                                                className="field-label"
                                                htmlFor="cvc"
                                            >
                                                {t("fields.cvc")}
                                            </label>
                                            <input
                                                id="cvc"
                                                value={paymentForm.data.cvc}
                                                onChange={(event) =>
                                                    paymentForm.setData(
                                                        "cvc",
                                                        event.target.value,
                                                    )
                                                }
                                                className="field-control"
                                                inputMode="numeric"
                                                autoComplete="cc-csc"
                                                placeholder="123"
                                                {...paymentFieldA11y("cvc")}
                                            />
                                            {paymentForm.errors.cvc && (
                                                <p
                                                    id={errorId("payment", "cvc")}
                                                    className="field-error"
                                                >
                                                    {paymentForm.errors.cvc}
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    <button
                                        type="submit"
                                        disabled={paymentForm.processing}
                                        className="public-button is-primary w-100"
                                        aria-busy={paymentForm.processing}
                                    >
                                        <LockKeyhole />
                                        {paymentForm.processing
                                            ? t("common.sending")
                                            : t(
                                                  "appointmentRequest.validatePayment",
                                              )}
                                    </button>
                                </form>

                                <p className="appointment-note">
                                    <ShieldCheck />
                                    {t("appointmentRequest.cardPrivacy")}
                                </p>
                            </section>
                        )}

                        {!isPaymentStep && (
                            <>
                                <form
                                    onSubmit={submit}
                                    className="form-stack"
                                    aria-busy={form.processing}
                                >
                                    <div className="row g-3">
                                        <div className="col-md-6">
                                            <label
                                                className="field-label"
                                                htmlFor="prenom"
                                            >
                                                {t("fields.firstName")}
                                            </label>
                                            <input
                                                id="prenom"
                                                value={form.data.prenom}
                                                onChange={(event) =>
                                                    form.setData(
                                                        "prenom",
                                                        event.target.value,
                                                    )
                                                }
                                                className="field-control"
                                                autoComplete="given-name"
                                                {...fieldA11y("prenom")}
                                            />
                                            {form.errors.prenom && (
                                                <p
                                                    id={errorId(
                                                        "appointment",
                                                        "prenom",
                                                    )}
                                                    className="field-error"
                                                >
                                                    {form.errors.prenom}
                                                </p>
                                            )}
                                        </div>
                                        <div className="col-md-6">
                                            <label
                                                className="field-label"
                                                htmlFor="nom"
                                            >
                                                {t("fields.lastName")}
                                            </label>
                                            <input
                                                id="nom"
                                                value={form.data.nom}
                                                onChange={(event) =>
                                                    form.setData(
                                                        "nom",
                                                        event.target.value,
                                                    )
                                                }
                                                className="field-control"
                                                autoComplete="family-name"
                                                {...fieldA11y("nom")}
                                            />
                                            {form.errors.nom && (
                                                <p
                                                    id={errorId(
                                                        "appointment",
                                                        "nom",
                                                    )}
                                                    className="field-error"
                                                >
                                                    {form.errors.nom}
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    <div className="row g-3">
                                        <div className="col-md-6">
                                            <label
                                                className="field-label"
                                                htmlFor="email"
                                            >
                                                {t("fields.email")}
                                            </label>
                                            <div className="field-with-icon">
                                                <Mail />
                                                <input
                                                    id="email"
                                                    type="email"
                                                    value={form.data.email}
                                                    onChange={(event) =>
                                                        form.setData(
                                                            "email",
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="field-control"
                                                    autoComplete="email"
                                                    {...fieldA11y("email")}
                                                />
                                            </div>
                                            {form.errors.email && (
                                                <p
                                                    id={errorId(
                                                        "appointment",
                                                        "email",
                                                    )}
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
                                            <div className="field-with-icon">
                                                <Phone />
                                                <input
                                                    id="telephone"
                                                    value={form.data.telephone}
                                                    onChange={(event) =>
                                                        form.setData(
                                                            "telephone",
                                                            event.target.value,
                                                        )
                                                    }
                                                    className="field-control"
                                                    autoComplete="tel"
                                                    {...fieldA11y("telephone")}
                                                />
                                            </div>
                                            {form.errors.telephone && (
                                                <p
                                                    id={errorId(
                                                        "appointment",
                                                        "telephone",
                                                    )}
                                                    className="field-error"
                                                >
                                                    {form.errors.telephone}
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    <div className="row g-3">
                                        <div className="col-md-6">
                                            <label
                                                className="field-label"
                                                htmlFor="date_naissance"
                                            >
                                                {t("fields.birthDate")}
                                            </label>
                                            <input
                                                id="date_naissance"
                                                type="date"
                                                value={
                                                    form.data.date_naissance
                                                }
                                                onChange={(event) =>
                                                    form.setData(
                                                        "date_naissance",
                                                        event.target.value,
                                                    )
                                                }
                                                className="field-control"
                                                {...fieldA11y("date_naissance")}
                                            />
                                            {form.errors.date_naissance && (
                                                <p
                                                    id={errorId(
                                                        "appointment",
                                                        "date_naissance",
                                                    )}
                                                    className="field-error"
                                                >
                                                    {
                                                        form.errors
                                                            .date_naissance
                                                    }
                                                </p>
                                            )}
                                        </div>
                                        <div className="col-md-6">
                                            <label
                                                className="field-label"
                                                htmlFor="adresse"
                                            >
                                                {t("fields.address")}
                                            </label>
                                            <input
                                                id="adresse"
                                                value={form.data.adresse}
                                                onChange={(event) =>
                                                    form.setData(
                                                        "adresse",
                                                        event.target.value,
                                                    )
                                                }
                                                className="field-control"
                                                autoComplete="street-address"
                                                {...fieldA11y("adresse")}
                                            />
                                            {form.errors.adresse && (
                                                <p
                                                    id={errorId(
                                                        "appointment",
                                                        "adresse",
                                                    )}
                                                    className="field-error"
                                                >
                                                    {form.errors.adresse}
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    <div>
                                        <label
                                            className="field-label"
                                            htmlFor="desired_date"
                                        >
                                            {t("appointmentRequest.desiredDate")}
                                        </label>
                                        <input
                                            id="desired_date"
                                            type="text"
                                            inputMode="numeric"
                                            maxLength={10}
                                            value={desiredDateInput}
                                            placeholder={t(
                                                "appointmentRequest.dateManualPlaceholder",
                                            )}
                                            aria-invalid={
                                                dateInputInvalid ||
                                                form.errors.date_debut
                                                    ? "true"
                                                    : undefined
                                            }
                                            aria-describedby={[
                                                "date-debut-hint",
                                                slotFeedback
                                                    ? "date-debut-status"
                                                    : null,
                                                form.errors.date_debut
                                                    ? errorId(
                                                          "appointment",
                                                          "date_debut",
                                                      )
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(" ")}
                                            onInput={(event) =>
                                                updateDesiredDate(
                                                    event.target.value,
                                                )
                                            }
                                            onChange={(event) =>
                                                updateDesiredDate(
                                                    event.target.value,
                                                )
                                            }
                                            onBlur={(event) =>
                                                updateDesiredDate(
                                                    event.target.value,
                                                )
                                            }
                                            className="field-control"
                                        />
                                        <p
                                            className="field-hint"
                                            id="date-debut-hint"
                                        >
                                            <Clock3 />
                                            <span>{bookingWindowLabel}</span>
                                        </p>
                                        {slotFeedback && (
                                            <p
                                                className={`appointment-slot-feedback is-${slotFeedback.tone}`}
                                                id="date-debut-status"
                                            >
                                                {slotFeedback.tone ===
                                                "success" ? (
                                                    <CheckCircle2 />
                                                ) : (
                                                    <Clock3 />
                                                )}
                                                <span>{slotFeedback.text}</span>
                                            </p>
                                        )}
                                        {form.errors.date_debut && (
                                            <p
                                                id={errorId(
                                                    "appointment",
                                                    "date_debut",
                                                )}
                                                className="field-error"
                                            >
                                                {form.errors.date_debut}
                                            </p>
                                        )}
                                    </div>

                                    <div>
                                        <label
                                            className="field-label"
                                            htmlFor="motif"
                                        >
                                            {t("appointmentRequest.consultationReason")}
                                        </label>
                                        <textarea
                                            id="motif"
                                            value={form.data.motif}
                                            onChange={(event) =>
                                                form.setData(
                                                    "motif",
                                                    event.target.value,
                                                )
                                            }
                                            rows={4}
                                            className="field-control"
                                            placeholder={t(
                                                "appointmentRequest.reasonPlaceholder",
                                            )}
                                            {...fieldA11y("motif")}
                                        />
                                        {form.errors.motif && (
                                            <p
                                                id={errorId(
                                                    "appointment",
                                                    "motif",
                                                )}
                                                className="field-error"
                                            >
                                                {form.errors.motif}
                                            </p>
                                        )}
                                    </div>

                                    <button
                                        type="submit"
                                        disabled={form.processing}
                                        className="public-button is-primary w-100"
                                        aria-busy={form.processing}
                                    >
                                        <CalendarCheck />
                                        {form.processing
                                            ? t("common.sending")
                                            : t("appointmentRequest.submit")}
                                    </button>
                                </form>
                            </>
                        )}
                    </section>
                </section>
            </main>
        </PublicLayout>
    );
}
