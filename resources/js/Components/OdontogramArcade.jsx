import { useMemo, useState } from "react";
import {
    getNextToothState,
    getToothMeta,
    getToothReference,
    normalizeOdontogramSchema,
} from "./odontogramConfig";
import { getToothShapeModel } from "./odontogramShapes";
import "./odontogramArcade.css";
const TEXTS = {
    archUpper: "Arcade supérieure",
    archLower: "Arcade inférieure",
    tooth: "Dent",
    stateAriaPrefix: "État",
    selectedTooth: "Dent sélectionnée",
    anatomicalView: "Vue anatomique",
    svgLabel: "Odontogramme du patient",
    legend: {
        healthy: "Sain",
        carie: "Carie",
        absent: "Absent",
        traitement: "Traitement",
    },
    quadrantLabels: {
        topRight: ["Quadrant", "supérieur droit"],
        topLeft: ["Quadrant", "supérieur gauche"],
        bottomRight: ["Quadrant", "inférieur droit"],
        bottomLeft: ["Quadrant", "inférieur gauche"],
    },
};
const DISPLAY_ORDER_UPPER = Array.from({ length: 16 }, (_, index) =>
    String(index + 1),
);
const DISPLAY_ORDER_LOWER = Array.from({ length: 16 }, (_, index) =>
    String(32 - index),
);
const ODONTOGRAM_CENTER_X = 440;
const ODONTOGRAM_WIDTH_FACTOR = 0.82;
const compactRadiusX = (radius) => radius * ODONTOGRAM_WIDTH_FACTOR;
const compactX = (x) =>
    ODONTOGRAM_CENTER_X + (x - ODONTOGRAM_CENTER_X) * ODONTOGRAM_WIDTH_FACTOR;

const ARC_GEOMETRY = {
    upper: { cx: ODONTOGRAM_CENTER_X, cy: 236, rx: compactRadiusX(150), ry: 174 },
    lower: { cx: ODONTOGRAM_CENTER_X, cy: 324, rx: compactRadiusX(150), ry: 174 },
};
const GUM_GEOMETRY = {
    upper: {
        outer: {
            cx: ODONTOGRAM_CENTER_X,
            cy: 238,
            rx: compactRadiusX(184),
            ry: 198,
            direction: -1,
        },
        inner: {
            cx: ODONTOGRAM_CENTER_X,
            cy: 268,
            rx: compactRadiusX(168),
            ry: 24,
            direction: 1,
        },
    },
    lower: {
        outer: {
            cx: ODONTOGRAM_CENTER_X,
            cy: 322,
            rx: compactRadiusX(184),
            ry: 198,
            direction: 1,
        },
        inner: {
            cx: ODONTOGRAM_CENTER_X,
            cy: 292,
            rx: compactRadiusX(168),
            ry: 24,
            direction: -1,
        },
    },
};
const GUM_CORE_GEOMETRY = {
    upper: {
        outer: {
            cx: ODONTOGRAM_CENTER_X,
            cy: 240,
            rx: compactRadiusX(158),
            ry: 170,
            direction: -1,
        },
        inner: {
            cx: ODONTOGRAM_CENTER_X,
            cy: 266,
            rx: compactRadiusX(144),
            ry: 12,
            direction: 1,
        },
    },
    lower: {
        outer: {
            cx: ODONTOGRAM_CENTER_X,
            cy: 320,
            rx: compactRadiusX(158),
            ry: 170,
            direction: 1,
        },
        inner: {
            cx: ODONTOGRAM_CENTER_X,
            cy: 294,
            rx: compactRadiusX(144),
            ry: 12,
            direction: -1,
        },
    },
};
const LABEL_GEOMETRY = {
    upper: {
        cx: ODONTOGRAM_CENTER_X,
        cy: 236,
        rx: compactRadiusX(206),
        ry: 214,
    },
    lower: {
        cx: ODONTOGRAM_CENTER_X,
        cy: 324,
        rx: compactRadiusX(206),
        ry: 214,
    },
};
const TOOTH_SCALE_BY_SHAPE = {
    "central-incisor": { upper: 0.94, lower: 0.92 },
    "lateral-incisor": { upper: 0.98, lower: 0.96 },
    canine: { upper: 1, lower: 0.98 },
    premolar: { upper: 1.02, lower: 1 },
    molar: { upper: 1.04, lower: 1.02 },
};
const LABEL_NUDGE_BY_SHAPE = {
    "central-incisor": 1,
    "lateral-incisor": 1.5,
    canine: 2,
    premolar: 2.5,
    molar: 3,
};
const buildEllipsePoint = ({ cx, cy, rx, ry, angle, direction }) => ({
    x: cx + rx * Math.cos(angle),
    y: cy + direction * ry * Math.sin(angle),
});
const sampleEllipse = ({
    cx,
    cy,
    rx,
    ry,
    startAngle,
    endAngle,
    direction,
    steps = 32,
}) =>
    Array.from({ length: steps + 1 }, (_, index) => {
        const ratio = index / steps;
        const angle = startAngle + (endAngle - startAngle) * ratio;
        return buildEllipsePoint({ cx, cy, rx, ry, angle, direction });
    });
const describeClosedPath = (points) =>
    [
        `M ${points[0].x.toFixed(2)} ${points[0].y.toFixed(2)}`,
        ...points
            .slice(1)
            .map((point) => `L ${point.x.toFixed(2)} ${point.y.toFixed(2)}`),
        "Z",
    ].join(" ");
const buildGumPath = ({ outer, inner }) => {
    const outerPoints = sampleEllipse({
        ...outer,
        startAngle: Math.PI,
        endAngle: 0,
        steps: 52,
    });
    const innerPoints = sampleEllipse({
        ...inner,
        startAngle: 0,
        endAngle: Math.PI,
        steps: 40,
    });
    return describeClosedPath([...outerPoints, ...innerPoints]);
};
const GUM_PATHS = {
    upper: buildGumPath(GUM_GEOMETRY.upper),
    lower: buildGumPath(GUM_GEOMETRY.lower),
};
const GUM_CORE_PATHS = {
    upper: buildGumPath(GUM_CORE_GEOMETRY.upper),
    lower: buildGumPath(GUM_CORE_GEOMETRY.lower),
};
const buildArcPositions = ({ teeth, section }) => {
    const geometry = ARC_GEOMETRY[section];
    const labelGeometry = LABEL_GEOMETRY[section];
    const direction = section === "upper" ? -1 : 1;
    return teeth.map((tooth, index) => {
        const angle = Math.PI - (Math.PI / (teeth.length - 1)) * index;
        const point = buildEllipsePoint({ ...geometry, angle, direction });
        const labelPoint = buildEllipsePoint({
            ...labelGeometry,
            angle,
            direction,
        });
        const reference = getToothReference(tooth);
        const normalX = Math.cos(angle) / geometry.rx;
        const normalY = (direction * Math.sin(angle)) / geometry.ry;
        const normalLength = Math.hypot(normalX, normalY) || 1;
        const unitNormalX = normalX / normalLength;
        const unitNormalY = normalY / normalLength;
        const inwardAngle = Math.atan2(-unitNormalY, -unitNormalX);
        const scale =
            TOOTH_SCALE_BY_SHAPE[reference.shape]?.[section] ||
            TOOTH_SCALE_BY_SHAPE[reference.shape]?.upper ||
            1;
        const labelNudge =
            LABEL_NUDGE_BY_SHAPE[reference.shape] || LABEL_NUDGE_BY_SHAPE.molar;
        return {
            tooth,
            x: point.x,
            y: point.y,
            rotation: (inwardAngle * 180) / Math.PI - 90,
            scale,
            shape: reference.shape,
            fdi: reference.fdi,
            labelDx: labelPoint.x - point.x + unitNormalX * labelNudge,
            labelDy: labelPoint.y - point.y + unitNormalY * labelNudge,
        };
    });
};
const UPPER_POSITIONS = buildArcPositions({
    teeth: DISPLAY_ORDER_UPPER,
    section: "upper",
});
const LOWER_POSITIONS = buildArcPositions({
    teeth: DISPLAY_ORDER_LOWER,
    section: "lower",
});
function ToothStateOverlay({ stateClass, model }) {
    if (stateClass === "carie") {
        return <path className="tooth-carie-zone" d={model.carie} />;
    }
    if (stateClass === "traitement") {
        return <path className="tooth-treatment-zone" d={model.treatment} />;
    }
    return null;
}
function ToothNode({
    tooth,
    position,
    state,
    editable,
    inspectable,
    active,
    onActivate,
    onToothClick,
    section,
}) {
    const meta = getToothMeta(state);
    const model = getToothShapeModel(position.shape, section);
    const interactive = editable || inspectable;
    const archLabel = section === "upper" ? TEXTS.archUpper : TEXTS.archLower;
    const handleSelect = () => {
        onActivate?.(tooth);
        if (editable && onToothClick) {
            onToothClick(tooth);
        }
    };
    const handleKeyDown = (event) => {
        if (!interactive) {
            return;
        }
        if (event.key === "Enter" || event.key === " ") {
            event.preventDefault();
            handleSelect();
        }
    };
    return (
        <g
            className={`odontogram-node ${active ? "is-active" : ""}`}
            transform={`translate(${position.x} ${position.y})`}
        >
            <title>{`${TEXTS.tooth} ${tooth} - FDI ${position.fdi} - ${TEXTS.legend[meta.cssClass] || meta.label}`}</title>
            <text
                className={`odontogram-number ${active ? "is-active" : ""}`}
                x={position.labelDx}
                y={position.labelDy}
            >
                {tooth}
            </text>
            <g
                className={`odontogram-tooth ${meta.cssClass} ${section} ${interactive ? "is-interactive" : ""} ${active ? "is-active" : ""}`}
                transform={`rotate(${position.rotation}) scale(${position.scale})`}
            >
                <path
                    className="tooth-shadow"
                    d={model.body}
                    aria-hidden="true"
                />
                {active && (
                    <path
                        className="tooth-active-outline"
                        d={model.body}
                        aria-hidden="true"
                    />
                )}
                <path
                    id={`tooth_${tooth}`}
                    className={`tooth ${meta.cssClass}`}
                    d={model.body}
                    data-state={meta.cssClass}
                    onClick={interactive ? handleSelect : undefined}
                    onFocus={
                        interactive ? () => onActivate?.(tooth) : undefined
                    }
                    onKeyDown={handleKeyDown}
                    role={interactive ? "button" : "img"}
                    tabIndex={interactive ? 0 : -1}
                    aria-label={`${TEXTS.tooth} ${tooth}, ${archLabel}, FDI ${position.fdi}, ${TEXTS.stateAriaPrefix} ${TEXTS.legend[meta.cssClass] || meta.label}`}
                    aria-pressed={editable ? active : undefined}
                />
                <path
                    className="tooth-surface"
                    d={model.surface}
                    aria-hidden="true"
                />
                {model.ridges.map((ridgePath) => (
                    <path
                        key={`${tooth}-${ridgePath}`}
                        className="tooth-ridge"
                        d={ridgePath}
                        aria-hidden="true"
                    />
                ))}
                <ToothStateOverlay stateClass={meta.cssClass} model={model} />
            </g>
        </g>
    );
}
export default function OdontogramArcade({
    schema,
    editable = false,
    inspectable = true,
    onToothClick,
    className = "",
    showLegend = true,
}) {
    const normalizedSchema = useMemo(
        () => normalizeOdontogramSchema(schema),
        [schema],
    );
    const [selectedTooth, setSelectedTooth] = useState("8");
    const selectedMeta = getToothMeta(
        normalizedSchema[selectedTooth] || "SAIN",
    );
    const selectedReference = getToothReference(selectedTooth);
    const quadrantLabels = [
        { x: compactX(112), y: 96, lines: TEXTS.quadrantLabels.topRight },
        { x: compactX(768), y: 96, lines: TEXTS.quadrantLabels.topLeft },
        { x: compactX(112), y: 462, lines: TEXTS.quadrantLabels.bottomRight },
        { x: compactX(768), y: 462, lines: TEXTS.quadrantLabels.bottomLeft },
    ];
    const legendItems = [
        { key: "healthy", cssClass: "healthy", label: TEXTS.legend.healthy },
        { key: "carie", cssClass: "carie", label: TEXTS.legend.carie },
        { key: "absent", cssClass: "absent", label: TEXTS.legend.absent },
        {
            key: "traitement",
            cssClass: "traitement",
            label: TEXTS.legend.traitement,
        },
    ];
    return (
        <div className={`odontogram-shell ${className}`.trim()}>
            <div className="odontogram-toolbar">
                <div className="odontogram-selection-card">
                    <span className="odontogram-selection-kicker">
                        {editable ? TEXTS.selectedTooth : TEXTS.anatomicalView}
                    </span>
                    <strong>
                        {TEXTS.tooth} {selectedTooth} - FDI
                        {selectedReference.fdi}
                    </strong>
                    <p>
                        {TEXTS.legend[selectedMeta.cssClass] ||
                            selectedMeta.label}
                    </p>
                </div>
                {showLegend && (
                    <div className="odontogram-legend">
                        {legendItems.map((item) => (
                            <div
                                key={item.key}
                                className="odontogram-legend-item"
                            >
                                <span
                                    className={`odontogram-legend-dot ${item.cssClass}`}
                                />
                                <span>{item.label}</span>
                            </div>
                        ))}
                    </div>
                )}
            </div>
            <div className="odontogram-stage">
                <svg
                    className="odontogram-svg"
                    viewBox="80 0 720 560"
                    aria-label={TEXTS.svgLabel}
                >
                    <defs>
                        <linearGradient
                            id="gumUpperGradient"
                            x1="0%"
                            y1="0%"
                            x2="0%"
                            y2="100%"
                        >
                            <stop offset="0%" stopColor="#f4bec7" />
                            <stop offset="100%" stopColor="#d98698" />
                        </linearGradient>
                        <linearGradient
                            id="gumLowerGradient"
                            x1="0%"
                            y1="0%"
                            x2="0%"
                            y2="100%"
                        >
                            <stop offset="0%" stopColor="#efb3bf" />
                            <stop offset="100%" stopColor="#d27d91" />
                        </linearGradient>
                    </defs>
                    <path
                        className="odontogram-gum-shape upper"
                        d={GUM_PATHS.upper}
                        fill="url(#gumUpperGradient)"
                    />
                    <path
                        className="odontogram-gum-core upper"
                        d={GUM_CORE_PATHS.upper}
                    />
                    <path
                        className="odontogram-gum-shape lower"
                        d={GUM_PATHS.lower}
                        fill="url(#gumLowerGradient)"
                    />
                    <path
                        className="odontogram-gum-core lower"
                        d={GUM_CORE_PATHS.lower}
                    />
                    <path
                        className="odontogram-separator"
                        d={`M ${compactX(230)} 282 H ${compactX(650)}`}
                    />
                    <path
                        className="odontogram-midline"
                        d={`M ${ODONTOGRAM_CENTER_X} 66 V 494`}
                    />
                    <text
                        className="odontogram-arch-label"
                        x={ODONTOGRAM_CENTER_X}
                        y="238"
                    >
                        {TEXTS.archUpper}
                    </text>
                    <text
                        className="odontogram-arch-label"
                        x={ODONTOGRAM_CENTER_X}
                        y="342"
                    >
                        {TEXTS.archLower}
                    </text>
                    {quadrantLabels.map((item) => (
                        <text
                            key={`${item.x}-${item.y}`}
                            className="odontogram-quadrant-label"
                            x={item.x}
                            y={item.y}
                        >
                            <tspan x={item.x}>{item.lines[0]}</tspan>
                            <tspan x={item.x} dy="18">
                                {item.lines[1]}
                            </tspan>
                        </text>
                    ))}
                    <g id="upper" className="odontogram-arch-group">
                        {UPPER_POSITIONS.map((item) => (
                            <ToothNode
                                key={item.tooth}
                                tooth={item.tooth}
                                position={item}
                                state={normalizedSchema[item.tooth]}
                                editable={editable}
                                inspectable={inspectable}
                                active={selectedTooth === item.tooth}
                                onActivate={setSelectedTooth}
                                onToothClick={onToothClick}
                                section="upper"
                            />
                        ))}
                    </g>
                    <g id="lower" className="odontogram-arch-group">
                        {LOWER_POSITIONS.map((item) => (
                            <ToothNode
                                key={item.tooth}
                                tooth={item.tooth}
                                position={item}
                                state={normalizedSchema[item.tooth]}
                                editable={editable}
                                inspectable={inspectable}
                                active={selectedTooth === item.tooth}
                                onActivate={setSelectedTooth}
                                onToothClick={onToothClick}
                                section="lower"
                            />
                        ))}
                    </g>
                </svg>
            </div>
        </div>
    );
}
export { getNextToothState };
