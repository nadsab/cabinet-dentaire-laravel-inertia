import CabinetLogoInput from "../UI/CabinetLogoInput";
import { useI18n } from "../../i18n";

function SettingsCard({ eyebrow, title, children, wide = false }) {
    return (
        <section
            className={`planning-settings-card ${wide ? "is-wide" : ""}`}
        >
            <div className="planning-settings-card__header">
                <span>{eyebrow}</span>
                <h3>{title}</h3>
            </div>
            <div className="planning-settings-card__body">{children}</div>
        </section>
    );
}

function Field({ label, children, help = null, error = null, className = "" }) {
    return (
        <label className={`planning-settings-field ${className}`.trim()}>
            <span>{label}</span>
            {children}
            {error && <small className="field-error">{error}</small>}
            {help && <small>{help}</small>}
        </label>
    );
}

function ToggleCard({ checked, onChange, title, help }) {
    return (
        <label className="planning-settings-toggle">
            <input type="checkbox" checked={checked} onChange={onChange} />
            <span className="planning-settings-toggle__content">
                <strong>{title}</strong>
                <small>{help}</small>
            </span>
        </label>
    );
}

const numericValue = (value) => Number(value);

export default function PlanningSettingsForm({
    form,
    planningSettings,
    formIdPrefix,
    onSubmit,
}) {
    const { t } = useI18n();
    const hasErrors = Object.keys(form.errors || {}).length > 0;

    return (
        <form onSubmit={onSubmit} className="planning-settings-form">
            {hasErrors && (
                <div className="planning-settings-error" role="alert">
                    {t("dashboard.planningSaveError")}
                </div>
            )}

            <div className="planning-settings-grid">
                <SettingsCard
                    eyebrow="01"
                    title={t("dashboard.settingsClinicInfo")}
                >
                    <div className="planning-settings-fields two-columns">
                        <Field
                            label={t("dashboard.clinicName")}
                            error={form.errors.nom_cabinet}
                        >
                            <input
                                type="text"
                                value={form.data.nom_cabinet}
                                onChange={(event) =>
                                    form.setData(
                                        "nom_cabinet",
                                        event.target.value,
                                    )
                                }
                                placeholder={t(
                                    "dashboard.clinicNamePlaceholder",
                                )}
                            />
                        </Field>
                        <Field
                            label={t("dashboard.clinicSlogan")}
                            error={form.errors.slogan_cabinet}
                        >
                            <input
                                type="text"
                                value={form.data.slogan_cabinet}
                                onChange={(event) =>
                                    form.setData(
                                        "slogan_cabinet",
                                        event.target.value,
                                    )
                                }
                                placeholder={t(
                                    "dashboard.clinicSloganPlaceholder",
                                )}
                            />
                        </Field>
                        <Field
                            label={t("dashboard.clinicEmail")}
                            error={form.errors.email_cabinet}
                        >
                            <input
                                type="email"
                                value={form.data.email_cabinet}
                                onChange={(event) =>
                                    form.setData(
                                        "email_cabinet",
                                        event.target.value,
                                    )
                                }
                                placeholder={t(
                                    "dashboard.clinicEmailPlaceholder",
                                )}
                            />
                        </Field>
                        <Field
                            label={t("dashboard.clinicPhone")}
                            error={form.errors.telephone_cabinet}
                        >
                            <input
                                type="text"
                                value={form.data.telephone_cabinet}
                                onChange={(event) =>
                                    form.setData(
                                        "telephone_cabinet",
                                        event.target.value,
                                    )
                                }
                                placeholder={t(
                                    "dashboard.clinicPhonePlaceholder",
                                )}
                            />
                        </Field>
                        <Field
                            label={t("dashboard.clinicAddress")}
                            error={form.errors.adresse_cabinet}
                            className="is-address"
                        >
                            <input
                                type="text"
                                value={form.data.adresse_cabinet}
                                onChange={(event) =>
                                    form.setData(
                                        "adresse_cabinet",
                                        event.target.value,
                                    )
                                }
                                placeholder={t(
                                    "dashboard.clinicAddressPlaceholder",
                                )}
                            />
                        </Field>
                    </div>
                </SettingsCard>

                <SettingsCard
                    eyebrow="02"
                    title={t("dashboard.settingsBranding")}
                >
                    <CabinetLogoInput
                        inputId={`${formIdPrefix}-logo-cabinet-file`}
                        value={form.data.logo_cabinet}
                        file={form.data.logo_cabinet_file}
                        error={
                            form.errors.logo_cabinet_file ||
                            form.errors.logo_cabinet
                        }
                        placeholder={t("dashboard.clinicLogoPlaceholder")}
                        onPathChange={(value) =>
                            form.setData("logo_cabinet", value)
                        }
                        onFileChange={(file) =>
                            form.setData("logo_cabinet_file", file)
                        }
                    />
                </SettingsCard>

                <SettingsCard
                    eyebrow="03"
                    title={t("dashboard.settingsPaymentLoyalty")}
                    wide
                >
                    <div className="planning-settings-fields three-columns">
                        <Field
                            label={t("dashboard.depositAmount")}
                            error={form.errors.montant_acompte}
                        >
                            <input
                                type="number"
                                min="0"
                                step="0.01"
                                value={form.data.montant_acompte}
                                onChange={(event) =>
                                    form.setData(
                                        "montant_acompte",
                                        numericValue(event.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t("dashboard.compensationReduction")}
                            error={form.errors.valeur_reduction_compensation}
                        >
                            <input
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                value={
                                    form.data.valeur_reduction_compensation
                                }
                                onChange={(event) =>
                                    form.setData(
                                        "valeur_reduction_compensation",
                                        numericValue(event.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t("dashboard.loyaltyVisitThreshold")}
                            error={
                                form.errors
                                    .seuil_visites_reduction_fidelite
                            }
                        >
                            <input
                                type="number"
                                min="1"
                                max="100"
                                value={
                                    form.data
                                        .seuil_visites_reduction_fidelite
                                }
                                onChange={(event) =>
                                    form.setData(
                                        "seuil_visites_reduction_fidelite",
                                        numericValue(event.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t("dashboard.loyaltyReduction")}
                            error={form.errors.valeur_reduction_fidelite}
                        >
                            <input
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                value={form.data.valeur_reduction_fidelite}
                                onChange={(event) =>
                                    form.setData(
                                        "valeur_reduction_fidelite",
                                        numericValue(event.target.value),
                                    )
                                }
                            />
                        </Field>
                        <ToggleCard
                            checked={form.data.reduction_fidelite_activee}
                            onChange={(event) =>
                                form.setData(
                                    "reduction_fidelite_activee",
                                    event.target.checked,
                                )
                            }
                            title={t("dashboard.fidelityEnabled")}
                            help={t("dashboard.fidelityEnabledHelp")}
                        />
                    </div>
                </SettingsCard>

                <SettingsCard
                    eyebrow="04"
                    title={t("dashboard.settingsAbsenceCancellation")}
                >
                    <div className="planning-settings-fields two-columns">
                        <Field
                            label={t("dashboard.cancellationDelayHours")}
                            error={form.errors.delai_annulation_heures}
                        >
                            <input
                                type="number"
                                min="0"
                                max="720"
                                value={form.data.delai_annulation_heures}
                                onChange={(event) =>
                                    form.setData(
                                        "delai_annulation_heures",
                                        numericValue(event.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t("dashboard.reprogrammingResponseDays")}
                            error={
                                form.errors
                                    .delai_reponse_reprogrammation_jours
                            }
                        >
                            <input
                                type="number"
                                min="1"
                                max="30"
                                value={
                                    form.data
                                        .delai_reponse_reprogrammation_jours
                                }
                                onChange={(event) =>
                                    form.setData(
                                        "delai_reponse_reprogrammation_jours",
                                        numericValue(event.target.value),
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t("dashboard.absenceBlockThreshold")}
                            error={form.errors.seuil_absences_blocage}
                        >
                            <input
                                type="number"
                                min="1"
                                max="20"
                                value={form.data.seuil_absences_blocage}
                                onChange={(event) =>
                                    form.setData(
                                        "seuil_absences_blocage",
                                        numericValue(event.target.value),
                                    )
                                }
                            />
                        </Field>
                    </div>
                </SettingsCard>

                <SettingsCard
                    eyebrow="05"
                    title={t("dashboard.settingsHoursBooking")}
                >
                    <div className="planning-settings-fields two-columns">
                        <Field
                            label={t("dashboard.scheduleProfile")}
                            error={form.errors.active_profile}
                        >
                            <select
                                value={form.data.active_profile}
                                onChange={(event) =>
                                    form.setData(
                                        "active_profile",
                                        event.target.value,
                                    )
                                }
                            >
                                {planningSettings?.profiles?.map((profile) => (
                                    <option
                                        key={profile.key}
                                        value={profile.key}
                                    >
                                        {profile.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            label={t("dashboard.slotDuration")}
                            error={form.errors.duree_creneau_minutes}
                        >
                            <select
                                value={form.data.duree_creneau_minutes}
                                onChange={(event) =>
                                    form.setData(
                                        "duree_creneau_minutes",
                                        numericValue(event.target.value),
                                    )
                                }
                            >
                                {[15, 20, 30, 45, 60].map((minutes) => (
                                    <option key={minutes} value={minutes}>
                                        {minutes} min
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            label={t("dashboard.bookingWindow")}
                            help={t("dashboard.bookingWindowHelp")}
                            error={
                                form.errors.delai_reservation_jours ||
                                form.errors.echelle_reservation_jours
                            }
                        >
                            <input
                                type="number"
                                min="1"
                                max="30"
                                value={form.data.delai_reservation_jours}
                                onChange={(event) =>
                                    form.setData(
                                        "delai_reservation_jours",
                                        numericValue(event.target.value),
                                    )
                                }
                            />
                        </Field>
                    </div>
                </SettingsCard>
            </div>

            <div className="planning-settings-submit">
                <button type="submit" disabled={form.processing}>
                    {form.processing
                        ? t("dashboard.saving")
                        : t("dashboard.savePlanning")}
                </button>
            </div>
        </form>
    );
}
