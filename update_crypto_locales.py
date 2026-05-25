import json

def update_locale(file_path, additions):
    with open(file_path, 'r') as f:
        data = json.load(f)
    data['app'].update(additions)
    with open(file_path, 'w') as f:
        json.dump(data, f, indent=2, ensure_ascii=False)

update_locale('assets/locales/es.json', {
    "crypto_missing_wallet": "El operador no tiene una billetera registrada.",
    "crypto_missing_signature": "Firma criptográfica faltante.",
    "crypto_invalid_length": "Firma digital con longitud inválida.",
    "crypto_invalid_signature": "Firma criptográfica inválida. Integridad comprometida."
})

update_locale('assets/locales/en.json', {
    "crypto_missing_wallet": "The operator does not have a registered wallet.",
    "crypto_missing_signature": "Missing cryptographic signature.",
    "crypto_invalid_length": "Digital signature has an invalid length.",
    "crypto_invalid_signature": "Invalid cryptographic signature. Integrity compromised."
})

update_locale('assets/locales/pt.json', {
    "crypto_missing_wallet": "O operador não possui uma carteira registrada.",
    "crypto_missing_signature": "Assinatura criptográfica ausente.",
    "crypto_invalid_length": "Assinatura digital com comprimento inválido.",
    "crypto_invalid_signature": "Assinatura criptográfica inválida. Integridade comprometida."
})

update_locale('assets/locales/fr.json', {
    "crypto_missing_wallet": "L'opérateur n'a pas de portefeuille enregistré.",
    "crypto_missing_signature": "Signature cryptographique manquante.",
    "crypto_invalid_length": "La signature numérique a une longueur invalide.",
    "crypto_invalid_signature": "Signature cryptographique invalide. Intégrité compromise."
})
