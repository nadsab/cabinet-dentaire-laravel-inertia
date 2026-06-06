// Utilise par les tableaux de bord medecin et secretaire : une seule source
// pour initialiser le formulaire qui modifie la configuration JSON du cabinet.
export const buildPlanningFormData = (planningSettings) => {
    const current = planningSettings?.current ?? {};

    return {
        active_profile: current.active_profile || "standard",
        duree_creneau_minutes: current.duree_creneau_minutes || 30,
        delai_reservation_jours: current.delai_reservation_jours || 30,
        gestion_urgences_activee: current.gestion_urgences_activee || false,
        montant_acompte: current.montant_acompte || 0,
        paiement_obligatoire: current.paiement_obligatoire ?? true,
        delai_annulation_heures: current.delai_annulation_heures || 24,
        delai_reponse_reprogrammation_jours:
            current.delai_reponse_reprogrammation_jours || 2,
        seuil_absences_blocage: current.seuil_absences_blocage || 2,
        valeur_reduction_compensation:
            current.valeur_reduction_compensation || 0,
        reduction_fidelite_activee:
            current.reduction_fidelite_activee ?? true,
        seuil_visites_reduction_fidelite:
            current.seuil_visites_reduction_fidelite || 3,
        valeur_reduction_fidelite: current.valeur_reduction_fidelite || 10,
        nom_cabinet: current.nom_cabinet || "",
        slogan_cabinet: current.slogan_cabinet || "",
        logo_cabinet: current.logo_cabinet || "",
        logo_cabinet_file: null,
        email_cabinet: current.email_cabinet || "",
        telephone_cabinet: current.telephone_cabinet || "",
        adresse_cabinet: current.adresse_cabinet || "",
    };
};

export const buildPlanningPayload = (data) => {
    const { logo_cabinet_file, ...payload } = data;

    if (
        logo_cabinet_file &&
        typeof File !== "undefined" &&
        logo_cabinet_file instanceof File
    ) {
        payload.logo_cabinet_file = logo_cabinet_file;
    }

    // Le formulaire est envoye en multipart, donc les booleens partent en "1"/"0".
    return {
        ...payload,
        gestion_urgences_activee: data.gestion_urgences_activee ? "1" : "0",
        paiement_obligatoire: data.paiement_obligatoire ? "1" : "0",
        reduction_fidelite_activee: data.reduction_fidelite_activee
            ? "1"
            : "0",
    };
};
