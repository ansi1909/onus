import json

def update_locale(file_path, additions):
    with open(file_path, 'r') as f:
        data = json.load(f)
    
    data['app'].update(additions)
    
    with open(file_path, 'w') as f:
        json.dump(data, f, indent=2, ensure_ascii=False)

update_locale('assets/locales/es.json', {
    "identity_register_fail": "Fallo al registrar la identidad en el servidor",
    "wallet_params_required": "user_id y public_key son obligatorios",
    "movement_send_error": "Ocurrió un error al enviar el movimiento."
})

update_locale('assets/locales/en.json', {
    "identity_register_fail": "Failed to register identity on the server",
    "wallet_params_required": "user_id and public_key are required",
    "movement_send_error": "An error occurred while sending the movement."
})

update_locale('assets/locales/pt.json', {
    "identity_register_fail": "Falha ao registrar a identidade no servidor",
    "wallet_params_required": "user_id e public_key são obrigatórios",
    "movement_send_error": "Ocorreu um erro ao enviar o movimento."
})

update_locale('assets/locales/fr.json', {
    "identity_register_fail": "Échec de l'enregistrement de l'identité sur le serveur",
    "wallet_params_required": "user_id et public_key sont requis",
    "movement_send_error": "Une erreur s'est produite lors de l'envoi du mouvement."
})
