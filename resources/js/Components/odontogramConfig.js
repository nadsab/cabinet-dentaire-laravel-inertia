export const ODONTOGRAM_STATE_CYCLE = ["SAIN", "CARIE", "EXTRAIT", "SOIN"];
export const ODONTOGRAM_STATE_META = {
    SAIN: { label: "Sain", cssClass: "healthy" },
    CARIE: { label: "Carie", cssClass: "carie" },
    EXTRAIT: { label: "Absent", cssClass: "absent" },
    SOIN: { label: "Traitement", cssClass: "traitement" },
    COURONNE: { label: "Traitement", cssClass: "traitement" },
};
export const UNIVERSAL_TO_FDI = {
    1: "18",
    2: "17",
    3: "16",
    4: "15",
    5: "14",
    6: "13",
    7: "12",
    8: "11",
    9: "21",
    10: "22",
    11: "23",
    12: "24",
    13: "25",
    14: "26",
    15: "27",
    16: "28",
    17: "38",
    18: "37",
    19: "36",
    20: "35",
    21: "34",
    22: "33",
    23: "32",
    24: "31",
    25: "41",
    26: "42",
    27: "43",
    28: "44",
    29: "45",
    30: "46",
    31: "47",
    32: "48",
};
const TOOTH_SHAPE_BY_NUMBER = {
    1: "molar",
    2: "molar",
    3: "molar",
    4: "premolar",
    5: "premolar",
    6: "canine",
    7: "lateral-incisor",
    8: "central-incisor",
    9: "central-incisor",
    10: "lateral-incisor",
    11: "canine",
    12: "premolar",
    13: "premolar",
    14: "molar",
    15: "molar",
    16: "molar",
    17: "molar",
    18: "molar",
    19: "molar",
    20: "premolar",
    21: "premolar",
    22: "canine",
    23: "lateral-incisor",
    24: "central-incisor",
    25: "central-incisor",
    26: "lateral-incisor",
    27: "canine",
    28: "premolar",
    29: "premolar",
    30: "molar",
    31: "molar",
    32: "molar",
};
export const createDefaultOdontogram = () =>
    Array.from({ length: 32 }, (_, index) => String(index + 1)).reduce(
        (accumulator, tooth) => ({ ...accumulator, [tooth]: "SAIN" }),
        {},
    );
export const normalizeOdontogramSchema = (schema = {}) => ({
    ...createDefaultOdontogram(),
    ...Object.fromEntries(
        Object.entries(schema || {}).map(([tooth, state]) => [
            String(tooth),
            ODONTOGRAM_STATE_META[state] ? state : "SAIN",
        ]),
    ),
});
export const getToothMeta = (state) =>
    ODONTOGRAM_STATE_META[state] || ODONTOGRAM_STATE_META.SAIN;
export const getNextToothState = (state) => {
    const normalizedState = state === "COURONNE" ? "SOIN" : state;
    const currentIndex = ODONTOGRAM_STATE_CYCLE.indexOf(normalizedState);
    const safeIndex = currentIndex >= 0 ? currentIndex : 0;
    return ODONTOGRAM_STATE_CYCLE[
        (safeIndex + 1) % ODONTOGRAM_STATE_CYCLE.length
    ];
};
export const getToothShape = (tooth) =>
    TOOTH_SHAPE_BY_NUMBER[String(tooth)] || "molar";
export const getToothReference = (tooth) => ({
    universal: String(tooth),
    fdi: UNIVERSAL_TO_FDI[String(tooth)] || String(tooth),
    shape: getToothShape(tooth),
});
