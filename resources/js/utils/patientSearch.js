export const patientFullName = (patient) =>
    `${patient?.prenom ?? ""} ${patient?.nom ?? ""}`.trim();

export const patientInitials = (patient, fallback = "PT") => {
    const fullName = patientFullName(patient);

    if (!fullName) {
        return fallback;
    }

    return fullName
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join("");
};

export const normalizeSearchText = (value) =>
    String(value || "")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLowerCase()
        .trim();
