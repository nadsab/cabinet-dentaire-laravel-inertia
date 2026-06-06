import { Lock, Unlock } from "lucide-react";

export function PatientContextBadge({ label, patient }) {
    if (!patient) {
        return null;
    }

    return (
        <div
            className="patient-context-badge"
            aria-label={`${label} ${patient.prenom} ${patient.nom}`}
        >
            <span className="patient-context-badge__label">{label}</span>
            <span className="patient-context-badge__name">
                {patient.prenom} {patient.nom}
            </span>
        </div>
    );
}

export function PatientClinicRow({ patient, selected, onSelect, onUnblock, t }) {
    const isBlocked = Boolean(patient.est_bloque);
    const fullName = `${patient.prenom ?? ""} ${patient.nom ?? ""}`.trim();

    return (
        <article
            className={[
                "doctor-patient-row",
                selected ? "is-active" : "",
                isBlocked ? "is-blocked" : "",
            ]
                .filter(Boolean)
                .join(" ")}
        >
            <button
                type="button"
                className="doctor-patient-row__main"
                onClick={() => !isBlocked && onSelect(patient.id)}
                disabled={isBlocked}
                aria-disabled={isBlocked}
            >
                <span className="doctor-patient-row__avatar">
                    {fullName
                        .split(" ")
                        .filter(Boolean)
                        .slice(0, 2)
                        .map((part) => part[0])
                        .join("")
                        .toUpperCase() || "P"}
                </span>
                <span className="doctor-patient-row__identity">
                    <strong>{fullName}</strong>
                    <small>{patient.email || t("common.none")}</small>
                </span>
            </button>
            <div className="doctor-patient-row__aside">
                <span
                    className={[
                        "doctor-patient-row__status",
                        isBlocked ? "is-blocked" : "is-active",
                    ].join(" ")}
                >
                    {isBlocked ? (
                        <Lock aria-hidden="true" size={13} />
                    ) : (
                        <span aria-hidden="true" />
                    )}
                    {isBlocked
                        ? t("dashboard.blocked")
                        : t("dashboard.active")}
                </span>
                {isBlocked && (
                    <button
                        type="button"
                        className="doctor-patient-row__unblock"
                        onClick={() => onUnblock(patient.id)}
                    >
                        <Unlock aria-hidden="true" size={13} />
                        {t("dashboard.unblockPatient")}
                    </button>
                )}
            </div>
        </article>
    );
}
