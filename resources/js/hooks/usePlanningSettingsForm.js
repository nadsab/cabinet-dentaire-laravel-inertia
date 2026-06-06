import { router, useForm } from "@inertiajs/react";
import { useEffect, useMemo } from "react";
import {
    buildPlanningFormData,
    buildPlanningPayload,
} from "../utils/planningSettings";

export default function usePlanningSettingsForm(planningSettings, endpoint) {
    const initialData = useMemo(
        () => buildPlanningFormData(planningSettings),
        [planningSettings],
    );
    const form = useForm(initialData);

    useEffect(() => {
        form.setData(initialData);
    }, [initialData]);

    const submit = (event) => {
        event.preventDefault();
        form.transform((data) => ({
            ...buildPlanningPayload(data),
            _method: "put",
        })).post(endpoint, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.setData("logo_cabinet_file", null);
                router.reload({
                    only: ["planningSettings"],
                    preserveScroll: true,
                });
            },
        });
    };

    return { form, submit };
}
