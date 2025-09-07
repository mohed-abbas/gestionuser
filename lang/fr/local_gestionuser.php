<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * French language strings for local_gestionuser plugin.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Plugin information
$string['pluginname'] = 'Gestion des utilisateurs';
$string['gestionuser'] = 'Gestion des utilisateurs';
$string['manage_users'] = 'Gérer les utilisateurs';

// Settings
$string['externaldbsettings'] = 'Paramètres de base de données externe';
$string['externaldbsettings_desc'] = 'Configuration pour la connexion à la base de données externe utilisée par le système de gestion des utilisateurs.';
$string['external_db_host'] = 'Hôte de la base de données';
$string['external_db_host_desc'] = 'Le nom d\'hôte ou l\'adresse IP du serveur de base de données externe.';
$string['external_db_name'] = 'Nom de la base de données';
$string['external_db_name_desc'] = 'Le nom de la base de données externe.';
$string['external_db_user'] = 'Utilisateur de la base de données';
$string['external_db_user_desc'] = 'Nom d\'utilisateur pour la connexion à la base de données externe.';
$string['external_db_password'] = 'Mot de passe de la base de données';
$string['external_db_password_desc'] = 'Mot de passe pour la connexion à la base de données externe.';
$string['csvsettings'] = 'Paramètres de téléchargement CSV';
$string['csvsettings_desc'] = 'Configuration pour le téléchargement et le traitement des fichiers CSV.';
$string['csv_upload_path'] = 'Chemin de téléchargement CSV';
$string['csv_upload_path_desc'] = 'Chemin du répertoire où les fichiers CSV seront téléchargés (relatif à la racine Moodle).';

// Navigation and page titles
$string['user_list'] = 'Liste de mes collaborateurs';
$string['add_user'] = 'Ajouter un collaborateur';

// Additional missing strings - at the end of file
$string['user_not_found'] = 'Utilisateur introuvable';
$string['invalid_action'] = 'Action invalide spécifiée';
$string['cancelled'] = 'Opération annulée';
$string['import'] = 'Importer';
$string['export'] = 'Exporter';
$string['actions'] = 'Actions';
$string['edit_user'] = 'Modifier le collaborateur';
$string['export_users'] = 'Exporter les utilisateurs';
$string['user_management'] = 'Gestion des utilisateurs';

// Form labels
$string['civilite'] = 'Civilité';
$string['firstname'] = 'Prénom';
$string['lastname'] = 'Nom';
$string['email'] = 'Email';
$string['email_confirmation'] = 'Confirmation email';
$string['fonction'] = 'Fonction';
$string['telephone'] = 'Numéro de téléphone';
$string['establishment_name'] = 'Nom de l\'établissement';
$string['siret_number'] = 'Numéro SIRET';
$string['region'] = 'Région';

// Form values
$string['select_function'] = 'Sélectionner une fonction';
$string['mr'] = 'M.';
$string['mrs'] = 'Mme';
$string['default_branche_app'] = 'E-commerce';

// Actions
$string['create_account'] = 'Créer le compte';
$string['modify_save'] = 'Modifier et sauvegarder';
$string['delete_user'] = 'Supprimer l\'utilisateur';
$string['modify_user'] = 'Modifier ce collaborateur';
$string['export_csv'] = 'Exporter en CSV';
$string['download_csv'] = 'Télécharger CSV';

// Messages
$string['user_created_success'] = 'L\'utilisateur a été créé avec succès';
$string['user_updated_success'] = 'L\'utilisateur a été mis à jour avec succès';
$string['user_deleted_success'] = 'L\'utilisateur a été supprimé avec succès';
$string['user_create_failed'] = 'Échec de la création de l\'utilisateur';
$string['user_update_failed'] = 'Échec de la mise à jour de l\'utilisateur';
$string['user_delete_failed'] = 'Échec de la suppression de l\'utilisateur';

// General
$string['loading'] = 'Chargement...';
$string['confirm_delete'] = 'Êtes-vous sûr de vouloir supprimer cet utilisateur ?';
$string['yes'] = 'Oui';
$string['no'] = 'Non';
$string['all'] = 'Tous';
$string['none'] = 'Aucun';

// Erreurs
$string['no_establishment'] = 'Aucun établissement trouvé dans votre profil';
$string['no_users_found'] = 'Aucun utilisateur trouvé';
$string['email_already_exists'] = 'Cet email est déjà utilisé par un autre utilisateur';
$string['email_username_mismatch'] = 'L\'email et le nom d\'utilisateur doivent correspondre';
$string['invalid_email'] = 'Format d\'email invalide';
$string['field_required'] = 'Le champ {$a} est requis';
$string['no_permission_edit'] = 'Vous n\'avez pas la permission de modifier cet utilisateur';
$string['no_permission_delete'] = 'Vous n\'avez pas la permission de supprimer cet utilisateur';
$string['user_not_found_or_no_permission'] = 'Utilisateur introuvable ou vous n\'avez pas la permission d\'accéder à cet utilisateur';

// Affichage des informations utilisateur
$string['user_count'] = 'Il y a {$a} utilisateur(s) dans la liste des utilisateurs';
$string['no_users_registered'] = 'Aucun utilisateur enregistré pour le moment';
$string['current_user_info'] = 'Utilisateur actuel';

// Intégration OPCO
$string['rh_delegate'] = 'Responsable formation';
$string['opco_user_warning'] = 'Ce compte a été créé à partir des systèmes d\'information OPCO Santé et ne peut pas être modifié. Veuillez contacter votre interlocuteur OPCO pour le modifier.';
$string['user_known_system'] = 'Cet apprenant est connu dans le système, voulez-vous l\'associer à votre établissement SIRET ?';
$string['assign_to_siret'] = 'Associer à mon établissement SIRET';
$string['create_new_collaborator'] = 'Créer un nouveau collaborateur';

// Messages de validation
$string['phone_placeholder'] = '+33 x xx xx xx xx';
$string['required_field'] = 'Ce champ est requis';
$string['account_created'] = 'Le compte a été créé';
$string['account_modified'] = 'L\'utilisateur a été modifié et sauvegardé';
$string['user_registered_siret'] = 'L\'utilisateur est enregistré dans mon établissement SIRET';

// Erreurs de base de données
$string['database_field_empty'] = 'Champ de base de données vide !!!';
$string['message_placeholder'] = 'Message...';

// Chaînes spécifiques aux formulaires
$string['userform_header'] = 'Informations utilisateur';
$string['rh_delegue'] = 'Responsable formation';
$string['telephone_help'] = 'Saisissez le numéro de téléphone au format : +33 x xx xx xx xx';
$string['invalid_email_format'] = 'Format d\'email invalide';
$string['function_required'] = 'Veuillez sélectionner une fonction';
$string['invalid_telephone_format'] = 'Format de téléphone invalide. Utilisez : +33 x xx xx xx xx';
$string['update_user'] = 'Mettre à jour l\'utilisateur';
$string['invalid_name_format'] = 'Format invalide pour {$a}. Seules les lettres, espaces, tirets et apostrophes sont autorisés';
$string['invalid_characters_detected'] = 'Caractères invalides détectés dans {$a}';
$string['invalid_civilite'] = 'Veuillez sélectionner une civilité valide (M. ou Mme)';

// Chaînes spécifiques aux modèles
$string['context_info'] = 'Informations de contexte';
$string['establishment_context'] = 'Votre établissement :';
$string['form_instructions'] = 'Instructions du formulaire';
$string['required_fields'] = 'Champs requis';
$string['form_notes'] = 'Notes importantes';
$string['email_username_note'] = 'L\'email et le nom d\'utilisateur doivent être identiques';
$string['password_generation_note'] = 'Le mot de passe est généré automatiquement à partir du nom et du SIREN';
$string['establishment_inheritance_note'] = 'Le nouvel utilisateur héritera des informations de votre établissement';
$string['rh_delegue_note'] = 'Cochez si l\'utilisateur doit avoir les privilèges de gestion de formation';
$string['available_functions'] = 'Fonctions disponibles';

// Export CSV spécifique
$string['csv_username'] = 'Nom d\'utilisateur';
$string['csv_civilite'] = 'Civilité';
$string['csv_firstname'] = 'Prénom';
$string['csv_lastname'] = 'Nom';
$string['csv_email'] = 'Email';
$string['csv_fonction'] = 'Fonction';
$string['csv_telephone'] = 'Téléphone';
$string['csv_nom_etab'] = 'Nom de l\'établissement';
$string['csv_siren'] = 'SIREN';
$string['csv_region'] = 'Région';
$string['csv_segmentation'] = 'Segmentation';
$string['csv_branche_app'] = 'Branche applicable';
$string['csv_num_adherent'] = 'Numéro d\'adhérent';
$string['csv_rh_delegue'] = 'Délégué RH';
$string['csv_account_type'] = 'Type de compte';
$string['csv_creation_date'] = 'Date de création';

// Chaînes spécifiques aux modèles CSV
$string['template_download'] = 'Télécharger le modèle';
$string['template_download_help'] = 'Téléchargez un modèle CSV avec le format correct pour importer les données utilisateur.';
$string['upload_requirements'] = 'Exigences de téléchargement';
$string['csv_format_only'] = 'Format CSV uniquement';
$string['max_file_size'] = 'Taille maximale de fichier';
$string['semicolon_separator'] = 'Séparateur point-virgule (;)';
$string['utf8_encoding'] = 'Encodage UTF-8';
$string['csv_preview_title'] = 'Aperçu CSV';
$string['processed_count'] = '{$a} lignes traitées';
$string['row_number'] = 'Ligne n°';
$string['valid'] = 'Valide';
$string['csv_file_saved'] = 'Le fichier CSV a été sauvegardé et est prêt à être traité.';
$string['process_csv'] = 'Traiter le fichier CSV';
$string['preview_mode_notice'] = 'Ceci est un aperçu uniquement. Aucune donnée n\'a été sauvegardée dans la base de données.';
$string['back_to_upload'] = 'Retour au téléchargement';
$string['no_valid_data'] = 'Aucune donnée valide trouvée dans le fichier CSV.';

// Chaînes d'erreur pour les exceptions de base de données
$string['error_user_creation_failed'] = 'Échec de la création de l\'utilisateur';
$string['error_user_update_failed'] = 'Échec de la mise à jour de l\'utilisateur';
$string['error_user_deletion_failed'] = 'Échec de la suppression de l\'utilisateur';
$string['error_data_retrieval_failed'] = 'Échec de la récupération des données';
$string['error_transaction_failed'] = 'Échec de la transaction de base de données';
$string['error_database_operation_failed'] = 'Échec de l\'opération de base de données';

// Chaînes d'erreur pour les exceptions de validation
$string['error_required_fields_missing'] = 'Des champs obligatoires sont manquants';
$string['error_invalid_field_format'] = 'Format de champ invalide';
$string['error_constraint_violation'] = 'Violation de contrainte';
$string['error_duplicate_entry'] = 'Entrée dupliquée trouvée';
$string['error_field_length_invalid'] = 'Longueur de champ invalide';
$string['error_invalid_field_type'] = 'Type de champ invalide';
$string['error_validation_failed'] = 'Échec de la validation';
$string['error_system_failure'] = 'Défaillance système survenue';
$string['error_unknown_failure'] = 'Erreur inconnue survenue';

// Chaînes de validation supplémentaires
$string['error_field_required'] = 'Ce champ est obligatoire';
$string['error_invalid_format'] = 'Format invalide : {$a}';
$string['error_duplicate_value'] = 'Cette valeur existe déjà';

// Chaînes supplémentaires liées aux utilisateurs
$string['user_created_success'] = 'Utilisateur créé avec succès';
$string['user_updated_success'] = 'Utilisateur mis à jour avec succès';
$string['user_deleted_success'] = 'Utilisateur supprimé avec succès';
$string['user_create_failed'] = 'Échec de la création de l\'utilisateur';
$string['user_update_failed'] = 'Échec de la mise à jour de l\'utilisateur';
$string['user_delete_failed'] = 'Échec de la suppression de l\'utilisateur';
$string['no_permission_edit'] = 'Vous n\'avez pas la permission de modifier cet utilisateur';
$string['no_permission_delete'] = 'Vous n\'avez pas la permission de supprimer cet utilisateur';

// Noms de champs pour la validation
$string['username'] = 'Nom d\'utilisateur';
$string['email'] = 'Email';
$string['firstname'] = 'Prénom';
$string['lastname'] = 'Nom';
$string['civility'] = 'Civilité';
$string['function'] = 'Fonction';
$string['establishment_name'] = 'Nom de l\'établissement';
$string['telephone'] = 'Téléphone';
$string['address'] = 'Adresse';
$string['postalcode'] = 'Code postal';
$string['city'] = 'Ville';
$string['country'] = 'Pays';

// En-têtes de sections de formulaire
$string['personal_information'] = 'Informations personnelles';
$string['company_information'] = 'Informations entreprise';
$string['address_information'] = 'Informations d\'adresse';

// Nouveaux libellés de champs de formulaire
$string['siren'] = 'SIREN';
$string['region'] = 'Région';
$string['segmentation'] = 'Segmentation';
$string['branche_app'] = 'Branche d\'application';
$string['num_adherent'] = 'Numéro d\'adhérent';

// Chaînes de validation
$string['establishment_required'] = 'Veuillez sélectionner un établissement';
$string['region_required'] = 'Veuillez sélectionner une région';

// Chaînes de pagination
$string['showing_entries'] = 'Affichage de {$a->start} à {$a->end} sur {$a->total} entrées';
$string['pagination_navigation'] = 'Navigation de pagination';
$string['first_page'] = 'Première page';
$string['previous_page'] = 'Page précédente';
$string['next_page'] = 'Page suivante';
$string['last_page'] = 'Dernière page';

// Chaînes de gestion des champs personnalisés
$string['custom_field_management'] = 'Gestion des champs personnalisés';
$string['custom_field_config'] = 'Configuration des champs';
$string['custom_field_config_description'] = 'Configurez quels champs de profil personnalisés sont visibles dans les formulaires utilisateur et leur comportement.';
$string['show_in_form'] = 'Afficher dans le formulaire';
$string['auto_populate'] = 'Remplissage automatique';
$string['plugin_required'] = 'Obligatoire';
$string['no_custom_fields_found'] = 'Aucun champ de profil personnalisé n\'a été créé dans ce site Moodle.';
$string['error_loading_fields'] = 'Erreur lors du chargement des champs personnalisés';
$string['error_saving_config'] = 'Erreur lors de la sauvegarde de la configuration des champs';
$string['field_configuration_help'] = 'Configurez le comportement des champs : Afficher dans le formulaire (visible aux utilisateurs), Remplissage automatique (pré-remplir avec les données existantes), Obligatoire (validation)';
$string['changessaved'] = 'Modifications enregistrées avec succès';